<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * PORTAL ORANG TUA — FASE 2 & 4: Audit log percobaan akses akun orang tua.
 *
 * Dipakai bersama oleh:
 *  - FASE 2: klaim akun (NIS + tanggal lahir).
 *  - FASE 4: login ringkas (NIS + tanggal lahir + 4 digit terakhir No. HP).
 *
 * Yang dicatat HANYA NIS, hasil, dan alasan gagal. Tanggal lahir dan Nomor HP
 * TIDAK PERNAH disimpan ke log (data pribadi siswa/orang tua).
 */
class ParentClaimLog extends Model
{
    use HasFactory;

    /**
     * SEC (mass assignment): hanya kolom audit yang boleh diisi massal.
     * `status` & `reason` ditulis oleh kode internal tepercaya, bukan input mentah.
     */
    protected $fillable = [
        'nis',
        'student_id',
        'user_id',
        'status',
        'reason',
        'ip_address',
        'user_agent',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Catat percobaan klaim secara ringkas. */
    public static function record(array $attributes): self
    {
        return static::create($attributes);
    }

    /**
     * FASE 4: bersihkan entri audit yang sudah sangat lama (retensi 180 hari).
     * Dipanggil berkala (sekali per hari per IP) dari jalur login, bukan
     * dihapus seketika, agar investigasi insiden tetap mungkin dilakukan.
     */
    public static function purgeOlderThan(int $days = 180): int
    {
        return static::query()->where('created_at', '<', now()->subDays($days))->delete();
    }
}
