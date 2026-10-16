<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, \Laravel\Sanctum\HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * SEC (mass assignment / privilege escalation): `role` SENGAJA
     * DIBUANG dari $fillable. Sebelumnya `role` bisa ikut terisi dari
     * request mentah (mis. form registrasi / user management), sehingga
     * user biasa berpotensi menaikkan dirinya jadi admin. Set role
     * secara eksplisit, contoh: `$user->role = 'cashier'; $user->save();`
     * atau `$user->forceFill(['role' => ...])->save();`
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'avatar',
        'password',
        'phone',
    ];

    // Helper buat cek role
    public function isAdmin() { return $this->role === 'admin'; }
    public function isCashier() { return $this->role === 'cashier'; }
    public function isParent() { return $this->role === 'parent'; }

    // Relasi: Satu Orang Tua bisa punya banyak anak (Siswa)
    public function students()
    {
        return $this->hasMany(Student::class, 'user_id');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
