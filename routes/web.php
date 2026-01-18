<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PosController; // <-- Jangan lupa import ini
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth; // added to avoid 'Undefined method user' on auth

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
*/

Route::get('/', function () {
    return view('welcome');
});

// --- LOGIC DASHBOARD & REDIRECT ROLE ---
Route::get('/dashboard', function () {
    $user = Auth::user(); // replaced auth()->user() with Auth::user()

    // Jika yang login adalah KASIR, langsung lempar ke POS
    if ($user->role === 'cashier') {
        return redirect()->route('pos.index');
    }

    // Jika Admin atau Parent, tampilkan Dashboard standar
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');


// --- GROUP ROUTE YANG BUTUH LOGIN ---
Route::middleware('auth')->group(function () {
    
    // 1. Routes System Kantin (POS)
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/pay', [PosController::class, 'store'])->name('pos.pay');

    // 2. Routes Profile Bawaan Breeze
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';