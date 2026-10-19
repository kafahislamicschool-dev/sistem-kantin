<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-[#1A9BD5] rounded-xl text-white shadow-md">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            </div>
            <div>
                <h2 class="font-black text-xl text-gray-800 tracking-tight">Tracking Log</h2>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">Jejak Aktivitas &amp; Aliran Dana</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-full">

            {{-- RINGKASAN --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">Dana Masuk (periode)</p>
                    <p class="text-2xl font-black text-emerald-600 mt-1">Rp {{ number_format($summary['money_in'], 0, ',', '.') }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">Dana Keluar (periode)</p>
                    <p class="text-2xl font-black text-rose-600 mt-1">Rp {{ number_format(abs($summary['money_out']), 0, ',', '.') }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-amber-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">Perlu Ditinjau</p>
                    <p class="text-2xl font-black text-amber-600 mt-1">{{ number_format($summary['flagged'], 0, ',', '.') }} kejadian</p>
                </div>
            </div>

            {{-- FILTER --}}
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 mb-6">
                <form method="GET" action="{{ route('activity-logs.index') }}" class="grid grid-cols-1 md:grid-cols-4 xl:grid-cols-7 gap-4 items-end">
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400">Dari</label>
                        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="w-full mt-1 rounded-xl border-gray-200 text-sm font-bold">
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400">Sampai</label>
                        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="w-full mt-1 rounded-xl border-gray-200 text-sm font-bold">
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400">Event</label>
                        <select name="event" class="w-full mt-1 rounded-xl border-gray-200 text-sm font-bold">
                            <option value="">Semua</option>
                            @foreach($events as $ev)
                                <option value="{{ $ev }}" @selected(($filters['event'] ?? '') === $ev)>{{ $ev }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400">Pelaku</label>
                        <select name="actor" class="w-full mt-1 rounded-xl border-gray-200 text-sm font-bold">
                            <option value="">Semua</option>
                            @foreach($actors as $a)
                                <option value="{{ $a->id }}" @selected((string)($filters['actor'] ?? '') === (string)$a->id)>{{ $a->name }} ({{ $a->role }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400">Objek</label>
                        <select name="subject" class="w-full mt-1 rounded-xl border-gray-200 text-sm font-bold">
                            <option value="">Semua</option>
                            @foreach($subjects as $s)
                                <option value="{{ $s }}" @selected(($filters['subject'] ?? '') === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400">Cari (nama / keterangan / referensi)</label>
                        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="mis. order_id, nama siswa" class="w-full mt-1 rounded-xl border-gray-200 text-sm font-bold">
                    </div>
                    <label class="flex items-center gap-2 text-xs font-bold text-amber-700 bg-amber-50 px-3 py-3 rounded-xl border border-amber-200">
                        <input type="checkbox" name="flagged" value="1" @checked(!empty($filters['flagged'])) class="rounded">
                        Hanya yang perlu ditinjau
                    </label>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 px-4 py-3 bg-[#1A9BD5] text-white text-xs font-black uppercase tracking-widest rounded-xl hover:bg-[#1580b3]">Filter</button>
                        <a href="{{ route('activity-logs.index') }}" class="px-4 py-3 bg-gray-100 text-gray-600 text-xs font-black uppercase tracking-widest rounded-xl hover:bg-gray-200">Reset</a>
                    </div>
                    {{-- Dua format: XLSX untuk dibuka rapi di Excel, CSV untuk
                         diolah mesin (impor ke sistem lain). --}}
                    <div class="md:col-span-2 grid grid-cols-2 gap-2">
                        <a href="{{ route('activity-logs.export', array_merge($filters ?? [], ['format' => 'xlsx'])) }}"
                           class="px-4 py-3 bg-emerald-500 text-white text-xs font-black uppercase tracking-widest rounded-xl hover:bg-emerald-600 text-center">
                            Export Excel
                        </a>
                        <a href="{{ route('activity-logs.export', $filters ?? []) }}"
                           class="px-4 py-3 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-black uppercase tracking-widest rounded-xl hover:bg-emerald-100 text-center">
                            Export CSV
                        </a>
                    </div>
                    <p class="md:col-span-2 text-[11px] text-gray-400 font-medium">Maks 92 hari per export. Excel: langsung rapi. CSV: untuk diolah sistem lain.</p>
                </form>
            </div>

            {{-- TABEL --}}
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-[10px] uppercase tracking-widest text-gray-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Waktu</th>
                                <th class="px-4 py-3 text-left">Pelaku</th>
                                <th class="px-4 py-3 text-left">Event</th>
                                <th class="px-4 py-3 text-left">Objek</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                                <th class="px-4 py-3 text-right">Saldo</th>
                                <th class="px-4 py-3 text-left">Keterangan</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($logs as $log)
                                <tr class="{{ $log->flag_needs_review ? 'bg-amber-50/60' : '' }}">
                                    <td class="px-4 py-3 whitespace-nowrap font-bold text-gray-700">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="font-bold text-gray-800">{{ $log->actor_name ?? 'Sistem' }}</span>
                                        <span class="block text-[10px] uppercase tracking-widest text-gray-400">{{ $log->actor_role ?? '-' }}</span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @php
                                            $badge = str_starts_with($log->event, 'topup')
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : ($log->event === 'pos_pay'
                                                    ? 'bg-rose-100 text-rose-700'
                                                    : (in_array($log->event, ['create','update','delete'])
                                                        ? 'bg-blue-100 text-blue-700'
                                                        : 'bg-gray-100 text-gray-600'));
                                        @endphp
                                        <span class="px-2 py-1 rounded-lg text-[10px] font-black uppercase tracking-widest {{ $badge }}">{{ $log->eventLabel() }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="font-bold text-gray-800">{{ $log->subject_label ?? '-' }}</span>
                                        <span class="block text-[10px] text-gray-400">{{ $log->subject_type ?? '-' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap font-black {{ $log->amount === null ? 'text-gray-300' : ((float)$log->amount < 0 ? 'text-rose-600' : 'text-emerald-600') }}">
                                        {{ $log->amount === null ? '—' : 'Rp ' . number_format((float)$log->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap text-xs font-bold text-gray-600">
                                        @if($log->balance_before !== null)
                                            {{ number_format((float)$log->balance_before, 0, ',', '.') }} → <span class="text-gray-900">{{ number_format((float)$log->balance_after, 0, ',', '.') }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 max-w-md">
                                        {{ $log->description ?? '—' }}
                                        @if($log->flag_needs_review)
                                            <span class="ml-1 px-2 py-0.5 rounded bg-amber-500 text-white text-[9px] font-black uppercase tracking-widest">Tinjau</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('activity-logs.show', $log) }}" class="text-[#1A9BD5] text-xs font-black uppercase tracking-widest hover:underline">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-16 text-center text-gray-400 text-sm font-bold">Belum ada aktivitas tercatat pada filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-100">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
