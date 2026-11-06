<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;

/**
 * Tagihan katering & armada milik aplikasi KOPERASI.
 *
 * READ-ONLY. Tabelnya hidup di database `kaffah_koperasi`, dan user DB
 * `kantin_billing` hanya punya GRANT SELECT. Model ini tidak boleh
 * menyimpan apa pun: kalau ada kode yang mencoba, langsung dilempar
 * exception supaya kesalahannya kelihatan saat uji, bukan diam-diam
 * gagal di produksi.
 */
class KoprasiInvoice extends Model
{
    protected $connection = 'koprasi_db';

    protected $table = 'invoices';

    protected $guarded = ['*'];

    protected $casts = [
        'total' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'due_date' => 'date',
        'posted_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(fn () => throw new \RuntimeException(
            'Tagihan koperasi bersifat read-only. Perubahan dilakukan di aplikasi koperasi.'
        ));
        static::deleting(fn () => throw new \RuntimeException(
            'Tagihan koperasi bersifat read-only. Perubahan dilakukan di aplikasi koperasi.'
        ));
    }

    public function items()
    {
        return $this->hasMany(KoprasiInvoiceItem::class, 'invoice_id');
    }

    public function payments()
    {
        return $this->hasMany(KoprasiInvoicePayment::class, 'invoice_id');
    }

    /** Sudah dibayar (rupiah). */
    public function dibayar(): float
    {
        return (float) $this->payments->sum('amount');
    }

    /** Sisa tagihan (rupiah). */
    public function sisa(): float
    {
        return max(0, (float) $this->total - $this->dibayar());
    }

    /** Label status dalam bahasa Indonesia. */
    public function labelStatus(): string
    {
        return match ($this->status) {
            'draft' => 'Draf',
            'posted' => 'Belum Dibayar',
            'partial' => 'Dibayar Sebagian',
            'paid' => 'Lunas',
            'void' => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    /** Kelas warna badge untuk status. */
    public function warnaStatus(): string
    {
        return match ($this->status) {
            'paid' => 'bg-emerald-100 text-emerald-700',
            'partial' => 'bg-amber-100 text-amber-700',
            'posted' => 'bg-rose-100 text-rose-700',
            'void' => 'bg-gray-200 text-gray-600',
            default => 'bg-gray-100 text-gray-600',
        };
    }

    /** Nama program dalam bahasa manusia. */
    public static function labelProgram(string $program): string
    {
        return match ($program) {
            'katering' => 'Katering',
            'armada' => 'Antar Jemput',
            default => ucfirst($program),
        };
    }
}
