<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    use HasFactory;

    // 🔥 TAMBAHKAN BARIS INI
    // Artinya: "Izinkan semua kolom diisi, KECUALI id"
    protected $guarded = ['id'];

    /**
     * Password kredensial DB kesiswaan dienkripsi di kolomnya (AES-256-CBC
     * dengan APP_KEY), sehingga bocoran dump database tidak langsung
     * membuka server pusat.
     */
    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
        ];
    }

    /** Sudah ada password tersimpan? (dipakai view tanpa membocorkan nilainya). */
    public function hasStoredPassword(): bool
    {
        return filled($this->getRawOriginal('password'));
    }
}
