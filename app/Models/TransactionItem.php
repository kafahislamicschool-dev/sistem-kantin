<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionItem extends Model // <--- Pastikan ini TransactionItem, bukan TransactionDetail
{
    use HasFactory;
    
    // Kalau nama tabel di database kamu 'transaction_details', aktifkan baris ini:
    // protected $table = 'transaction_details'; 
    
    protected $guarded = ['id'];
}