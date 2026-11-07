<?php

namespace App\Services;

use App\Models\Supplier;
use App\Models\SupplierSettlement;
use App\Models\TransactionItem;
use App\Models\User;
use App\Support\ReportMath;
use App\Support\SupplierPayable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * SATU-SATUNYA JALUR PEMBAYARAN SUPPLIER.
 *
 * Sebelum ini `SupplierController::settle()` menandai LUNAS semua barang
 * titipan supplier dari SELAMANYA, tanpa batas tanggal, tanpa mencatat
 * nominal, dan tanpa mencatat siapa pelakunya. Akibatnya:
 *   - admin yang sedang melihat laporan 1-7 Nov ikut melunasi utang Oktober
 *   - tidak ada bukti "kapan, berapa, oleh siapa" saat supplier bertanya
 *   - kalau tombol tertekan dua kali, tidak ada jejaknya sama sekali
 *
 * Kelas ini mengunci tiga hal:
 *   1. Yang dibayar HANYA baris yang benar-benar tertulis di layar:
 *      supplier itu, periode itu, transaksi sukses, dan yang belum lunas.
 *   2. Nominal pembayaran dihitung dari baris yang sama yang diubah, di dalam
 *      satu transaksi database — jadi tidak mungkin angka struk berbeda dari
 *      yang ditandai lunas.
 *   3. Setiap pembayaran menghasilkan satu baris `supplier_settlements` plus
 *      catatan di `activity_logs`.
 *
 * `is_settled`, `settlement_id`, `settled_at`, dan `settled_by` selalu ditulis
 * bersamaan. Tidak ada jalur lain yang boleh mengubah `is_settled`.
 */
class SupplierSettlementService
{
    /**
     * Bayar seluruh hak supplier pada satu periode.
     *
     * @param  Carbon  $start  awal periode (00:00)
     * @param  Carbon  $end    akhir periode (23:59:59)
     * @param  string|null  $note  catatan bebas, mis. "transfer BCA"
     *
     * @throws RuntimeException kalau tidak ada yang perlu dibayar
     */
    public function settle(
        Supplier $supplier,
        Carbon $start,
        Carbon $end,
        ?string $note = null,
        ?User $actor = null
    ): SupplierSettlement {
        $actor ??= auth()->user();

        return DB::transaction(function () use ($supplier, $start, $end, $note, $actor) {
            // Kunci baris yang akan diubah. `lockForUpdate` mencegah dua admin
            // menekan tombol bersamaan lalu satu pembayaran hilang diam-diam.
            $items = SupplierPayable::unpaidItems($supplier->id, $start, $end);
            $items = $items->count() > 0
                ? TransactionItem::whereIn('id', $items->pluck('id'))
                    ->lockForUpdate()
                    ->get()
                : $items;

            if ($items->isEmpty()) {
                throw new RuntimeException(
                    'Tidak ada tagihan yang belum dibayar untuk ' . $supplier->name
                    . ' pada periode ini. Mungkin sudah dibayar lewat tombol lain.'
                );
            }

            $amount = 0.0;
            $units = 0;

            foreach ($items as $item) {
                $amount += ReportMath::supplierCut($item);
                $units += (int) $item->qty;
            }

            $amount = ReportMath::money($amount);

            // Nominal nol bukan pembayaran yang sah. Kalau sampai terjadi,
            // lebih baik gagal terang-terangan daripada menandai lunas
            // utang yang tidak benar-benar dibayar.
            if ($amount <= 0) {
                throw new RuntimeException(
                    'Nilai tagihan Rp 0 untuk ' . $supplier->name
                    . '. Periksa harga modal barang titipan pada periode ini.'
                );
            }

            $settlement = SupplierSettlement::create([
                'supplier_id' => $supplier->id,
                'period_start' => $start->copy()->startOfDay(),
                'period_end' => $end->copy()->startOfDay(),
                'amount' => $amount,
                'items_count' => $items->count(),
                'units_count' => $units,
                'note' => $note,
                'settled_by' => $actor?->id,
                'settled_by_name' => $actor?->name,
            ]);

            TransactionItem::whereIn('id', $items->pluck('id'))->update([
                'is_settled' => true,
                'settlement_id' => $settlement->id,
                'settled_at' => now(),
                'settled_by' => $actor?->id,
            ]);

            // Jejak pelaku. Uang berpindah tangan, jadi yang menyerahkan harus
            // bisa ditunjuk namanya kalau kemudian ada sengketa.
            ActivityLogger::record('supplier_settle', $settlement, [
                'description' => 'Setoran ke ' . $supplier->name
                    . ' periode ' . $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y')
                    . ' (' . $items->count() . ' baris, ' . $units . ' unit)',
                'amount' => $amount,
                'reference' => 'SETTLE-' . str_pad((string) $settlement->id, 6, '0', STR_PAD_LEFT),
                'changes' => [
                    'before' => ['is_settled' => false, 'unpaid_amount' => $amount],
                    'after' => ['is_settled' => true, 'settlement_id' => $settlement->id],
                    'item_ids' => $items->pluck('id')->all(),
                ],
            ]);

            return $settlement;
        });
    }
}
