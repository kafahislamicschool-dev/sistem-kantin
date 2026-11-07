<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionItem extends Model
{
    use HasFactory;

    // Sesuai migrasi lo, tabelnya adalah 'transaction_items'
    protected $table = 'transaction_items';

    /**
     * SEC (mass assignment): kolom finansial (`capital_at_transaction`,
     * `price_at_transaction`, `subtotal`) hanya boleh diisi oleh kode
     * internal yang sudah tervalidasi (TransactionService/PosController),
     * bukan dari request mentah.
     */
    protected $fillable = [
        'transaction_id',
        'product_id',
        'qty',
        'price_at_transaction',
        'capital_at_transaction',
        'subtotal',
        'supplier_cut',
        'school_profit',
    ];

    /**
     * `settlement_id`, `settled_at`, dan `settled_by` sengaja TIDAK masuk
     * `$fillable`: hanya SupplierSettlementService yang boleh menandai lunas.
     * Kalau dimasukkan ke sini, satu request mentah bisa menandai utang
     * supplier lunas tanpa tercatat sebagai pembayaran.
     */
    protected function casts(): array
    {
        return [
            'is_settled' => 'boolean',
            'settled_at' => 'datetime',
        ];
    }

    /** Pembayaran yang melunasi baris ini (null = belum dibayar). */
    public function settlement()
    {
        return $this->belongsTo(SupplierSettlement::class, 'settlement_id');
    }

    /** Siapa yang menyerahkan uang untuk baris ini. */
    public function settler()
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    /**
     * Relasi Balik ke Transaksi
     */
    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    /**
     * Relasi ke Produk
     * Ini KUNCI biar pas lo panggil items.product di Controller, nama produknya muncul.
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}