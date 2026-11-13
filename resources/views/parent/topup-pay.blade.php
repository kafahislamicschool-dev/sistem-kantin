<x-parent title="Pembayaran Virtual Account" header="Selesaikan Pembayaran">
    {{-- Halaman ini MENGGANTIKAN halaman "How to Pay" DOKU sebagai halaman
         utama. Alasannya: halaman DOKU tidak punya tombol kembali ke portal,
         sehingga ortu terdampar setelah membayar dan saldo baru masuk saat
         dia kebetulan membuka riwayat top-up. Di sini nomor VA ditampilkan
         sendiri dan pembayaran dipantau otomatis. --}}
    <div x-data="vaPay()" x-init="start()">

        {{-- ============ BELUM DIBAYAR ============ --}}
        <div x-show="!paid && !expired">
            <a href="{{ $dashboardUrl }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                Kembali ke Dashboard
            </a>

            <div class="rounded-3xl p-5 bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-lg text-center">
                <div class="w-14 h-14 mx-auto rounded-full bg-white/20 flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </div>
                <p class="mt-3 font-black text-xl leading-tight">Menunggu Pembayaran</p>
                <p class="mt-1 text-sm text-white/85 font-medium">
                    Transfer ke nomor Virtual Account di bawah ini. Saldo masuk otomatis — halaman ini tidak perlu di-refresh.
                </p>
            </div>

            {{-- NOMOR VA — elemen utama halaman --}}
            <div class="mt-4 bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                    <p class="text-[11px] font-black uppercase tracking-widest text-gray-400">Virtual Account</p>
                    <span class="text-[11px] font-black uppercase tracking-wider text-white bg-gray-800 rounded-full px-2.5 py-0.5">{{ $bankLabel }}</span>
                </div>
                <div class="px-5 py-5 text-center">
                    <p class="text-gray-400 text-[11px] font-bold uppercase tracking-widest">Nomor Virtual Account</p>
                    <p class="mt-1 font-mono font-black text-2xl text-gray-900 tracking-wider break-all select-all">{{ $vaNumber }}</p>
                    <button type="button" @click="copy()" class="tap mt-3 inline-flex items-center gap-1.5 rounded-full bg-gray-900 text-white text-xs font-black uppercase tracking-wider px-4 py-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                        <span x-text="copied ? 'Tersalin' : 'Salin'"></span>
                    </button>
                    <p class="mt-3 text-xs text-gray-400 font-semibold">
                        Nominal harus tepat <span class="font-black text-gray-700">Rp {{ number_format((float) $topup->amount, 0, ',', '.') }}</span>
                    </p>
                </div>
                <dl class="divide-y divide-gray-100 text-sm border-t border-gray-100">
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <dt class="text-gray-500 font-semibold">Order ID</dt>
                        <dd class="font-mono font-bold text-gray-800 text-[12px] break-all text-right">{{ $topup->order_id }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <dt class="text-gray-500 font-semibold">Atas Nama</dt>
                        <dd class="font-bold text-gray-800 text-right">{{ $student->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <dt class="text-gray-500 font-semibold">Berlaku Sampai</dt>
                        <dd class="font-bold text-gray-800 text-right">{{ $topup->expiresAt()?->format('d M Y H:i') ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- PEMANTAU OTOMATIS --}}
            <div class="mt-4 rounded-2xl bg-blue-50 border border-blue-100 px-4 py-3 flex items-start gap-3">
                <span class="relative flex h-2.5 w-2.5 mt-1.5 shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-blue-500"></span>
                </span>
                <div>
                    <p class="text-sm font-bold text-blue-900">Memantau pembayaran…</p>
                    <p class="text-xs text-blue-700 font-medium mt-0.5">
                        Halaman ini mengecek otomatis ke bank. Begitu dana diterima, saldo langsung bertambah dan Anda diarahkan ke dashboard.
                    </p>
                </div>
            </div>

            @if ($howToPay !== '')
                <a href="{{ $howToPay }}" target="_blank" rel="noopener"
                   class="tap mt-4 block text-center text-xs font-bold text-gray-400 underline underline-offset-2">
                    Lihat panduan pembayaran {{ $bankLabel }} dari DOKU
                </a>
            @endif
        </div>

        {{-- ============ SUDAH DIBAYAR ============ --}}
        <div x-show="paid" x-cloak>
            <div class="rounded-3xl p-6 bg-gradient-to-br from-emerald-500 to-emerald-700 text-white shadow-lg text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-white/20 flex items-center justify-center">
                    <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                </div>
                <p class="mt-4 font-black text-2xl leading-tight">Pembayaran Berhasil</p>
                <p class="mt-2 text-sm text-white/85 font-medium">
                    Saldo <span class="font-bold text-white">{{ $student->name }}</span> sudah bertambah
                    <span class="font-black text-white">Rp {{ number_format((float) $topup->amount, 0, ',', '.') }}</span>.
                </p>
                <div class="mt-4 rounded-2xl bg-white/15 px-4 py-3">
                    <p class="text-[11px] font-black uppercase tracking-widest text-white/70">Saldo Sekarang</p>
                    <p class="mt-0.5 font-black text-2xl" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(balance)">—</p>
                </div>
            </div>

            <a href="{{ $dashboardUrl }}"
               class="tap mt-4 block text-center rounded-2xl bg-gray-900 text-white font-black text-sm uppercase tracking-wider px-5 py-4">
                Kembali ke Dashboard
            </a>
            <a href="{{ route('parent.topup.history') }}"
               class="tap mt-2 block text-center text-sm font-bold text-gray-500 py-3">
                Lihat Riwayat Topup
            </a>
        </div>

        {{-- ============ KEDALUWARSA ============ --}}
        <div x-show="expired && !paid" x-cloak>
            <div class="rounded-3xl p-6 bg-white border border-gray-200 shadow-sm text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-red-50 flex items-center justify-center">
                    <svg class="w-9 h-9 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </div>
                <p class="mt-4 font-black text-xl text-gray-900">Tagihan Kedaluwarsa</p>
                <p class="mt-1 text-sm text-gray-500 font-medium">
                    Nomor Virtual Account ini sudah tidak berlaku. Silakan buat tagihan baru.
                </p>
            </div>
            <a href="{{ route('parent.topup', ['student' => $student->id]) }}"
               class="tap mt-4 block text-center rounded-2xl bg-gray-900 text-white font-black text-sm uppercase tracking-wider px-5 py-4">
                Buat Tagihan Baru
            </a>
        </div>
    </div>

    <script>
        function vaPay() {
            return {
                paid: @js($topup->status === \App\Models\Topup::STATUS_SUCCESS),
                expired: @js($topup->isExpired() && $topup->status !== \App\Models\Topup::STATUS_SUCCESS),
                balance: {{ (float) ($student->wallet_balance ?? 0) }},
                copied: false,
                timer: null,

                start() {
                    if (this.paid || this.expired) return;
                    this.timer = setInterval(() => this.poll(), 5000);
                },

                async poll() {
                    try {
                        const r = await fetch(@js($statusUrl), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        });
                        if (!r.ok) return;
                        const d = await r.json();

                        if (d.paid) {
                            this.paid = true;
                            this.balance = d.balance;
                            clearInterval(this.timer);
                            // Beri jeda singkat agar ortu melihat konfirmasinya
                            // sebelum berpindah halaman.
                            setTimeout(() => { window.location = @js($dashboardUrl); }, 2500);
                            return;
                        }

                        if (d.expired) {
                            this.expired = true;
                            clearInterval(this.timer);
                        }
                    } catch (e) {
                        // Jaringan putus sesaat bukan alasan menghentikan pemantauan.
                    }
                },

                copy() {
                    const doCopy = (text) => {
                        if (navigator.clipboard && window.isSecureContext) {
                            navigator.clipboard.writeText(text).then(() => {
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            });
                        } else {
                            const ta = document.createElement('textarea');
                            ta.value = text;
                            ta.style.position = 'fixed';
                            ta.style.opacity = '0';
                            document.body.appendChild(ta);
                            ta.select();
                            document.execCommand('copy');
                            document.body.removeChild(ta);
                            this.copied = true;
                            setTimeout(() => this.copied = false, 2000);
                        }
                    };
                    doCopy(@js($vaNumber));
                },
            };
        }
    </script>
</x-parent>
