<?php

namespace App\Support;

use App\Models\Product;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * SATU-SATUNYA DEFINISI "BARANG TITIPAN SUPPLIER".
 *
 * Sebelum ini, definisi barang titipan ditulis ulang di empat tempat berbeda
 * (ReportController, SupplierController, DashboardController, halaman cetak),
 * dengan filter tanggal yang berbeda pula. Akibatnya satu supplier bisa
 * muncul dengan dua angka utang yang berbeda di dua halaman.
 *
 * Semua tempat sekarang memanggil kelas ini:
 *   - laporan laba rugi (tab Tagihan Supplier)
 *   - menu Mitra Supplier (angka wajib disetor)
 *   - proses pembayaran (SupplierSettlementService)
 *   - export laporan
 *
 * ATURAN YANG DIKUNCI DI SINI
 * ---------------------------
 * 1. Yang dihitung hanya barang `consignment` yang punya `supplier_id`.
 *    Barang `own_stock` 100% milik sekolah dan tidak pernah jadi utang.
 * 2. Hanya transaksi berstatus `success`. Baris dari transaksi gagal/batal
 *    bukan penjualan, jadi bukan utang.
 * 3. Tanggal yang dipakai adalah `transactions.created_at` (tanggal nota) —
 *    BUKAN `transaction_items.created_at`. Nota adalah kejadian bisnisnya;
 *    baris barang hanya ikut nota. Kalau nanti ada baris yang ditambahkan
 *    ke nota lama, angkanya tidak akan bergeser ke periode lain.
 * 4. Nominal hak supplier memakai ReportMath::supplierCut() (snapshot harga
 *    modal saat transaksi), bukan harga master produk yang bisa berubah.
 * 5. "Belum dibayar" = `is_settled = false`. Kolom ini adalah penanda cepat
 *    yang selalu ditulis bersama `settlement_id` oleh SupplierSettlementService,
 *    jadi keduanya tidak pernah berbeda.
 */
class SupplierPayable
{
    /**
     * Query dasar barang titipan yang menjadi kewajiban supplier.
     *
     * @param  int|null  $supplierId  Batasi ke satu supplier (null = semua)
     */
    public static function query(
        ?int $supplierId = null,
        ?Carbon $start = null,
        ?Carbon $end = null
    ): Builder {
        $query = TransactionItem::query()
            ->with(['product.supplier', 'transaction'])
            ->whereHas('product', function (Builder $q) use ($supplierId) {
                $q->where('type', 'consignment')
                    ->whereNotNull('supplier_id');

                if ($supplierId !== null) {
                    $q->where('supplier_id', $supplierId);
                }
            })
            ->whereHas('transaction', function (Builder $q) use ($start, $end) {
                $q->where('status', 'success');

                if ($start && $end) {
                    $q->whereBetween('created_at', [$start, $end]);
                }
            });

        return $query;
    }

    /**
     * Hanya baris yang belum dibayar. Dipakai penyelesaian pembayaran dan
     * angka "masih kurang".
     */
    public static function unpaidQuery(
        ?int $supplierId = null,
        ?Carbon $start = null,
        ?Carbon $end = null
    ): Builder {
        return static::query($supplierId, $start, $end)
            ->where('is_settled', false);
    }

