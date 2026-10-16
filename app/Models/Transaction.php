<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    /**
     * SEC (mass assignment): kolom eksplisit yang boleh diisi massal.
     * Sebelumnya `$guarded = ['id']` membuat SEMUA kolom (termasuk kolom
     * finansial) bisa ditimpa dari request.
     */
    protected $fillable = [
        'invoice_code',
        'student_id',
        'cashier_id',
        'total_amount',
        'status',
    ];

    /**
     * Relasi ke Siswa (Student)
     * Satu transaksi dimiliki oleh satu siswa.
     */
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * Relasi ke Kasir (User)
     * Satu transaksi dicatat oleh satu kasir (user).
     */
    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /**
     * Relasi ke Item Transaksi (TransactionItem)
     * Satu transaksi bisa memiliki banyak item/barang yang dibeli.
     * Nama fungsi 'items' disesuaikan agar cocok dengan pemanggilan $transaction->load('items') di Controller.
     */
    public function items()
    {
        return $this->hasMany(TransactionItem::class, 'transaction_id');
    }
}