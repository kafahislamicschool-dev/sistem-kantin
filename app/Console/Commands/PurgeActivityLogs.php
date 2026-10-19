<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;

/**
 * Membuang log aktivitas yang lebih tua dari N hari (default 365).
 *
 * Ini SATU-SATUNYA jalur yang boleh menghapus activity_logs. Tidak ada UI
 * hapus untuk admin — kalau log bisa dihapus manual, log bukan bukti lagi.
 */
class PurgeActivityLogs extends Command
{
    protected $signature = 'kantin:purge-activity-logs {--days=365 : Simpan log selama N hari}';

    protected $description = 'Hapus activity_logs yang lebih tua dari batas retensi';

    public function handle(): int
    {
        $days = max(30, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $total = 0;

        // Hapus bertahap agar tidak mengunci tabel dalam satu transaksi besar.
        do {
            $deleted = ActivityLog::where('created_at', '<', $cutoff)->limit(1000)->delete();
            $total += $deleted;
        } while ($deleted > 0);

        $this->info("Terhapus {$total} baris log lebih tua dari {$cutoff->toDateString()}.");

        return self::SUCCESS;
    }
}
