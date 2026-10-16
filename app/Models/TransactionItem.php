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