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

    // PORTAL ORANG TUA (Fase 2/3): ortu diarahkan ke dashboard mobile khusus.
    if ($user->role === 'parent') {
        return redirect()->route('parent.dashboard');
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
        // SATU TEMPLATE: nama route lama (students.template) dipertahankan
        // agar tautan lama & bookmark tidak putus, tetapi sekarang menunjuk
        // ke template resmi milik StudentImportController — kolomnya selalu
        // sama dengan yang dibaca importer.
        Route::get('students-template/download', [StudentController::class, 'downloadTemplate'])
            ->name('students.template');

        // FASE 1 PORTAL ORTU: Bulk import siswa (CSV & XLSX) dengan preview.
        // Didaftarkan SEBELUM Route::resource supaya 'students/import/*'
        // tidak tertangkap oleh wildcard students/{student}.
        Route::get('students/import', [\App\Http\Controllers\StudentImportController::class, 'index'])->name('students.import.page');
        Route::post('students/import/preview', [\App\Http\Controllers\StudentImportController::class, 'preview'])->name('students.import.preview');
        Route::post('students/import/commit', [\App\Http\Controllers\StudentImportController::class, 'commit'])->name('students.import.commit');
        Route::post('students/import/cancel', [\App\Http\Controllers\StudentImportController::class, 'cancel'])->name('students.import.cancel');
        Route::get('students/import/template', [\App\Http\Controllers\StudentImportController::class, 'template'])->name('students.import.template');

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
            Route::get('suppliers/print', [ReportController::class, 'printSuppliers'])->name('print_suppliers');
            Route::get('supplier/{id}/print', [ReportController::class, 'printSupplier'])->name('print_supplier');
            Route::get('supplier/{id}/profit/print', [ReportController::class, 'printSupplierProfit'])->name('print_supplier_profit');
        });

        // G. Laporan Dana Masuk (Top-Up) & Export
        Route::get('topups', [TopupController::class, 'index'])->name('topups.index');
        Route::get('topups/export', [TopupController::class, 'exportCsv'])->name('topups.export');

        // G.2 TOPUP MANUAL — keputusan admin (CSRF wajib, POST saja).
        Route::post('topups/{topup}/approve', [TopupController::class, 'approve'])->name('topups.approve');
        Route::post('topups/{topup}/reject', [TopupController::class, 'reject'])->name('topups.reject');

        // G.3 TRACKING LOG — admin only (jejak aktivitas & aliran dana).
        Route::get('activity-logs', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('activity-logs/export', [\App\Http\Controllers\ActivityLogController::class, 'export'])->name('activity-logs.export');
        Route::get('activity-logs/{activityLog}', [\App\Http\Controllers\ActivityLogController::class, 'show'])->name('activity-logs.show');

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
    // SEC (Tahap 1, 2026-10-19): SELURUH /pos/* dikunci ke admin+kasir.
    // Sebelumnya grup ini hanya `auth`, jadi akun portal orang tua bisa
    // menembak POST /pos/pay dan memotong saldo siswa dengan menebak kartu.
    Route::prefix('pos')->name('pos.')->middleware('pos_access')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');

        // Throttle per-IP 30/menit (anti-spam) + rate limiter per-kartu di
        // PosController::store (anti brute-force 4 digit).
        Route::post('/pay', [PosController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('pay');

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