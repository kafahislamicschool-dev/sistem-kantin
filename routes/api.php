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
| API ESPAY (TOP-UP SALDO) — migrasi dari Midtrans 2026-10-19
|--------------------------------------------------------------------------
*/

// 1. Endpoint yang ditembak sama HP Android buat minta pembayaran (Embed Kit).
//    SEC (HIGH-1): wajib login via Sanctum token (perangkat orang tua)
//    + throttle 10x/menit supaya gak bisa di-spam.
Route::post('/topup/request', [TopupApiController::class, 'requestTopup'])
    ->middleware(['auth:sanctum', 'throttle:10,1']);

// 2a. Endpoint INQUIRY yang ditembak diam-diam oleh server Espay saat pelanggan
//     membuka halaman pembayaran. SEC (MEDIUM-1): TANPA auth (dipanggil server
//     Espay), throttle 60x/menit; validasi signature ketat fail-closed.
Route::post('/topup/espay/inquiry', [TopupApiController::class, 'inquiry'])
    ->middleware('throttle:60,1');

// 2b. Endpoint PAYMENT REPORT (Payment Notification) yang ditembak diam-diam
//     oleh server Espay setelah pelanggan bayar. TANPA auth; validasi
//     signature+amount+idempotent ketat di EspayTopupService (fail-closed).
Route::post('/topup/espay/notification', [TopupApiController::class, 'notification'])
    ->middleware('throttle:60,1');

// 3. SEC (MEDIUM-2): cek status topup dilindungi Sanctum + throttle supaya
//    nominal & status transaksi tidak bisa diintip siapa pun (enum order_id).
Route::get('/topup/status/{order_id}', [TopupApiController::class, 'checkStatus'])
    ->middleware(['auth:sanctum', 'throttle:20,1']);

/*
|--------------------------------------------------------------------------
| API IPAYMU (TOP-UP SALDO) — gateway ketiga, ditambah 2026-10-19
|--------------------------------------------------------------------------
*/

// CALLBACK / WEBHOOK iPaymu. TANPA auth (dipanggil server iPaymu).
// Validasi signature callback + nominal + RE-VERIFIKASI /transaction
// dilakukan di IpaymuTopupService (fail-closed, idempotent).
Route::post('/topup/ipaymu/notification', [TopupApiController::class, 'ipaymuNotification'])
    ->middleware('throttle:60,1');
