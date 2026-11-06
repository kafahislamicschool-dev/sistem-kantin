<x-parent title="Tagihan Sekolah" header="Tagihan Sekolah">
    <div class="mb-4">
        <h2 class="text-lg font-black text-gray-900 mb-1">Tagihan Sekolah</h2>
        <p class="text-sm text-gray-500">Katering & antar jemput. Diperbarui otomatis dari bagian keuangan.</p>
    </div>

    @if(!$selected)
        <div class="bg-white rounded-2xl shadow-sm p-6 text-center">
            <p class="font-bold text-gray-700">Belum ada anak terhubung</p>
            <p class="text-sm text-gray-500 mt-1">Tambahkan anak lewat menu “+ Klaim Anak Lain”.</p>
        </div>
    @else
        {{-- Ringkasan --}}
        <div class="grid grid-cols-2 gap-3 mb-4">
            <div class="bg-white rounded-2xl shadow-sm p-4">
                <p class="text-[11px] font-black uppercase tracking-wide text-gray-400">Total Tagihan</p>
                <p class="text-xl font-black tabular-nums text-gray-900 mt-1">
                    Rp {{ number_format($ringkasan['total'], 0, ',', '.') }}
                </p>
                <p class="text-[11px] text-gray-400 font-medium mt-0.5">{{ $ringkasan['jumlah'] }} tagihan</p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm p-4">
                <p class="text-[11px] font-black uppercase tracking-wide text-gray-400">Sisa Harus Dibayar</p>
                <p class="text-xl font-black tabular-nums {{ $ringkasan['sisa'] > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-1">
                    Rp {{ number_format($ringkasan['sisa'], 0, ',', '.') }}
                </p>
                <p class="text-[11px] text-gray-400 font-medium mt-0.5">
                    Sudah dibayar Rp {{ number_format($ringkasan['dibayar'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        @if($ringkasan['sisa'] > 0)
            <div class="rounded-2xl bg-amber-50 border border-amber-100 p-4 mb-4">
                <p class="text-sm font-bold text-amber-800">
                    Masih ada tagihan yang belum lunas.
                </p>
                <p class="text-xs text-amber-700 mt-1">
                    Pembayaran dicatat oleh admin sekolah. Bila sudah transfer, tunjukkan bukti ke admin.
                </p>
            </div>
        @endif

        {{-- Daftar tagihan --}}
        @forelse($invoices as $inv)
            <a href="{{ route('parent.billing.show', [$selected, $inv->id]) }}"
               class="tap block bg-white rounded-2xl shadow-sm p-4 mb-2 active:scale-[0.99] transition">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-black text-gray-900 text-sm">
                            {{ \Carbon\Carbon::parse($inv->periode . '-01')->translatedFormat('F Y') }}
                        </p>
                        <p class="text-[11px] text-gray-400 font-mono mt-0.5">{{ $inv->invoice_number }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wide shrink-0 {{ $inv->warnaStatus() }}">
                        {{ $inv->labelStatus() }}
                    </span>
                </div>

                <div class="mt-3 flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        @foreach($inv->items as $it)
                            <p class="text-[11px] text-gray-500 font-medium truncate">
                                {{ \App\Models\Billing\KoprasiInvoice::labelProgram($it->program) }} &middot; {{ $it->keterangan }}
                            </p>
                        @endforeach
                    </div>
                    <div class="text-right shrink-0">
                        <p class="font-black tabular-nums text-gray-900">Rp {{ number_format((float) $inv->total, 0, ',', '.') }}</p>
                        @if($inv->sisa() > 0)
                            <p class="text-[11px] font-bold text-rose-600 tabular-nums">
                                sisa Rp {{ number_format($inv->sisa(), 0, ',', '.') }}
                            </p>
                        @endif
                    </div>
                </div>
            </a>
        @empty
            <div class="bg-white rounded-2xl shadow-sm p-6 text-center">
                <p class="font-bold text-gray-700">Belum ada tagihan</p>
                <p class="text-sm text-gray-500 mt-1">Tagihan terbit setiap bulan. Kalau anak Anda ikut katering atau antar jemput, tagihannya akan muncul di sini.</p>
            </div>
        @endforelse

        @if($invoices->isNotEmpty())
            <a href="{{ route('parent.refunds', $selected) }}"
               class="tap mt-4 flex items-center justify-between bg-white rounded-2xl shadow-sm p-4">
                <div>
                    <p class="font-bold text-gray-900 text-sm">Uang Kembali</p>
                    <p class="text-[11px] text-gray-500">Karena anak tidak masuk sekolah</p>
                </div>
                <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        @endif
    @endif
</x-parent>
