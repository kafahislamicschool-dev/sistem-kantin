<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Topup extends Model
{
    use HasFactory;

    // 🔥 INI DIA KUNCI JAWABANNYA: Kasih izin kolom mana aja yang boleh diisi
    protected $fillable = [
        'student_id',
        'parent_id',
        'user_id',    // Opsional, kalau lu pake ini di fitur topup manual kemarin
        'amount',
        'order_id',
        'payment_method', // PORTAL ORANG TUA (Fase 3): 'pending_manual' | 'espay' | 'ipaymu'
        'status',
        // Jejak audit keputusan admin (TOPUP MANUAL). Tidak diisi dari request
        // user; hanya diisi oleh ManualTopupService di sisi server.
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';

    /**
     * Batas panjang order_id menurut dokumentasi ESPAY.
     *
     * Docs Embed Kit (Request Parameters → paymentId) dan Inquiry Transaction
     * (parameter order_id) sama-sama menyatakan max length = 20. Order ID yang
     * lebih panjang berisiko ditolak saat inquiry sehingga halaman pembayaran
     * berhenti di "Inquiry failed" / "Error komunikasi dengan Mitra".
     */
    public const MAX_ORDER_ID_LENGTH = 20;

    /** Alfabet order_id: angka + huruf besar, tanpa karakter ambigu. */
    private const ORDER_ID_ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /** Berapa kali dicoba ulang bila suffix kebetulan sudah dipakai. */
    private const ORDER_ID_MAX_ATTEMPTS = 5;

    /**
     * Buat order_id yang aman untuk SEMUA gateway (<= 20 karakter).
     *
     * Format: PT + yymmddHHMMSS + '-' + 5 karakter base36 = tepat 20 karakter.
     *
     * Entropy suffix 36^5 ≈ 60,5 juta per detik. Sebelumnya dipakai hex 16^5
     * (~1 juta) tanpa cek tabrakan, sehingga 50 panggilan saja sudah pernah
     * menghasilkan 49 unik (~0,12% peluang bentrok). Dengan base36 peluang itu
     * turun ~60x, dan tetap dicek ke database sebagai jaring pengaman.
     *
     * $studentId dipertahankan demi kompatibilitas pemanggil; identitas siswa
     * disimpan di kolom student_id, bukan di order_id (batas 20 karakter tidak
     * cukup untuk menampung keduanya dengan aman).
     */
    public static function generateOrderId(int $studentId): string
    {
        for ($attempt = 0; $attempt < self::ORDER_ID_MAX_ATTEMPTS; $attempt++) {
            $orderId = 'PT' . now()->format('ymdHis') . '-' . self::randomOrderSuffix(5);

            if (! static::where('order_id', $orderId)->exists()) {
                return $orderId;
            }
        }

        throw new \RuntimeException('Gagal membuat order_id unik setelah ' . self::ORDER_ID_MAX_ATTEMPTS . ' percobaan.');
    }

    /** Suffix acak base36 dengan distribusi seragam (random_int, bukan modulo). */
    private static function randomOrderSuffix(int $length): string
    {
        $suffix = '';

        for ($i = 0; $i < $length; $i++) {
            $suffix .= self::ORDER_ID_ALPHABET[random_int(0, strlen(self::ORDER_ID_ALPHABET) - 1)];
        }

        return $suffix;
    }

    /** True bila pengajuan ini menunggu keputusan admin/kasir. */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Pesan WhatsApp siap kirim (bukti transfer) untuk pengajuan manual.
     * Dipakai oleh portal ortu (halaman sukses + riwayat).
     */
    public function whatsappMessage(): string
    {
        $nama = $this->student->name ?? 'Anak';
        $nis = $this->student->nis ?? '-';
        $nominal = number_format((float) $this->amount, 0, ',', '.');

        return "Halo Admin Kantin, saya orang tua dari {$nama} (NIS: {$nis}).\n"
            . "Saya baru saja mengajukan Top-up Saldo Manual sebesar Rp {$nominal} (Order ID: {$this->order_id}).\n"
            . "Berikut saya lampirkan bukti transfernya. Mohon bantuannya untuk disetujui. Terima kasih!";
    }

    /** Link wa.me lengkap (nomor admin + pesan ter-encode). */
    public function whatsappUrl(): string
    {
        return \App\Support\ManualTopup::whatsappUrl($this->whatsappMessage());
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // PORTAL ORANG TUA (Fase 3): ortu yang mengajukan topup.
    public function parentUser()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }
    
    // Opsional, kalau ada relasi ke user/kasir
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}