<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-center gap-4">
            <h2 class="font-bold text-xl text-gray-800 leading-tight flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6 text-[#1A9BD5]">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                </svg>
                Inventory Gudang
            </h2>
            
            <form action="{{ route('products.index') }}" method="GET" class="w-full md:w-1/3 relative group">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 text-gray-400 group-focus-within:text-[#1A9BD5] transition-colors" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                    </svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       class="pl-12 block w-full rounded-2xl border-gray-200 bg-white focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 sm:text-sm py-2.5 transition-all shadow-sm" 
                       placeholder="Cari produk / SKU..." autocomplete="off">
            </form>

            <a href="{{ route('products.create') }}" class="bg-[#1A9BD5] hover:bg-blue-600 text-white font-bold py-2.5 px-6 rounded-2xl shadow-md transition-all duration-300 hover:shadow-lg hover:-translate-y-0.5 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Produk
            </a>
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
        /* Hide scrollbar for clean look */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
        }
    </style>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8">

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8 items-start">
                
                <div class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 flex flex-col h-full opacity-0 animate-fade-in-up overflow-hidden" style="animation-delay: 0.1s;">
                    <div class="px-6 py-5 border-b border-gray-100 bg-blue-50/30 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-[#1A9BD5] rounded-xl text-white shadow-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                            </div>
                            <div>
                                <h3 class="font-extrabold text-gray-900 tracking-tight text-lg">Milik Sekolah</h3>
                                <p class="text-xs text-gray-500 font-medium">Produk kelolaan mandiri kantin</p>
                            </div>
                        </div>
                        <span class="bg-blue-100 text-[#1A9BD5] text-xs px-3 py-1.5 rounded-full font-black tracking-wide">{{ $ownProducts->total() }} Item</span>
                    </div>
                    
                    <div class="overflow-x-auto flex-1 no-scrollbar">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Produk</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Harga & Stok</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-50">
                                @forelse($ownProducts as $product)
                                <tr class="hover:bg-blue-50/30 transition-colors group">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-4">
                                            <div class="flex-shrink-0 h-10 w-10 bg-gradient-to-br from-blue-100 to-blue-50 rounded-xl flex items-center justify-center text-[#1A9BD5] font-black text-lg border border-blue-100">
                                                {{ substr($product->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <div class="text-sm font-bold text-gray-900 line-clamp-1 mb-0.5">{{ $product->name }}</div>
                                                <div class="text-xs text-gray-400 font-mono tracking-widest">{{ $product->sku }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-black text-gray-800">Rp {{ number_format($product->price_sell, 0, ',', '.') }}</div>
                                        <div class="flex items-center gap-2 mt-1">
                                            <div class="text-[10px] text-gray-400 font-medium">Modal: Rp {{ number_format($product->price_capital, 0, ',', '.') }}</div>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold tracking-wide {{ $product->stock < 10 ? 'bg-red-50 text-red-600 border border-red-100' : 'bg-green-50 text-green-600 border border-green-100' }}">
                                                Stok: {{ $product->stock }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <div class="flex justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <a href="{{ route('products.edit', $product->id) }}" class="p-2 text-gray-400 hover:text-[#1A9BD5] bg-gray-50 hover:bg-blue-50 border border-transparent hover:border-blue-100 rounded-xl transition-all" title="Edit">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </a>
                                            <button onclick="confirmDelete({{ $product->id }})" class="p-2 text-gray-400 hover:text-red-500 bg-gray-50 hover:bg-red-50 border border-transparent hover:border-red-100 rounded-xl transition-all" title="Hapus">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                            <form id="delete-form-{{ $product->id }}" action="{{ route('products.destroy', $product->id) }}" method="POST" style="display: none;">@csrf @method('DELETE')</form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-16 text-center">
                                        <svg class="w-12 h-12 text-gray-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" /></svg>
                                        <p class="text-gray-400 font-medium text-sm">Belum ada data produk milik sekolah.</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-center sm:justify-end">
                        {{ $ownProducts->appends(['search' => request('search'), 'consign_page' => request('consign_page')])->links() }}
                    </div>
                </div>

                <div class="bg-white shadow-sm sm:rounded-3xl border border-gray-100 flex flex-col h-full opacity-0 animate-fade-in-up overflow-hidden" style="animation-delay: 0.2s;">
                    <div class="px-6 py-5 border-b border-gray-100 bg-orange-50/30 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-orange-500 rounded-xl text-white shadow-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                            </div>
                            <div>
                                <h3 class="font-extrabold text-gray-900 tracking-tight text-lg">Titipan (Konsinyasi)</h3>
                                <p class="text-xs text-gray-500 font-medium">Produk supply dari mitra</p>
                            </div>
                        </div>
                        <span class="bg-orange-100 text-orange-600 text-xs px-3 py-1.5 rounded-full font-black tracking-wide">{{ $consignmentProducts->total() }} Item</span>
                    </div>
                    
                    <div class="overflow-x-auto flex-1 no-scrollbar">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Produk & Stok</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Info Supplier</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-50">
                                @forelse($consignmentProducts as $product)
                                <tr class="hover:bg-orange-50/30 transition-colors group">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-4">
                                            <div class="flex-shrink-0 h-10 w-10 bg-gradient-to-br from-orange-100 to-orange-50 rounded-xl flex items-center justify-center text-orange-600 font-black text-lg border border-orange-100">
                                                {{ substr($product->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <div class="text-sm font-bold text-gray-900 line-clamp-1 mb-0.5">{{ $product->name }}</div>
                                                <div class="flex items-center gap-2">
                                                    <div class="text-xs text-gray-400 font-mono tracking-widest">{{ $product->sku }}</div>
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold tracking-wide bg-gray-100 text-gray-600 border border-gray-200">
                                                        Stok: {{ $product->stock }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-bold text-gray-800 line-clamp-1">{{ $product->supplier->name ?? 'Anonim' }}</div>
                                        <div class="text-[10px] text-orange-500 font-bold mt-1 tracking-wide uppercase">Bagi Hasil: {{ $product->profit_share_percent }}%</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <div class="flex justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <a href="{{ route('products.edit', $product->id) }}" class="p-2 text-gray-400 hover:text-orange-500 bg-gray-50 hover:bg-orange-50 border border-transparent hover:border-orange-100 rounded-xl transition-all" title="Edit">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </a>
                                            <button onclick="confirmDelete({{ $product->id }})" class="p-2 text-gray-400 hover:text-red-500 bg-gray-50 hover:bg-red-50 border border-transparent hover:border-red-100 rounded-xl transition-all" title="Hapus">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                            <form id="delete-form-{{ $product->id }}" action="{{ route('products.destroy', $product->id) }}" method="POST" style="display: none;">@csrf @method('DELETE')</form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-16 text-center">
                                        <svg class="w-12 h-12 text-gray-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                        <p class="text-gray-400 font-medium text-sm">Belum ada data produk titipan.</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-center sm:justify-end">
                        {{ $consignmentProducts->appends(['search' => request('search'), 'own_page' => request('own_page')])->links() }}
                    </div>
                </div>

            </div>

        </div>
    </div>

    @if(session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Aksi Ditolak!',
                    text: '{!! session('error') !!}',
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Saya Mengerti',
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-xl px-6 py-2.5 font-bold shadow-md'
                    }
                });
            });
        </script>
    @endif

    @if(session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: '{!! session('success') !!}',
                    confirmButtonColor: '#1A9BD5',
                    timer: 2000,
                    showConfirmButton: false,
                    customClass: {
                        popup: 'rounded-2xl'
                    }
                });
            });
        </script>
    @endif

    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Hapus Produk?',
                text: "Data ini akan dihapus permanen. Aksi ini tidak dapat dibatalkan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'Ya, Hapus Permanen',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl px-6 py-2.5 font-bold shadow-md',
                    cancelButton: 'rounded-xl px-6 py-2.5 font-bold shadow-sm bg-gray-500'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            })
        }
    </script>
</x-app-layout>