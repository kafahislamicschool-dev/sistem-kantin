<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// --- IMPORT SEMUA CONTROLLER BIAR RAPI ---
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TopupController;
use App\Http\Controllers\SettingController; // 🔥 UDAH GW IMPORT DI SINI

// --- IMPORT MIDDLEWARE ---
use App\Http\Middleware\IsAdmin;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Rute khusus Installer
Route::get('/install', [App\Http\Controllers\InstallController::class, 'index'])->name('installer.index');
Route::post('/install/setup', [App\Http\Controllers\InstallController::class, 'setup'])->name('installer.setup');

// 1. Halaman Utama (Landing Page)
Route::get('/', function () {
    return view('welcome');
});

// 2. Logic Dashboard & Redirect Role Penjaga Portal
Route::get('/dashboard', function () {
    $user = Auth::user();

    // Jika KASIR login -> Langsung lempar ke POS
    if ($user->role === 'cashier') {
        return redirect()->route('pos.index');
    }

    // Jika ADMIN login -> Tampilkan Dashboard Statistik Utama
    return app(DashboardController::class)->index();

})->middleware(['auth', 'verified'])->name('dashboard');


// ========================================================================
// GROUP AUTH (Semua rute di bawah ini wajib Login)
// ========================================================================
Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | AREA KHUSUS ADMIN (Dilindungi Middleware IsAdmin)
    |--------------------------------------------------------------------------
    */
    Route::middleware(IsAdmin::class)->group(function () {

        // I. Pengaturan Identitas Toko (Logo & Nama)
        // 🔥 Penulisan lebih rapi karena udah di-import di atas
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        
        // A. Manajemen Produk (Inventory)
        Route::resource('products', ProductController::class);

        // B. Manajemen Supplier & Setoran
        Route::post('suppliers/{supplier}/settle', [SupplierController::class, 'settle'])->name('suppliers.settle');
        Route::resource('suppliers', SupplierController::class);

        // C. Manajemen User / Akun (Buat nambah Admin & Kasir Baru)
        Route::resource('users', UserController::class);

        // D. Manajemen Siswa & Master Kelas
        Route::get('students-template/download', [StudentController::class, 'downloadTemplate'])->name('students.template');
        Route::post('students/import', [StudentController::class, 'import'])->name('students.import');
        Route::post('students/{student}/topup', [StudentController::class, 'topUp'])->name('students.topup');
        Route::resource('students', StudentController::class);
        
        Route::resource('classes', SchoolClassController::class)->except(['create', 'show', 'edit']);

        // E. Laporan Transaksi Jajan (Nota)
        Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('transactions/export', [TransactionController::class, 'export'])->name('transactions.export'); 
        Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');

        // F. Laporan Laba Rugi, Barang Sekolah & Tagihan Supplier
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('profit', [ReportController::class, 'profit'])->name('profit');
            Route::get('school/profit/print', [ReportController::class, 'printSchoolProfit'])->name('print_school_profit');
            Route::get('supplier/{id}/print', [ReportController::class, 'printSupplier'])->name('print_supplier');
            Route::get('supplier/{id}/profit/print', [ReportController::class, 'printSupplierProfit'])->name('print_supplier_profit');
        });

        // G. Laporan Dana Masuk (Top-Up) & Export
        Route::get('topups', [TopupController::class, 'index'])->name('topups.index');
        Route::get('topups/export', [TopupController::class, 'exportCsv'])->name('topups.export');

        // H. Integrasi & Sinkronisasi DB Luar (PPDB)
        Route::prefix('integrations')->name('integrations.')->group(function () {
            Route::get('/', [IntegrationController::class, 'index'])->name('index');
            Route::post('/update', [IntegrationController::class, 'update'])->name('update');
            
            // 🔥 KEMBALIKAN JADI POST DEMI KEAMANAN!
            Route::post('/sync', [IntegrationController::class, 'sync'])->name('sync'); 
        });
    });


    /*
    |--------------------------------------------------------------------------
    | AREA UMUM (Admin & Kasir Boleh Masuk)
    |--------------------------------------------------------------------------
    */

    // I. System Kantin (Mesin Kasir POS)
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::post('/pay', [PosController::class, 'store'])->name('pay');
        Route::get('/print/{transaction}', [PosController::class, 'printReceipt'])->name('print');
    });

    // J. Profile Settings (Bawaan Laravel Breeze)
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
    });
});

require __DIR__.'/auth.php';