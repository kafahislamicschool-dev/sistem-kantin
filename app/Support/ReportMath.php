<?php

namespace App\Support;

use App\Models\TransactionItem;

/**
 * SATU-SATUNYA SUMBER KEBENARAN (SINGLE SOURCE OF TRUTH) untuk perhitungan
 * uang di laporan kantin.
 *
 * MASALAH YANG DIPERBAIKI
 * -----------------------
 * Tabel `transaction_items` menyimpan angka PER UNIT, bukan angka baris:
 *   - `qty`                    : jumlah barang
 *   - `price_at_transaction`   : HARGA JUAL **per satu barang** (snapshot saat transaksi)
 *   - `capital_at_transaction` : HARGA MODAL **per satu barang** (snapshot saat transaksi)
 *
 * Kedua penulis data (TransactionService & PosController) menyimpan angka
 * per unit. Tapi pembaca laporan tidak seragam:
 *   - ReportController  : sebagian `qty x harga` (benar), sebagian `harga - harga` (benar).
 *   - SupplierController: `qty x product->price_capital` -> harga MASTER, bukan snapshot.
 *   - DashboardController: `qty x product->price_capital` -> harga MASTER, bukan snapshot.
 *
 * Karena harga master produk bisa diubah kapan saja lewat menu Produk,
 * laporan supplier dan dashboard memakai harga modal HARI INI, sedangkan
 * laporan laba/struk setoran memakai harga modal SAAT TRANSAKSI. Satu
 * transaksi yang sama jadi menghasilkan angka setoran/modal/laba yang
 * berbeda antar halaman.
 *
 * KEPUTUSAN SUMBER KEBENARAN
 * --------------------------
 * 1. Angka PER UNIT (`price_at_transaction`, `capital_at_transaction`) adalah
 *    sumber kebenaran. Ini kolom asli sejak skema pertama dan memang itu isi
 *    yang ditulis oleh semua penulis transaksi.
 * 2. Total baris TIDAK disimpan sebagai sumber kebenaran baru; selalu
 *    dihitung `qty x harga per unit`. Kolom `subtotal` (ada sejak migrasi
 *    2026_03_06) diperlakukan sebagai cache turunan saja.
 * 3. Modal/setoran supplier memakai SNAPSHOT `capital_at_transaction`,
 *    BUKAN `product->price_capital`. Ini yang menyatukan rumus supplier
 *    dengan rumus laporan laba.
 * 4. Semua nominal dibulatkan 2 desimal supaya penjumlahan tidak kena
 *    selisih pecahan float.
 *
 * DATA HISTORIS
 * -------------
 * Tidak ada baris transaksi lama yang diubah/di-backfill. Penyesuaian hanya
 * dilakukan saat MEMBACA:
 *   - `unitCapital()` memakai `product->price_capital` sebagai cadangan
 *     terakhir bila `capital_at_transaction` masih 0. Baris lama yang dibuat
 *     sebelum tambalan MEDIUM-5 memang menyimpan 0; tanpa cadangan ini
 *     modalnya terbaca Rp 0 dan laba jadi menggelembung.
 *   - `unitPrice()` memakai `subtotal / qty` sebagai cadangan bila
 *     `price_at_transaction` kosong.
 * Keduanya read-only; tidak ada UPDATE ke database.
 */
class ReportMath
{
    /**
     * Harga jual PER UNIT yang dipakai laporan.
     */
    public static function unitPrice(TransactionItem $item): float
    {
        $unit = (float) $item->price_at_transaction;

        if ($unit > 0) {
            return round($unit, 2);
        }

        // Cadangan: kolom cache `subtotal` (total baris) diturunkan ke per unit.
        $qty = (float) $item->qty;
        if ($qty > 0 && (float) $item->subtotal > 0) {
            return round((float) $item->subtotal / $qty, 2);
        }

        return 0.0;
    }

    /**
     * Harga modal PER UNIT yang dipakai laporan.
     */
    public static function unitCapital(TransactionItem $item): float
    {
        $snapshot = (float) $item->capital_at_transaction;

        if ($snapshot > 0) {
            return round($snapshot, 2);
        }

        // Cadangan terakhir untuk baris lama (capital_at_transaction = 0
        // karena bug MEDIUM-5 yang sudah ditambal di TransactionService).
        // Read-only: harga master tidak mengubah data transaksi tersimpan.
        return round((float) ($item->product->price_capital ?? 0), 2);
    }

    /**
     * Total penjualan (omset) satu baris = qty x harga jual per unit.
     */
    public static function lineTotal(TransactionItem $item): float
    {
        return round((float) $item->qty * static::unitPrice($item), 2);
    }

    /**
     * Total modal (HPP) satu baris = qty x harga modal per unit.
     */
    public static function lineCapital(TransactionItem $item): float
    {
        return round((float) $item->qty * static::unitCapital($item), 2);
    }

    /**
     * Laba kotor satu baris = omset - modal.
     */
    public static function lineProfit(TransactionItem $item): float
    {
        return round(static::lineTotal($item) - static::lineCapital($item), 2);
    }

    /**
     * Hak supplier satu baris (produk titipan/consignment).
     *
     * Sama dengan modal barang, memakai snapshot `capital_at_transaction`
     * supaya angka setoran supplier konsisten di halaman Supplier, struk
     * setoran, dan laporan laba.
     */
    public static function supplierCut(TransactionItem $item): float
    {
        return static::lineCapital($item);
    }

    /**
     * Bulatkan nominal uang ke 2 desimal.
     */
    public static function money(float $value): float
    {
        return round($value, 2);
    }
}
