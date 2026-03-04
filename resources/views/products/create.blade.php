<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Tambah Produk Baru
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    
                    <form action="{{ route('products.store') }}" method="POST">
                        @csrf
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6" x-data="{ type: 'own_stock' }">
                            
                            <div>
                                <label class="block font-medium text-sm text-gray-700">Nama Produk</label>
                                <input type="text" name="name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50" required placeholder="Contoh: Roti Bakar">
                            </div>

                            <div>
                                <label class="block font-medium text-sm text-gray-700">SKU / Barcode</label>
                                <input type="text" name="sku" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50" required placeholder="Scan atau ketik kode unik">
                            </div>

                            <div>
                                <label class="block font-medium text-sm text-gray-700">Harga Modal (Dari Supplier)</label>
                                <input type="number" name="price_capital" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50" required placeholder="Contoh: 7000">
                            </div>

                            <div>
                                <label class="block font-medium text-sm text-gray-700">Harga Jual (Ke Siswa)</label>
                                <input type="number" name="price_sell" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50" required placeholder="Contoh: 8000">
                            </div>

                            <div>
                                <label class="block font-medium text-sm text-gray-700">Stok Awal</label>
                                <input type="number" name="stock" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50" required>
                            </div>

                            <div>
                                <label class="block font-medium text-sm text-gray-700">Tipe Kepemilikan</label>
                                <select name="type" x-model="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50">
                                    <option value="own_stock">Milik Sendiri (Beli Putus)</option>
                                    <option value="consignment">Konsinyasi (Titipan)</option>
                                </select>
                            </div>

                            <div x-show="type === 'consignment'" 
                                 x-transition:enter="transition ease-out duration-300"
                                 x-transition:enter-start="opacity-0 transform scale-95"
                                 x-transition:enter-end="opacity-100 transform scale-100"
                                 class="col-span-1 md:col-span-2 p-5 bg-orange-50 border border-orange-200 rounded-xl mt-2 flex flex-col md:flex-row gap-6 items-center">
                                
                                <div class="w-full md:w-1/2">
                                    <label class="block font-bold text-sm text-orange-800">Pilih Supplier (Mitra)</label>
                                    <select name="supplier_id" class="mt-1 block w-full rounded-md border-orange-300 shadow-sm focus:border-orange-500 focus:ring focus:ring-orange-200">
                                        <option value="">-- Pilih Supplier --</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="w-full md:w-1/2 bg-white p-4 rounded-lg border border-orange-100 shadow-sm">
                                    <div class="flex items-start gap-3">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-orange-500 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                          <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <div>
                                            <h4 class="font-bold text-orange-800 text-sm">Sistem Cerdas Aktif</h4>
                                            <p class="text-xs text-orange-600 mt-1 leading-relaxed">
                                                Keuntungan sekolah akan dihitung <b>otomatis</b> berdasarkan selisih <b>Harga Jual</b> dikurangi <b>Harga Modal</b>. Tidak perlu repot menghitung persentase!
                                            </p>
                                        </div>
                                    </div>
                                </div>

                            </div>
                            </div>

                        <div class="flex items-center justify-end mt-8">
                            <a href="{{ route('products.index') }}" class="text-gray-600 hover:text-gray-900 mr-4 font-medium">Batal</a>
                            <button type="submit" class="bg-primary hover:bg-blue-700 text-white font-bold py-2.5 px-6 rounded-lg shadow-md transition transform hover:scale-105">
                                Simpan Produk
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>