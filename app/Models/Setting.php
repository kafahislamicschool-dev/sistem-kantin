<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = ['id'];

    /**
     * `disabled_payment_methods` menyimpan JSON array kunci metode yang
     * dimatikan admin, contoh `["doku"]`. Di-cast ke array supaya pemanggil
     * tidak perlu json_decode sendiri, dan NULL otomatis jadi [] (semua aktif).
     */
    protected $casts = [
        'disabled_payment_methods' => 'array',
    ];
}