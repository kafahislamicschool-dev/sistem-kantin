<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParentClaimRequest;
use App\Models\Student;
use App\Models\Topup;
use App\Services\IpaymuTopupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * PORTAL ORANG TUA — FASE 3/4: Dashboard mobile-first.
 *
 * OWNERSHIP CHECK KETAT: setiap akses ke data anak WAJIB memverifikasi
 * `student.user_id === auth()->id()`. `ensureOwns()` melakukannya dan
 * abort(403) bila bukan milik ortu yang login.
 *
 * FASE 4: akun portal tidak punya email asli → profil tidak menawarkan
 * ganti email. Ortu cukup mengisi nama tampilan (opsional).
 */
class ParentDashboardController extends Controller
{
    /** Dashboard utama: daftar anak + saldo ringkas. */
    public function index(Request $request)
    {
        $user = $request->user();

        // Anak-anak milik ortu ini. Ambil anak yang sedang dipilih (child_id),
        // pastikan tetap milik ortu (kalau tidak, fallback ke anak pertama).
        $children = Student::with('schoolClass')
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get();

        $selected = null;
        if ($children->isNotEmpty()) {
            $childId = $request->integer('child_id');
            $selected = $children->firstWhere('id', $childId) ?? $children->first();
        }

        // TAGIHAN BELUM DIBAYAR: tampil di beranda supaya ortu tidak perlu
        // membuka riwayat untuk tahu ada tagihan menggantung. Hanya tagihan
        // gateway yang masih 'pending' DAN belum lewat masa berlaku; yang
        // sudah kedaluwarsa tidak ditampilkan agar tidak menyesatkan.
        $unpaidTopups = collect();

        if ($selected) {
            $unpaidTopups = Topup::query()
                ->where('student_id', $selected->id)
                ->where('parent_id', $user->id)
                ->where('status', Topup::STATUS_PENDING)
                ->whereIn('payment_method', Topup::GATEWAY_METHODS)
                ->where('created_at', '>', now()->subMinutes(
                    (int) config('kantin.parent_portal.topup_expiry_minutes', 1440)
                ))
                ->latest('id')
                ->get();
        }

        return view('parent.dashboard', [
            'children' => $children,
            'selected' => $selected,
            'unpaidTopups' => $unpaidTopups,
        ]);
    }

    // ---------------------------------------------------------------------
    // SALDO (read-only)
    // ---------------------------------------------------------------------

    public function balance(Request $request, Student $student)
    {
        $this->ensureOwns($student);

        $logs = $student->walletLogs()->limit(20)->get();

        return view('parent.balance', compact('student', 'logs'));
    }

    // ---------------------------------------------------------------------
    // STRUK / RIWAYAT JAJAN (read-only)
    // ---------------------------------------------------------------------

    public function transactions(Request $request, Student $student)
    {
        $this->ensureOwns($student);

        $transactions = $student->transactions()
            ->with('items.product')
            ->where('status', 'success')
            ->latest()
            ->paginate(15);

        return view('parent.transactions', compact('student', 'transactions'));
    }

    public function transactionDetail(Request $request, Student $student, int $transaction)
    {
        $this->ensureOwns($student);

        // Ownership ganda: transaksi harus milik siswa ini (bukan cuma any student).
        $trx = $student->transactions()
            ->with('items.product')
            ->whereKey($transaction)
            ->firstOrFail();

        return view('parent.transaction-detail', compact('student', 'trx'));
    }

    // ---------------------------------------------------------------------
    // AJUKAN TOPUP
    // ---------------------------------------------------------------------

    public function showTopup(Request $request, Student $student)
    {
        $this->ensureOwns($student);

        return view('parent.topup', [
            'student' => $student,
            'onlineAvailable' => $this->onlinePaymentAvailable(),
            'ipaymuAvailable' => app(IpaymuTopupService::class)->available(),
            'min' => (int) config('kantin.parent_portal.topup_min', 10000),
            'max' => (int) config('kantin.parent_portal.topup_max', 5000000),
            // Batas pengajuan manual ditampilkan ke ortu (jangan hardcode di view).
            'maxManualPerDay' => max(1, (int) config('kantin.parent_portal.topup_manual_max_per_day', 3)),
        ]);
    }

