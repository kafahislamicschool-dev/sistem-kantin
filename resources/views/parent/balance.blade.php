<x-parent title="Mutasi Saldo" header="Mutasi Saldo">
    <a href="{{ route('parent.dashboard', ['child_id' => $student->id]) }}" class="tap inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        Kembali
    </a>

    {{-- Saldo besar (read-only) --}}
    <div class="rounded-3xl p-5 bg-gradient-to-br from-violet-500 to-indigo-700 text-white shadow-lg">
        <p class="text-xs font-bold uppercase tracking-widest text-white/70">Sisa Saldo {{ $student->name }}</p>
        <p class="mt-1 text-3xl font-black tabular-nums">
            <span class="text-lg align-top font-bold opacity-80">Rp</span> {{ number_format((float) $student->wallet_balance, 0, ',', '.') }}
        </p>
        <p class="text-xs text-white/70 font-medium mt-1">NIS {{ $student->nis }}</p>
    </div>

    <h2 class="mt-5 mb-2 text-sm font-black text-gray-500 uppercase tracking-wider px-1">Riwayat Perubahan Saldo</h2>

    @forelse($logs as $log)
        @php
            $isIn = (float) $log->new_balance >= (float) $log->last_balance;
        @endphp
        <div class="bg-white rounded-2xl shadow-sm p-4 mb-2 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 {{ $isIn ? 'bg-emerald-50' : 'bg-rose-50' }}">
                    @if($isIn)
                        <svg class="w-5 h-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                    @else
                        <svg class="w-5 h-5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4" /></svg>
                    @endif
                </span>
                <div class="min-w-0">
                    <p class="font-bold text-gray-900 text-sm truncate">{{ $log->description ?: ucfirst($log->type) }}</p>
                    <p class="text-xs text-gray-400 font-medium">{{ $log->created_at?->format('d M Y, H:i') }}</p>
                </div>
            </div>
            <div class="text-right shrink-0">
                <p class="font-black tabular-nums {{ $isIn ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $isIn ? '+' : '-' }}Rp {{ number_format(abs((float) $log->new_balance - (float) $log->last_balance), 0, ',', '.') }}
                </p>
                <p class="text-[11px] text-gray-400 font-semibold tabular-nums">Saldo: Rp {{ number_format((float) $log->new_balance, 0, ',', '.') }}</p>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl shadow-sm p-8 text-center text-gray-400 text-sm font-medium">
            Belum ada riwayat perubahan saldo.
        </div>
    @endforelse
</x-parent>
