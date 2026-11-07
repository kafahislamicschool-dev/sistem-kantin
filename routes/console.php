<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Retensi audit klaim akun ortu 180 hari (temuan Tahap 5).
// Tanpa jadwal, purgeOlderThan() tidak pernah dipanggil dan tabel tumbuh terus.
Schedule::command('kantin:purge-claim-logs --days=180')
    ->dailyAt('02:30')
    ->withoutOverlapping()
    ->onOneServer();

// Retensi Tracking Log: 1 tahun. Jejak uang disimpan lama, tapi tidak selamanya.
// Tanpa jadwal, activity_logs tumbuh tanpa batas dan query filter makin lambat.
Schedule::command('kantin:purge-activity-logs --days=365')
    ->dailyAt('02:45')
    ->withoutOverlapping()
    ->onOneServer();

// Tagihan gateway yang tidak dibayar dalam masa berlaku ditutup agar ortu
// bisa membuat tagihan baru. Tiap 15 menit; ringan karena hanya menyentuh
// baris 'pending' milik gateway (tidak ada saldo yang pernah masuk).
Schedule::command('kantin:expire-gateway-topups')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->onOneServer();

// DOKU Checkout TIDAK mengirim notification (dibuktikan 2026-11-07 dengan
// pembayaran sungguhan: Check Status SUCCESS, tapi nol POST ke endpoint kita).
// Tanpa sapuan ini, ortu yang membayar lalu menutup aplikasi tidak akan
// mendapat saldo sampai dia membuka riwayat top-up. Tiap 5 menit, hanya
// menyentuh baris 'pending' yang lebih tua dari 5 menit.
Schedule::command('kantin:reconcile-doku-topups')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer();
