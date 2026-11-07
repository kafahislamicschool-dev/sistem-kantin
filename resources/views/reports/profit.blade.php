<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-[#1A9BD5] rounded-xl text-white shadow-md">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </div>
            <h2 class="font-black text-xl text-gray-800 tracking-tight">
                Laporan Laba Rugi Kantin
            </h2>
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
        /* Transisi Slide */
        .slide-enter { opacity: 0; transform: translateX(20px); transition: all 0.4s ease; }
        .slide-enter-active { opacity: 1; transform: translateX(0); }
    </style>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-full">

            <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 mb-6 opacity-0 animate-fade-in-up" style="animation-delay: 0.1s;">
                <form method="GET" action="{{ route('reports.profit') }}" class="flex flex-col md:flex-row items-end gap-5">
                    <div class="flex-1 w-full">
                        <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Dari Tanggal</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            </div>
                            <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" class="block w-full rounded-2xl border-gray-200 pl-11 py-3 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 text-sm font-bold text-gray-700 transition-all shadow-sm">
                        </div>
                    </div>
                    <div class="flex-1 w-full">
                        <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-2">Sampai Tanggal</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            </div>
                            <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" class="block w-full rounded-2xl border-gray-200 pl-11 py-3 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 text-sm font-bold text-gray-700 transition-all shadow-sm">
                        </div>
                    </div>
                    <button type="submit" class="w-full md:w-auto bg-[#1A9BD5] text-white px-8 py-3.5 rounded-2xl font-black text-sm hover:bg-blue-600 transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-0.5 flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                        FILTER DATA
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-800 rounded-3xl shadow-xl p-8 text-white opacity-0 animate-fade-in-up relative overflow-hidden group" style="animation-delay: 0.2s;">
                    <div class="absolute top-0 right-0 w-40 h-40 bg-white opacity-10 rounded-full blur-2xl transform translate-x-10 -translate-y-10 group-hover:scale-110 transition-transform duration-700"></div>
                    <div class="relative z-10">
                        <div class="flex justify-between items-start mb-4">
                            <p class="text-blue-100 text-[11px] font-black uppercase tracking-widest">Total Pemasukan Kotor</p>
                            <div class="p-2 bg-white/20 rounded-lg backdrop-blur-sm">
                                <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                        </div>
                        <h3 class="text-4xl font-black tracking-tighter">Rp {{ number_format($totalOmset, 0, ',', '.') }}</h3>
                        <div class="mt-4 pt-4 border-t border-white/20 space-y-1">
                            <p class="text-[11px] font-bold text-blue-100">Barang sekolah: Rp {{ number_format($omsetSekolah, 0, ',', '.') }}</p>
                            <p class="text-[11px] font-bold text-blue-100">Barang titipan: Rp {{ number_format($omsetTitipan, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Kartu ini menampilkan SISA kewajiban, bukan total hak periode.
                     Kalau semua sudah disetor, angkanya Rp 0 dan alasannya
                     ditulis eksplisit supaya tidak dikira data kosong. --}}
                <div class="bg-white rounded-3xl shadow-sm border {{ $totalBelumDibayar > 0 ? 'border-rose-100' : 'border-emerald-100' }} p-8 opacity-0 animate-fade-in-up transition-all duration-300 hover:shadow-lg group" style="animation-delay: 0.3s;">
                    <div class="flex justify-between items-start mb-4">
                        <p class="text-gray-400 text-[11px] font-black uppercase tracking-widest">Sisa Harus Dibayar ke Supplier</p>
                        <div class="p-2 {{ $totalBelumDibayar > 0 ? 'bg-rose-50' : 'bg-emerald-50' }} rounded-lg transition-colors">
                            <svg class="w-6 h-6 {{ $totalBelumDibayar > 0 ? 'text-rose-400' : 'text-emerald-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                        </div>
                    </div>
                    <h3 class="text-4xl font-black {{ $totalBelumDibayar > 0 ? 'text-rose-500' : 'text-emerald-600' }} tracking-tighter">Rp {{ number_format($totalBelumDibayar, 0, ',', '.') }}</h3>
                    <p class="mt-2 text-[11px] font-black uppercase tracking-wider {{ $totalBelumDibayar > 0 ? 'text-rose-400' : 'text-emerald-600' }}">
                        {{ $totalBelumDibayar > 0 ? 'Belum lunas' : 'Semua setoran lunas' }}
                    </p>
                    <div class="mt-4 pt-4 border-t border-gray-100 space-y-1">
                        <p class="text-[11px] font-bold text-gray-500">Total hak supplier periode ini: Rp {{ number_format($totalHakSupplier, 0, ',', '.') }}</p>
                        <p class="text-[11px] font-bold text-emerald-600">Sudah dibayar: Rp {{ number_format($totalSudahDibayar, 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="bg-blue-50/50 rounded-3xl shadow-sm border border-blue-100 p-8 opacity-0 animate-fade-in-up transition-all duration-300 hover:shadow-lg hover:bg-blue-50 group" style="animation-delay: 0.4s;">
                    <div class="flex justify-between items-start mb-4">
                        <p class="text-[#1A9BD5] text-[11px] font-black uppercase tracking-widest">Laba Bersih Keseluruhan</p>
                        <div class="p-2 bg-blue-100 rounded-lg group-hover:bg-[#1A9BD5] group-hover:text-white text-[#1A9BD5] transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
                        </div>
                    </div>
                    <h3 class="text-4xl font-black text-[#1A9BD5] tracking-tighter">Rp {{ number_format($labaKantin, 0, ',', '.') }}</h3>
                    <div class="mt-4 pt-4 border-t border-blue-100 space-y-1">
                        <p class="text-[11px] font-bold text-gray-500">Uang masuk dari siswa: Rp {{ number_format($totalOmset, 0, ',', '.') }}</p>
                        <p class="text-[11px] font-bold text-gray-500">Bagian supplier: Rp {{ number_format($totalHakSupplier, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>

            {{-- Rincian asal keuntungan. Dua kartu ini menjumlah tepat ke
                 "Laba Bersih Keseluruhan" di atas: internal + supplier. --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white rounded-3xl shadow-sm border border-indigo-100 p-8 opacity-0 animate-fade-in-up transition-all duration-300 hover:shadow-lg group" style="animation-delay: 0.45s;">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <p class="text-indigo-600 text-[11px] font-black uppercase tracking-widest">Keuntungan Internal Sekolah</p>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-1">100% Hak Milik Kantin</p>
                        </div>
                        <div class="p-2 bg-indigo-50 rounded-lg group-hover:bg-indigo-600 group-hover:text-white text-indigo-600 transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        </div>
                    </div>
                    <h3 class="text-3xl font-black text-indigo-600 tracking-tighter">Rp {{ number_format($labaInternal, 0, ',', '.') }}</h3>
                    <div class="mt-4 pt-4 border-t border-gray-100 space-y-1">
                        <p class="text-[11px] font-bold text-gray-500">Omset barang sekolah: Rp {{ number_format($omsetSekolah, 0, ',', '.') }}</p>
                        <p class="text-[11px] font-bold text-gray-500">Modal belanja (HPP): Rp {{ number_format($totalModalSekolah, 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-emerald-100 p-8 opacity-0 animate-fade-in-up transition-all duration-300 hover:shadow-lg group" style="animation-delay: 0.5s;">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <p class="text-emerald-600 text-[11px] font-black uppercase tracking-widest">Keuntungan dari Supplier</p>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-1">Bagi Hasil Barang Titipan</p>
                        </div>
                        <div class="p-2 bg-emerald-50 rounded-lg group-hover:bg-emerald-500 group-hover:text-white text-emerald-600 transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                        </div>
                    </div>
                    <h3 class="text-3xl font-black text-emerald-600 tracking-tighter">Rp {{ number_format($labaSupplier, 0, ',', '.') }}</h3>
                    <div class="mt-4 pt-4 border-t border-gray-100 space-y-1">
                        <p class="text-[11px] font-bold text-gray-500">Omset barang titipan: Rp {{ number_format($omsetTitipan, 0, ',', '.') }}</p>
                        <p class="text-[11px] font-bold text-gray-500">Hak supplier (bukan milik kantin): Rp {{ number_format($totalHakSupplier, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-center mb-6 opacity-0 animate-fade-in-up" style="animation-delay: 0.5s;">
                <div class="bg-white p-2 rounded-2xl shadow-sm border border-gray-100 flex gap-2">
                    <button id="btn-sekolah" onclick="switchTab('sekolah')" class="px-8 py-3 rounded-xl font-bold text-sm transition-all duration-300 bg-indigo-600 text-white shadow-md flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        Laba Sekolah
                    </button>
                    <button id="btn-supplier" onclick="switchTab('supplier')" class="px-8 py-3 rounded-xl font-bold text-sm transition-all duration-300 bg-transparent text-gray-500 hover:text-gray-800 hover:bg-gray-50 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                        Tagihan Supplier
                    </button>
                </div>
            </div>

            <div id="tab-sekolah" class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 overflow-hidden slide-enter-active">
                <div class="px-8 py-6 border-b border-gray-100 bg-indigo-50/30 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div class="flex items-center gap-4">
                        <div class="p-3 bg-indigo-600 rounded-xl text-white shadow-sm">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" /></svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-black text-gray-900 tracking-tight">Rincian Laba Barang Sekolah</h3>
                            <p class="text-xs text-gray-500 font-bold mt-1 uppercase tracking-widest">Keuntungan 100% Hak Milik Kantin</p>
                        </div>
                    </div>
                    <a href="{{ route('reports.print_school_profit', ['start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" target="_blank" class="inline-flex items-center gap-2 px-6 py-3 bg-indigo-600 border border-transparent rounded-xl text-sm font-black text-white hover:bg-indigo-700 transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                        Cetak Laporan Internal
                    </a>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-white">
                            <tr>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Nama Produk</th>
                                <th class="px-8 py-5 text-center text-xs font-black text-gray-400 uppercase tracking-widest">Barang Terjual</th>
                                <th class="px-8 py-5 text-right text-xs font-black text-gray-400 uppercase tracking-widest">Total Laba Bersih</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-50">
                            @forelse ($schoolData['products'] as $prod)
                                <tr class="hover:bg-indigo-50/50 transition-colors group">
                                    <td class="px-8 py-5 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div class="w-2 h-2 rounded-full bg-indigo-500 group-hover:scale-150 transition-transform"></div>
                                            <span class="text-sm font-bold text-gray-800">{{ $prod['name'] }}</span>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-center">
                                        <span class="px-4 py-1.5 bg-indigo-50 text-indigo-700 font-bold text-xs rounded-lg border border-indigo-100">{{ $prod['qty'] }} Unit</span>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-right">
                                        <span class="text-sm font-black text-[#1A9BD5]">Rp {{ number_format($prod['laba'], 0, ',', '.') }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-8 py-20 text-center">
                                        <svg class="w-16 h-16 text-gray-200 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                        <p class="text-gray-400 font-bold">Belum ada data barang sekolah yang terjual.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-indigo-50/80 border-t-2 border-indigo-100">
                            <tr>
                                <td class="px-8 py-6 text-xs font-black text-indigo-900 text-right uppercase tracking-widest">Total Keseluruhan :</td>
                                <td class="px-8 py-6 text-center text-sm font-black text-indigo-700">{{ $schoolData['total_qty'] }} Unit</td>
                                <td class="px-8 py-6 text-right text-lg font-black text-indigo-700">Rp {{ number_format($schoolData['total_laba'], 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div id="tab-supplier" class="hidden bg-white shadow-sm sm:rounded-3xl border border-gray-100 overflow-hidden slide-enter">
                <div class="px-8 py-6 border-b border-gray-100 bg-[#1A9BD5]/5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div class="flex items-center gap-4">
                        <div class="p-3 bg-[#1A9BD5] rounded-xl text-white shadow-sm">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-black text-gray-900 tracking-tight">Tagihan Setoran Supplier</h3>
                            <p class="text-xs text-gray-500 font-bold mt-1 uppercase tracking-widest">Hak Pembayaran Untuk Mitra Kantin</p>
                        </div>
                    </div>

                    {{-- Laporan rekap semua supplier dalam satu lembar. Memakai
                         periode yang sama dengan filter di atas, jadi angka di
                         kertas selalu sama dengan angka di layar. --}}
                    <a href="{{ route('reports.print_suppliers', ['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}"
                       target="_blank"
                       class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#1A9BD5] hover:bg-[#1580b0] text-white rounded-xl text-xs font-black uppercase tracking-wider shadow-sm hover:shadow-md transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                        Cetak Rekap Semua Supplier
                    </a>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-white">
                            <tr>
                                <th class="px-8 py-5 text-left text-xs font-black text-gray-400 uppercase tracking-widest">Rincian Mitra & Barang</th>
                                <th class="px-8 py-5 text-center text-xs font-black text-gray-400 uppercase tracking-widest">Terjual</th>
                                <th class="px-8 py-5 text-right text-xs font-black text-gray-400 uppercase tracking-widest">Uang Setoran</th>
                                <th class="px-8 py-5 text-center text-xs font-black text-gray-400 uppercase tracking-widest">Status</th>
                                <th class="px-8 py-5 text-right text-xs font-black text-gray-400 uppercase tracking-widest">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-50">
                            @forelse ($supplierData as $supId => $sup)
                                <tr class="bg-[#1A9BD5]/5 border-y border-gray-100">
                                    <td class="px-8 py-5 whitespace-nowrap" colspan="2">
                                        <div class="flex items-center gap-3">
                                            <div class="p-2 bg-[#1A9BD5] rounded-lg text-white">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                            </div>
                                            <div>
                                                <span class="text-sm font-black text-gray-900 tracking-wide">{{ $sup['name'] }}</span>
                                                <p class="text-[11px] font-bold text-gray-500 mt-0.5">
                                                    {{ $sup['total_qty'] }} unit · bagian sekolah Rp {{ number_format($sup['total_margin'], 0, ',', '.') }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-right text-lg font-black text-gray-900">
                                        Rp {{ number_format($sup['total_setoran'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-center">
                                        @if($sup['unpaid'] <= 0)
                                            <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-[11px] font-black uppercase tracking-wider">Lunas</span>
                                        @elseif($sup['paid'] > 0)
                                            <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-amber-50 text-amber-700 border border-amber-200 rounded-lg text-[11px] font-black uppercase tracking-wider">Sebagian</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-rose-50 text-rose-600 border border-rose-200 rounded-lg text-[11px] font-black uppercase tracking-wider">Belum Bayar</span>
                                        @endif
                                    </td>
                                    <td class="px-8 py-5 whitespace-nowrap text-right">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('reports.print_supplier_profit', ['id' => $supId, 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-50 border border-emerald-200 rounded-xl text-xs font-black text-emerald-600 hover:bg-emerald-500 hover:text-white transition-all shadow-sm">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                                                Laba Sekolah
                                            </a>
                                            <a href="{{ route('reports.print_supplier', ['id' => $supId, 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-200 rounded-xl text-xs font-black text-[#1A9BD5] hover:bg-[#1A9BD5] hover:text-white hover:border-[#1A9BD5] transition-all shadow-sm">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                                Struk Supplier
                                            </a>
                                        </div>
                                    </td>
                                </tr>

                                @foreach($sup['products'] as $prod)
                                <tr class="hover:bg-gray-50/80 transition-colors">
                                    <td class="px-8 py-4 whitespace-nowrap text-sm font-bold text-gray-600 pl-16">
                                        <div class="flex items-center gap-3">
                                            <svg class="w-4 h-4 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                                            {{ $prod['name'] }}
                                        </div>
                                    </td>
                                    <td class="px-8 py-4 whitespace-nowrap text-center">
                                        <span class="px-3 py-1 bg-gray-100 text-gray-600 font-bold text-xs rounded-lg">{{ $prod['qty'] }} Unit</span>
                                    </td>
                                    <td class="px-8 py-4 whitespace-nowrap text-right text-sm font-black text-gray-800">
                                        Rp {{ number_format($prod['setoran'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-8 py-4 whitespace-nowrap text-center">
                                        @if($prod['unpaid'] <= 0)
                                            <span class="text-[11px] font-black text-emerald-600 uppercase tracking-wider">Lunas</span>
                                        @elseif($prod['paid'] > 0)
                                            <span class="text-[11px] font-black text-amber-600 uppercase tracking-wider">Sebagian</span>
                                        @else
                                            <span class="text-[11px] font-black text-rose-500 uppercase tracking-wider">Belum</span>
                                        @endif
                                    </td>
                                    <td class="px-8 py-4 whitespace-nowrap text-right text-[11px] font-bold text-gray-400">
                                        @if($prod['unpaid'] > 0)
                                            Sisa Rp {{ number_format($prod['unpaid'], 0, ',', '.') }}
                                        @endif
                                    </td>
                                </tr>
                                @endforeach

                                <tr class="bg-gray-50/50">
                                    <td class="px-8 py-5 text-xs font-black text-gray-400 text-right uppercase tracking-widest">Total Tagihan Periode :</td>
                                    <td class="px-8 py-5 text-center text-sm font-black text-[#1A9BD5]">{{ $sup['total_qty'] }} Unit</td>
                                    <td class="px-8 py-5 text-right text-lg font-black text-gray-900">Rp {{ number_format($sup['total_setoran'], 0, ',', '.') }}</td>
                                    <td class="px-8 py-5 text-center text-[11px] font-bold">
                                        @if($sup['unpaid'] > 0)
                                            <span class="text-rose-500">Kurang Rp {{ number_format($sup['unpaid'], 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-emerald-600">Sudah lunas</span>
                                        @endif
                                    </td>
                                    <td class="px-8 py-5 text-right">
                                        @if($sup['unpaid'] > 0)
                                            <form method="POST" action="{{ route('suppliers.settle', $supId) }}" onsubmit="return confirm('Catat pembayaran ke {{ addslashes($sup['name']) }} sebesar Rp {{ number_format($sup['unpaid'], 0, ',', '.') }} untuk periode {{ $startDate->format('d/m/Y') }} - {{ $endDate->format('d/m/Y') }}?\n\nPastikan uang benar-benar sudah diserahkan. Tindakan ini tercatat permanen.');">
                                                @csrf
                                                <input type="hidden" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
                                                <input type="hidden" name="end_date" value="{{ $endDate->format('Y-m-d') }}">
                                                <input type="hidden" name="note" value="Setoran periode {{ $startDate->format('d/m/Y') }} - {{ $endDate->format('d/m/Y') }}">
                                                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-rose-500 rounded-xl text-xs font-black text-white hover:bg-rose-600 transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                                    Bayar Rp {{ number_format($sup['unpaid'], 0, ',', '.') }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-[11px] font-black text-emerald-600 uppercase tracking-wider">Selesai</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-8 py-20 text-center">
                                        <svg class="w-16 h-16 text-gray-200 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" /></svg>
                                        <p class="text-gray-400 font-bold">Belum ada tagihan supplier di rentang tanggal ini.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($supplierData) > 0)
                        <tfoot class="bg-[#1A9BD5]/10 border-t-2 border-[#1A9BD5]/30">
                            <tr>
                                <td class="px-8 py-6 text-xs font-black text-gray-700 text-right uppercase tracking-widest">Grand Total Semua Supplier :</td>
                                <td class="px-8 py-6 text-center text-sm font-black text-[#1A9BD5]">{{ collect($supplierData)->sum('total_qty') }} Unit</td>
                                <td class="px-8 py-6 text-right text-xl font-black text-gray-900">Rp {{ number_format($totalHakSupplier, 0, ',', '.') }}</td>
                                <td class="px-8 py-6 text-center text-[11px] font-bold">
                                    <span class="block text-rose-500">Kurang Rp {{ number_format($totalBelumDibayar, 0, ',', '.') }}</span>
                                    <span class="block text-emerald-600">Sudah Rp {{ number_format($totalSudahDibayar, 0, ',', '.') }}</span>
                                </td>
                                <td class="px-8 py-6"></td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script>
        function switchTab(tabName) {
            const btnSekolah = document.getElementById('btn-sekolah');
            const btnSupplier = document.getElementById('btn-supplier');
            const tabSekolah = document.getElementById('tab-sekolah');
            const tabSupplier = document.getElementById('tab-supplier');

            // Hapus animasi masuk sebelumnya biar bisa di-trigger ulang
            tabSekolah.classList.remove('slide-enter-active');
            tabSupplier.classList.remove('slide-enter-active');

            if (tabName === 'sekolah') {
                // Aktifkan Tombol Sekolah (Warna Indigo)
                btnSekolah.className = 'px-8 py-3 rounded-xl font-bold text-sm transition-all duration-300 bg-indigo-600 text-white shadow-md flex items-center gap-2';
                // Matikan Tombol Supplier (Transparan)
                btnSupplier.className = 'px-8 py-3 rounded-xl font-bold text-sm transition-all duration-300 bg-transparent text-gray-500 hover:text-gray-800 hover:bg-gray-50 flex items-center gap-2';
                
                // Sembunyikan Supplier, Tampilkan Sekolah dengan transisi
                tabSupplier.classList.add('hidden');
                tabSekolah.classList.remove('hidden');
                
                // Trigger reflow biar animasi CSS jalan
                void tabSekolah.offsetWidth; 
                tabSekolah.classList.add('slide-enter-active');
            } else {
                // Aktifkan Tombol Supplier (Warna Biru Primary)
                btnSupplier.className = 'px-8 py-3 rounded-xl font-bold text-sm transition-all duration-300 bg-[#1A9BD5] text-white shadow-md flex items-center gap-2';
                // Matikan Tombol Sekolah (Transparan)
                btnSekolah.className = 'px-8 py-3 rounded-xl font-bold text-sm transition-all duration-300 bg-transparent text-gray-500 hover:text-gray-800 hover:bg-gray-50 flex items-center gap-2';
                
                // Sembunyikan Sekolah, Tampilkan Supplier dengan transisi
                tabSekolah.classList.add('hidden');
                tabSupplier.classList.remove('hidden');
                
                // Trigger reflow biar animasi CSS jalan
                void tabSupplier.offsetWidth;
                tabSupplier.classList.add('slide-enter-active');
            }
        }
    </script>
</x-app-layout>