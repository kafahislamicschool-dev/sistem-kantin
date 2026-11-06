<x-parent title="Rincian Tagihan" header="Rincian Tagihan">
    <a href="{{ route('parent.billing', $selected) }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        Kembali
    </a>

    <div class="bg-white rounded-2xl shadow-sm p-4 mb-3">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-black uppercase tracking-wide text-gray-400">Periode</p>
                <p class="font-black text-gray-900">
                    {{ \Carbon\Carbon::parse($tagihan->periode . '-01')->translatedFormat('F Y') }}
                </p>
                <p class="text-[11px] text-gray-400 font-mono mt-1 break-all">{{ $tagihan->invoice_number }}</p>
            </div>
            <span class="px-3 py-1.5 rounded-full text-[11px] font-black uppercase tracking-wide shrink-0 {{ $tagihan->warnaStatus() }}">
                {{ $tagihan->labelStatus() }}
            </span>
        </div>

        <div class="mt-3 pt-3 border-t border-gray-100 text-xs text-gray-500 font-medium space-y-1">
            <p>Nama: <span class="font-bold text-gray-800">{{ $tagihan->student_name }}</span></p>
            <p>Kelas: <span class="font-bold text-gray-800">{{ $tagihan->class_name }}</span></p>
            @if($tagihan->due_date)
                <p>Jatuh tempo: <span class="font-bold text-gray-800">{{ $tagihan->due_date->format('d M Y') }}</span></p>
            @endif
        </div>
    </div>

    {{-- RINCIAN. Harga beli vendor (cost_price) TIDAK dirender. --}}
    <div class="bg-white rounded-2xl shadow-sm p-4 mb-3">
        <p class="text-[11px] font-black uppercase tracking-wide text-gray-400 mb-2">Rincian</p>
        @foreach($tagihan->items as $it)
            <div class="flex items-start justify-between gap-3 py-2 border-b border-gray-50 last:border-0">
                <div class="min-w-0">
                    <p class="font-bold text-gray-900 text-sm">{{ \App\Models\Billing\KoprasiInvoice::labelProgram($it->program) }}</p>
                    <p class="text-[11px] text-gray-500">{{ $it->keterangan }}</p>
                    <p class="text-[11px] text-gray-400 tabular-nums">
                        {{ $it->qty }} &times; Rp {{ number_format((float) $it->unit_price, 0, ',', '.') }}
                    </p>
                </div>
                <p class="font-black tabular-nums text-gray-900 text-sm shrink-0">
                    Rp {{ number_format((float) $it->subtotal, 0, ',', '.') }}
                </p>
            </div>
        @endforeach

        <div class="mt-3 pt-3 border-t border-gray-100 flex items-center justify-between">
            <p class="font-black text-gray-900">Total</p>
            <p class="font-black tabular-nums text-gray-900 text-lg">Rp {{ number_format((float) $tagihan->total, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- PEMBAYARAN --}}
    <div class="bg-white rounded-2xl shadow-sm p-4 mb-3">
        <p class="text-[11px] font-black uppercase tracking-wide text-gray-400 mb-2">Pembayaran</p>
        @forelse($tagihan->payments as $p)
            <div class="flex items-start justify-between gap-3 py-2 border-b border-gray-50 last:border-0">
                <div class="min-w-0">
                    <p class="font-bold text-gray-900 text-sm tabular-nums">Rp {{ number_format((float) $p->amount, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-gray-500">
                        {{ $p->labelMetode() }} &middot; {{ $p->paid_at?->format('d M Y') }}
                    </p>
                </div>
                <span class="text-[11px] font-bold text-emerald-600 shrink-0">Diterima</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Belum ada pembayaran tercatat.</p>
        @endforelse

        <div class="mt-3 pt-3 border-t border-gray-100 space-y-1">
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500 font-medium">Sudah dibayar</span>
                <span class="font-bold tabular-nums text-gray-900">Rp {{ number_format($tagihan->dibayar(), 0, ',', '.') }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500 font-medium">Sisa</span>
                <span class="font-black tabular-nums {{ $tagihan->sisa() > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                    Rp {{ number_format($tagihan->sisa(), 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>

    @if($tagihan->sisa() > 0)
        <div class="rounded-2xl bg-sky-50 border border-sky-100 p-4">
            <p class="text-sm font-bold text-sky-800">Cara membayar</p>
            <p class="text-xs text-sky-700 mt-1">
                Pembayaran dilakukan lewat admin sekolah. Setelah transfer, tunjukkan bukti ke admin
                agar dicatat dan status tagihan ini berubah menjadi Lunas.
            </p>
        </div>
    @else
        <div class="rounded-2xl bg-emerald-50 border border-emerald-100 p-4">
            <p class="text-sm font-bold text-emerald-800">Tagihan ini sudah lunas. Terima kasih.</p>
        </div>
    @endif
</x-parent>