    /**
     * Rekap hak supplier per supplier, lengkap dengan status bayar.
     *
     * Hasil per supplier:
     *   name, total_qty, total_omset, total_setoran, total_margin, paid, unpaid, products[]
     *
     * `total_setoran` = seluruh hak supplier pada periode (dibayar maupun belum).
     * `paid` / `unpaid` memecah angka itu supaya admin tahu sisa kewajibannya.
     * `total_margin` = bagian sekolah dari barang titipan (omset - hak supplier).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function summarize(?Carbon $start = null, ?Carbon $end = null): array
    {
        $items = static::query(null, $start, $end)->get();

        $suppliers = [];

        foreach ($items as $item) {
            $product = $item->product;
            $supplier = $product?->supplier;

            if (! $supplier) {
                continue;
            }

            $supplierId = $supplier->id;
            $omset = ReportMath::lineTotal($item);
            $cut = ReportMath::supplierCut($item);
            $margin = ReportMath::money($omset - $cut);
            $paid = (bool) $item->is_settled;

            if (! isset($suppliers[$supplierId])) {
                $suppliers[$supplierId] = [
                    'id' => $supplierId,
                    'name' => $supplier->name,
                    'total_qty' => 0,
                    'total_omset' => 0.0,
                    'total_setoran' => 0.0,
                    'total_margin' => 0.0,
                    'paid' => 0.0,
                    'unpaid' => 0.0,
                    'products' => [],
                ];
            }

            $productId = $product->id;

            if (! isset($suppliers[$supplierId]['products'][$productId])) {
                $suppliers[$supplierId]['products'][$productId] = [
                    'name' => $product->name,
                    'qty' => 0,
                    'omset' => 0.0,
                    'setoran' => 0.0,
                    'margin' => 0.0,
                    'paid' => 0.0,
                    'unpaid' => 0.0,
                ];
            }

            $suppliers[$supplierId]['total_qty'] += (int) $item->qty;
            $suppliers[$supplierId]['total_omset'] += $omset;
            $suppliers[$supplierId]['total_setoran'] += $cut;
            $suppliers[$supplierId]['total_margin'] += $margin;

            $suppliers[$supplierId]['products'][$productId]['qty'] += (int) $item->qty;
            $suppliers[$supplierId]['products'][$productId]['omset'] += $omset;
            $suppliers[$supplierId]['products'][$productId]['setoran'] += $cut;
            $suppliers[$supplierId]['products'][$productId]['margin'] += $margin;

            if ($paid) {
                $suppliers[$supplierId]['paid'] += $cut;
                $suppliers[$supplierId]['products'][$productId]['paid'] += $cut;
            } else {
                $suppliers[$supplierId]['unpaid'] += $cut;
                $suppliers[$supplierId]['products'][$productId]['unpaid'] += $cut;
            }
        }

        // Urut stabil: yang masih punya sisa kewajiban tampil lebih dulu,
        // lalu nominal terbesar. Tanpa ini urutan bergantung pada data masuk.
        uasort($suppliers, function (array $a, array $b) {
            if (($a['unpaid'] > 0) !== ($b['unpaid'] > 0)) {
                return $a['unpaid'] > 0 ? -1 : 1;
            }

            return $b['total_setoran'] <=> $a['total_setoran'];
        });

        return $suppliers;
    }

    /**
     * REKAP SEMUA SUPPLIER untuk satu periode.
     *
     * Dipakai laporan "Rekap Keuntungan Semua Supplier" yang dipegang sekolah.
     * Isinya sengaja berbeda dari summarize():
     *
     *   - summarize() hanya memuat barang yang TERJUAL pada periode itu.
     *   - recap() memuat SEMUA produk titipan, termasuk yang belum terjual,
     *     supaya sekolah bisa melihat barang yang masih ada di rak.
     *
     * Karena itu, seluruh angka uang TETAP diambil dari summarize() — tidak ada
     * rumus kedua di sini. Kelas ini hanya menambahkan dua hal yang tidak
     * dimiliki summarize(): sisa stok saat ini, dan harga jual master produk.
     *
     * CATATAN PENTING soal stok: `products.stock` adalah stok SAAT INI, bukan
     * stok pada akhir periode. Angka itu tidak bisa direkonstruksi dari riwayat
     * transaksi tanpa tabel kartu stok. Karena itu di laporan dicetak dengan
     * label "sisa stok saat ini" agar tidak dibaca sebagai stok historis.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recap(?Carbon $start = null, ?Carbon $end = null): array
    {
        $sales = static::summarize($start, $end);

        $products = Product::query()
            ->with('supplier')
            ->where('type', 'consignment')
            ->whereNotNull('supplier_id')
            ->orderBy('name')
            ->get();

        $rows = [];

        foreach ($products as $product) {
            $supplier = $product->supplier;

            if (! $supplier) {
                continue;
            }

            $supplierId = $supplier->id;
            $productId = $product->id;

            if (! isset($rows[$supplierId])) {
                $rows[$supplierId] = [
                    'id' => $supplierId,
                    'name' => $supplier->name,
                    'total_qty' => 0,
                    'stock' => 0,
                    'total_omset' => 0.0,
                    'total_setoran' => 0.0,
                    'total_margin' => 0.0,
                    'paid' => 0.0,
                    'unpaid' => 0.0,
                    'products' => [],
                ];
            }

            // Angka penjualan periode ini berasal dari summarize() — sumber tunggal.
            $sold = $sales[$supplierId]['products'][$productId] ?? null;

            $qty = (int) ($sold['qty'] ?? 0);
            $omset = (float) ($sold['omset'] ?? 0);
            $setoran = (float) ($sold['setoran'] ?? 0);
            $margin = (float) ($sold['margin'] ?? 0);

            $rows[$supplierId]['products'][$productId] = [
                'name' => $product->name,
                'qty' => $qty,
                'stock' => (int) $product->stock,
                'price_sell' => round((float) $product->price_sell, 2),
                'price_capital' => round((float) $product->price_capital, 2),
                'omset' => $omset,
                'setoran' => $setoran,
                'margin' => $margin,
                'paid' => (float) ($sold['paid'] ?? 0),
                'unpaid' => (float) ($sold['unpaid'] ?? 0),
            ];

            $rows[$supplierId]['total_qty'] += $qty;
            $rows[$supplierId]['stock'] += (int) $product->stock;
            $rows[$supplierId]['total_omset'] += $omset;
            $rows[$supplierId]['total_setoran'] += $setoran;
            $rows[$supplierId]['total_margin'] += $margin;
            $rows[$supplierId]['paid'] += (float) ($sold['paid'] ?? 0);
            $rows[$supplierId]['unpaid'] += (float) ($sold['unpaid'] ?? 0);
        }

        // Supplier dengan keuntungan sekolah terbesar tampil lebih dulu, karena
        // itulah yang dicari sekolah saat membaca laporan ini.
        uasort($rows, function (array $a, array $b) {
            return $b['total_margin'] <=> $a['total_margin'];
        });

        return $rows;
    }

    /**
     * Sub-total seluruh supplier untuk laporan rekap.
     *
     * Hanya menjumlahkan ember yang sudah dihitung recap()/summarize();
     * tidak ada rumus uang baru di sini.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, float|int>
     */
    public static function recapTotals(array $rows): array
    {
        $totals = [
            'total_qty' => 0,
            'stock' => 0,
            'total_omset' => 0.0,
            'total_setoran' => 0.0,
            'total_margin' => 0.0,
            'paid' => 0.0,
            'unpaid' => 0.0,
            'suppliers' => 0,
        ];

        foreach ($rows as $row) {
            $totals['suppliers']++;
            $totals['total_qty'] += $row['total_qty'];
            $totals['stock'] += $row['stock'];
            $totals['total_omset'] += $row['total_omset'];
            $totals['total_setoran'] += $row['total_setoran'];
            $totals['total_margin'] += $row['total_margin'];
            $totals['paid'] += $row['paid'];
            $totals['unpaid'] += $row['unpaid'];
        }

        foreach (['total_omset', 'total_setoran', 'total_margin', 'paid', 'unpaid'] as $key) {
            $totals[$key] = ReportMath::money((float) $totals[$key]);
        }

        return $totals;
    }

