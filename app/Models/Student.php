<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    // Relasi ke Orang Tua
    public function parent()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relasi ke Kelas
    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    // Relasi ke History Saldo
    public function walletLogs()
    {
        return $this->hasMany(WalletLog::class)->latest();
    }
    
    // Relasi ke Transaksi Jajan
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}