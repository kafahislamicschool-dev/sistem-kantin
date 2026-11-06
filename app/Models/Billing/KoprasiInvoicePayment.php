<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;

/** Pembayaran tagihan koperasi. READ-ONLY. */
class KoprasiInvoicePayment extends Model
{
    protected $connection = 'koprasi_db';

    protected $table = 'invoice_payments';

    protected $guarded = ['*'];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(fn () => throw new \RuntimeException('Pembayaran tagihan koperasi read-only.'));
        static::deleting(fn () => throw new \RuntimeException('Pembayaran tagihan koperasi read-only.'));
    }

    public function labelMetode(): string
    {
        return match ($this->method) {
            'transfer' => 'Transfer',
            'tunai' => 'Tunai',
            'wallet' => 'Saldo',
            default => ucfirst((string) $this->method),
        };
    }
}
