<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;

/**
 * Uang kembali (refund) karena absen. READ-ONLY.
 *
 * Status: dihitung -> ditransfer -> selesai. Yang `void` tidak dihitung.
 */
class KoprasiRefund extends Model
{
    protected $connection = 'koprasi_db';

    protected $table = 'refunds';

    protected $guarded = ['*'];

    protected $casts = [
        'amount' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'absent_days' => 'integer',
        'transferred_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(fn () => throw new \RuntimeException('Refund koperasi read-only.'));
        static::deleting(fn () => throw new \RuntimeException('Refund koperasi read-only.'));
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'dihitung' => 'Sedang Dihitung',
            'ditransfer' => 'Sudah Ditransfer',
            'selesai' => 'Selesai',
            'void' => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function warnaStatus(): string
    {
        return match ($this->status) {
            'selesai' => 'bg-emerald-100 text-emerald-700',
            'ditransfer' => 'bg-sky-100 text-sky-700',
            'dihitung' => 'bg-amber-100 text-amber-700',
            default => 'bg-gray-100 text-gray-600',
        };
    }
}
