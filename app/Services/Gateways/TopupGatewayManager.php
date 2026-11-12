<?php

namespace App\Services\Gateways;

use App\Contracts\TopupGateway;
use App\Services\DokuTopupService;
use InvalidArgumentException;

/**
 * PEMILIH IMPLEMENTASI GATEWAY TOPUP.
 *
 * Satu tempat yang memutuskan implementasi mana yang dipakai, dibaca dari
 * `kantin.doku.mode`. Pemanggil (controller, command, job) menyelesaikan
 * lewat kontrak TopupGateway dan TIDAK perlu tahu sedang memakai DOKU
 * Checkout atau DOKU SNAP.
 *
 * MODE
 * ----
 *   checkout (default) — DOKU Checkout non-SNAP via halaman bayar DOKU.
 *                        Ini perilaku yang berjalan sekarang.
 *   snap               — DOKU SNAP Direct API. BELUM ADA implementasinya;
 *                        sengaja MELEMPAR EXCEPTION, bukan diam-diam jatuh
 *                        ke checkout. Kalau seseorang menyalakan mode ini
 *                        sebelum gateway SNAP siap, lebih baik gagal terang-
 *                        terangan di log daripada ortu melihat halaman bayar
 *                        yang tidak pernah bisa dikredit.
 *
 * MENGAPA TIDAK ADA FALLBACK
 * --------------------------
 * Mode yang salah ketik atau implementasi yang belum ada TIDAK boleh
 * menghasilkan "kebetulan jalan pakai checkout". Uang dan tagihan yang
 * menggantung lebih mahal daripada satu exception yang jelas di log.
 */
final class TopupGatewayManager
{
    /** Mode DOKU Checkout non-SNAP (halaman bayar DOKU). */
    public const MODE_CHECKOUT = 'checkout';

    /** Mode DOKU SNAP Direct API (belum diimplementasikan). */
    public const MODE_SNAP = 'snap';

    public function mode(): string
    {
        $mode = strtolower(trim((string) config('kantin.doku.mode', self::MODE_CHECKOUT)));

        return $mode === '' ? self::MODE_CHECKOUT : $mode;
    }

    /**
     * Selesaikan implementasi gateway untuk mode yang aktif.
     *
     * @throws InvalidArgumentException bila mode tidak dikenal atau
     *         implementasinya belum tersedia.
     */
    public function resolve(): TopupGateway
    {
        return match ($this->mode()) {
            self::MODE_CHECKOUT => app(DokuTopupService::class),

            self::MODE_SNAP => throw new InvalidArgumentException(
                'Mode DOKU SNAP dipilih (KANTIN_DOKU_MODE=snap) tetapi gateway SNAP belum '
                . 'diimplementasikan. Kembalikan ke "checkout" atau selesaikan '
                . 'DokuSnapGateway lebih dulu.'
            ),

            default => throw new InvalidArgumentException(
                'Mode gateway topup tidak dikenal: "' . $this->mode() . '". '
                . 'Nilai yang sah: ' . self::MODE_CHECKOUT . ', ' . self::MODE_SNAP . '.'
            ),
        };
    }

    /**
     * Seperti resolve(), tetapi mengembalikan null alih-alih melempar.
     *
     * Dipakai di jalur tampilan (portal ortu) yang tidak boleh 500 hanya
     * karena salah konfigurasi: metode yang tidak bisa diselesaikan cukup
     * tidak ditawarkan.
     */
    public function tryResolve(): ?TopupGateway
    {
        try {
            return $this->resolve();
        } catch (\Throwable $e) {
            \Log::error('Gateway topup tidak dapat diselesaikan: ' . $e->getMessage());

            return null;
        }
    }
}
