<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;

/**
 * Rincian baris tagihan (katering / armada). READ-ONLY, lihat KoprasiInvoice.
 *
 * CATATAN PENTING: kolom `cost_price` dan `cost_total` adalah harga beli dari
 * vendor. Itu rahasia dagang sekolah dan TIDAK BOLEH dirender ke portal orang
 * tua. View hanya memakai `program`, `keterangan`, `qty`, `unit_price`,
 * `subtotal`.
 */
class KoprasiInvoiceItem extends Model
{
    protected $connection = 'koprasi_db';

    protected $table = 'invoice_items';

    protected $guarded = ['*'];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'qty' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(fn () => throw new \RuntimeException('Rincian tagihan koperasi read-only.'));
        static::deleting(fn () => throw new \RuntimeException('Rincian tagihan koperasi read-only.'));
    }

    public function invoice()
    {
        return $this->belongsTo(KoprasiInvoice::class, 'invoice_id');
    }
}
