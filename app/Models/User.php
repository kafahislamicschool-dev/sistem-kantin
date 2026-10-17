<?php

namespace App\Models;

// PORTAL ORANG TUA (Fase 2): pakai TRAIT MustVerifyEmail (bukan interface),
// sehingga method hasVerifiedEmail()/sendEmailVerificationNotification()
// tersedia untuk verifikasi email ORANG TUA, TANPA memaksa middleware
// 'verified' global (agar alur admin/kasir tidak ikut berubah).
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, \Laravel\Sanctum\HasApiTokens, MustVerifyEmail;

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

    /**
     * FASE 4: true bila akun dibuat otomatis oleh Portal Orang Tua
     * (tanpa password yang dipegang ortu, tanpa email asli).
     */
    public function isPortalAccount(): bool
    {
        return (bool) $this->is_portal_account;
    }

    /**
     * FASE 4: akun portal tidak punya email asli. Nilai ini dipakai
     * sebagai penanda agar tidak menampilkan "email belum diverifikasi"
     * dan tidak menampilkan kolom email ke orang tua.
     */
    public function hasRealEmail(): bool
    {
        return ! $this->isPortalAccount() && filled($this->email);
    }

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
            'is_portal_account' => 'boolean',
        ];
    }
}
