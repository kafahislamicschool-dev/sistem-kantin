<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Jejak aktivitas (append-only).
 *
 * Baris TIDAK PERNAH diubah atau dihapus manual: hanya scheduler retensi yang
 * boleh membuang data lama. Kalau admin bisa menghapus, log kehilangan nilai
 * sebagai bukti.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'activity_logs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'amount' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'flag_self_family' => 'boolean',
            'flag_large_amount' => 'boolean',
            'flag_needs_review' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** Label event yang enak dibaca di UI. */
    public function eventLabel(): string
    {
        return match ($this->event) {
            'create' => 'Tambah',
            'update' => 'Ubah',
            'delete' => 'Hapus',
            'topup_manual' => 'Top Up Manual',
            'topup_approve' => 'Setujui Top Up',
            'topup_reject' => 'Tolak Top Up',
            'topup_gateway' => 'Top Up Gateway',
            'topup_expired' => 'Tagihan Kedaluwarsa',
            'topup_late_payment' => 'Bayar Setelah Kedaluwarsa',
            'login' => 'Login',
            'logout' => 'Logout',
            'login_failed' => 'Login Gagal',
            'wallet_adjust' => 'Ubah Saldo',
            'pos_pay' => 'Pembayaran POS',
            default => ucfirst(str_replace('_', ' ', $this->event)),
        };
    }
}
