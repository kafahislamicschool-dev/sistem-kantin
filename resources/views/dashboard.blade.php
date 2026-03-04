<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-800 leading-tight flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            Dashboard Kantin
        </h2>
    </x-slot>

    <div class="py-12 bg-gray-50">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border-b-4 border-blue-500 p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 font-bold uppercase tracking-wider">Omzet Kas Masuk</p>
                            <h3 class="text-2xl font-black text-gray-800">Rp {{ number_format($todayIncome, 0, ',', '.') }}</h3>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border-b-4 border-red-500 p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-red-100 text-red-600 mr-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm text-red-500 font-bold uppercase tracking-wider text-opacity-70">Wajib Setor Supplier</p>
                            <h3 class="text-2xl font-black text-red-600">Rp {{ number_format($totalToSupplier, 0, ',', '.') }}</h3>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border-b-4 border-green-500 p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm text-green-500 font-bold uppercase tracking-wider">Net Profit Sekolah</p>
                            <h3 class="text-2xl font-black text-green-600">Rp {{ number_format($netSchoolProfit, 0, ',', '.') }}</h3>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border-b-4 border-purple-500 p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 118 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm text-purple-500 font-bold uppercase tracking-wider">Total Transaksi</p>
                            <h3 class="text-2xl font-black text-purple-600">{{ $todayTransactionCount }} Nota</h3>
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