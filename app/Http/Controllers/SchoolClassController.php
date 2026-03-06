<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    public function index()
    {
        // Ambil semua kelas beserta jumlah siswanya
        $classes = SchoolClass::withCount('students')->orderBy('name', 'asc')->paginate(10);
        return view('classes.index', compact('classes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:classes,name',
            'daily_limit_regular' => 'nullable|numeric|min:0'
        ]);

        SchoolClass::create([
            'name' => $request->name,
            'daily_limit_regular' => $request->daily_limit_regular ?? 0, // Default 0 = Unlimited
        ]);

        return back()->with('success', 'Kelas baru berhasil ditambahkan!');
    }

    public function update(Request $request, SchoolClass $class)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:classes,name,' . $class->id,
            'daily_limit_regular' => 'nullable|numeric|min:0'
        ]);

        $class->update([
            'name' => $request->name,
            'daily_limit_regular' => $request->daily_limit_regular ?? 0,
        ]);

        return back()->with('success', 'Data kelas & limit berhasil diupdate!');
    }

    public function destroy(SchoolClass $class)
    {
        // Satpam Database: Gak boleh hapus kelas kalau masih ada siswanya!
        if ($class->students()->count() > 0) {
            return back()->with('error', 'Gagal! Kelas ini masih memiliki data siswa. Pindahkan siswanya dulu!');
        }

        $class->delete();
        return back()->with('success', 'Kelas berhasil dihapus!');
    }
}