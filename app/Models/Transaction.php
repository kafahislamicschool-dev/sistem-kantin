<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    // Siapa yang beli?
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // Siapa kasirnya?
    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    // Beli apa aja?
    public function items()
    {
        return $this->hasMany(TransactionItem::class);
    }
}