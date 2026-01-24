<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    // 🔥 PERBAIKAN DISINI:
    // Pastikan tulisannya 'TransactionItem', SESUAI nama file di folder Models kamu.
    public function details()
    {
        return $this->hasMany(TransactionItem::class); 
    }
}