<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-[#1A9BD5] rounded-xl text-white shadow-md">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <h2 class="font-black text-xl text-gray-800 tracking-tight">
                    Laporan Transaksi Penjualan
                </h2>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">Riwayat Jajan Siswa di Mesin POS</p>
            </div>
        </div>
    </x-slot>

    <style>
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.4s ease-out forwards;
        }
    </style>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-full">

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
                
                <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-800 rounded-3xl shadow-xl p-8 flex flex-col justify-center text-white relative overflow-hidden group opacity-0 animate-fade-in-up" style="animation-delay: 0.1s;">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-10 rounded-full blur-2xl transform translate-x-10 -translate-y-10 group-hover:scale-110 transition-transform duration-700"></div>
                    <div class="relative z-10">
                        <div class="flex justify-between items-start mb-2">
                            <p class="text-blue-100 text-[11px] font-black uppercase tracking-widest">Total Pemasukan Kotor</p>
                            <div class="p-2 bg-white/20 rounded-lg backdrop-blur-sm">
                                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                        </div>
                        <h3 class="text-4xl font-black tracking-tighter mb-4">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</h3>
                        
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 border border-white/20 text-xs font-bold tracking-wide backdrop-blur-sm w-max">
                            <svg class="w-3.5 h-3.5 text-blue-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
                        </div>
                    </div>
                </div>

                <div class="xl:col-span-2 bg-white rounded-3xl p-6 shadow-sm border border-gray-100 flex flex-col justify-center opacity-0 animate-fade-in-up" style="animation-delay: 0.2s;">
                    <div class="flex flex-col lg:flex-row gap-6 items-end justify-between w-full">
                        
                        <form action="{{ route('transactions.index') }}" method="GET" class="flex flex-col sm:flex-row gap-4 items-end w-full lg:w-auto flex-1">
                            <div class="w-full">
                                <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Dari Tanggal</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                        <svg class="h-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                    </div>
                                    <input type="date" name="start_date" value="{{ $startDate }}" class="w-full rounded-2xl border-gray-200 pl-11 py-3 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 text-sm font-bold text-gray-700 transition-all shadow-sm">
                                </div>
                            </div>
                            
                            <div class="w-full">
                                <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Sampai Tanggal</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                        <svg class="h-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                    </div>
                                    <input type="date" name="end_date" value="{{ $endDate }}" class="w-full rounded-2xl border-gray-200 pl-11 py-3 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 text-sm font-bold text-gray-700 transition-all shadow-sm">
                                </div>
                            </div>
                            
                            <button type="submit" class="w-full sm:w-auto bg-[#1A9BD5] text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-blue-600 transition-all duration-300 shadow-md hover:shadow-lg flex items-center justify-center gap-2 h-[46px]">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                                FILTER
                            </button>
                        </form>

                        <div class="flex flex-col sm:flex-row gap-3 w-full lg:w-auto border-t lg:border-t-0 lg:border-l border-gray-100 pt-5 lg:pt-0 lg:pl-6">
                            <a href="{{ route('transactions.export', ['format' => 'xlsx', 'start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" class="w-full sm:w-auto bg-emerald-50 text-emerald-600 border border-emerald-200 px-5 py-3 rounded-2xl font-black text-sm hover:bg-emerald-500 hover:text-white transition-all duration-300 shadow-sm flex items-center justify-center gap-2 h-[46px]">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                EXCEL
                            </a>
                            <a href="{{ route('transactions.export', ['format' => 'csv', 'start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" class="w-full sm:w-auto bg-gray-50 text-gray-600 border border-gray-200 px-5 py-3 rounded-2xl font-black text-sm hover:bg-gray-600 hover:text-white transition-all duration-300 shadow-sm flex items-center justify-center gap-2 h-[46px]">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                CSV
                            </a>
                        </div>
                        
                    </div>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 overflow-hidden opacity-0 animate-fade-in-up" style="animation-delay: 0.3s;">
                <div class="px-8 py-6 border-b border-gray-100 bg-[#1A9BD5]/5 flex items-center gap-3">
                    <div class="p-2 bg-[#1A9BD5] rounded-xl text-white">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 tracking-tight">Rincian Transaksi Jajan</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-white">
                            <tr>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Invoice & Waktu</th>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Siswa Pembeli</th>
                                <th class="px-8 py-5 text-center text-xs font-black text-gray-400 uppercase tracking-widest">Kasir Penjaga</th>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Total Bayar</th>
                                <th class="px-8 py-5 text-right text-xs font-black text-gray-400 uppercase tracking-widest">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-50">
                            @forelse($transactions as $trx)
                            <tr class="hover:bg-blue-50/50 transition-colors group border-b border-gray-50">
                                <td class="px-8 py-5 whitespace-nowrap">
                                    <div class="flex items-center gap-4">
                                        <div class="p-2.5 bg-gray-50 text-gray-400 rounded-xl group-hover:bg-[#1A9BD5] group-hover:text-white transition-colors shadow-sm">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                        </div>
                                        <div>
                                            <div class="font-black text-gray-900 text-sm tracking-wide mb-0.5">{{ $trx->invoice_code }}</div>
                                            <div class="text-[11px] font-bold text-gray-400 uppercase flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                {{ $trx->created_at->format('d M Y, H:i') }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-5 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-blue-100 text-[#1A9BD5] flex items-center justify-center font-black text-xs border border-blue-200">
                                            {{ substr($trx->student->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-black text-gray-800">{{ $trx->student->name }}</div>
                                            <div class="text-[11px] font-bold text-gray-400 tracking-wide">{{ $trx->student->schoolClass->name ?? 'Tanpa Divisi' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-5 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-widest bg-gray-100 text-gray-600 border border-gray-200 shadow-sm">
                                        {{ $trx->cashier->name }}
                                    </span>
                                </td>
                                <td class="px-8 py-5 whitespace-nowrap">
                                    <div class="font-black text-[#1A9BD5] text-lg tracking-tight">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</div>
                                </td>
                                <td class="px-8 py-5 whitespace-nowrap text-right">
                                    <a href="{{ route('transactions.show', $trx->id) }}" class="inline-flex items-center gap-1.5 text-[#1A9BD5] hover:text-white border-2 border-[#1A9BD5] hover:bg-[#1A9BD5] font-black rounded-xl text-xs px-4 py-2 transition-all duration-300 shadow-sm hover:shadow-md">
                                        LIHAT NOTA
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" /></svg>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-8 py-20 text-center">
                                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-50 mb-4 border border-gray-100 shadow-sm">
                                        <svg class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    </div>
                                    <p class="text-gray-400 font-bold">Tidak ada transaksi ditemukan pada rentang tanggal ini.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($transactions->hasPages())
                    <div class="px-8 py-5 border-t border-gray-100 bg-gray-50/50 flex justify-center sm:justify-end">
                        {{ $transactions->appends(['start_date' => $startDate, 'end_date' => $endDate])->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>