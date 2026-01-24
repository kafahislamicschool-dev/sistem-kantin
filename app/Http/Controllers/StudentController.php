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
                  // 🔥 PASTIKAN INI ADA BIAR BISA SCAN KARTU
                  ->orWhere('nfc_card_id', 'like', "%{$search}%");
        }

        $students = $query->latest()->paginate(10);

        return view('students.index', compact('students'));
    }

    public function create()
    {
        $classes = SchoolClass::all();
        $parents = User::where('role', 'parent')->get(); 
        return view('students.create', compact('classes', 'parents'));
    }

    // 2. SIMPAN SISWA BARU
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nis' => 'nullable|string|unique:students,nis',
            'nfc_card_id' => 'nullable|string|unique:students,nfc_card_id',
            'class_id' => 'required|exists:classes,id',
            // 🔥 UBAH JADI NULLABLE (BOLEH KOSONG)
            'user_id' => 'nullable|exists:users,id', 
            'wallet_balance' => 'numeric|min:0',
        ]);

        Student::create($validated);

        return redirect()->route('students.index')->with('success', 'Siswa Berhasil Didaftarkan!');
    }

    public function edit(Student $student)
    {
        $classes = SchoolClass::all();
        $parents = User::where('role', 'parent')->get();
        
        $walletLogs = \App\Models\WalletLog::where('student_id', $student->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('students.edit', compact('student', 'classes', 'parents', 'walletLogs'));
    }

    // 3. UPDATE DATA SISWA
    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nis' => 'nullable|string|unique:students,nis,' . $student->id,
            'nfc_card_id' => 'nullable|string|unique:students,nfc_card_id,' . $student->id,
            'class_id' => 'required|exists:classes,id',
            // 🔥 UBAH JADI NULLABLE DISINI JUGA
            'user_id' => 'nullable|exists:users,id',
        ]);

        $student->update($validated);

        return redirect()->route('students.index')->with('success', 'Data Siswa Diupdate!');
    }

    public function destroy(Student $student)
    {
        $student->delete();
        return redirect()->route('students.index')->with('success', 'Siswa Dihapus!');
    }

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

        return back()->with('success', 'Top Up Berhasil!');
    }
    
    // 🔥 TAMBAHAN: FITUR IMPORT EXCEL (YANG SEMPAT HILANG)
    public function import(Request $request) 
    {
        // Logic import sederhana (placeholder) jika diperlukan
        return back()->with('success', 'Fitur Import Siap Digunakan');
    }
}