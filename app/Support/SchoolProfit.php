<?php

namespace App\Support;

use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * SATU-SATUNYA DEFINISI "BARANG MILIK SEKOLAH".
 *
 * Sebelum ini laba barang sekolah dihitung ulang di dua tempat berbeda
 * (ReportController::profit() dan ReportController::printSchoolProfit())
 * dengan query yang ditulis terpisah. Dua salinan berarti satu bisa diubah
 * tanpa yang lain, dan angka di layar bisa berbeda dari angka di kertas.
 *
 * Sekarang keduanya memanggil kelas ini.
 *
 * ATURAN
 * ------
 * 1. Barang milik sekolah = semua yang BUKAN titipan supplier, yaitu
 *    `type != 'consignment'` ATAU `supplier_id` kosong. Ini menangani produk
 *    lama yang tipenya belum lengkap.
 * 2. Hanya transaksi `success`.
 * 3. Tanggal memakai `transactions.created_at` (tanggal nota).
 * 4. Rumus uang tetap dari ReportMath — tidak ada perhitungan baru di sini.
 */
class SchoolProfit
{
    /**
     * Query dasar barang milik sekolah.
     */
    public static function query(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return TransactionItem::query()
            ->with(['product', 'transaction'])
            ->whereHas('product', function (Builder $q) {
                $q->where(function (Builder $inner) {
                    $inner->where('type', '!=', 'consignment')
                        ->orWhereNull('supplier_id');
                });
            })
            ->whereHas('transaction', function (Builder $q) use ($start, $end) {
                $q->where('status', 'success');

                if ($start && $end) {
                    $q->whereBetween('created_at', [$start, $end]);
                }
            });
    }

    /**
     * Rekap laba barang milik sekolah per produk.
     *
     * @return array{total_qty: int, total_modal: float, total_omset: float, total_laba: float, products: array<int, array<string, mixed>>}
     */
    public static function summarize(?Carbon $start = null, ?Carbon $end = null): array
    {
        $schoolData = [
            'total_qty' => 0,
            'total_modal' => 0.0,
            'total_omset' => 0.0,
            'total_laba' => 0.0,
            'products' => [],
        ];

        foreach (static::query($start, $end)->get() as $item) {
            $product = $item->product;
            $productId = $product ? $product->id : 'deleted_' . $item->product_id;

            $omset = ReportMath::lineTotal($item);
            $modal = ReportMath::lineCapital($item);
            $laba = ReportMath::lineProfit($item);

            if (! isset($schoolData['products'][$productId])) {
                $schoolData['products'][$productId] = [
                    'name' => $product ? $product->name : 'Produk Telah Dihapus',
                    'qty' => 0,
                    'modal_per_item' => ReportMath::unitCapital($item),
                    'jual_per_item' => ReportMath::unitPrice($item),
                    'laba_per_item' => ReportMath::money(
                        ReportMath::unitPrice($item) - ReportMath::unitCapital($item)
                    ),
                    'modal' => 0.0,
                    'omset' => 0.0,
                    'laba' => 0.0,
                ];
            }

            $schoolData['products'][$productId]['qty'] += (int) $item->qty;
            $schoolData['products'][$productId]['modal'] += $modal;
            $schoolData['products'][$productId]['omset'] += $omset;
            $schoolData['products'][$productId]['laba'] += $laba;

            $schoolData['total_qty'] += (int) $item->qty;
            $schoolData['total_modal'] += $modal;
            $schoolData['total_omset'] += $omset;
            $schoolData['total_laba'] += $laba;
        }

        return $schoolData;
    }
}
