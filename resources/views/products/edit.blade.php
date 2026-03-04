<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6 text-primary">
              <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
            </svg>
            Edit Produk: {{ $product->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    
                    <form action="{{ route('products.update', $product->id) }}" method="POST">
                        @csrf
                        @method('PUT') 
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6" x-data="{ type: '{{ old('type', $product->type) }}' }">
                            
                            <div>
                                <label class="block font-medium text-sm text-gray-700">Nama Produk</label>
                                <input type="text" name="name" value="{{ old('name', $product->name) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50" required>
                            </div>

                            <div>
                                <label class="block font-medium text-sm text-gray-700">SKU / Barcode</label>
                                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50" required>
                            </div>

                            <div>
                                <label class="block font-medium text-sm text-gray-700">Harga Modal (Dari Supplier)</label>
                                <input type="number" name="price_capital" value="{{ old('price_capital', $product->price_capital) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50" required>
                            </div>

                            <div>
                                <label class="block font-medium text-sm text-gray-700">Harga Jual (Ke Siswa)</label>
                                <input type="number" name="price_sell" value="{{ old('price_sell', $product->price_sell) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50" required>
                            </div>

                            <div>
                                <label class="block font-medium text-sm text-gray-700">Stok Saat Ini</label>
                                <input type="number" name="stock" value="{{ old('stock', $product->stock) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50" required>
                            </div>

                            <div>
                                <label class="block font-medium text-sm text-gray-700">Tipe Kepemilikan</label>
                                <select disabled class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 cursor-not-allowed">
                                    <option value="own_stock" {{ $product->type == 'own_stock' ? 'selected' : '' }}>Milik Sendiri</option>
                                    <option value="consignment" {{ $product->type == 'consignment' ? 'selected' : '' }}>Konsinyasi</option>
                                </select>
                                <input type="hidden" name="type" value="{{ $product->type }}">
                            </div>

                            <div x-show="type === 'consignment'" 
                                 class="col-span-1 md:col-span-2 p-5 bg-orange-50 border border-orange-200 rounded-xl mt-2 flex flex-col md:flex-row gap-6 items-center">
                                
                                <div class="w-full md:w-1/2">
                                    <label class="block font-bold text-sm text-orange-800">Pilih Supplier (Mitra)</label>
                                    <select name="supplier_id" class="mt-1 block w-full rounded-md border-orange-300 shadow-sm focus:border-orange-500 focus:ring focus:ring-orange-200">
                                        <option value="">-- Pilih Supplier --</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}" {{ $product->supplier_id == $supplier->id ? 'selected' : '' }}>
                                                {{ $supplier->name }}
                                            </option>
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
                                                Keuntungan sekolah dihitung <b>otomatis</b> berdasarkan selisih <b>Harga Jual</b> (Rp {{ number_format($product->price_sell, 0, ',', '.') }}) dikurangi <b>Harga Modal</b> (Rp {{ number_format($product->price_capital, 0, ',', '.') }}).
                                            </p>
                                        </div>
                                    </div>
                                </div>

                            </div>
                            </div>

                        <div class="flex items-center justify-end mt-8">
                            <a href="{{ route('products.index') }}" class="text-gray-600 hover:text-gray-900 mr-4 font-medium">Batal</a>
                            <button type="submit" class="bg-primary hover:bg-sky-600 text-white font-bold py-2.5 px-6 rounded-lg shadow-md transition transform hover:scale-105">
                                Update Produk
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>