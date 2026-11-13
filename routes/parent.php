<?php

use App\Http\Controllers\Parent\ParentClaimController;
use App\Http\Controllers\Parent\ParentDashboardController;
use App\Http\Middleware\IsParent;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PORTAL ORANG TUA — FASE 4 (Akses Ringkas Tanpa Registrasi)
|--------------------------------------------------------------------------
|
| Satu pintu masuk: /parent/login.
| Ortu memasukkan 3 data pembanding (NIS + tanggal lahir + 4 digit terakhir
| No. HP). Bila cocok, sesi authenticated dibuat otomatis dan ortu langsung
| masuk Dashboard. Tidak ada registrasi, password, atau verifikasi email.
|
| Pengelompokan:
|  1. GUEST — satu halaman masuk (+ alias /parent/claim untuk tautan lama).
|  2. AUTH (role parent) — dashboard mobile, saldo, struk, topup, profil.
|
*/

// ========================================================================
// 1. SATU PINTU MASUK (guest) — anti-bruteforce ketat + reCAPTCHA
// ========================================================================
Route::prefix('parent')->name('parent.')->group(function () {

    // Halaman masuk utama.
    Route::get('login', [ParentClaimController::class, 'show'])->name('login');
    Route::post('login', [ParentClaimController::class, 'store'])
        // Lapisan tambahan di atas rate limiter per-IP/per-NIS di FormRequest.
        ->middleware('throttle:20,1')
        ->name('login.store');

    // Alias lama: /parent/claim tetap berfungsi (tautan/QR yang sudah tersebar).
    Route::get('claim', [ParentClaimController::class, 'show'])->name('claim');
    Route::post('claim', [ParentClaimController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('claim.store');

    // ====================================================================
    // 2. AREA TERPROTEKSI (wajib login sebagai orang tua)
    // ====================================================================
    // IsParent() sudah fail-closed: menolak user null (redirect ke login ortu)
    // dan menolak role selain 'parent'. Jadi tidak perlu middleware 'auth'
    // terpisah (yang akan mengarahkan guest ke /login utama, bukan portal ortu).
    Route::middleware([IsParent::class])->group(function () {

        Route::get('dashboard', [ParentDashboardController::class, 'index'])->name('dashboard');
        Route::post('logout', [ParentClaimController::class, 'logout'])->name('logout');

        // Saldo (read-only)
        Route::get('anak/{student}/saldo', [ParentDashboardController::class, 'balance'])->name('balance');

        // Struk / riwayat jajan (read-only)
        Route::get('anak/{student}/transaksi', [ParentDashboardController::class, 'transactions'])->name('transactions');
        Route::get('anak/{student}/transaksi/{transaction}', [ParentDashboardController::class, 'transactionDetail'])->name('transaction.detail');

        // Tagihan sekolah (katering & antar jemput) DICABUT dari portal ortu.
        // Penagihan kini wewenang aplikasi TU, jadi Kantin tidak lagi membaca
        // tabel koperasi mana pun. Model App\Models\Billing\* ikut dihapus.

        // Ajukan topup
        Route::get('anak/{student}/topup', [ParentDashboardController::class, 'showTopup'])->name('topup');
        Route::post('anak/{student}/topup', [ParentDashboardController::class, 'submitTopup'])->name('topup.submit');
        Route::get('topup/riwayat', [ParentDashboardController::class, 'topupHistory'])->name('topup.history');

        // TOPUP MANUAL: halaman konfirmasi (rincian + rekening + tombol WhatsApp).
        // Didaftarkan SETELAH 'topup/riwayat' agar tidak tertangkap wildcard.
        Route::get('topup/{topup}/konfirmasi', [ParentDashboardController::class, 'topupConfirm'])->name('topup.confirm');

        // LANJUTKAN PEMBAYARAN: antar ortu kembali ke QRIS/VA yang SAMA.
        // Tidak membuat transaksi baru — hanya membuka ulang URL yang tersimpan.
        Route::get('topup/{topup}/bayar', [ParentDashboardController::class, 'resumePayment'])->name('topup.resume');

        // HALAMAN BAYAR VA (gateway direct/SNAP): nomor VA ditampilkan di
        // portal kita sendiri. Halaman "How to Pay" DOKU tidak punya tautan
        // kembali, jadi ortu tidak boleh dilempar ke sana sebagai halaman utama.
        Route::get('topup/{topup}/va', [ParentDashboardController::class, 'showPayment'])->name('topup.pay');

        // POLLING STATUS: dipanggil halaman bayar tiap beberapa detik supaya
        // saldo masuk tanpa ortu harus refresh. Menembak Check Status DOKU.
        Route::get('topup/{topup}/status', [ParentDashboardController::class, 'paymentStatus'])
            ->middleware('throttle:30,1')
            ->name('topup.status');

        // Multi-anak: tambahkan anak lain (3 data pembanding yang sama)
        Route::get('claim-child', [ParentDashboardController::class, 'showClaimChild'])->name('claim-child');
        Route::post('claim-child', [ParentDashboardController::class, 'claimChild'])
            ->middleware('throttle:20,1')
            ->name('claim-child.store');

        // Profil: hanya ganti nama tampilan.
        // Akun portal tidak memakai email & password.
        Route::get('profile', [ParentDashboardController::class, 'showProfile'])->name('profile');
        Route::put('profile', [ParentDashboardController::class, 'updateProfile'])->name('profile.update');
    });
});
