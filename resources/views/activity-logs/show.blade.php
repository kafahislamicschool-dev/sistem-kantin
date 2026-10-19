<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-black text-xl text-gray-800 tracking-tight">Detail Log #{{ $log->id }}</h2>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">{{ $log->eventLabel() }}</p>
            </div>
            <a href="{{ route('activity-logs.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 text-xs font-black uppercase tracking-widest rounded-xl hover:bg-gray-200">Kembali</a>
        </div>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if($log->flag_needs_review)
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-sm font-bold">
                    Perlu ditinjau: perubahan saldo bernilai besar ke siswa yang terhubung dengan pelaku.
                </div>
            @endif

            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-5 text-sm">
                    @foreach([
                        'Waktu' => $log->created_at?->format('d/m/Y H:i:s'),
                        'Pelaku' => ($log->actor_name ?? 'Sistem') . ' (' . ($log->actor_role ?? '-') . ')',
                        'Event' => $log->eventLabel() . ' [' . $log->event . ']',
                        'Objek' => ($log->subject_type ?? '-') . ' — ' . ($log->subject_label ?? '-'),
                        'Nominal' => $log->amount === null ? '—' : 'Rp ' . number_format((float)$log->amount, 0, ',', '.'),
                        'Saldo' => $log->balance_before === null ? '—' : number_format((float)$log->balance_before, 0, ',', '.') . ' → ' . number_format((float)$log->balance_after, 0, ',', '.'),
                        'Metode' => $log->payment_method ?? '—',
                        'Referensi' => $log->reference ?? '—',
                        'IP' => $log->ip_address ?? '—',
                        'User Agent' => $log->user_agent ?? '—',
                    ] as $label => $value)
                        <div>
                            <dt class="text-[10px] font-black uppercase tracking-widest text-gray-400">{{ $label }}</dt>
                            <dd class="font-bold text-gray-800 break-words mt-0.5">{{ $value }}</dd>
                        </div>
                    @endforeach
                    <div class="md:col-span-2">
                        <dt class="text-[10px] font-black uppercase tracking-widest text-gray-400">Keterangan</dt>
                        <dd class="font-bold text-gray-800 mt-0.5">{{ $log->description ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            @if(!empty($log->changes))
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                    <h3 class="text-xs font-black uppercase tracking-widest text-gray-500 mb-4">Perubahan Data</h3>
                    <pre class="text-xs bg-gray-900 text-emerald-300 p-4 rounded-2xl overflow-x-auto">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
