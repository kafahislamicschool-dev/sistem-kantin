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
        'payment_method', // PORTAL ORANG TUA (Fase 3): 'pending_manual' | 'doku'
        'status',
        'payment_url',
        'gateway_session_id',
        // Request-Id (UUID) yang dikirim ke DOKU. Wajib disimpan: Check Status
        // DOKU menerima invoice_number ATAU Request-Id, dan invoice_number
        // kita ternyata dibalas 404 data_not_found.
        'gateway_request_id',
        // Jejak audit keputusan admin (TOPUP MANUAL). Tidak diisi dari request
        // user; hanya diisi oleh ManualTopupService di sisi server.
        'reviewed_by',
        'reviewed_at',
        'review_note',
        // Jejak pembayaran gateway. Hanya diisi server (service gateway),
        // tidak pernah dari request user.
        'paid_at',
        'gateway_trx_id',
        // Identitas channel pembayaran gateway (mis. VIRTUAL_ACCOUNT_BANK_BCA),
        // bank di baliknya, dan nomor VA yang dibayar. Hanya diisi server.
        'gateway_channel',
        'gateway_acquirer',
        'gateway_va_number',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    /**
     * Tagihan gateway yang kedaluwarsa sebelum dibayar.
     *
     * Dibedakan dari 'failed' supaya ortu bisa membedakan "saya batal/tidak
     * bayar" dari "pembayaran saya ditolak". Tidak pernah mengandung uang.
     */
    public const STATUS_EXPIRED = 'expired';

    /** Metode yang diputuskan ADMIN (bukan gateway). Hanya ini yang boleh
     *  disetujui/ditolak manual lewat tombol di menu Dana Top-Up. */
    public const MANUAL_METHOD = 'pending_manual';

    /** Metode yang saldonya masuk OTOMATIS dari callback gateway. */
    public const GATEWAY_METHODS = ['doku'];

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
            $prefix = (string) config('kantin.order_prefix', 'KTNP');
            $orderId = $prefix . now()->format('ymdHi') . '-' . self::randomOrderSuffix(5);

            // Jaring pengaman: prefix yang salah set di .env tidak boleh lolos
            // ke gateway. Lebih baik gagal keras di sini daripada tagihan
            // ditolak saat inquiry dan siswa melihat "Inquiry failed".
            if (strlen($orderId) > self::MAX_ORDER_ID_LENGTH) {
                throw new \RuntimeException(
                    'Order ID "' . $orderId . '" melebihi batas ' . self::MAX_ORDER_ID_LENGTH
                    . ' karakter. Periksa KANTIN_ORDER_PREFIX (maksimal 4 karakter).'
                );
            }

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

    /** True bila pengajuan ini masih berstatus pending (apa pun metodenya). */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** Topup yang keputusannya ada di tangan admin (transfer manual). */
    public function isManual(): bool
    {
        return $this->payment_method === self::MANUAL_METHOD;
    }

    /** Topup yang saldonya masuk otomatis lewat callback gateway. */
    public function isGateway(): bool
    {
        return in_array($this->payment_method, self::GATEWAY_METHODS, true);
    }

    /**
     * Menunggu keputusan admin? (hanya topup manual yang pending)
     *
     * Ini pembeda utama di layar admin: topup gateway yang belum dibayar
     * JUGA berstatus 'pending', tapi tidak butuh aksi siapa pun — saldonya
     * masuk sendiri setelah ortu membayar.
     */
    public function awaitingAdmin(): bool
    {
        return $this->isPending() && $this->isManual();
    }

    /**
     * Tagihan gateway yang masih bisa dilanjutkan dibayar.
     *
     * Butuh DUA syarat: masih pending DAN URL pembayarannya tersimpan.
     * Tagihan lama (dibuat sebelum kolom payment_url ada) tidak punya URL,
     * jadi tidak bisa dilanjutkan — UI harus jujur soal ini, bukan menampilkan
     * tombol yang akan gagal.
     */
    public function canResumePayment(): bool
    {
        return $this->awaitingPayment()
            && is_string($this->payment_url)
            && str_starts_with((string) $this->payment_url, 'https://');
    }

    /**
     * Tagihan gateway yang MENGHALANGI pembuatan tagihan baru.
     *
     * Aturan bisnis: satu tagihan gateway menggantung pada satu waktu. Tanpa
     * ini ortu bisa membuat beberapa tagihan lalu membayar dua-duanya, dan
     * saldo akan masuk dua kali untuk satu niat pengisian.
     *
     * Batasnya memakai masa berlaku yang sama dengan expiry otomatis, jadi
     * kunci ini SELALU terbuka sendiri paling lambat 24 jam.
     */
    public function blocksNewTopup(): bool
    {
        return $this->awaitingPayment() && ! $this->isExpired();
    }

    /** Apakah tagihan gateway ini sudah lewat masa berlaku? */
    public function isExpired(): bool
    {
        $expiresAt = $this->expiresAt();

        return $expiresAt !== null && now()->greaterThan($expiresAt);
    }

    /** Menunggu pembayaran ortu di halaman gateway. */
    public function awaitingPayment(): bool
    {
        return $this->isPending() && $this->isGateway();
    }

    /** Batas waktu tagihan gateway ini (null untuk topup manual). */
    public function expiresAt(): ?\Carbon\Carbon
    {
        if (! $this->isGateway() || ! $this->created_at) {
            return null;
        }

        $minutes = (int) config('kantin.parent_portal.topup_expiry_minutes', 1440);

        return $this->created_at->copy()->addMinutes($minutes);
    }

    /** Sisa detik sebelum tagihan kedaluwarsa (null bila bukan gateway). */
    public function secondsUntilExpiry(): ?int
    {
        $expiresAt = $this->expiresAt();

        return $expiresAt ? max(0, (int) now()->diffInSeconds($expiresAt, false)) : null;
    }

    /**
     * Scope: tagihan gateway yang sudah lewat masa berlaku tapi masih 'pending'.
     *
     * SENGAJA hanya menyentuh baris yang BELUM pernah menyimpan uang. Semua
     * baris ini statusnya 'pending', jadi tidak ada saldo yang pernah masuk —
     * menutupnya tidak menghilangkan uang siapa pun. Baris 'success' tidak
     * pernah ikut, apa pun umurnya.
     *
     * CATATAN: baris pending yang tidak pernah dibuka di halaman bayar memang
     * tidak akan pernah dibayar (link gateway pun punya expired_date sendiri),
     * jadi menutupnya benar. Bila ortu tetap membayar setelah baris ditutup,
     * callback gateway mengirim transaksi terverifikasi dan kredit tetap masuk
     * lewat jalur "pembayaran telat" di layanan gateway.
     */
    public function scopeOverdueGateway(\Illuminate\Database\Eloquent\Builder $query)
    {
        $minutes = (int) config('kantin.parent_portal.topup_expiry_minutes', 1440);

        return $query->where('status', self::STATUS_PENDING)
            ->whereIn('payment_method', self::GATEWAY_METHODS)
            ->where('created_at', '<=', now()->subMinutes($minutes));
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