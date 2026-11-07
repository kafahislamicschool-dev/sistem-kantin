<?php

namespace App\Console\Commands;

use App\Models\Topup;
use App\Services\DokuTopupService;
use Illuminate\Console\Command;

/**
 * Menyelamatkan pembayaran DOKU yang notification-nya tidak pernah datang.
 *
 * MASALAH NYATA (dibuktikan 2026-11-07 di sandbox, dengan pembayaran sungguhan):
 *
 *   - Checkout DOKU menerima pembayaran dan menampilkan "Payment Successful".
 *   - Check Status DOKU melaporkan SUCCESS untuk invoice kita.
 *   - TETAPI DOKU tidak pernah POST ke endpoint notifikasi kita, dan
 *     `additional_info.override_notification_url` diabaikan.
 *   - Dashboard DOKU (kelima tab Pengaturan → Tampilan Checkout) memang tidak
 *     punya kolom Notification URL untuk pembayaran Checkout.
 *
 * Artinya: satu-satunya sumber kebenaran untuk uang DOKU adalah Check Status.
 *
 * Command ini adalah penyapu terakhir. Tanpa dia, pembayaran hanya masuk saat
 * ortu kebetulan membuka riwayat top-up; kalau ortu menutup aplikasi setelah
 * bayar dan tidak kembali, saldo menggantung sampai ada yang membukanya.
 *
 * KENAPA AMAN:
 *   - Hanya menyentuh baris berstatus 'pending'. Baris 'success' tidak pernah
 *     ditanyakan lagi, 'failed'/'expired' tidak disentuh.
 *   - Kredit tetap lewat DokuTopupService::creditTopup() — satu-satunya pintu
 *     yang mengunci baris (lockForUpdate) dan menulis WalletLog.
 *   - Invoice & nominal hasil Check Status wajib cocok dengan DB sebelum kredit.
 *   - Tagihan yang belum dibayar menghasilkan 404 dari DOKU = bukan error,
 *     hanya dilewati.
 */
class ReconcileDokuTopups extends Command
{
    protected $signature = 'kantin:reconcile-doku-topups
                            {--minutes=5 : Hanya tagihan yang lebih tua dari ini (menit)}
                            {--limit=50 : Jumlah maksimum tagihan yang diperiksa per jalan}
                            {--dry-run : Periksa tanpa mengubah data}';

    protected $description = 'Cek Status DOKU untuk tagihan pending yang notification-nya tidak pernah datang';

    public function handle(DokuTopupService $doku): int
    {
        if (! $doku->available()) {
            $this->info('DOKU tidak dikonfigurasi — tidak ada yang diperiksa.');
            return self::SUCCESS;
        }

        $minutes = max(1, (int) $this->option('minutes'));
        $limit = max(1, (int) $this->option('limit'));
        $cutoff = now()->subMinutes($minutes);

        // Tagihan yang BARU dibuat sengaja dilewati: ortu mungkin masih di
        // halaman bayar, dan Check Status yang terlalu cepat hanya membuang
        // request. Lima menit cukup untuk pembayaran VA/QRIS yang normal.
        $query = Topup::query()
            ->where('payment_method', DokuTopupService::METHOD)
            ->where('status', Topup::STATUS_PENDING)
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->limit($limit);

        $candidates = $query->get();

        if ($candidates->isEmpty()) {
            $this->info('Tidak ada tagihan DOKU yang perlu diperiksa.');
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info("[dry-run] {$candidates->count()} tagihan DOKU pending akan diperiksa.");
            return self::SUCCESS;
        }

        $credited = 0;
        $checked = 0;

        foreach ($candidates as $topup) {
            $checked++;

            try {
                // syncFromStatus() melakukan sendiri seluruh pemeriksaan:
                // status masih pending → Check Status → invoice & nominal cocok
                // → creditTopup(). Idempotent terhadap notification.
                if ($doku->syncFromStatus($topup)) {
                    $credited++;

                    $this->line('  lunas  ' . $topup->order_id
                        . '  Rp ' . number_format((float) $topup->amount, 0, ',', '.'));
                }
            } catch (\Throwable $e) {
                // Satu tagihan bermasalah tidak boleh menghentikan sapuan.
                $this->warn('  gagal  ' . $topup->order_id . ' — ' . $e->getMessage());
            }
        }

        $this->info("Diperiksa {$checked} tagihan DOKU, {$credited} dikreditkan.");

        return self::SUCCESS;
    }
}
