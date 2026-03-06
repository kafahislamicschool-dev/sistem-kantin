<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IntegrationController;
use App\Http\Middleware\IsAdmin;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// 1. Halaman Utama
Route::get('/', function () {
    return view('welcome');
});

// 2. Logic Dashboard & Redirect Role
Route::get('/dashboard', function () {
    /** @var \App\Models\User $user */
    $user = Auth::user();

    // Jika KASIR login -> Langsung ke POS
    if ($user->role === 'cashier') {
        return redirect()->route('pos.index');
    }

    // Jika ADMIN login -> Tampilkan Dashboard Statistik
    return app(DashboardController::class)->index();

})->middleware(['auth', 'verified'])->name('dashboard');


// --- GROUP AUTH (Semua user harus login) ---
Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | KHUSUS ADMIN (Middleware IsAdmin)
    |--------------------------------------------------------------------------
    */
    Route::middleware(IsAdmin::class)->group(function () {
        
        // A. Manajemen Produk (Inventory)
        Route::resource('products', ProductController::class);

        // 🔥 MENU SUPPLIER (INI YANG BARU BRO)
        // Rute settle HARUS di atas resource biar gak error
        Route::post('suppliers/{supplier}/settle', [App\Http\Controllers\SupplierController::class, 'settle'])->name('suppliers.settle');
        Route::resource('suppliers', App\Http\Controllers\SupplierController::class);

        // 🔥 TAMBAHIN BARIS INI BUAT MENU MANAJEMEN USER:
        Route::resource('users', App\Http\Controllers\UserController::class);

        // B. Manajemen Siswa & NFC
        // Catatan: Route custom ditaruh di atas resource agar tidak bentrok dengan {student}
        Route::post('students/import', [StudentController::class, 'import'])->name('students.import');
        Route::post('students/{student}/topup', [StudentController::class, 'topUp'])->name('students.topup');
        Route::resource('students', StudentController::class);

        // Route Import & Download Template Siswa
        Route::get('/students-template/download', [App\Http\Controllers\StudentController::class, 'downloadTemplate'])->name('students.template');
        Route::post('/students/import', [App\Http\Controllers\StudentController::class, 'import'])->name('students.import');

        // Route Master Data Kelas
        Route::resource('classes', App\Http\Controllers\SchoolClassController::class)->except(['create', 'show', 'edit']);

        // C. Laporan Transaksi
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export'); 
        Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');

        // 🔥 Laporan Laba Rugi & Supplier
        Route::get('/reports/profit', [App\Http\Controllers\ReportController::class, 'profit'])->name('reports.profit');
        Route::get('/reports/supplier/{id}/print', [App\Http\Controllers\ReportController::class, 'printSupplier'])->name('reports.print_supplier');

        // 🔥 Print Laporan Keuntungan (Laba) buat Internal Sekolah
        Route::get('/reports/supplier/{id}/profit/print', [App\Http\Controllers\ReportController::class, 'printSupplierProfit'])->name('reports.print_supplier_profit');

        // 🔥 TAMBAHIN BARIS INI BUAT MENU RIWAYAT TOPUP:
        Route::get('/topups', [App\Http\Controllers\TopupController::class, 'index'])->name('topups.index');

        // D. Integrasi & Sinkronisasi DB Luar
        Route::prefix('integration')->name('integrations.')->group(function () {
            Route::get('/', [IntegrationController::class, 'index'])->name('index');
            Route::post('/update', [IntegrationController::class, 'update'])->name('update');
            Route::post('/sync', [IntegrationController::class, 'sync'])->name('sync');
        });
    });


    /*
    |--------------------------------------------------------------------------
    | UMUM (Admin & Kasir Bisa Akses)
    |--------------------------------------------------------------------------
    */

    // E. System Kantin (POS)
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::post('/pay', [PosController::class, 'store'])->name('pay');
        Route::get('/print/{transaction}', [PosController::class, 'printReceipt'])->name('print');
    });

    // F. Profile Settings (Breeze)
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
    });
});

require __DIR__.'/auth.php';