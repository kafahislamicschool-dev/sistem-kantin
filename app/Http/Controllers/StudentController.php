<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\SchoolClass;
use App\Models\User;
use App\Models\WalletLog;
use App\Rules\NfcCardNotTaken;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    // 1. DAFTAR SISWA & PENCARIAN
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = Student::with(['schoolClass', 'parent']);

        if ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%")
                  // 🔥 BISA SCAN KARTU LANGSUNG DI KOLOM PENCARIAN
                  ->orWhere('nfc_card_id', 'like', "%{$search}%");
        }

        $students = $query->latest()->paginate(10);

        return view('students.index', compact('students'));
    }

    // 2. TAMPILAN TAMBAH SISWA
    public function create()
    {
        $classes = SchoolClass::all();

        // Form siswa hanya berisi DATA SISWA. Akun orang tua tidak dibuat
        // manual: Portal Orang Tua membuatnya otomatis saat verifikasi
        // (NIS + tanggal lahir + 4 digit terakhir No. HP). Karena itu daftar
        // akun ortu tidak lagi dikirim ke view (tidak ada email/akun ortu
        // yang perlu ditampilkan atau dipilih admin).
        return view('students.create', compact('classes'));
    }

    // 3. SIMPAN SISWA BARU
    public function store(Request $request)
    {
        // Normalisasi tanggal lahir sebelum validasi agar mendukung DD/MM/YYYY, DD-MM-YYYY, atau YYYY-MM-DD
        if ($request->filled('date_of_birth')) {
            $request->merge([
                'date_of_birth' => $this->normalizeDate((string) $request->input('date_of_birth')),
            ]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'date_of_birth' => 'required|date|before:today',
            'nis' => 'nullable|string|unique:students,nis',
            // Kartu NFC WAJIB unik. Pesan errornya menyebut nama siswa
            // pemakai kartu (lihat App\Rules\NfcCardNotTaken).
            'nfc_card_id' => ['nullable', 'string', 'max:100', new NfcCardNotTaken()],
            // Wajib no HP orang tua/siswa untuk akses verifikasi Portal Orang Tua (4 digit terakhir)
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+()\-\s]{8,20}$/'],
            'class_id' => 'required|exists:classes,id',
            'user_id' => 'nullable|exists:users,id',
            'wallet_balance' => 'nullable|numeric|min:0',
        ], [
            'date_of_birth.required' => 'Tanggal lahir siswa wajib diisi.',
            'date_of_birth.date' => 'Format tanggal lahir tidak valid (gunakan format DD/MM/YYYY atau YYYY-MM-DD).',
            'date_of_birth.before' => 'Tanggal lahir harus sebelum hari ini.',
            'phone.required' => 'Nomor HP/WhatsApp orang tua wajib diisi untuk verifikasi akun portal.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
        ]);

        // FASE 4: normalisasi nomor HP ke digit saja (08xxxxxxxxxx) agar
        // 4 digit terakhir konsisten saat orang tua memasukkan kode.
        $validated['phone'] = $this->normalizePhone($validated['phone'] ?? null);

        // Kartu NFC: rapikan spasi dan ubah kosong → NULL. Penting karena
        // kolomnya unik — string kosong '' akan bentrok dengan siswa lain
        // yang juga belum punya kartu, sedangkan NULL boleh berulang.
        $validated['nfc_card_id'] = $this->normalizeNfc($validated['nfc_card_id'] ?? null);

        // SEC (mass assignment): `wallet_balance` sengaja TIDAK ada di
        // Student::$fillable, jadi ia tidak boleh ikut Student::create().
        // Saldo awal di-set eksplisit (assignment, bukan mass assignment)
        // dan dicatat di WalletLog sebagai audit trail.
        $initialBalance = (float) ($validated['wallet_balance'] ?? 0);
        unset($validated['wallet_balance']);

        $student = Student::create($validated);

        if ($initialBalance > 0) {
            $student->wallet_balance = $initialBalance;
            $student->save();

            WalletLog::create([
                'student_id' => $student->id,
                'type' => 'topup',
                'amount' => $initialBalance,
                'last_balance' => 0,
                'new_balance' => $initialBalance,
                'description' => 'Saldo awal saat pendaftaran siswa oleh user ID ' . (auth()->id() ?? 'system'),
            ]);

            \App\Services\ActivityLogger::recordMoney('wallet_adjust', $student, $initialBalance, 0, $initialBalance, [
                'description' => 'Saldo awal saat pendaftaran siswa',
                'payment_method' => 'manual',
            ]);
        }

        return redirect()->route('students.index')->with('success', 'Siswa Berhasil Didaftarkan!');
    }

    // 4. TAMPILAN EDIT SISWA
    public function edit(Student $student)
    {
        $classes = SchoolClass::all();

        $walletLogs = WalletLog::where('student_id', $student->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('students.edit', compact('student', 'classes', 'walletLogs'));
    }

    // 5. UPDATE DATA SISWA
    public function update(Request $request, Student $student)
    {
        // Normalisasi tanggal lahir sebelum validasi agar mendukung DD/MM/YYYY, DD-MM-YYYY, atau YYYY-MM-DD
        if ($request->filled('date_of_birth')) {
            $request->merge([
                'date_of_birth' => $this->normalizeDate((string) $request->input('date_of_birth')),
            ]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'date_of_birth' => 'required|date|before:today',
            'nis' => 'nullable|string|unique:students,nis,' . $student->id,
            // Kartu NFC WAJIB unik. Siswa ini sendiri dikecualikan supaya
            // menyimpan ulang kartu yang sama tidak dianggap bentrok.
            'nfc_card_id' => ['nullable', 'string', 'max:100', new NfcCardNotTaken($student->id)],
            // Wajib no HP orang tua/siswa untuk akses verifikasi Portal Orang Tua (4 digit terakhir)
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+()\-\s]{8,20}$/'],
            'class_id' => 'required|exists:classes,id',
            'user_id' => 'nullable|exists:users,id',
        ], [
            'date_of_birth.required' => 'Tanggal lahir siswa wajib diisi.',
            'date_of_birth.date' => 'Format tanggal lahir tidak valid (gunakan format DD/MM/YYYY atau YYYY-MM-DD).',
            'date_of_birth.before' => 'Tanggal lahir harus sebelum hari ini.',
            'phone.required' => 'Nomor HP/WhatsApp orang tua wajib diisi untuk verifikasi akun portal.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
        ]);

        // FASE 4: normalisasi nomor HP ke digit saja.
        $validated['phone'] = $this->normalizePhone($validated['phone'] ?? null);

        // Kartu NFC: spasi dirapikan, kosong → NULL (lihat normalizeNfc).
        $validated['nfc_card_id'] = $this->normalizeNfc($validated['nfc_card_id'] ?? null);

        $perubahan = $this->diffStudent($student, $validated);

        $student->update($validated);

        // Audit trail: perubahan data siswa (tanggal lahir, NFC, HP, kelas)
        // sebelumnya tidak tercatat sama sekali, padahal semuanya dipakai
        // untuk verifikasi Portal Orang Tua dan akses kartu.
        if ($perubahan !== []) {
            ActivityLogger::record('student_updated', $student, [
                'description' => 'Ubah data siswa: ' . implode(', ', array_keys($perubahan)),
                'changes' => $perubahan,
            ]);
        }

        return redirect()->route('students.index')->with('success', 'Data Siswa Berhasil Diupdate!');
    }

    /**
     * Bandingkan data siswa sebelum & sesudah untuk audit log.
     * Hanya field yang benar-benar berubah yang dicatat.
     */
    private function diffStudent(Student $student, array $validated): array
    {
        $perubahan = [];

        foreach ($validated as $field => $baru) {
            $lama = $student->getAttribute($field);

            if ($field === 'date_of_birth') {
                $lama = optional($student->date_of_birth)->format('Y-m-d');
                $baru = $baru ? \Illuminate\Support\Carbon::parse($baru)->format('Y-m-d') : null;
            }

            if ((string) $lama !== (string) $baru) {
                $perubahan[$field] = ['dari' => $lama, 'ke' => $baru];
            }
        }

        return $perubahan;
    }

    /**
     * Kartu NFC: buang spasi di ujung, dan ubah kosong menjadi NULL.
     */
    private function normalizeNfc(?string $card): ?string
    {
        $card = $card === null ? null : trim($card);

        return ($card === null || $card === '') ? null : $card;
    }

    // 6. HAPUS DATA SISWA (ANTI-CRASH)
    public function destroy(Student $student)
    {
        try {
            $student->delete();
            return redirect()->route('students.index')->with('success', 'Data Siswa Dihapus Permanen!');
        } catch (\Illuminate\Database\QueryException $e) {
            // Satpam Database: Cegah error kalau siswa udah punya riwayat jajan
            if ($e->getCode() == "23000") {
                return redirect()->route('students.index')->with('error', 'GAGAL MENGHAPUS! Siswa ini sudah memiliki riwayat transaksi/jajan. Cukup hapus nomor NFC-nya jika sudah lulus.');
            }
            // SEC (Tio, 2026-10-17 / MEDIUM-3): jangan bocorkan getMessage() ke browser.
            Log::error('StudentController::destroy gagal: ' . $e->getMessage(), ['student_id' => $student->id ?? null]);
            return redirect()->route('students.index')->with('error', 'Terjadi kesalahan sistem. Silakan coba lagi atau hubungi administrator.');
        }
    }

    // 7. TOP UP MANUAL
    public function topUp(Request $request, Student $student)
    {
        // SEC (Tio, 2026-10-17): tambah batas atas nominal (anti input ganda /
        // overflow float dari UI yang rusak atau request langsung) + normalisasi
        // angka. Flow bisnis tidak berubah: min 1000 tetap, nilai valid tetap lolos.
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1000', 'max:10000000'],
        ]);
        $amount = round((float) $validated['amount'], 2);

        // SEC (Tio): baris siswa DIKUNCI (lockForUpdate) agar dua topup paralel
        // tidak saling menimpa saldo (lost update) — sama dengan pola POS/TopupService.
        DB::transaction(function () use ($amount, $student) {
            $student = Student::whereKey($student->id)->lockForUpdate()->firstOrFail();
            $oldBalance = (float) $student->wallet_balance;

            $student->wallet_balance = $oldBalance + $amount;
            $student->save();

            WalletLog::create([
                'student_id' => $student->id,
                'type' => 'topup',
                'amount' => $amount,
                'last_balance' => $oldBalance,
                'new_balance' => $student->wallet_balance,
                'description' => 'Top Up Manual oleh Admin'
            ]);

            // TRACKING LOG: topup manual admin WAJIB tercatat penuh
            // (siapa, nominal, saldo sebelum/sesudah, flag keluarga sendiri).
            \App\Services\ActivityLogger::recordMoney(
                'topup_manual',
                $student,
                $amount,
                $oldBalance,
                (float) $student->wallet_balance,
                [
                    'description' => 'Top Up Manual oleh Admin',
                    'payment_method' => 'manual',
                ]
            );
        });

        return back()->with('success', 'Top Up Sebesar Rp ' . number_format($amount, 0, ',', '.') . ' Berhasil!');
    }
    
    // 🔥 8. FUNGSI DOWNLOAD TEMPLATE EXCEL (CSV)
    public function downloadTemplate()
    {
        // SATU SUMBER TEMPLATE: teruskan ke StudentImportController agar
        // tombol "Template CSV" dan halaman Import tidak pernah berbeda
        // kolom lagi (dulu template lama masih memakai NFC/Saldo tanpa
        // tanggal lahir & no HP sehingga hasil import kehilangan data).
        return app(\App\Http\Controllers\StudentImportController::class)->template();
    }

    /**
     * FASE 4: normalisasi nomor HP ke digit saja (format 08xxxxxxxxxx).
     * Portal Orang Tua membandingkan 4 digit terakhir, jadi format harus
     * konsisten — kalau tidak, orang tua yang memasukkan angka dengan benar
     * bisa tetap gagal masuk.
     */
    private function normalizePhone(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    /**
     * Normalisasi input tanggal (DD/MM/YYYY, DD-MM-YYYY, YYYY-MM-DD) ke Y-m-d standar.
     */
    private function normalizeDate(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $value = trim($value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $format) {
            $dt = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            if ($dt && $dt->format($format) === $value) {
                return $dt->format('Y-m-d');
            }
        }

        try {
            return (new \DateTimeImmutable($value))->format('Y-m-d');
        } catch (\Throwable $e) {
            return $value;
        }
    }
}