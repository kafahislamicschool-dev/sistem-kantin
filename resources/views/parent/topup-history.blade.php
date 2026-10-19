<x-parent title="Riwayat Topup" header="Riwayat Topup">
    <a href="{{ route('parent.dashboard') }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        Kembali
    </a>

    <h2 class="text-lg font-black text-gray-900 mb-1">Riwayat Pengajuan Topup</h2>
    <p class="text-sm text-gray-500 mb-4">Status semua permintaan isi saldo Anda.</p>

    @forelse($topups as $topup)
        @php
            $badge = match(true) {
                in_array($topup->status, ['success', 'paid', 'settlement']) => ['bg-emerald-100 text-emerald-700', 'Berhasil'],
                $topup->awaitingPayment() => ['bg-sky-100 text-sky-700', 'Belum Dibayar'],
                $topup->awaitingAdmin() => ['bg-amber-100 text-amber-700', 'Menunggu Admin'],
                $topup->status === 'expired' => ['bg-gray-200 text-gray-600', 'Kedaluwarsa'],
                in_array($topup->status, ['failed', 'cancel', 'deny', 'rejected']) => ['bg-rose-100 text-rose-700', 'Ditolak'],
                default => ['bg-gray-100 text-gray-600', ucfirst($topup->status)],
            };
        @endphp
        <div class="bg-white rounded-2xl shadow-sm p-4 mb-2">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-black tabular-nums text-gray-900">Rp {{ number_format((float) $topup->amount, 0, ',', '.') }}</p>
                    <p class="text-xs text-gray-400 font-medium">
                        {{ $topup->student->name ?? 'Anak' }} &middot; {{ $topup->created_at?->format('d M Y, H:i') }}
                    </p>
                </div>
                <span class="px-3 py-1.5 rounded-full text-[11px] font-black uppercase tracking-wide shrink-0 {{ $badge[0] }}">
                    {{ $badge[1] }}
                </span>
            </div>
            <p class="mt-2 text-[11px] text-gray-400 font-mono break-all">Order: {{ $topup->order_id }}</p>

            {{-- TAGIHAN GATEWAY BELUM DIBAYAR: tampilkan sisa waktu + tombol bayar. --}}
            @if($topup->awaitingPayment())
                @php $sisa = $topup->secondsUntilExpiry(); @endphp
                <div class="mt-3 rounded-xl bg-sky-50 border border-sky-100 p-3">
                    @if($sisa !== null && $sisa > 0)
                        <p class="text-xs font-bold text-sky-800">
                            Tagihan belum dibayar — berlaku sampai {{ $topup->expiresAt()->format('d M Y, H:i') }}
                            <span class="block text-sky-600 font-medium mt-0.5">
                                Saldo masuk otomatis begitu pembayaran terverifikasi.
                            </span>
                        </p>

                        {{-- LANJUTKAN: buka ulang QRIS/VA yang SAMA. Tanpa tombol ini
                             ortu yang menekan "kembali" kehilangan tagihannya. --}}
                        {{-- SELALU tampil tombolnya. Bila tautan belum tersimpan
                             (tagihan lama), server akan membangkitkan ulang saat
                             tombol ditekan. Menyembunyikan tombol membuat ortu
                             kehilangan satu-satunya jalan ke halaman bayar. --}}
                        <a href="{{ route('parent.topup.resume', $topup) }}"
                           class="tap mt-3 inline-flex items-center justify-center gap-2 w-full py-2.5 rounded-xl bg-sky-600 text-white text-xs font-black uppercase tracking-wider active:scale-[0.98] transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                            Lanjutkan Pembayaran
                        </a>
                        @unless($topup->canResumePayment())
                            <p class="mt-2 text-[11px] font-medium text-gray-500">
                                Tautan bayar tagihan ini akan disiapkan otomatis oleh sistem saat tombol ditekan.
                            </p>
                        @endunless
                    @else
                        <p class="text-xs font-bold text-sky-800">
                            Tagihan ini sudah lewat masa berlaku dan akan ditutup otomatis.
                            <span class="block text-sky-600 font-medium mt-0.5">Silakan buat tagihan baru.</span>
                        </p>
                    @endif
                </div>
            @endif

            {{-- INFORMASI CARA BAYAR per metode (tanpa tombol aksi admin). --}}
            @if($topup->isGateway())
                <p class="mt-2 text-[11px] text-gray-400 font-medium">
                    Pembayaran online {{ $topup->payment_method === 'espay' ? 'Espay' : 'iPaymu' }}
                    &middot; saldo masuk otomatis, tidak perlu konfirmasi ke admin.
                </p>
            @endif

            @if($topup->awaitingAdmin())
                {{-- Ortu lupa kirim bukti? Buka lagi pesan WhatsApp-nya. --}}
                <a href="{{ $topup->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"
                   class="tap mt-3 inline-flex items-center justify-center gap-2 w-full py-2.5 rounded-xl bg-[#25D366] text-white text-xs font-black active:scale-[0.98] transition">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    Konfirmasi via WhatsApp
                </a>
                <p class="mt-2 text-center text-[11px] text-gray-400 font-medium">
                    Transfer ke {{ $bank['name'] }} {{ $bank['account_number'] }} a.n. {{ $bank['account_name'] }}
                </p>
            @endif
        </div>
    @empty
        <div class="bg-white rounded-2xl shadow-sm p-8 text-center">
            <svg class="w-10 h-10 mx-auto text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <p class="mt-2 text-gray-400 text-sm font-medium">Belum ada pengajuan topup.</p>
        </div>
    @endforelse

    @if($topups->hasPages())
        <div class="mt-4">{{ $topups->links() }}</div>
    @endif
</x-parent>