    public function submitTopup(Request $request, Student $student)
    {
        $this->ensureOwns($student);

        $min = (int) config('kantin.parent_portal.topup_min', 10000);
        $max = (int) config('kantin.parent_portal.topup_max', 5000000);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:' . $min, 'max:' . $max],
            'method' => ['required', 'in:pending_manual,espay,ipaymu'],
        ], [
            'amount.min' => 'Nominal topup minimal Rp ' . number_format($min, 0, ',', '.') . '.',
            'amount.max' => 'Nominal topup maksimal Rp ' . number_format($max, 0, ',', '.') . '.',
        ]);

        // LIMIT SPAM TOPUP MANUAL: maksimal N pengajuan (default 3) per 24 jam
        // per siswa untuk AKUN ORTU INI SAJA.
        //
        // Hanya hitung pengajuan yang MASIH menunggu admin. Pengajuan yang
        // sudah ditolak / kedaluwarsa tidak boleh memakan kuota 24 jam.
        if ($validated['method'] === 'pending_manual') {
            $maxManualPerDay = max(1, (int) config('kantin.parent_portal.topup_manual_max_per_day', 3));

            $recentManualCount = $this->activeTopupsQuery($request, $student)
                ->where('payment_method', 'pending_manual')
                ->where('created_at', '>=', now()->subHours(24))
                ->count();

            if ($recentManualCount >= $maxManualPerDay) {
                return back()->with('error',
                    'Batas pengajuan tercapai. Pengajuan top-up manual dibatasi maksimal '
                    . $maxManualPerDay . 'x dalam 24 jam untuk mencegah spam. '
                    . 'Pengajuan yang sudah diproses admin tidak dihitung, jadi Anda bisa '
                    . 'mengajukan lagi setelah itu.');
            }
        }
        // KUNCI PER-METODE: satu tagihan aktif PER GATEWAY.
        //
        // Tujuan asli kunci ini hanya mencegah SATU gateway ditagih dua kali
        // (saldo bisa masuk dua kali untuk satu niat pengisian). Sebelumnya
        // kuncinya berlaku untuk semua metode, sehingga tagihan iPaymu yang
        // menggantung ikut mengunci Espay DAN topup manual — padahal manual
        // adalah jalur terakhir saat ortu salah input di gateway.
        //
        // Sekarang: gateway hanya mengunci DIRINYA SENDIRI. Manual tidak pernah
        // diblokir oleh gateway (dia dijaga batas spamnya sendiri + approval
        // admin, jadi tidak mungkin menambah saldo otomatis).
        if (in_array($validated['method'], Topup::GATEWAY_METHODS, true)) {
            $hanging = $this->activeTopupsQuery($request, $student)
                ->where('payment_method', $validated['method'])
                ->latest('id')
                ->first();

            if ($hanging !== null) {
                $metode = strtoupper((string) $hanging->payment_method);
                $pesan = 'Masih ada tagihan ' . $metode
                    . ' sebesar Rp ' . number_format((float) $hanging->amount, 0, ',', '.')
                    . ' (' . $hanging->order_id . ') yang belum selesai.';

                if ($hanging->canResumePayment()) {
                    $pesan .= ' Selesaikan dulu pembayaran tersebut, atau tunggu sampai '
                        . $hanging->expiresAt()->format('d M Y H:i')
                        . ' agar tagihan ditutup otomatis.';
                } else {
                    $pesan .= ' Tagihan ini dibuat sebelum fitur lanjut-bayar tersedia, '
                        . 'sehingga tidak bisa dibuka ulang. Tagihan akan ditutup otomatis pada '
                        . $hanging->expiresAt()->format('d M Y H:i') . '.';
                }

                // Beri jalan keluar: metode lain tetap bisa dipakai.
                $alternatif = collect(Topup::GATEWAY_METHODS)
                    ->reject(fn ($m) => $m === $validated['method'])
                    ->map(fn ($m) => strtoupper((string) $m))
                    ->push('TOPUP MANUAL')
                    ->implode(' / ');

                $pesan .= ' Anda tetap bisa memakai metode lain (' . $alternatif . ') '
                    . 'bila ingin melanjutkan sekarang.';

                return redirect()
                    ->route('parent.topup.history')
                    ->with('error', $pesan);
            }
        }

        // FAIL-CLOSED: pembayaran online belum tersedia bila kredensial gateway kosong.
        if ($validated['method'] === 'espay' && ! $this->onlinePaymentAvailable()) {
            return back()->with('error', 'Pembayaran online belum tersedia. Silakan gunakan topup manual (tunai ke kasir) atau hubungi admin.');
        }

        if ($validated['method'] === 'ipaymu' && ! app(IpaymuTopupService::class)->available()) {
            return back()->with('error', 'Pembayaran via iPaymu belum tersedia. Silakan gunakan metode lain atau hubungi admin.');
        }

        // Buat permintaan topup berstatus pending. Saldo TIDAK bertambah di sini;
        // penambahan saldo hanya dilakukan admin/kasir saat approve (atau callback
        // Midtrans bila key dikonfigurasi).
        // order_id wajib <= 20 karakter (batas ESPAY paymentId/order_id).
        $orderId = \App\Models\Topup::generateOrderId((int) $student->id);

        $topup = new Topup();
        $topup->order_id = $orderId;
        $topup->student_id = $student->id;
        $topup->parent_id = $request->user()->id;
        $topup->amount = (float) $validated['amount'];
        $topup->payment_method = $validated['method'];
        $topup->status = 'pending';
        $topup->save();

        // TOPUP MANUAL: ortu langsung diarahkan ke halaman konfirmasi yang
        // menampilkan rincian pengajuan + nomor rekening sekolah + tombol
        // WhatsApp untuk mengirim bukti transfer. Saldo BELUM bertambah.
        if ($validated['method'] === 'pending_manual') {
            return redirect()->route('parent.topup.confirm', $topup);
        }

        // IPAYMU: buat transaksi di iPaymu lalu redirect ke halaman bayar resmi.
        // Bila gagal: hapus baris pending (tanpa jejak saldo) + kembali ke form.
        if ($validated['method'] === 'ipaymu') {
            $payment = app(IpaymuTopupService::class)->createPayment($topup);

            if ($payment === null) {
                $topup->delete();

                return back()->with('error', 'Gagal membuat pembayaran iPaymu. Silakan coba lagi atau gunakan metode lain.');
            }

            // SIMPAN URL-nya. Tanpa ini, ortu yang menekan "kembali" dari
            // halaman QRIS/VA kehilangan tagihannya untuk selamanya.
            $topup->payment_url = $payment['url'];
            $topup->gateway_session_id = $payment['session_id'] ?? null;
            $topup->save();

            return redirect()->away($payment['url']);
        }

        // ESPAY: halaman pembayaran Embed Kit resmi (iframe).
        // URL iframe dibangun server-side mengikuti algoritma SGOSignature
        // (docs embedkit): signature = SHA1(paymentId + '590' + key), lalu
        // parameter key/paymentId/backUrl ditambahkan — persis seperti yang
        // dilakukan JS kit, tapi tanpa ketergantungan JS eksternal.
        $kitBase = rtrim((string) config('kantin.espay.kit_url'), '/');
        $paymentId = $topup->order_id;
        $key = (string) config('kantin.espay.api_key');
        $signature = strtoupper(sha1($paymentId . '590' . $key));

        $iframeUrl = $kitBase
            . '/plugin/merchantkey/'
            . '?signature=' . urlencode($signature)
            . '&domain=' . urlencode(request()->getHost())
            . '&' . http_build_query([
                'key' => $key,
                'paymentId' => $paymentId,
                'backUrl' => route('parent.topup.history'),
            ]);

        // Simpan URL iframe agar tagihan bisa dibuka ulang dari riwayat.
        $topup->payment_url = $iframeUrl;
        $topup->save();

        return response()->view('parent.espay-redirect', [
            'iframeUrl' => $iframeUrl,
            'paymentId' => $paymentId,
            'backUrl' => route('parent.topup.history'),
        ]);
    }

    /**
     * LANJUTKAN PEMBAYARAN — antar ortu kembali ke halaman bayar gateway yang sama.
     *
     * Tidak membuat transaksi baru: hanya membuka ulang URL yang tersimpan saat
     * tagihan dibuat. Ini yang dulu hilang sehingga ortu yang menekan "kembali"
     * dari QRIS/VA kehilangan tagihannya.
     *
     * Ownership ditegakkan dua lapis: tagihan harus milik ortu ini DAN siswa
     * harus milik ortu ini. Selain itu 403 — URL pembayaran tidak boleh bisa
     * ditebak orang lain.
     */
    public function resumePayment(Request $request, Topup $topup)
    {
        abort_unless((int) $topup->parent_id === (int) $request->user()->id, 403,
            'Anda tidak berhak mengakses tagihan ini.');

        $student = $topup->student;
        abort_if($student === null, 404);
        $this->ensureOwns($student);

        if ($topup->status !== Topup::STATUS_PENDING) {
            return redirect()->route('parent.topup.history')
                ->with('error', 'Tagihan ' . $topup->order_id . ' sudah tidak menunggu pembayaran.');
        }

        if ($topup->isExpired()) {
            return redirect()->route('parent.topup.history')
                ->with('error', 'Tagihan ' . $topup->order_id . ' sudah lewat masa berlaku. '
                    . 'Silakan buat tagihan baru.');
        }

        // Tagihan lama (dibuat sebelum kolom payment_url ada) tidak punya
        // tautan tersimpan. Daripada menyuruh ortu menunggu 24 jam lalu
        // membuang tagihannya, kita BANGKITKAN ULANG tautannya:
        //  - Espay: URL iframe dibangun dari order_id + key, tanpa API call.
        //  - iPaymu: minta sesi bayar untuk referenceId yang SAMA.
        // referenceId tetap order_id, jadi callback & anti-replay tetap
        // mengenali tagihan ini — saldo tidak bisa masuk dua kali.
        if (! $topup->canResumePayment()) {
            $rebuilt = $this->rebuildPaymentUrl($topup);

            if ($rebuilt === null) {
                return redirect()->route('parent.topup.history')
                    ->with('error', 'Tautan pembayaran tagihan ' . $topup->order_id
                        . ' tidak bisa dibuka ulang saat ini. Silakan coba lagi beberapa saat, '
                        . 'atau tunggu tagihan ditutup otomatis ('
                        . ($topup->expiresAt()?->format('d M Y H:i') ?? '-') . ').');
            }

            $topup->payment_url = $rebuilt['url'];
            $topup->gateway_session_id = $rebuilt['session_id'] ?? $topup->gateway_session_id;
            $topup->save();
            $topup->refresh();
        }

        // Espay memakai halaman iframe internal, iPaymu redirect keluar.
        if ($topup->payment_method === 'espay') {
            return response()->view('parent.espay-redirect', [
                'iframeUrl' => $topup->payment_url,
                'paymentId' => $topup->order_id,
                'backUrl' => route('parent.topup.history'),
            ]);
        }

        return redirect()->away($topup->payment_url);
    }

    /**
     * Bangkitkan ulang URL pembayaran untuk tagihan yang tautannya hilang.
     *
     * @return array{url:string,session_id:?string}|null null bila gagal.
     */
    private function rebuildPaymentUrl(Topup $topup): ?array
    {
        if ($topup->payment_method === 'espay') {
            $kitBase = rtrim((string) config('kantin.espay.kit_url'), '/');
            $key = (string) config('kantin.espay.api_key');

            if ($kitBase === '' || $key === '') {
                Log::warning('rebuildPaymentUrl: kredensial Espay kosong.', [
                    'order_id' => $topup->order_id,
                ]);

                return null;
            }

            $signature = strtoupper(sha1($topup->order_id . '590' . $key));

            return [
                'url' => $kitBase
                    . '/plugin/merchantkey/'
                    . '?signature=' . urlencode($signature)
                    . '&domain=' . urlencode(request()->getHost())
                    . '&' . http_build_query([
                        'key' => $key,
                        'paymentId' => $topup->order_id,
                        'backUrl' => route('parent.topup.history'),
                    ]),
                'session_id' => null,
            ];
        }

        if ($topup->payment_method === 'ipaymu') {
            return app(IpaymuTopupService::class)->resumePayment($topup);
        }

        return null;
    }

    /**
     * Halaman konfirmasi topup manual: rincian pengajuan + rekening tujuan +
     * tombol WhatsApp kirim bukti transfer.
     *
     * OWNERSHIP: hanya ortu yang mengajukan (parent_id) DAN pemilik siswa
     * yang boleh melihat. Selain itu 403.
     */
    public function topupConfirm(Request $request, Topup $topup)
    {
        abort_unless((int) $topup->parent_id === (int) $request->user()->id, 403,
            'Anda tidak berhak mengakses pengajuan topup ini.');

        $student = $topup->student;
        abort_if($student === null, 404);

        $this->ensureOwns($student);

        return view('parent.topup-confirm', [
            'topup' => $topup,
            'student' => $student,
            'bank' => \App\Support\ManualTopup::bank(),
            'whatsappUrl' => $topup->whatsappUrl(),
        ]);
    }

    /** Riwayat pengajuan topup ortu. */
    public function topupHistory(Request $request)
    {
        $topups = Topup::with('student')
            ->where('parent_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return view('parent.topup-history', [
            'topups' => $topups,
            'bank' => \App\Support\ManualTopup::bank(),
        ]);
    }

    // ---------------------------------------------------------------------
    // MULTI-ANAK: klaim anak lain dari dalam dashboard
    // ---------------------------------------------------------------------

    public function showClaimChild()
    {
        return view('parent.claim-child');
    }

    public function claimChild(ParentClaimRequest $request)
    {
        $student = $request->verifyClaim();

        $userId = $request->user()->id;

        // FASE 4: verifikasi 3 data sudah membuktikan ortu bersangkutan.
        // Bila NIS belum tertaut siapa pun → tautkan ke akun ortu ini.
        // Bila sudah tertaut ke akun ortu LAIN → pindahkan ke akun ini? TIDAK.
        //   Verifikasi 3 data pembanding membuktikan ortu tahu NIS + tanggal
        //   lahir + 4 digit HP, jadi bila akun lamanya hasil registrasi Fase 2
        //   (mis. dulu dibuat dengan email yang sudah tidak dipakai), tautan
        //   boleh dipindah — tetapi HANYA dari akun portal, bukan dari akun
        //   ber-password milik orang lain (fail-closed, tidak pernah menimpa).
        DB::transaction(function () use ($student, $userId) {
            $locked = Student::whereKey($student->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->user_id === (int) $userId) {
                throw ValidationException::withMessages([
                    'nis' => 'Anak ini sudah ada di daftar Anda.',
                ]);
            }

            if (! is_null($locked->user_id)) {
                throw ValidationException::withMessages([
                    'nis' => 'NIS ini sudah tertaut ke akun orang tua lain.',
                ]);
            }

            $locked->user_id = $userId;
            $locked->save();
        });

        return redirect()->route('parent.dashboard', ['child_id' => $student->id])
            ->with('success', 'Berhasil menambahkan anak: ' . $student->name . '.');
    }

    // ---------------------------------------------------------------------
    // PROFIL: nama tampilan (opsional) & password opsional
    // ---------------------------------------------------------------------

    public function showProfile(Request $request)
    {
        return view('parent.profile', ['user' => $request->user()]);
    }

    /**
     * FASE 4: ganti email DIHAPUS dari portal. Akun portal tidak memakai
     * email sama sekali (email tetap, sintetis, tidak dapat menerima surat).
     * Yang bisa diubah hanya nama tampilan anak/ortu.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ], [
            'name.required' => 'Nama wajib diisi.',
        ]);

        $user->name = $validated['name'];
        $user->save();

        return back()->with('status', 'Nama berhasil diperbarui.');
    }

    // ---------------------------------------------------------------------
    // Helper
    // ---------------------------------------------------------------------

    /**
     * OWNERSHIP CHECK: pastikan siswa milik ortu yang login.
     * Bila bukan → 403 (bukan 404, supaya jelas ini masalah izin).
     */
    /**
     * Query dasar tagihan AKTIF yang menjadi tanggung jawab AKUN ORTU INI.
     *
     * ISOLASI PER ORTU: hasilnya SELALU dibatasi `parent_id` milik user yang
     * login DAN `student_id` siswa yang dipilih. Kunci topup / batas spam satu
     * orang tua tidak boleh merambat ke siswa lain, ke anak lain, maupun ke
     * akun orang tua lain. Semua pengecekan kunci WAJIB lewat helper ini agar
     * tidak ada query yang lupa memasang batas kepemilikan.
     *
     * Tagihan yang sudah lewat masa berlaku tidak dihitung (akan ditutup
     * otomatis oleh kantin:expire-gateway-topups).
     */
    private function activeTopupsQuery(Request $request, Student $student)
    {
        return Topup::query()
            ->where('student_id', $student->id)
            ->where('parent_id', $request->user()->id)
            ->where('status', Topup::STATUS_PENDING)
            ->where('created_at', '>', now()->subMinutes(
                (int) config('kantin.parent_portal.topup_expiry_minutes', 1440)
            ));
    }

    private function ensureOwns(Student $student): void
    {
        abort_unless(
            (int) $student->user_id === (int) auth()->id(),
            403,
            'Anda tidak berhak mengakses data siswa ini.'
        );
    }

    /**
     * Pembayaran online tersedia hanya bila kredensial Espay & iPaymu terisi.
     *
     * CATATAN 2026-10-19: Espay memakai DUA key — api_key untuk Embed Kit dan
     * signature_key untuk REST API. Keduanya wajib ada agar alur bayar tidak
     * berakhir dengan Check Status gagal (IRF Signature Error).
     */
    private function onlinePaymentAvailable(): bool
    {
        $espayReady = ! empty(config('kantin.espay.comm_code'))
            && ! empty(config('kantin.espay.api_key'))
            && ! empty(config('kantin.espay.signature_key'));

        return $espayReady;
    }
}
