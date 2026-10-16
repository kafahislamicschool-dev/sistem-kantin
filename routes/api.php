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
| API MIDTRANS (TOP-UP SALDO)
|--------------------------------------------------------------------------
*/

// 1. Endpoint yang ditembak sama HP Android buat minta Token Pembayaran
//    SEC (HIGH-1): wajib login via Sanctum token (perangkat orang tua)
//    + throttle 10x/menit supaya gak bisa di-spam.
Route::post('/topup/request', [TopupApiController::class, 'requestTopup'])
    ->middleware(['auth:sanctum', 'throttle:10,1']);

// 2. Endpoint Webhook / Notification URL yang ditembak diam-diam oleh Server Midtrans
//    SEC (MEDIUM-1): webhook TIDAK boleh pakai auth (dipanggil server Midtrans),
//    tapi dibatasi 60x/menit per IP; validasinya ketat di controller (fail-closed).
Route::post('/topup/callback', [TopupApiController::class, 'callback'])
    ->middleware('throttle:60,1');

// 3. SEC (MEDIUM-2): cek status topup dilindungi Sanctum + throttle supaya
//    nominal & status transaksi tidak bisa diintip siapa pun (enum order_id).
Route::get('/topup/status/{order_id}', [TopupApiController::class, 'checkStatus'])
    ->middleware(['auth:sanctum', 'throttle:20,1']);
