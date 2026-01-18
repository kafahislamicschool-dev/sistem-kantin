<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    use HasFactory;
    
    // Kita arahkan ke tabel 'classes' karena nama modelnya beda
    protected $table = 'classes'; 
    protected $guarded = ['id'];

    public function students()
    {
        return $this->hasMany(Student::class, 'class_id');
    }
}