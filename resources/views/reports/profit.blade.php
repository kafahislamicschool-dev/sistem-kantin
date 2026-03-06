<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-2">
            <svg class="w-6 h-6 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <h2 class="font-bold text-xl text-gray-800 leading-tight">
                Laporan Laba Rugi & Supplier
            </h2>
        </div>
    </x-slot>

    <style>
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.5s ease-out forwards;
        }
    </style>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8">

            <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 mb-6 opacity-0 animate-fade-in-up" style="animation-delay: 0.1s;">
                <form method="GET" action="{{ route('reports.profit') }}" class="flex flex-wrap items-end gap-4">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">Dari Tanggal</label>
                        <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" class="block w-full rounded-xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 text-sm transition-shadow">
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">Sampai Tanggal</label>
                        <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" class="block w-full rounded-xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 text-sm transition-shadow">
                    </div>
                    <button type="submit" class="bg-[#1A9BD5] text-white px-8 py-2.5 rounded-xl font-bold hover:bg-blue-600 transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-0.5 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        Filter Data
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-800 rounded-3xl shadow-lg p-7 text-white opacity-0 animate-fade-in-up relative overflow-hidden group" style="animation-delay: 0.2s;">
                    <div class="absolute top-0 right-0 -mr-8 -mt-8 w-32 h-32 rounded-full bg-white opacity-10 transition-transform duration-500 group-hover:scale-150"></div>
                    <div class="relative z-10">
                        <div class="flex justify-between items-start mb-4">
                            <p class="text-blue-100 text-sm font-bold uppercase tracking-widest">Total Pemasukan</p>
                            <svg class="w-6 h-6 text-blue-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <h3 class="text-4xl font-black tracking-tight">Rp {{ number_format($totalOmset, 0, ',', '.') }}</h3>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-7 opacity-0 animate-fade-in-up transition-all duration-300 hover:shadow-md hover:border-blue-200" style="animation-delay: 0.3s;">
                    <div class="flex justify-between items-start mb-4">
                        <p class="text-gray-500 text-sm font-bold uppercase tracking-widest">Total Modal (HPP)</p>
                        <svg class="w-6 h-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                    </div>
                    <h3 class="text-4xl font-black text-gray-800 tracking-tight">Rp {{ number_format($totalModal, 0, ',', '.') }}</h3>
                </div>

                <div class="bg-blue-50 rounded-3xl shadow-sm border border-blue-100 p-7 opacity-0 animate-fade-in-up transition-all duration-300 hover:shadow-md" style="animation-delay: 0.4s;">
                    <div class="flex justify-between items-start mb-4">
                        <p class="text-[#1A9BD5] text-sm font-bold uppercase tracking-widest">Laba Bersih Kantin</p>
                        <svg class="w-6 h-6 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
                    </div>
                    <h3 class="text-4xl font-black text-[#1A9BD5] tracking-tight">Rp {{ number_format($labaKantin, 0, ',', '.') }}</h3>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 opacity-0 animate-fade-in-up overflow-hidden" style="animation-delay: 0.5s;">
                <div class="px-8 py-6 border-b border-gray-100 bg-white flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-blue-50 rounded-lg text-[#1A9BD5]">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-extrabold text-gray-900 tracking-tight">Tagihan Setoran Supplier</h3>
                            <p class="text-xs text-gray-500 mt-1 font-medium">Hanya menghitung rincian barang tipe "Consignment" yang laku terjual</p>
                        </div>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th class="px-8 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Rincian Barang</th>
                                <th class="px-8 py-4 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Total Terjual</th>
                                <th class="px-8 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Uang Setoran</th>
                                <th class="px-8 py-4 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi Cetak</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            @forelse ($supplierData as $supId => $sup)
                                <tr class="bg-blue-50/30 group border-b border-gray-100">
                                    <td class="px-8 py-5 whitespace-nowrap" colspan="3">
                                        <div class="flex items-center gap-3">
                                            <div class="p-1.5 bg-[#1A9BD5] rounded-md text-white">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                            </div>
                                            <span class="text-sm font-black text-gray-900 uppercase tracking-widest">{{ $sup['name'] }}</span>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('reports.print_supplier_profit', ['id' => $supId, 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" target="_blank" class="inline-flex items-center gap-2 px-3 py-1.5 bg-emerald-50 border border-emerald-200 rounded-lg text-[11px] font-bold text-emerald-600 hover:bg-emerald-500 hover:text-white transition-all shadow-sm" title="Cetak Keuntungan Sekolah">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                                                Laba Sekolah
                                            </a>

                                            <a href="{{ route('reports.print_supplier', ['id' => $supId, 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" target="_blank" class="inline-flex items-center gap-2 px-3 py-1.5 bg-white border border-gray-200 rounded-lg text-[11px] font-bold text-[#1A9BD5] hover:bg-[#1A9BD5] hover:text-white hover:border-[#1A9BD5] transition-all shadow-sm" title="Cetak Struk untuk Supplier">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                                Struk Supplier
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                
                                @foreach($sup['products'] as $prod)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-8 py-3 whitespace-nowrap text-sm font-semibold text-gray-600 pl-16">
                                        <div class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                                            {{ $prod['name'] }}
                                        </div>
                                    </td>
                                    <td class="px-8 py-3 whitespace-nowrap text-sm text-center font-bold text-gray-700">
                                        <span class="px-3 py-1 bg-gray-100 rounded-lg">{{ $prod['qty'] }} item</span>
                                    </td>
                                    <td class="px-8 py-3 whitespace-nowrap text-sm text-right font-bold text-gray-800">
                                        Rp {{ number_format($prod['setoran'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-8 py-3"></td>
                                </tr>
                                @endforeach

                                <tr class="border-t border-gray-100 bg-gray-50/50">
                                    <td class="px-8 py-4 whitespace-nowrap text-xs font-bold text-gray-400 text-right uppercase tracking-wider">Total Setoran :</td>
                                    <td class="px-8 py-4 whitespace-nowrap text-sm text-center font-black text-[#1A9BD5]">{{ $sup['total_qty'] }} item</td>
                                    <td class="px-8 py-4 whitespace-nowrap text-sm text-right font-black text-gray-900 text-lg">Rp {{ number_format($sup['total_setoran'], 0, ',', '.') }}</td>
                                    <td class="px-8 py-4"></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-8 py-16 text-center">
                                        <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" /></svg>
                                        <p class="text-gray-500 font-medium">Belum ada data barang titipan yang masuk di rentang tanggal ini.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>