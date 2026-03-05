<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Topup extends Model
{
    use HasFactory;

    // 🔥 INI DIA KUNCI JAWABANNYA: Kasih izin kolom mana aja yang boleh diisi
    protected $fillable = [
        'student_id',
        'parent_id',
        'user_id',    // Opsional, kalau lu pake ini di fitur topup manual kemarin
        'amount',
        'order_id',
        'status'
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
    
    // Opsional, kalau ada relasi ke user/kasir
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}