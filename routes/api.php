<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TopupApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Di sinilah rute untuk aplikasi Mobile / Android / Sistem Luar berada.
| Semua rute di sini otomatis memiliki prefix "/api".
| Jadi URL-nya nanti: namadomain.com/api/topup/request
|
*/

// Endpoint buat ngetes apakah API nyala
Route::get('/ping', function () {
    return response()->json(['message' => 'API Kantin Pintar Ready Boss! 🚀']);
});

/*
|--------------------------------------------------------------------------
| API TOP-UP SALDO — DOKU Checkout (non-SNAP)
|--------------------------------------------------------------------------
| Espay & iPaymu dicabut permanen 2026-10-26; Flip dihapus permanen
| 2026-11-08. Gateway online satu-satunya: Doku.
| Metode lain: pending_manual (transfer + persetujuan admin).
*/

// 1. Endpoint yang ditembak sama HP Android buat minta pembayaran (URL checkout DOKU).
//    SEC (HIGH-1): wajib login via Sanctum token (perangkat orang tua)
//    + throttle 10x/menit supaya gak bisa di-spam.
Route::post('/topup/request', [TopupApiController::class, 'requestTopup'])
    ->middleware(['auth:sanctum', 'throttle:10,1']);

// 2. CALLBACK / HTTP NOTIFICATION Doku. TANPA auth (dipanggil server Doku).
//     URL ini yang didaftarkan sebagai Notification URL di Dashboard Doku:
//     /api/topup/doku/notification
//     Validasi Client-Id + signature header, lalu RE-VERIFIKASI ke
//     GET /orders/v1/status/{invoice_number} sebelum kredit saldo.
Route::post('/topup/doku/notification', [TopupApiController::class, 'dokuNotification'])
    ->middleware('throttle:60,1');

// 3. SEC (MEDIUM-2): cek status topup dilindungi Sanctum + throttle supaya
//    nominal & status transaksi tidak bisa diintip siapa pun (enum order_id).
Route::get('/topup/status/{order_id}', [TopupApiController::class, 'checkStatus'])
    ->middleware(['auth:sanctum', 'throttle:20,1']);
