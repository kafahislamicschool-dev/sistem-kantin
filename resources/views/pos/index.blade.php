<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="flex h-[calc(100vh-65px)] bg-gray-100" x-data="posSystem()" @keydown.window="handleGlobalKeydown($event)">
        
        <div class="w-full md:w-2/3 p-6 overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Menu Kantin</h2>
                    <p class="text-sm text-gray-500 font-medium">Mode Scanner Aktif: Scan Barcode atau Klik Menu</p>
                </div>
                <div class="flex gap-2">
                    <div class="text-sm font-semibold text-blue-600 bg-blue-50 px-3 py-2 rounded-lg border border-blue-200">
                        🛒 Scanner Ready
                    </div>
                    <div class="text-sm font-semibold text-gray-500 bg-white px-3 py-2 rounded-lg shadow-sm border border-gray-200">
                        📅 {{ now()->format('d M Y') }}
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach($products as $product)
                <button @click="addToCart({{ $product->id }}, '{{ $product->name }}', {{ $product->price_sell }}, '{{ $product->sku ?? '' }}')" 
                        class="group bg-white rounded-xl shadow-sm hover:shadow-md transition-all duration-200 p-4 border border-gray-100 text-left flex flex-col justify-between h-full hover:ring-2 hover:ring-blue-500 relative overflow-hidden">
                    
                    <div class="absolute top-0 right-0 w-16 h-16 bg-blue-50 rounded-bl-full -mr-8 -mt-8 transition-transform group-hover:scale-150"></div>

                    <div>
                        <div class="font-bold text-gray-800 text-lg mb-1 leading-tight">{{ $product->name }}</div>
                        <div class="text-xs font-semibold text-blue-500">{{ $product->sku ?? 'No SKU' }}</div>
                        <div class="text-xs text-gray-400 mb-2">Stok: {{ $product->stock }}</div>
                    </div>
                    
                    <div class="flex justify-between items-end mt-2">
                        <span class="text-blue-600 font-bold text-lg">
                            Rp {{ number_format($product->price_sell, 0, ',', '.') }}
                        </span>
                        <div class="bg-blue-600 text-white w-8 h-8 rounded-full flex items-center justify-center shadow-lg transform group-hover:scale-110 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>
                </button>
                @endforeach
            </div>
        </div>

        <div class="w-full md:w-1/3 bg-white border-l border-gray-200 flex flex-col h-full shadow-2xl z-10">
            
            <div class="p-5 border-b border-gray-100 bg-white">
                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                    🛒 Keranjang Belanja
                    <span class="ml-2 bg-blue-100 text-blue-700 text-xs px-2 py-1 rounded-full" x-text="cart.length + ' item'"></span>
                </h3>
            </div>
            
            <div class="flex-1 overflow-y-auto p-5 space-y-3 bg-gray-50/50">
                <template x-if="cart.length === 0">
                    <div class="flex flex-col items-center justify-center h-full text-gray-400">
                        <p class="text-sm font-medium">Belum ada barang dipilih</p>
                    </div>
                </template>
                
                <template x-for="(item, index) in cart" :key="item.id">
                    <div class="flex justify-between items-center p-3 bg-white rounded-xl border border-gray-200 shadow-sm">
                        <div class="flex-1">
                            <div class="font-bold text-gray-800 text-sm" x-text="item.name"></div>
                            <div class="text-xs text-gray-500 mt-1">
                                <span class="bg-gray-100 px-2 py-0.5 rounded" x-text="item.qty + 'x'"></span> @ Rp <span x-text="formatRupiah(item.price)"></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-bold text-blue-600 text-sm" x-text="'Rp ' + formatRupiah(item.qty * item.price)"></span>
                            <button @click="removeFromCart(index)" class="text-gray-400 hover:text-red-500 p-1 hover:bg-red-50 rounded-full">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-6 bg-white border-t border-gray-200 shadow-inner">
                <div class="flex justify-between items-center mb-6">
                    <span class="text-gray-500 font-bold uppercase tracking-widest text-xs">Total Akhir</span>
                    <span class="text-3xl font-black text-blue-600" x-text="'Rp ' + formatRupiah(totalAmount)"></span>
                </div>

                <div class="bg-blue-50 border-2 border-dashed border-blue-200 rounded-xl p-4 mb-4 text-center">
                    <div class="text-xs font-bold text-blue-400 uppercase mb-2">Area Scan Kartu Siswa</div>
                    <input type="password" x-model="cardId" id="cardInput" @keydown.enter="processPayment()" 
                           class="w-full bg-transparent border-none text-center text-xl font-bold text-blue-800 focus:ring-0 placeholder-blue-200" 
                           placeholder="SILAKAN TAP KARTU..." autofocus autocomplete="off">
                </div>

                <button @click="processPayment()" 
                        :disabled="loading || cart.length === 0 || cardId === ''"
                        class="w-full py-4 bg-blue-600 hover:bg-blue-700 text-white font-black rounded-xl shadow-lg transition-all disabled:opacity-50">
                    <span x-show="!loading">BAYAR SEKARANG</span>
                    <span x-show="loading">MEMPROSES...</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        function posSystem() {
            return {
                cart: [],
                cardId: '',
                loading: false,
                // Daftar produk dari PHP buat pencarian scanner
                productList: @json($products),
                scannerBuffer: '',
                lastScanTime: 0,

                get totalAmount() {
                    return this.cart.reduce((total, item) => total + (item.price * item.qty), 0);
                },

                formatRupiah(number) {
                    return new Intl.NumberFormat('id-ID').format(number);
                },

                // Logic Tambah ke Keranjang
                addToCart(id, name, price, sku) {
                    let existing = this.cart.find(i => i.id === id);
                    if (existing) {
                        existing.qty++;
                    } else {
                        this.cart.push({ id: id, name: name, price: price, qty: 1, sku: sku });
                    }
                    this.playBeep();
                },

                removeFromCart(index) {
                    this.cart.splice(index, 1);
                },

                // INDOMARET STYLE: Handle scan barcode barang secara global
                handleGlobalKeydown(e) {
                    // Jika kasir lagi fokus di input kartu, jangan jalankan scanner barang
                    if (document.activeElement.id === 'cardInput') return;

                    const currentTime = new Date().getTime();
                    
                    // Reset buffer jika jeda ketikan terlalu lama (bukan scanner)
                    if (currentTime - this.lastScanTime > 100) {
                        this.scannerBuffer = '';
                    }

                    if (e.key === 'Enter') {
                        if (this.scannerBuffer.length > 2) {
                            this.findAndAddBySku(this.scannerBuffer);
                        }
                        this.scannerBuffer = '';
                    } else {
                        if (e.key.length === 1) {
                            this.scannerBuffer += e.key;
                        }
                    }
                    this.lastScanTime = currentTime;
                },

                findAndAddBySku(sku) {
                    let product = this.productList.find(p => p.sku === sku);
                    if (product) {
                        this.addToCart(product.id, product.name, product.price_sell, product.sku);
                    } else {
                        console.log("Product SKU " + sku + " tidak ditemukan");
                    }
                },

                playBeep() {
                    const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/951/951-preview.mp3');
                    audio.volume = 0.2;
                    audio.play().catch(e => {}); 
                },

                // PROSES BAYAR
                processPayment() {
                    if (this.cart.length === 0 || this.cardId === '') return;
                    
                    this.loading = true;

                    fetch("{{ route('pos.pay') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            nfc_card_id: this.cardId,
                            cart: this.cart,
                            total_amount: this.totalAmount
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.loading = false;
                        if (data.status === 'success') {
                            // 1. POPUP SUKSES
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: 'Sisa Saldo: Rp ' + this.formatRupiah(data.sisa_saldo),
                                timer: 2000
                            });

                            // 2. CETAK STRUK (Otomatis buka tab baru)
                            let printUrl = "{{ url('/pos/print') }}/" + data.transaction_id;
                            let printWindow = window.open(printUrl, '_blank', 'width=300,height=600');
                            
                            if (!printWindow) {
                                Swal.fire('Struk Gagal Muncul', 'Harap izinkan popup di browser lo!', 'warning');
                            }

                            // 3. RESET SEMUA
                            this.cart = [];
                            this.cardId = '';
                            setTimeout(() => document.getElementById('cardInput').focus(), 500);
                        } else {
                            Swal.fire('Gagal!', data.message, 'error');
                            this.cardId = '';
                            document.getElementById('cardInput').focus();
                        }
                    })
                    .catch(e => {
                        this.loading = false;
                        Swal.fire('Error!', 'Koneksi ke server bermasalah', 'error');
                        this.cardId = '';
                    });
                }
            }
        }
    </script>
</x-app-layout>