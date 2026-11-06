<x-parent title="Uang Kembali" header="Uang Kembali">
    <a href="{{ route('parent.billing', $selected) }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        Kembali
    </a>

    <h2 class="text-lg font-black text-gray-900 mb-1">Uang Kembali</h2>
    <p class="text-sm text-gray-500 mb-4">
        Dihitung dari jumlah hari anak tidak masuk sekolah.
    </p>

    <div class="grid grid-cols-2 gap-3 mb-4">
        <div class="bg-white rounded-2xl shadow-sm p-4">
            <p class="text-[11px] font-black uppercase tracking-wide text-gray-400">Sudah Selesai</p>
            <p class="text-xl font-black tabular-nums text-emerald-600 mt-1">
                Rp {{ number_format($totalSelesai, 0, ',', '.') }}
            </p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm p-4">
            <p class="text-[11px] font-black uppercase tracking-wide text-gray-400">Sedang Diproses</p>
            <p class="text-xl font-black tabular-nums text-amber-600 mt-1">
                Rp {{ number_format($totalProses, 0, ',', '.') }}
            </p>
        </div>
    </div>

    @forelse($refunds as $r)
        <div class="bg-white rounded-2xl shadow-sm p-4 mb-2">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-black tabular-nums text-gray-900">
                        Rp {{ number_format((float) $r->amount, 0, ',', '.') }}
                    </p>
                    <p class="text-[11px] text-gray-500 font-medium">
                        {{ \Carbon\Carbon::parse($r->periode . '-01')->translatedFormat('F Y') }}
                        &middot; {{ \App\Models\Billing\KoprasiInvoice::labelProgram($r->program) }}
                    </p>
                    <p class="text-[11px] text-gray-400 mt-0.5">
                        {{ $r->absent_days }} hari absen &times; Rp {{ number_format((float) $r->unit_price, 0, ',', '.') }}
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wide shrink-0 {{ $r->warnaStatus() }}">
                    {{ $r->labelStatus() }}
                </span>
            </div>
            @if($r->status === 'ditransfer' && $r->transferred_at)
                <p class="mt-2 text-[11px] text-sky-700 font-medium">
                    Ditransfer {{ $r->transferred_at->format('d M Y') }}. Konfirmasi ke admin bila belum diterima.
                </p>
            @endif
        </div>
    @empty
        <div class="bg-white rounded-2xl shadow-sm p-6 text-center">
            <p class="font-bold text-gray-700">Belum ada uang kembali</p>
            <p class="text-sm text-gray-500 mt-1">
                Kalau anak tidak masuk sekolah, admin mencatat absensinya dan uang kembali akan muncul di sini.
            </p>
        </div>
    @endforelse
</x-parent>
