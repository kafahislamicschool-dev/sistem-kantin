<x-parent title="Detail Struk" header="Detail Struk">
    <a href="{{ route('parent.transactions', $student) }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        Kembali
    </a>

    {{-- Header struk --}}
    <div class="bg-white rounded-3xl shadow-sm p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-widest text-gray-400">No. Struk</p>
                <p class="font-black text-gray-900 text-lg break-all">{{ $trx->invoice_code }}</p>
                <p class="text-xs text-gray-400 font-medium mt-1">{{ $trx->created_at?->format('d M Y, H:i') }}</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-700 shrink-0">
                {{ $trx->status }}
            </span>
        </div>

        <div class="mt-4 pt-4 border-t border-dashed border-gray-200">
            <p class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-2">Anak</p>
            <p class="font-bold text-gray-900">{{ $student->name }}</p>
            <p class="text-xs text-gray-400 font-medium">NIS {{ $student->nis }}@if($student->schoolClass) &middot; {{ $student->schoolClass->name }}@endif</p>
        </div>
    </div>

    {{-- Rincian item (card, bukan tabel lebar) --}}
    <h2 class="mt-5 mb-2 text-sm font-black text-gray-500 uppercase tracking-wider px-1">Rincian Item</h2>

    <div class="bg-white rounded-2xl shadow-sm divide-y divide-gray-100">
        @forelse($trx->items as $item)
            <div class="p-4 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-bold text-gray-900 text-sm">{{ $item->product->name ?? 'Produk #' . $item->product_id }}</p>
                    <p class="text-xs text-gray-400 font-medium">
                        {{ $item->qty }} &times; Rp {{ number_format((float) $item->price_at_transaction, 0, ',', '.') }}
                    </p>
                </div>
                <span class="font-bold tabular-nums text-gray-900 shrink-0">
                    Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                </span>
            </div>
        @empty
            <div class="p-4 text-center text-gray-400 text-sm font-medium">Tidak ada item.</div>
        @endforelse
    </div>

    {{-- Total --}}
    <div class="mt-3 bg-gradient-to-br from-[#1A9BD5] to-blue-700 rounded-2xl shadow-lg p-5 flex items-center justify-between text-white">
        <span class="font-bold uppercase tracking-wider text-xs text-white/80">Total Belanja</span>
        <span class="font-black text-2xl tabular-nums">Rp {{ number_format((float) $trx->total_amount, 0, ',', '.') }}</span>
    </div>
</x-parent>
