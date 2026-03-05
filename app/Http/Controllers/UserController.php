<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        // Ambil semua user, urutkan dari yang terbaru
        $users = User::latest()->paginate(10);
        return view('users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:4', // Password minimal 4 karakter aja biar kasir gampang ingat
            'role' => 'required|in:admin,cashier',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password), // Password wajib di-hash / dienkripsi
            'role' => $request->role,
        ]);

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