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
        $parents = User::where('role', 'parent')->get(); 
        return view('students.create', compact('classes', 'parents'));
    }

    // 3. SIMPAN SISWA BARU
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nis' => 'nullable|string|unique:students,nis',
            'nfc_card_id' => 'nullable|string|unique:students,nfc_card_id',
            'class_id' => 'required|exists:classes,id',
            'user_id' => 'nullable|exists:users,id', 
            'wallet_balance' => 'nullable|numeric|min:0',
        ]);

        // Set default 0 kalau saldo gak diisi
        if (empty($validated['wallet_balance'])) {
            $validated['wallet_balance'] = 0;
        }

        Student::create($validated);

        return redirect()->route('students.index')->with('success', 'Siswa Berhasil Didaftarkan!');
    }

    // 4. TAMPILAN EDIT SISWA
    public function edit(Student $student)
    {
        $classes = SchoolClass::all();
        $parents = User::where('role', 'parent')->get();
        
        $walletLogs = WalletLog::where('student_id', $student->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('students.edit', compact('student', 'classes', 'parents', 'walletLogs'));
    }

    // 5. UPDATE DATA SISWA
    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nis' => 'nullable|string|unique:students,nis,' . $student->id,
            'nfc_card_id' => 'nullable|string|unique:students,nfc_card_id,' . $student->id,
            'class_id' => 'required|exists:classes,id',
            'user_id' => 'nullable|exists:users,id',
        ]);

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
            return redirect()->route('students.index')->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }

    // 7. TOP UP MANUAL
    public function topUp(Request $request, Student $student)
    {
        $request->validate(['amount' => 'required|numeric|min:1000']);

        DB::transaction(function () use ($request, $student) {
            $amount = $request->amount;
            $oldBalance = $student->wallet_balance;

            $student->wallet_balance += $amount;
            $student->save();

            WalletLog::create([
                'student_id' => $student->id,
                'type' => 'topup',
                'amount' => $amount,
                'last_balance' => $oldBalance,
                'new_balance' => $student->wallet_balance,
                'description' => 'Top Up Manual oleh Admin'
            ]);
        });

        return back()->with('success', 'Top Up Sebesar Rp ' . number_format($request->amount, 0, ',', '.') . ' Berhasil!');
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
        $request->validate([
            'file' => 'required|mimes:csv,txt|max:2048'
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getPathname(), "r");
        
        $header = true;
        $countSuccess = 0;

        // Bungkus pakai DB Transaction biar kalau error di baris ke-10, semua di-cancel
        DB::beginTransaction();
        try {
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Lewati baris pertama (Header)
                if ($header) { $header = false; continue; }

                // Bersihkan spasi kosong di awal/akhir teks pakai fungsi trim()
                $nama      = trim($data[0] ?? '');
                $nis       = trim($data[1] ?? '');
                $namaKelas = trim($data[2] ?? '');
                $nfc       = trim($data[3] ?? '');
                $saldo     = (int)($data[4] ?? 0);

                // Kalau Nama atau NIS kosong, skip baris ini
                if (!$nama || !$nis) continue;

                // 1. Cari atau Bikin Kelas Otomatis
                $classId = null;
                if ($namaKelas) {
                    $kelas = SchoolClass::firstOrCreate(['name' => $namaKelas]);
                    $classId = $kelas->id;
                }

                // 2. Insert atau Update Siswa secara cerdas
                $student = Student::firstOrNew(['nis' => $nis]);
                $student->name = $nama;
                $student->class_id = $classId;
                $student->nfc_card_id = $nfc ?: null;
                
                // Kalau ini siswa baru, set saldo awal. Kalau siswa lama, biarin saldo aslinya gak berubah.
                if (!$student->exists) {
                    $student->wallet_balance = $saldo;
                }
                
                $student->save();
                $countSuccess++;
            }
            fclose($handle);
            DB::commit(); // Simpan permanen ke database

            return back()->with('success', "Import Selesai! $countSuccess Data Siswa Berhasil Diproses.");
            
        } catch (\Exception $e) {
            DB::rollBack(); // Cancel semua perubahan kalau error
            fclose($handle);
            return back()->with('error', "Gagal Import Data! Pastikan format CSV benar. Error Sistem: " . $e->getMessage());
        }
    }
}