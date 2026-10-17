<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    /**
     * Kolom yang boleh diisi lewat mass assignment.
     *
     * SEC (mass assignment): `wallet_balance` dan `status` SENGAJA tidak
     * dimasukkan ke sini. Saldo hanya boleh berubah lewat alur yang sudah
     * tervalidasi (POS, top-up, import) memakai assignment eksplisit +
     * audit trail WalletLog, bukan lewat input request mentah.
     * Gunakan `$student->wallet_balance = ...; $student->save();`
     * atau `forceFill()` di kode internal tepercaya.
     */
    protected $fillable = [
        'user_id',
        'class_id',
        'name',
        'date_of_birth',
        'nis',
        'nfc_card_id',
        'phone',
        'email',
    ];

    /**
     * Cast atribut.
     *
     * SEC/BUG: `date_of_birth` di-cast ke date agar perbandingan klaim
     * (Fase 2) selalu memakai format tanggal yang konsisten (Y-m-d),
     * bukan string mentah dari input user.
     */
    protected $casts = [
        'date_of_birth' => 'date',
        'wallet_balance' => 'decimal:2',
    ];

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