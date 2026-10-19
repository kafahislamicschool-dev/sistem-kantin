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
