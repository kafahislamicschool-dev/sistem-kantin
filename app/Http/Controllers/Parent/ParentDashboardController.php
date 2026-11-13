<?php

namespace App\Http\Controllers\Parent;

use App\Contracts\TopupGateway;
use App\Http\Controllers\Controller;
use App\Http\Requests\ParentClaimRequest;
use App\Models\Student;
use App\Models\Topup;
use App\Services\DokuTopupService;
use App\Services\Gateways\DokuSnapGateway;
use App\Services\Gateways\TopupGatewayManager;
use App\Support\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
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
            // METODE YANG BOLEH DIPILIH = gabungan dua syarat:
            //  1. diaktifkan admin (toggle di menu Setting), DAN
            //  2. siap dipakai secara teknis (kredensial gateway terisi).
            // Syarat 2 mencegah ortu memilih Doku yang kredensialnya kosong —
            // ujungnya tagihan menggantung yang tidak pernah bisa dikredit.
            // Syarat 1 yang menegakkan kehendak admin: metode yang dimatikan
            // tidak pernah sampai ke layar, sekalipun kredensialnya lengkap.
            'allowedMethods' => $this->allowedTopupMethods(),
            // Bank VA yang boleh dipilih ortu. Kosong = tidak ada bank siap
            // pakai; view akan menyembunyikan pemilih bank dan gateway memakai
            // channel default dari env (perilaku lama).
            'allowedBanks' => $this->allowedBanks(),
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
            // Daftar metode TIDAK ditulis ulang di sini (dulu `in:pending_manual,doku`)
            // supaya menambah metode ke-4/5 tidak perlu menyunting aturan ini.
            'method' => ['required', 'string', Rule::in(PaymentMethod::all())],
            // Bank VA. Opsional: tagihan lama / klien yang belum mengirim
            // bank tetap jalan dengan channel default env.
            'bank' => ['nullable', 'string'],
        ], [
            'amount.min' => 'Nominal topup minimal Rp ' . number_format($min, 0, ',', '.') . '.',
            'amount.max' => 'Nominal topup maksimal Rp ' . number_format($max, 0, ',', '.') . '.',
            'method.in' => 'Metode pembayaran tidak dikenal.',
        ]);

        // BANK: hanya channel yang benar-benar ditawarkan yang diterima.
        // Request langsung dengan channel sembarang ditolak di sini, bukan
        // diteruskan ke DOKU (yang akan menjawab error yang membingungkan).
        $bank = trim((string) ($validated['bank'] ?? ''));

        if ($bank !== '') {
            if (! array_key_exists($bank, $this->allowedBanks())) {
                return back()->withInput()->with('error',
                    'Bank yang dipilih tidak tersedia. Silakan pilih bank lain.');
            }
        } else {
            // Tanpa pilihan eksplisit → bank pertama yang tersedia, supaya
            // kolom gateway_channel selalu terisi dan Check Status tidak
            // menebak-nebak.
            $bank = (string) (array_key_first($this->allowedBanks()) ?? '');
        }

        // GERBANG TOGGLE ADMIN — lapis kedua setelah validasi.
        //
        // Metode yang NONAKTIF harus ditolak di server, bukan sekadar
        // disembunyikan dari halaman. Tanpa ini, ortu yang menyimpan halaman
        // lama (radio Doku masih terlihat) atau yang mengirim request langsung
        // tetap bisa membuat tagihan lewat metode yang sudah dimatikan admin.
        if (! PaymentMethod::isEnabled($validated['method'])) {
            return back()
                ->withInput()
                ->with('error', 'Metode pembayaran ' . PaymentMethod::label($validated['method'])
                    . ' sedang dinonaktifkan admin. Silakan pilih metode lain.');
        }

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
        // menggantung ikut mengunci gateway lain DAN topup manual — padahal manual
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

                // Beri jalan keluar: metode lain yang MASIH AKTIF tetap bisa dipakai.
                // Dulu daftarnya disusun manual (`push('TOPUP MANUAL')`), sehingga
                // bisa menyarankan metode yang justru sudah dimatikan admin.
                $alternatif = collect($this->allowedTopupMethods())
                    ->reject(fn ($m) => $m === $validated['method'])
                    ->map(fn ($m) => PaymentMethod::label((string) $m))
                    ->implode(' / ');

                if ($alternatif !== '') {
                    $pesan .= ' Anda tetap bisa memakai metode lain (' . $alternatif . ') '
                        . 'bila ingin melanjutkan sekarang.';
                }

                return redirect()
                    ->route('parent.topup.history')
                    ->with('error', $pesan);
            }
        }

        // FAIL-CLOSED: pembayaran online belum tersedia bila kredensial gateway kosong.
        // Dicek PER GATEWAY yang dipilih (semua metode punya ketersediaan sendiri).
        $gateway = $this->gatewayService($validated['method']);

        if ($gateway !== null && ! $gateway->available()) {
            return back()->with('error', 'Pembayaran online belum tersedia. Silakan gunakan topup manual (tunai ke kasir) atau hubungi admin.');
        }

        // Buat permintaan topup berstatus pending. Saldo TIDAK bertambah di sini;
        // penambahan saldo hanya dilakukan admin/kasir saat approve (atau callback
        // gateway bila key dikonfigurasi).
        // order_id wajib <= 20 karakter (aman untuk semua gateway).
        $orderId = \App\Models\Topup::generateOrderId((int) $student->id);

        $topup = new Topup();
        $topup->order_id = $orderId;
        $topup->student_id = $student->id;
        $topup->parent_id = $request->user()->id;
        $topup->amount = (float) $validated['amount'];
        $topup->payment_method = $validated['method'];
        $topup->status = 'pending';
        // Simpan bank SEBELUM createPayment: Check Status, notifikasi, dan
        // halaman bayar semuanya butuh channel yang sama dengan saat VA
        // dibuat. Tanpa ini tagihan menggantung tanpa jejak bank.
        if ($bank !== '') {
            $topup->gateway_channel = $bank;
        }
        $topup->save();

        // TOPUP MANUAL: ortu langsung diarahkan ke halaman konfirmasi yang
        // menampilkan rincian pengajuan + nomor rekening sekolah + tombol
        // WhatsApp untuk mengirim bukti transfer. Saldo BELUM bertambah.
        if ($validated['method'] === 'pending_manual') {
            return redirect()->route('parent.topup.confirm', $topup);
        }

        // GATEWAY: buat sesi bayar lalu redirect ke halaman checkout gateway.
        // Bila gagal: hapus baris pending (tanpa jejak saldo) + kembali ke form.
        $payment = $gateway?->createPayment($topup);

        if ($payment === null) {
            $topup->delete();

            return back()->with('error', 'Gagal membuat pembayaran. Silakan coba lagi atau gunakan metode lain.');
        }

        // SIMPAN URL-nya. Tanpa ini, ortu yang menekan "kembali" dari halaman
        // pembayaran kehilangan tagihannya.
        $topup->payment_url = $payment['url'];
        $topup->gateway_session_id = $payment['session_id'] ?? null;
        // Request-Id DOKU: satu-satunya kunci yang diterima Check Status.
        // Tanpa ini callback tidak bisa diverifikasi dan saldo tidak akan masuk.
        if (array_key_exists('request_id', $payment)) {
            $topup->gateway_request_id = $payment['request_id'];
        }
        $topup->save();

        // GATEWAY DIRECT (SNAP): tidak ada halaman checkout pihak ketiga dan
        // tidak ada tombol "kembali" dari sana. Ortu dibawa ke halaman bayar
        // MILIK KITA yang menampilkan nomor VA dan memantau pembayaran sendiri.
        if (! empty($payment['direct'])) {
            return redirect()->route('parent.topup.pay', $topup);
        }

        return redirect()->away($payment['url']);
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

        // DOKU tidak mengirim notification (terbukti 2026-11-07). Sebelum
        // menyuruh ortu membayar lagi, tanyakan dulu ke Check Status: kalau
        // ternyata sudah lunas, uangnya masuk sekarang, bukan hilang.
        if ($topup->payment_method === DokuTopupService::METHOD) {
            // Lewat kontrak, bukan kelas konkret: saat mode berganti ke SNAP,
            // blok ini tidak perlu diubah.
            $this->gatewayService(DokuTopupService::METHOD)?->syncFromStatus($topup);
            $topup->refresh();
        }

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
        // Gateway: minta sesi bayar baru untuk order_id yang SAMA.
        // reference_id tetap order_id, jadi callback & anti-replay tetap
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
            if (array_key_exists('request_id', $rebuilt) && $rebuilt['request_id']) {
                $topup->gateway_request_id = $rebuilt['request_id'];
            }
            $topup->save();
            $topup->refresh();

            if (! empty($rebuilt['direct'])) {
                return redirect()->route('parent.topup.pay', $topup);
            }
        }

        // Gateway direct (SNAP): nomor VA ditampilkan halaman kita sendiri.
        if ($topup->payment_method === DokuTopupService::METHOD
            && trim((string) $topup->gateway_session_id) !== '') {
            return redirect()->route('parent.topup.pay', $topup);
        }

        // Gateway selalu redirect keluar ke halaman checkout-nya.
        return redirect()->away($topup->payment_url);
    }

    /**
     * Halaman bayar VA milik aplikasi (gateway direct/SNAP).
     *
     * MENGAPA ADA: halaman "How to Pay" DOKU tidak punya tautan kembali ke
     * portal. Tanpa halaman ini ortu terdampar di situs DOKU setelah membayar
     * dan saldo baru masuk ketika dia kebetulan membuka riwayat.
     */
    public function showPayment(Request $request, Topup $topup)
    {
        abort_unless((int) $topup->parent_id === (int) $request->user()->id, 403,
            'Anda tidak berhak mengakses tagihan ini.');

        $student = $topup->student;
        abort_if($student === null, 404);
        $this->ensureOwns($student);

        // Cek sekali saat halaman dibuka: ortu mungkin baru kembali dari bank.
        if ($topup->status === Topup::STATUS_PENDING) {
            try {
                $this->gatewayService(DokuTopupService::METHOD)?->syncFromStatus($topup);
                $topup->refresh();
            } catch (\Throwable $e) {
                \Log::warning('SNAP sync saat buka halaman bayar gagal: ' . $e->getMessage(), [
                    'order_id' => $topup->order_id,
                ]);
            }
        }

        return view('parent.topup-pay', [
            'topup' => $topup,
            'student' => $student,
            'vaNumber' => trim((string) $topup->gateway_session_id),
            'bankLabel' => DokuSnapGateway::selectableChannels()[$topup->gateway_channel] ?? 'Virtual Account',
            'statusUrl' => route('parent.topup.status', $topup),
            'dashboardUrl' => route('parent.dashboard', ['child_id' => $student->id]),
            'howToPay' => (string) $topup->payment_url,
        ]);
    }

    /**
     * Polling status untuk halaman bayar.
     *
     * Sengaja memanggil syncFromStatus() (Check Status ke DOKU) alih-alih
     * hanya membaca kolom status: DOKU tidak mengirim notification untuk VA,
     * jadi kolom status hanya berubah kalau ada yang menanyakannya.
     */
    public function paymentStatus(Request $request, Topup $topup)
    {
        abort_unless((int) $topup->parent_id === (int) $request->user()->id, 403);

        if ($topup->status === Topup::STATUS_PENDING && ! $topup->isExpired()) {
            try {
                $this->gatewayService(DokuTopupService::METHOD)?->syncFromStatus($topup);
            } catch (\Throwable $e) {
                \Log::warning('SNAP poll status gagal: ' . $e->getMessage(), [
                    'order_id' => $topup->order_id,
                ]);
            }
        }

        $topup->refresh();

        return response()->json([
            'status' => $topup->status,
            'paid' => $topup->status === Topup::STATUS_SUCCESS,
            'expired' => $topup->isExpired(),
            'balance' => (float) ($topup->student?->fresh()?->wallet_balance ?? 0),
        ]);
    }

    /**
     * Bangkitkan ulang URL pembayaran untuk tagihan yang tautannya hilang.
     *
     * @return array{url:string,session_id:?string}|null null bila gagal.
     */
    private function rebuildPaymentUrl(Topup $topup): ?array
    {
        return $this->gatewayService((string) $topup->payment_method)?->resumePayment($topup);
    }

    /**
     * Pulihkan pembayaran DOKU yang notification-nya tidak pernah datang.
     *
     * Dipanggil saat ortu membuka riwayat top-up — yaitu halaman yang justru
     * dibuka kembali setelah kembali dari halaman bayar DOKU. Untuk setiap
     * tagihan DOKU yang masih menunggu, Check Status ditanyakan sekali.
     *
     * Dibatasi jumlahnya supaya membuka riwayat tidak memicu puluhan request
     * keluar, dan dilewati sepenuhnya bila DOKU sedang tidak dikonfigurasi.
     */
    private function syncPendingDokuTopups(int $parentId): void
    {
        $doku = $this->resolveGateway();

        if (! $doku instanceof TopupGateway || ! $doku->available()) {
            return;
        }

        $pending = Topup::where('parent_id', $parentId)
            ->where('payment_method', DokuTopupService::METHOD)
            ->where('status', Topup::STATUS_PENDING)
            ->latest()
            ->limit(5)
            ->get();

        foreach ($pending as $topup) {
            try {
                $doku->syncFromStatus($topup);
            } catch (\Throwable $e) {
                // Kegagalan satu tagihan tidak boleh menggagalkan halaman.
                \Log::warning('Doku sync dilewati: ' . $e->getMessage(), [
                    'order_id' => $topup->order_id,
                ]);
            }
        }
    }

    /**
     * Service gateway untuk sebuah metode, atau null bila metode bukan gateway.
     *
     * Satu tempat untuk memetakan metode → service, supaya penambahan gateway
     * berikutnya tidak perlu menyentuh tiga blok kode yang berbeda (submit,
     * resume, dan rebuild) dan tidak ada yang tertinggal.
     */
    /**
     * Selesaikan gateway untuk sebuah metode lewat kontrak TopupGateway.
     *
     * Mengembalikan null bila mode gateway salah konfigurasi, supaya jalur
     * tampilan tidak 500 hanya karena salah setelan.
     */
    private function gatewayService(string $method): TopupGateway|null
    {
        return match ($method) {
            DokuTopupService::METHOD => $this->resolveGateway(),
            default => null,
        };
    }

    /**
     * Bank VA yang boleh dipilih ortu: [kode channel => label].
     *
     * Sumber tunggalnya config kantin.doku.snap.channels (lewat gateway), jadi
     * menambah/mematikan bank tidak perlu menyentuh controller atau view.
     * Bila gateway tidak tersedia (kredensial kosong / mode non-SNAP), daftar
     * kosong — pemilih bank disembunyikan.
     *
     * @return array<string,string>
     */
    private function allowedBanks(): array
    {
        if (! PaymentMethod::isEnabled(DokuTopupService::METHOD)) {
            return [];
        }

        if (! class_exists(DokuSnapGateway::class)) {
            return [];
        }

        return DokuSnapGateway::selectableChannels();
    }

    /**
     * Selesaikan implementasi gateway dari TopupGatewayManager.
     *
     * Default-nya DOKU Checkout. Saat KANTIN_DOKU_MODE=snap dan gateway SNAP
     * sudah ada, hanya manager yang berubah — seluruh controller ini tetap
     * memakai kontrak yang sama.
     */
    private function resolveGateway(): ?TopupGateway
    {
        return app(TopupGatewayManager::class)->tryResolve();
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
        $this->syncPendingDokuTopups($request->user()->id);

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

        // FASE 4 + ATURAN KETAT NOMOR ORTU (2026-11-07):
        // Verifikasi 3 data membuktikan ortu tahu data anak, TAPI itu belum
        // cukup untuk menggabungkan anak ke akun yang sudah ada. Anak hanya
        // boleh diklaim bila NOMOR HP-nya SAMA dengan nomor HP anak yang
        // sudah terdaftar di akun ortu ini. Alasannya: nomor HP orang tua
        // adalah identitas keluarga — dua anak dengan nomor berbeda berarti
        // dua keluarga berbeda, dan menggabungkannya membuat satu akun bisa
        // melihat saldo & tagihan keluarga lain.
        //
        // Bila sudah tertaut ke akun ortu LAIN → tolak (fail-closed),
        // tidak pernah menimpa tautan milik orang lain.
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

            // ATURAN KETAT: nomor HP anak yang diklaim HARUS sama dengan nomor
            // HP minimal satu anak yang sudah terdaftar di akun ini.
            $registeredPhones = Student::query()
                ->where('user_id', $userId)
                ->whereNotNull('phone')
                ->pluck('phone')
                ->map(fn ($p) => $this->normalizePhone((string) $p))
                ->filter()
                ->unique();

            if ($registeredPhones->isEmpty()) {
                // Akun tanpa nomor terdaftar: tidak ada pembanding, jadi tidak
                // ada dasar untuk menolak maupun menerima. Fail-closed.
                throw ValidationException::withMessages([
                    'nis' => 'Akun Anda belum punya nomor HP terdaftar. Hubungi admin kantin untuk melengkapi data.',
                ]);
            }

            $candidatePhone = $this->normalizePhone((string) $locked->phone);

            if ($candidatePhone === '' || ! $registeredPhones->contains($candidatePhone)) {
                throw ValidationException::withMessages([
                    'nis' => 'Nomor HP anak ini berbeda dengan nomor HP yang terdaftar di akun Anda. '
                        . 'Anak hanya bisa ditambahkan bila nomor HP orang tuanya sama. '
                        . 'Hubungi admin kantin bila nomor HP perlu diperbaiki.',
                ]);
            }

            $locked->user_id = $userId;
            $locked->save();
        });

        // JEJAK AUDIT: penggabungan anak ke akun ortu harus bisa ditelusuri.
        \App\Services\ActivityLogger::record('parent_child_claimed', $student, [
            'student_id' => $student->id,
            'parent_user_id' => $userId,
            'note' => 'Anak ditambahkan ke akun ortu (nomor HP cocok).',
        ]);

        return redirect()->route('parent.dashboard', ['child_id' => $student->id])
            ->with('success', 'Berhasil menambahkan anak: ' . $student->name . '.');
    }

    /**
     * Normalisasi nomor HP untuk perbandingan: hanya digit, awalan 62 → 0.
     * Dipakai HANYA untuk mencocokkan nomor ortu antar anak (bukan untuk
     * autentikasi), jadi bentuk 0812… dan 62812… dianggap sama.
     */
    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === null || $digits === '') {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits;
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
     * Pembayaran online tersedia hanya bila kredensial Doku terisi lengkap.
     *
     * Doku butuh client_id dan secret_key (signature + Check Status). Bila salah
     * satu kosong, alur bayar akan berakhir dengan tagihan yang tidak pernah
     * bisa dikredit — jadi dinonaktifkan (fail-closed).
     */
    private function onlinePaymentAvailable(): bool
    {
        $gateway = $this->resolveGateway();

        return $gateway instanceof TopupGateway && $gateway->available();
    }

    /**
     * Metode topup yang boleh DIPILIH ortu di form pengajuan.
     *
     * Hasilnya irisan dua syarat, dan keduanya sengaja dipisah:
     *  1. `PaymentMethod::isEnabled()` — kehendak admin (toggle di Setting).
     *     Metode yang dimatikan TIDAK PERNAH masuk daftar ini.
     *  2. Kesiapan teknis per gateway. Doku butuh client_id + secret_key;
     *     tanpa itu halaman bayar tidak bisa dibuat dan tagihan akan
     *     menggantung. Transfer manual tidak butuh kredensial apa pun.
     *
     * Kalau hasilnya kosong (semua metode dimatikan admin), daftar ini
     * KOSONG — portal menampilkan "belum ada metode pembayaran aktif".
     * Sengaja tidak ada fallback ke transfer manual: menyalakan metode yang
     * sudah dimatikan admin berarti melanggar toggle itu sendiri.
     *
     * @return list<string>
     */
    private function allowedTopupMethods(): array
    {
        return array_values(array_filter(
            PaymentMethod::enabled(),
            fn (string $method) => match ($method) {
                DokuTopupService::METHOD => $this->onlinePaymentAvailable(),
                default => true, // transfer manual: tanpa syarat teknis
            }
        ));
    }
}
