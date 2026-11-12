<?php

namespace App\Contracts;

use App\Models\Topup;

/**
 * KONTRAK GATEWAY TOPUP ONLINE.
 *
 * MENGAPA ADA
 * -----------
 * Sampai 2026-11-12 seluruh integrasi pembayaran online kantin hidup di dalam
 * satu kelas 894 baris (DokuTopupService) yang mencampur tiga hal berbeda:
 *
 *   1. TRANSPORT   — signature, HTTP, path endpoint DOKU Checkout non-SNAP
 *   2. KEPUTUSAN   — kapan saldo boleh dikredit, berapa nominalnya
 *   3. PERSISTENSI — penguncian baris, WalletLog, ActivityLogger
 *
 * Nomor 2 dan 3 tidak boleh ikut berubah saat gateway berganti, karena di situ
 * letak jaminan uangnya. Nomor 1 justru HARUS bisa diganti: DOKU menutup
 * jalur non-SNAP dan mengarahkan ke SNAP (Direct API), yang memakai tanda
 * tangan asimetris, access token, dan endpoint yang sama sekali berbeda.
 *
 * Kontrak ini memisahkan nomor 1 dari nomor 2 dan 3. Implementasi lama
 * (DokuCheckoutGateway) dan implementasi SNAP nanti sama-sama memenuhinya,
 * sehingga pemanggil — controller, command rekonsiliasi, job — tidak perlu
 * tahu gateway mana yang sedang dipakai.
 *
 * ATURAN YANG BERLAKU UNTUK SEMUA IMPLEMENTASI
 * --------------------------------------------
 *  - fail-closed: kredensial tidak lengkap ⇒ available() false dan semua
 *    operasi yang menyentuh uang menolak, bukan diam-diam berhasil.
 *  - kredit HANYA lewat satu pintu (creditTopup), idempotent dan terkunci.
 *  - body notifikasi TIDAK PERNAH dipercaya soal nominal/status; selalu
 *    dipastikan ulang ke API gateway.
 *
 * CATATAN TENTANG createPayment()
 * -------------------------------
 * Pada gateway bertipe redirect (DOKU Checkout) hasilnya berisi URL halaman
 * bayar milik gateway. Pada gateway bertipe direct (SNAP) hasilnya bukan URL
 * redirect, melainkan data pembayaran yang harus ditampilkan sendiri oleh
 * aplikasi (nomor VA, QR, instruksi). Karena itu bentuk kembaliannya sengaja
 * dibiarkan sebagai array longgar dengan kunci `url` yang boleh null, agar
 * penambahan kunci baru tidak memaksa perubahan kontrak.
 */
interface TopupGateway
{
    /**
     * Nama metode yang dicatat di kolom topups.payment_method.
     *
     * Nilainya HARUS sama dengan konstanta PaymentMethod::DOKU agar toggle
     * admin dan validasi lama tetap bekerja tanpa perubahan.
     */
    public static function method(): string;

    /**
     * Apakah gateway siap dipakai (kredensial lengkap)?
     *
     * false ⇒ metode ini tidak ditawarkan di portal dan semua pemanggilan
     * yang menyentuh uang ditolak. Sengaja fail-closed: tagihan yang dibuat
     * tanpa kredensial valid akan menggantung dan tidak pernah terkredit.
     */
    public function available(): bool;

    /**
     * Buat sesi pembayaran untuk tagihan yang sudah ada (status pending).
     *
     * @return array{url:?string,session_id:?string,request_id:?string}|null
     *         null bila gagal — pemanggil WAJIB memperlakukan ini sebagai
     *         kegagalan, bukan sebagai "sudah dibayar".
     */
    public function createPayment(Topup $topup): ?array;

    /**
     * Ambil ulang sesi pembayaran untuk tagihan lama (tombol "Lanjutkan
     * Pembayaran"), termasuk tagihan yang dibuat sebelum kolom payment_url ada.
     *
     * @return array{url:?string,session_id:?string,request_id:?string}|null
     */
    public function resumePayment(Topup $topup): ?array;

    /**
     * Proses HTTP notification dari gateway.
     *
     * Mengembalikan [httpStatus, payloadResponse]. Status 2xx dipakai untuk
     * kejadian yang sudah diproses (termasuk yang tidak relevan) supaya
     * gateway berhenti mengirim ulang; non-2xx hanya untuk kegagalan yang
     * memang layak di-retry.
     *
     * @param  array<string,mixed>  $data
     * @param  array<string,mixed>  $headers
     * @return array{0:int,1:array<string,mixed>}
     */
    public function handleNotification(array $data, array $headers = [], string $rawBody = ''): array;

    /**
     * Cek langsung ke gateway apakah tagihan ini sudah dibayar, lalu kredit
     * bila terbukti. Dipakai sebagai jalur cadangan saat notification tidak
     * datang (dan oleh sweeper terjadwal).
     *
     * @return bool true bila saldo DIKREDITKAN pada pemanggilan ini.
     */
    public function syncFromStatus(Topup $topup): bool;

    /**
     * Verifikasi tanda tangan pada notification.
     *
     * Untuk gateway non-SNAP: HMAC-SHA256 dengan secret key.
     * Untuk SNAP: asimetris (SHA256withRSA) memakai public key gateway.
     *
     * @param  array<string,string>  $headers
     */
    public function verifyNotificationSignature(array $headers, string $rawBody): bool;

    /**
     * Tanya status transaksi ke gateway tanpa menyentuh saldo.
     *
     * @return array{status:string,paid:bool,amount:float,invoice:string,trx_id:string,channel?:string,acquirer?:string,va_number?:string}|null
     *         null bila request gagal / transaksi tidak dapat dipastikan.
     */
    public function verifyTransaction(string $invoiceNumber, ?string $requestId = null): ?array;

    /**
     * Kredit saldo untuk tagihan yang pembayarannya SUDAH terbukti.
     *
     * Satu-satunya pintu masuk perubahan saldo dari gateway. Idempotent
     * terhadap notification berulang, mengunci baris tagihan dan baris siswa,
     * serta menulis WalletLog + ActivityLogger.
     *
     * @param  bool  $verifiedFunds  dana sudah dibuktikan server gateway; hanya
     *                               dengan ini tagihan 'expired' boleh dikredit.
     * @param  array{channel?:string,acquirer?:string,va_number?:string}  $channel
     *                               jejak channel pembayaran (opsional).
     * @return bool true bila saldo bertambah pada pemanggilan ini.
     */
    public function creditTopup(
        Topup $topup,
        string $trxId = '',
        bool $verifiedFunds = false,
        array $channel = [],
    ): bool;
}
