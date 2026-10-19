<x-parent title="Beranda" header="Beranda">
    @if(!$selected)
        {{-- Belum ada anak ter-link --}}
        <div class="bg-white rounded-3xl shadow-sm p-6 text-center">
            <div class="w-16 h-16 mx-auto bg-sky-50 rounded-full flex items-center justify-center">
                <svg class="w-8 h-8 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
            </div>
            <h2 class="mt-4 font-black text-gray-900">Belum Ada Data Anak</h2>
            <p class="text-sm text-gray-500 mt-1">Hubungkan akun Anda dengan data anak untuk mulai memantau saldo & jajan.</p>
            <a href="{{ route('parent.claim-child') }}" class="tap mt-4 inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-[#1A9BD5] text-white font-bold shadow-lg active:scale-[0.98] transition">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                Klaim Anak
            </a>
        </div>
    @else
        {{-- FASE 4: banner "Email Anda belum diverifikasi" DIHAPUS.
             Akun portal tidak memakai email sama sekali, jadi tidak ada
             status verifikasi yang perlu ditampilkan. --}}

        {{-- KARTU SALDO (read-only, tampil besar) --}}
        <div class="rounded-3xl p-6 bg-gradient-to-br from-[#1A9BD5] to-blue-700 text-white shadow-xl">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-widest text-white/70">Sisa Saldo</p>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $selected->status === 'active' ? 'bg-white/20 text-white' : 'bg-rose-500/90 text-white' }}">
                    {{ $selected->status === 'active' ? 'Aktif' : strtoupper($selected->status) }}
                </span>
            </div>
            <p class="mt-2 text-4xl font-black tabular-nums tracking-tight leading-none">
                <span class="text-xl align-top font-bold opacity-80">Rp</span> {{ number_format((float) $selected->wallet_balance, 0, ',', '.') }}
            </p>
            <div class="mt-4 pt-4 border-t border-white/20 flex items-center justify-between">
                <div>
                    <p class="font-black leading-tight">{{ $selected->name }}</p>
                    <p class="text-xs text-white/70 font-medium">
                        NIS {{ $selected->nis }}
                        @if($selected->schoolClass) &middot; {{ $selected->schoolClass->name }} @endif
                    </p>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-white/60">Read-only</span>
            </div>
        </div>

        {{-- TAGIHAN BELUM DIBAYAR: ditampilkan di beranda supaya ortu tidak
             perlu mencari ke riwayat. Hanya tagihan yang masih dalam masa
             berlaku; setelah 24 jam tagihan ditutup otomatis dan hilang dari
             sini, ortu tinggal membuat tagihan baru. --}}
        @if(isset($unpaidTopups) && $unpaidTopups->isNotEmpty())
            <div class="mt-4 space-y-3">
                @foreach($unpaidTopups as $unpaid)
                    <div class="bg-sky-50 border border-sky-200 rounded-3xl p-5">
                        <div class="flex items-start gap-3">
                            <span class="w-10 h-10 shrink-0 rounded-2xl bg-white flex items-center justify-center shadow-sm">
                                <svg class="w-5 h-5 text-sky-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                            </span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] font-black uppercase tracking-widest text-sky-500">Tagihan Belum Dibayar</p>
                                <p class="mt-0.5 text-xl font-black text-sky-900 tabular-nums">
                                    Rp {{ number_format((float) $unpaid->amount, 0, ',', '.') }}
                                </p>
                                <p class="text-xs font-medium text-sky-700 mt-0.5">
                                    {{ $unpaid->payment_method === 'espay' ? 'Espay' : 'iPaymu' }}
                                    &middot; {{ $unpaid->order_id }}
                                </p>
                                @if($unpaid->expiresAt())
                                    <p class="text-xs font-bold text-sky-600 mt-1">
                                        Berlaku sampai {{ $unpaid->expiresAt()->format('d M Y, H:i') }}
                                    </p>
                                @endif
                                <p class="text-[11px] font-medium text-sky-600/80 mt-1">
                                    Saldo masuk otomatis setelah pembayaran terverifikasi. Tidak perlu konfirmasi ke admin.
                                </p>
                                {{-- Tombol utama: langsung ke QRIS/VA yang sama. --}}
                                @if($unpaid->canResumePayment())
                                    <a href="{{ route('parent.topup.resume', $unpaid) }}"
                                       class="tap mt-3 inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-sky-600 text-white text-xs font-black uppercase tracking-wider shadow active:scale-[0.98] transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                                        Lanjutkan Pembayaran
                                    </a>
                                @else
                                    <a href="{{ route('parent.topup.history') }}"
                                       class="tap mt-3 inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-sky-600 text-white text-xs font-black uppercase tracking-wider shadow active:scale-[0.98] transition">
                                        Lihat Tagihan
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- AKSI CEPAT --}}
        <div class="mt-4 grid grid-cols-2 gap-3">
            <a href="{{ route('parent.transactions', $selected) }}" class="tap bg-white rounded-3xl shadow-sm p-4 flex flex-col items-start gap-2 active:scale-[0.98] transition">
                <span class="w-10 h-10 rounded-2xl bg-sky-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                </span>
                <span class="font-black text-sm text-gray-900">Struk Jajan</span>
                <span class="text-xs text-gray-400 font-medium">Riwayat pembelian</span>
            </a>
            <a href="{{ route('parent.topup', $selected) }}" class="tap bg-white rounded-3xl shadow-sm p-4 flex flex-col items-start gap-2 active:scale-[0.98] transition">
                <span class="w-10 h-10 rounded-2xl bg-emerald-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <span class="font-black text-sm text-gray-900">Ajukan Topup</span>
                <span class="text-xs text-gray-400 font-medium">Isi saldo anak</span>
            </a>
            <a href="{{ route('parent.balance', $selected) }}" class="tap bg-white rounded-3xl shadow-sm p-4 flex flex-col items-start gap-2 active:scale-[0.98] transition">
                <span class="w-10 h-10 rounded-2xl bg-violet-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                </span>
                <span class="font-black text-sm text-gray-900">Mutasi Saldo</span>
                <span class="text-xs text-gray-400 font-medium">Riwayat saldo</span>
            </a>
            <a href="{{ route('parent.topup.history') }}" class="tap bg-white rounded-3xl shadow-sm p-4 flex flex-col items-start gap-2 active:scale-[0.98] transition">
                <span class="w-10 h-10 rounded-2xl bg-amber-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <span class="font-black text-sm text-gray-900">Riwayat Topup</span>
                <span class="text-xs text-gray-400 font-medium">Status pengajuan</span>
            </a>
        </div>

        {{-- MULTI ANAK --}}
        @if($children->count() > 1)
            <div class="mt-5">
                <h2 class="text-sm font-black text-gray-500 uppercase tracking-wider px-1 mb-2">Anak Lainnya</h2>
                <div class="space-y-2">
                    @foreach($children as $child)
                        @continue($child->id === $selected->id)
                        <a href="{{ route('parent.dashboard', ['child_id' => $child->id]) }}" class="tap block bg-white rounded-2xl shadow-sm p-4 flex items-center justify-between active:scale-[0.99] transition">
                            <div class="min-w-0">
                                <p class="font-bold text-gray-900 truncate">{{ $child->name }}</p>
                                <p class="text-xs text-gray-400 font-medium">NIS {{ $child->nis }}@if($child->schoolClass) &middot; {{ $child->schoolClass->name }}@endif</p>
                            </div>
                            <span class="font-black text-[#1A9BD5] tabular-nums shrink-0">Rp {{ number_format((float) $child->wallet_balance, 0, ',', '.') }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <a href="{{ route('parent.claim-child') }}" class="tap mt-5 w-full flex items-center justify-center gap-2 py-3.5 rounded-2xl border-2 border-dashed border-gray-300 text-gray-500 font-bold active:scale-[0.99] transition">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            Klaim Anak Lain
        </a>
    @endif
</x-parent>
