<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    
    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /** Riwayat pembayaran (setoran) ke supplier ini, terbaru dulu. */
    public function settlements()
    {
        return $this->hasMany(SupplierSettlement::class)->latest('created_at');
    }
}
