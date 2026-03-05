<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-800 leading-tight flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            Dashboard Hari Ini
        </h2>
    </x-slot>

    <div class="py-12 bg-gray-50 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                
                <div class="bg-white rounded-2xl shadow-sm border border-blue-100 overflow-hidden">
                    <div class="bg-blue-50/50 px-6 py-4 border-b border-blue-100 flex items-center gap-3">
                        <div class="p-2 bg-blue-100 text-blue-600 rounded-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3zM3.31 9.397L5 10.12v4.102a8.969 8.969 0 00-1.05-.174 1 1 0 01-.89-.89 11.115 11.115 0 01.25-3.762zM9.3 16.573A9.026 9.026 0 007 14.935v-3.957l1.818.78a3 3 0 002.364 0l5.508-2.361a11.026 11.026 0 01.25 3.762 1 1 0 01-.89.89 8.968 8.968 0 00-5.35 2.524 1 1 0 01-1.4 0zM6 18a1 1 0 001-1v-2.065a8.935 8.935 0 00-2-.712V17a1 1 0 001 1z" /></svg>
                        </div>
                        <h3 class="font-black text-gray-800 tracking-tight">Zona Sekolah</h3>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-500 font-medium">Omzet Barang Sendiri</span>
                            <span class="font-bold text-gray-800">Rp {{ number_format($schoolOwnProductSales, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center pb-4 border-b border-gray-100">
                            <span class="text-sm text-gray-500 font-medium">Modal Belanja (HPP)</span>
                            <span class="font-bold text-red-500">- Rp {{ number_format($schoolOwnProductCapital, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center pt-2">
                            <span class="text-sm font-bold text-blue-600 uppercase">Laba Bersih Sekolah</span>
                            <span class="text-xl font-black text-blue-600">Rp {{ number_format($schoolOwnProductNetProfit, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-orange-100 overflow-hidden">
                    <div class="bg-orange-50/50 px-6 py-4 border-b border-orange-100 flex items-center gap-3">
                        <div class="p-2 bg-orange-100 text-orange-600 rounded-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M4 3a2 2 0 100 4h12a2 2 0 100-4H4z" /><path fill-rule="evenodd" d="M3 8h14v7a2 2 0 01-2 2H5a2 2 0 01-2-2V8zm5 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z" clip-rule="evenodd" /></svg>
                        </div>
                        <h3 class="font-black text-gray-800 tracking-tight">Zona Supplier (Titipan)</h3>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-500 font-medium">Total Penjualan Titipan</span>
                            <span class="font-bold text-gray-800">Rp {{ number_format($consignmentSales, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center pb-4 border-b border-gray-100">
                            <span class="text-sm font-bold text-red-500">WAJIB SETOR (Modal)</span>
                            <span class="font-black text-red-600">- Rp {{ number_format($totalToSupplier, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center pt-2">
                            <span class="text-sm font-bold text-orange-500 uppercase">Komisi / Fee Sekolah</span>
                            <span class="text-xl font-black text-orange-500">Rp {{ number_format($schoolProfitFromConsignment, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-emerald-600 rounded-2xl shadow-lg border border-emerald-700 overflow-hidden transform transition hover:-translate-y-1">
                    <div class="bg-emerald-700/50 px-6 py-4 border-b border-emerald-500/30 flex items-center justify-between">
                        <h3 class="font-black text-white tracking-tight">GRAND TOTAL KANTIN</h3>
                        <span class="px-2 py-1 bg-emerald-500 text-white text-xs font-bold rounded-md">{{ $todayTransactionCount }} Nota</span>
                    </div>
                    <div class="p-6 space-y-5">
                        <div class="flex flex-col">
                            <span class="text-emerald-100 text-xs font-bold uppercase tracking-wider mb-1">Total Uang Laci FIsik (Omzet)</span>
                            <span class="text-3xl font-black text-white leading-none">Rp {{ number_format($todayIncome, 0, ',', '.') }}</span>
                        </div>
                        
                        <div class="pt-4 border-t border-emerald-500/50 flex flex-col">
                            <span class="text-emerald-100 text-xs font-bold uppercase tracking-wider mb-1">Total Keuntungan Bersih</span>
                            <div class="flex items-center gap-2">
                                <span class="text-2xl font-black text-yellow-300">Rp {{ number_format($netSchoolProfit, 0, ',', '.') }}</span>
                                <span class="text-[10px] text-emerald-100 leading-tight">(Laba Sekolah + Komisi)</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                
                <div class="bg-white shadow-sm sm:rounded-2xl p-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                        🔥 Produk Terlaris Hari Ini
                    </h3>
                    <div class="space-y-4">
                        @forelse($topProducts as $top)
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl border border-gray-100">
                            <div class="flex items-center gap-3">
                                <span class="flex items-center justify-center w-8 h-8 rounded-full bg-blue-600 text-white font-bold text-xs">{{ $loop->iteration }}</span>
                                <div>
                                    <p class="font-bold text-gray-800">{{ $top->product->name }}</p>
                                    <p class="text-xs text-gray-400 capitalize">{{ $top->product->type == 'own_stock' ? 'Stok Sendiri' : 'Barang Titipan' }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="font-black text-blue-600">{{ $top->total_qty }}x</p>
                                <p class="text-[10px] text-gray-400 uppercase font-bold">Terjual</p>
                            </div>
                        </div>
                        @empty
                        <p class="text-center text-gray-400 py-10 italic text-sm">Belum ada penjualan hari ini</p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white shadow-sm sm:rounded-2xl p-6 border-2 border-red-50">
                    <h3 class="text-lg font-bold text-red-600 mb-4 flex items-center gap-2">
                        ⚠️ Stok Kritis (Segera Restok)
                    </h3>
                    <div class="overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Produk</th>
                                    <th class="px-4 py-3 text-center text-xs font-bold text-gray-500 uppercase">Sisa</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse($lowStockProducts as $low)
                                <tr>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm font-bold text-gray-800">{{ $low->name }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-center">
                                        <span class="px-3 py-1 rounded-full text-xs font-black {{ $low->stock <= 2 ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700' }}">
                                            {{ $low->stock }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-right">
                                        <a href="{{ route('products.edit', $low->id) }}" class="text-blue-600 hover:underline text-xs font-bold">Restok</a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-10 text-center text-gray-400 italic text-sm">Semua stok masih aman</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm flex items-center justify-between border border-gray-100">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase">Total Siswa Terdaftar</p>
                        <h4 class="text-2xl font-black text-gray-800">{{ $totalStudents }} Orang</h4>
                    </div>
                    <div class="p-4 bg-blue-50 text-blue-500 rounded-xl">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm flex items-center justify-between border border-gray-100">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase">Koleksi Menu Kantin</p>
                        <h4 class="text-2xl font-black text-gray-800">{{ $totalProducts }} Item</h4>
                    </div>
                    <div class="p-4 bg-orange-50 text-orange-500 rounded-xl">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>