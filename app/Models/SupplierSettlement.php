<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SATU BARIS = SATU KALI BAYAR KE SUPPLIER.
 *
 * Dibuat saat admin menekan tombol bayar. Menyimpan nominal, rentang tanggal,
 * dan siapa yang menyerahkan uang, sehingga bukti setor bisa dicetak ulang
 * kapan pun tanpa menghitung ulang dari data transaksi yang bisa berubah.
 *
 * Baris barang yang dilunasi menunjuk balik lewat `transaction_items.settlement_id`.
 */
class SupplierSettlement extends Model
{
    protected $table = 'supplier_settlements';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'amount' => 'decimal:2',
            'items_count' => 'integer',
            'units_count' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function settledBy()
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    /** Baris barang yang dilunasi pembayaran ini. */
    public function items()
    {
        return $this->hasMany(TransactionItem::class, 'settlement_id');
    }
}
