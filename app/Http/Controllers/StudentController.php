<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\SchoolClass;
use App\Models\User;
use App\Models\WalletLog;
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
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'nis' => 'nullable|string|unique:students,nis',
            'nfc_card_id' => 'nullable|string|unique:students,nfc_card_id',
            // FASE 4: nomor HP dipakai Portal Orang Tua (4 digit terakhir).
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]{8,20}$/'],
            'class_id' => 'required|exists:classes,id',
            'user_id' => 'nullable|exists:users,id',
            'wallet_balance' => 'nullable|numeric|min:0',
        ], [
            'phone.regex' => 'Nomor HP hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
        ]);

        // FASE 1: tanggal lahir kosong = null (bukan string kosong) agar
        // validasi klaim Fase 2 bisa membedakan "belum diisi" vs "salah".
        if (empty($validated['date_of_birth'])) {
            $validated['date_of_birth'] = null;
        }

        // FASE 4: normalisasi nomor HP ke digit saja (08xxxxxxxxxx) agar
        // 4 digit terakhir konsisten saat orang tua memasukkan kode.
        $validated['phone'] = $this->normalizePhone($validated['phone'] ?? null);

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
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'nis' => 'nullable|string|unique:students,nis,' . $student->id,
            'nfc_card_id' => 'nullable|string|unique:students,nfc_card_id,' . $student->id,
            // FASE 4: nomor HP dipakai Portal Orang Tua (4 digit terakhir).
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]{8,20}$/'],
            'class_id' => 'required|exists:classes,id',
            'user_id' => 'nullable|exists:users,id',
        ]);

        // FASE 1: tanggal lahir kosong = null (bukan string kosong).
        if (empty($validated['date_of_birth'])) {
            $validated['date_of_birth'] = null;
        }

        // FASE 4: normalisasi nomor HP ke digit saja.
        $validated['phone'] = $this->normalizePhone($validated['phone'] ?? null);

        $student->update($validated);

        return redirect()->route('students.index')->with('success', 'Data Siswa Berhasil Diupdate!');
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
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=Template_Data_Siswa.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Nama Lengkap', 'NIS', 'Nama Kelas', 'Nomor NFC', 'Saldo Awal'];

        $callback = function() use($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns); // Tulis Header
            
            // Tulis Contoh Data (Biar Admin Paham)
            fputcsv($file, ['Fadlan Junaedi', '1001213121', 'Kelas 1', 'E28069150000401B', '50000']);
            fputcsv($file, ['Bapak Budi (Guru)', 'GURU-001', 'Dewan Guru', '', '0']);
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // 🔥 9. FUNGSI IMPORT DATA EXCEL (CSV) KE DATABASE
    public function import(Request $request)
    {
        // SEC (MEDIUM-2): validasi file diperketat
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getPathname(), "r");
        if ($handle === false) {
            return back()->with('error', 'Gagal membuka file CSV.');
        }
        
        $header = true;
        $countSuccess = 0;
        $countSkipped = 0;
        $errors = [];
        $rowNumber = 1;

        // Bungkus pakai DB Transaction biar kalau error di baris ke-10, semua di-cancel
        DB::beginTransaction();
        try {
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                $rowNumber++;

                // Lewati baris pertama (Header)
                if ($header) { $header = false; continue; }

                // Bersihkan spasi kosong di awal/akhir teks pakai fungsi trim()
                $nama      = trim($data[0] ?? '');
                $nis       = trim($data[1] ?? '');
                $namaKelas = trim($data[2] ?? '');
                $nfc       = trim($data[3] ?? '');
                $saldoRaw  = trim($data[4] ?? '0');

                // Kalau Nama atau NIS kosong, skip baris ini
                if (!$nama || !$nis) { $countSkipped++; continue; }

                // SEC (MEDIUM-2): validasi per-baris. Baris error TIDAK ditelan diam;
                // dicatat & dilaporkan, dan import tetap atomic (rollback semua).
                if (mb_strlen($nama) > 255) {
                    $errors[] = "Baris $rowNumber: nama terlalu panjang.";
                    continue;
                }
                if (!preg_match('/^[A-Za-z0-9\-]+$/', $nis)) {
                    $errors[] = "Baris $rowNumber: NIS '$nis' mengandung karakter tidak valid.";
                    continue;
                }
                if ($nfc !== '' && !preg_match('/^[A-Fa-f0-9]{8,20}$/', $nfc)) {
                    $errors[] = "Baris $rowNumber: nomor NFC tidak valid (harus hex 8-20 karakter).";
                    continue;
                }
                if (!preg_match('/^[0-9]{1,10}$/', $saldoRaw)) {
                    $errors[] = "Baris $rowNumber: saldo awal bukan angka yang valid.";
                    continue;
                }
                $saldo = (int) $saldoRaw;
                if ($saldo < 0 || $saldo > 10000000) {
                    $errors[] = "Baris $rowNumber: saldo awal di luar batas wajar (0 - 10.000.000).";
                    continue;
                }
                // NFC unik: kalau sudah dipakai siswa lain (NIS beda), tolak baris ini
                if ($nfc !== '') {
                    $nfcOwner = Student::where('nfc_card_id', $nfc)->where('nis', '!=', $nis)->first();
                    if ($nfcOwner) {
                        $errors[] = "Baris $rowNumber: nomor NFC sudah dipakai siswa lain (NIS {$nfcOwner->nis}).";
                        continue;
                    }
                }

                // 1. Cari atau Bikin Kelas Otomatis
                $classId = null;
                if ($namaKelas) {
                    $kelas = SchoolClass::firstOrCreate(['name' => mb_substr($namaKelas, 0, 100)]);
                    $classId = $kelas->id;
                }

                // 2. Insert atau Update Siswa secara cerdas
                $student = Student::firstOrNew(['nis' => $nis]);
                $student->name = $nama;
                $student->class_id = $classId;
                $student->nfc_card_id = $nfc ?: null;
                
                // Kalau ini siswa baru, set saldo awal (audit trail ditulis setelah save).
                $isNewWithSaldo = false;
                if (!$student->exists) {
                    $student->wallet_balance = $saldo;
                    if ($saldo > 0) {
                        $isNewWithSaldo = true;
                    }
                }
                
                $student->save();

                // SEC (MEDIUM-2): AUDIT TRAIL saldo awal di WalletLog (setelah save,
                // karena student_id adalah FK yang wajib mengarah ke siswa yang sudah ada).
                if ($isNewWithSaldo) {
                    WalletLog::create([
                        'student_id' => $student->id,
                        'type' => 'topup',
                        'amount' => $saldo,
                        'last_balance' => 0,
                        'new_balance' => $saldo,
                        'description' => 'Saldo awal via import CSV (NIS: ' . $nis . ') oleh user ID ' . (auth()->id() ?? 'system'),
                    ]);

                    \App\Services\ActivityLogger::recordMoney('wallet_adjust', $student, (float) $saldo, 0, (float) $saldo, [
                        'description' => 'Saldo awal via import CSV (NIS: ' . $nis . ')',
                        'payment_method' => 'import',
                    ]);
                }

                $countSuccess++;
            }
            fclose($handle);
            DB::commit(); // Simpan permanen ke database

            $message = "Import Selesai! $countSuccess Data Siswa Berhasil Diproses, $countSkipped baris dilewati.";
            if (!empty($errors)) {
                $message .= ' Baris bermasalah: ' . implode(' | ', array_slice($errors, 0, 5));
                if (count($errors) > 5) $message .= ' (+' . (count($errors) - 5) . ' lainnya)';
            }

            return back()->with('success', $message);
            
        } catch (\Exception $e) {
            DB::rollBack(); // Cancel semua perubahan kalau error
            fclose($handle);
            // SEC (HIGH-2): pesan exception mentah tidak dibocorkan ke klien
            \Illuminate\Support\Facades\Log::error('Import CSV gagal: ' . $e->getMessage());
            return back()->with('error', 'Gagal Import Data! Pastikan format CSV benar. Detail error dicatat di log server.');
        }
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
}