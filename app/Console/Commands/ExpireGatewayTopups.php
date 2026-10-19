<?php

namespace App\Console\Commands;

use App\Models\Topup;
use App\Services\ActivityLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menutup tagihan gateway yang kedaluwarsa (default 24 jam).
 *
 * PENTING — kenapa command ini TIDAK menembak API gateway:
 *
 * Dokumentasi Espay secara eksplisit melarang retry checkstatus berulang untuk
 * order yang belum pernah dibuka di iframe ("0003 selamanya, itu jawaban yang
 * benar"). Polling semua baris pending ke API gateway akan menjadi tepat
 * "retry in a loop" yang dilarang itu, dan bisa memicu rate-limit merchant.
 *
 * Yang dilakukan command ini murni lokal dan aman:
 *   status 'pending' → 'expired'
 *
 * Kenapa aman: SEMUA baris yang disentuh berstatus 'pending', artinya belum
 * pernah ada saldo yang dikredit. Tidak ada uang yang hilang, tidak ada bukti
 * yang dihapus. Baris 'success' tidak pernah ikut disentuh, apa pun umurnya.
 *
 * Efek samping yang diinginkan: ortu bisa membuat tagihan baru (order_id baru)
 * tanpa tertahan tagihan lama, dan layar admin berhenti menampilkan baris
 * "menunggu" yang sebenarnya sudah mati.
 */
class ExpireGatewayTopups extends Command
{
    protected $signature = 'kantin:expire-gateway-topups
                            {--minutes= : Timpa masa berlaku (menit)}
                            {--dry-run : Tampilkan jumlah tanpa mengubah data}';

    protected $description = 'Tutup tagihan topup gateway yang kedaluwarsa sebelum dibayar';

    public function handle(): int
    {
        $minutes = (int) ($this->option('minutes') ?: config('kantin.parent_portal.topup_expiry_minutes', 1440));
        $minutes = max(5, $minutes);

        $cutoff = now()->subMinutes($minutes);

        $query = Topup::query()
            ->where('status', Topup::STATUS_PENDING)
            ->whereIn('payment_method', Topup::GATEWAY_METHODS)
            ->where('created_at', '<=', $cutoff);

        $count = (clone $query)->count();

        if ($this->option('dry-run')) {
            $this->info("[dry-run] {$count} tagihan gateway lebih tua dari {$minutes} menit akan ditutup.");
            return self::SUCCESS;
        }

        if ($count === 0) {
            $this->info('Tidak ada tagihan gateway yang kedaluwarsa.');
            return self::SUCCESS;
        }

        $closed = 0;

        // Chunk agar tidak mengunci tabel dalam satu transaksi besar.
        $query->orderBy('id')->chunkById(200, function ($rows) use (&$closed, $minutes) {
            foreach ($rows as $topup) {
                $updated = DB::transaction(function () use ($topup, $minutes): bool {
                    // Guard ulang di dalam transaksi: callback gateway bisa
                    // masuk di antara SELECT dan UPDATE. Bila sudah berubah
                    // (mis. jadi success), JANGAN disentuh.
                    $locked = Topup::whereKey($topup->id)->lockForUpdate()->first();

                    if (! $locked
                        || $locked->status !== Topup::STATUS_PENDING
                        || ! in_array($locked->payment_method, Topup::GATEWAY_METHODS, true)) {
                        return false;
                    }

                    $locked->status = Topup::STATUS_EXPIRED;
                    $locked->reviewed_at = now();
                    $locked->review_note = 'Tagihan kedaluwarsa: tidak dibayar dalam '
                        . intdiv($minutes, 60) . ' jam. Saldo tidak berubah.';
                    $locked->save();

                    return true;
                });

                if ($updated) {
                    $closed++;

                    // Jejak audit: siapa pun yang menutup tagihan harus terlihat.
                    // Actor null = sistem (scheduler), bukan manusia.
                    ActivityLogger::record('topup_expired', $topup, [
                        'description' => 'Tagihan gateway kedaluwarsa: ' . $topup->order_id
                            . ' (' . $topup->payment_method . ')',
                        'amount' => (float) $topup->amount,
                        'payment_method' => $topup->payment_method,
                        'reference' => $topup->order_id,
                    ]);
                }
            }
        });

        $this->info("Ditutup {$closed} tagihan gateway (batas {$minutes} menit).");

        return self::SUCCESS;
    }
}
