<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IntegrationController; // <-- Tambah Import ini biar rapi
use App\Http\Middleware\IsAdmin;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Halaman Depan (Landing Page)
Route::get('/', function () {
    return view('welcome');
});

// --- LOGIC DASHBOARD & REDIRECT ROLE ---
Route::get('/dashboard', function () {
    /** @var \App\Models\User $user */
    $user = Auth::user();

    // 1. Jika KASIR yang login -> Lempar langsung ke POS (Mesin Kasir)
    if ($user->role === 'cashier') {
        return redirect()->route('pos.index');
    }

    // 2. Jika ADMIN yang login -> Panggil Controller Dashboard (tampil grafik/statistik)
    return app(DashboardController::class)->index();

})->middleware(['auth', 'verified'])->name('dashboard');


// --- GROUP ROUTE YANG BUTUH LOGIN (AUTH) ---
Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | GROUP KHUSUS ADMIN (Middleware IsAdmin)
    |--------------------------------------------------------------------------
    */
    Route::middleware(IsAdmin::class)->group(function () {
        
        // 1. Route Produk (Inventory)
        Route::resource('products', ProductController::class);

        // 2. Route Siswa (Manajemen Siswa & NFC)
        // 🔥 PENTING: Route custom (Import/Topup) harus DI ATAS resource!
        Route::post('students/import', [StudentController::class, 'import'])->name('students.import'); // <-- INI YANG TADI HILANG
        Route::post('students/{student}/topup', [StudentController::class, 'topUp'])->name('students.topup');
        Route::resource('students', StudentController::class);

        // 3. Route Laporan Transaksi
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export'); 
        Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');

        // 4. Route Integrasi Database (Setting & Sync)
        Route::get('/integration', [IntegrationController::class, 'index'])->name('integrations.index');
        Route::post('/integration/update', [IntegrationController::class, 'update'])->name('integrations.update');
        Route::post('/integration/sync', [IntegrationController::class, 'sync'])->name('integrations.sync');
        
    });


    /*
    |--------------------------------------------------------------------------
    | ROUTE UMUM (Admin & Kasir)
    |--------------------------------------------------------------------------
    */

    // 1. Routes System Kantin (POS - Mesin Kasir)
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/pay', [PosController::class, 'store'])->name('pos.pay');

    // 2. Routes Profile Bawaan Laravel Breeze
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';