<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        // Ambil user staf (admin & kasir) saja, urutkan dari yang terbaru.
        // Akun orang tua dibuat otomatis oleh Portal Orang Tua dan TIDAK
        // dikelola dari menu ini: mereka tidak punya email, tidak punya
        // password yang dipegang ortu, dan tidak boleh diubah/dihapus admin
        // di sini. Tanpa filter ini, akun portal ikut muncul di Manajemen
        // User dengan kolom email kosong.
        $users = User::whereIn('role', ['admin', 'cashier'])
            ->latest()
            ->paginate(10);
        return view('users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8', // SEC (LOW-2): password minimal 8 karakter
            'role' => 'required|in:admin,cashier',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password), // Password wajib di-hash / dienkripsi
        ]);

        // SEC (mass assignment): `role` tidak ada di User::$fillable, jadi
        // di-set eksplisit supaya user biasa tidak bisa menaikkan diri
        // sendiri jadi admin lewat request mentah.
        $user->role = $request->role;
        $user->save();

        return back()->with('success', 'Akun Pengguna Baru Berhasil Dibuat!');
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            // Cek email unik, TAPI kecualikan email dia sendiri biar gak error pas disave
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:admin,cashier',
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->role = $request->role;

        // Kalau kolom password diisi, berarti dia mau ganti password
        if ($request->filled('password')) {
            // SEC (LOW-2): validasi panjang minimal juga di jalankan saat update
            $request->validate(['password' => 'string|min:8']);
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return back()->with('success', 'Data Akun Berhasil Diupdate!');
    }

    public function destroy(User $user)
    {
        // Cegah Admin menghapus akunnya sendiri (Bunuh Diri 🤣)
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Gagal! Anda tidak bisa menghapus akun Anda sendiri.');
        }

        $user->delete();
        return back()->with('success', 'Akun Berhasil Dihapus Permanen!');
    }
}