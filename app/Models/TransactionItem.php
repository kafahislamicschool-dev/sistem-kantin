<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionItem extends Model
{
    use HasFactory;

    // Sesuai migrasi lo, tabelnya adalah 'transaction_items'
    protected $table = 'transaction_items';

    protected $guarded = ['id'];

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