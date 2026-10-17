<x-parent title="Struk Jajan" header="Struk Jajan">
    <a href="{{ route('parent.dashboard', ['child_id' => $student->id]) }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        Kembali
    </a>

    <div class="mb-4">
        <h2 class="text-lg font-black text-gray-900">Riwayat Jajan</h2>
        <p class="text-sm text-gray-500">{{ $student->name }} &middot; NIS {{ $student->nis }}</p>
    </div>

    @forelse($transactions as $trx)
        <a href="{{ route('parent.transaction.detail', [$student, $trx->id]) }}" class="tap block bg-white rounded-2xl shadow-sm p-4 mb-2 active:scale-[0.99] transition">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-11 h-11 rounded-2xl bg-sky-50 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="font-bold text-gray-900 text-sm truncate">{{ $trx->invoice_code }}</p>
                        <p class="text-xs text-gray-400 font-medium">
                            {{ $trx->created_at?->format('d M Y, H:i') }}
                            &middot; {{ $trx->items->count() }} item
                        </p>
                    </div>
                </div>
                <div class="text-right shrink-0 flex items-center gap-2">
                    <span class="font-black tabular-nums text-gray-900">Rp {{ number_format((float) $trx->total_amount, 0, ',', '.') }}</span>
                    <svg class="w-4 h-4 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </div>
            </div>
        </a>
    @empty
        <div class="bg-white rounded-2xl shadow-sm p-8 text-center">
            <svg class="w-10 h-10 mx-auto text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            <p class="mt-2 text-gray-400 text-sm font-medium">Belum ada riwayat jajan.</p>
        </div>
    @endforelse

    @if($transactions->hasPages())
        <div class="mt-4">{{ $transactions->links() }}</div>
    @endif
</x-parent>