    /**
     * Baris barang yang masih harus dibayar untuk satu supplier pada periode.
     * Inilah yang dipakai saat tombol bayar ditekan, supaya yang dibayar
     * persis sama dengan yang tertulis di layar.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, TransactionItem>
     */
    public static function unpaidItems(int $supplierId, Carbon $start, Carbon $end)
    {
        return static::unpaidQuery($supplierId, $start, $end)
            ->orderBy('transaction_id')
            ->get();
    }

    /**
     * Total hak supplier yang belum dibayar, tanpa batas tanggal.
     * Dipakai menu Mitra Supplier yang memang menampilkan utang keseluruhan.
     */
    public static function unpaidTotal(?int $supplierId = null): float
    {
        $total = 0.0;

        foreach (static::unpaidQuery($supplierId)->get() as $item) {
            $total += ReportMath::supplierCut($item);
        }

        return ReportMath::money($total);
    }

    /**
     * Rentang tanggal transaksi dari baris yang belum dibayar.
     * Dipakai menu Mitra Supplier supaya tombol bayar di sana tetap punya
     * periode yang jelas, bukan "sejak kapan pun" yang tidak bisa dicetak.
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public static function unpaidPeriod(?int $supplierId = null): ?array
    {
        $row = static::unpaidQuery($supplierId)
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->selectRaw('MIN(transactions.created_at) as first_at, MAX(transactions.created_at) as last_at')
            ->first();

        if (! $row || ! $row->first_at) {
            return null;
        }

        return [
            Carbon::parse($row->first_at)->startOfDay(),
            Carbon::parse($row->last_at)->endOfDay(),
        ];
    }
}
