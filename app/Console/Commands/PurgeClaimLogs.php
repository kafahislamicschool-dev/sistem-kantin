<?php

namespace App\Console\Commands;

use App\Models\ParentClaimLog;
use Illuminate\Console\Command;

class PurgeClaimLogs extends Command
{
    protected $signature = 'kantin:purge-claim-logs {--days=180}';

    protected $description = 'Hapus log percobaan klaim akun ortu yang lebih tua dari N hari (retensi default 180 hari).';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $deleted = ParentClaimLog::purgeOlderThan($days);

        $this->info("{$deleted} log klaim lebih tua dari {$days} hari dihapus.");

        return self::SUCCESS;
    }
}
