<x-app-layout>
    <style>
        .pos-scroll::-webkit-scrollbar { width: 6px; }
        .pos-scroll::-webkit-scrollbar-track { background: transparent; }
        .pos-scroll::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 20px; }
        @keyframes pulse-blue {
            0%, 100% { box-shadow: 0 0 0 0 rgba(26, 155, 213, 0.4); }
            50% { box-shadow: 0 0 0 10px rgba(26, 155, 213, 0); }
        }
        .scan-area-active { animation: pulse-blue 2s infinite; }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="flex h-[calc(100vh-65px)] bg-gray-50 overflow-hidden" x-data="posSystem()" @keydown.window="handleGlobalKeydown($event)">
        
        <div class="w-full md:w-2/3 flex flex-col h-full relative">
            
            <div class="px-6 py-5 bg-white border-b border-gray-200 flex justify-between items-center z-10 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-[#1A9BD5] rounded-xl text-white shadow-md">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                    </div>
                    <div>
                        <h2 class="text-xl font-black text-gray-800 tracking-tight">Menu Kantin</h2>
                        <p class="text-xs text-gray-500 font-bold uppercase tracking-wider">Mode Scanner: Aktif</p>
                    </div>
                </div>
                <div class="flex gap-3">
                    <div class="flex items-center gap-2 text-sm font-bold text-[#1A9BD5] bg-blue-50 px-4 py-2 rounded-xl border border-blue-100 shadow-inner">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                        Scanner Ready
                    </div>
                </div>
            </div>

            <div class="p-6 overflow-y-auto pos-scroll flex-1">
                <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    @foreach($products as $product)
                    <button @click="addToCart({{ $product->id }}, '{{ addslashes($product->name) }}', {{ $product->price_sell }}, '{{ $product->sku ?? '' }}', {{ $product->stock }})" 
                            class="group rounded-3xl p-5 text-left flex flex-col justify-between h-full relative overflow-hidden transition-all duration-300 {{ $product->stock > 0 ? 'bg-white shadow-sm border border-gray-100 hover:shadow-xl hover:border-[#1A9BD5] hover:-translate-y-1' : 'bg-gray-100 border border-gray-200 opacity-60 cursor-not-allowed' }}">
                        
                        @if($product->stock > 0)
                        <div class="absolute top-0 right-0 w-24 h-24 bg-gradient-to-bl from-blue-50 to-transparent rounded-bl-full -mr-8 -mt-8 transition-transform duration-500 group-hover:scale-150"></div>
                        @endif

                        <div class="relative z-10">
                            <div class="flex justify-between items-start mb-2">
                                <div class="text-[10px] font-black tracking-widest px-2 py-1 rounded-md {{ $product->stock > 0 ? 'bg-blue-100 text-[#1A9BD5]' : 'bg-red-100 text-red-500' }}">
                                    STOK: {{ $product->stock }}
                                </div>
                                @if($product->stock <= 0)
                                    <span class="text-xs font-bold text-red-500">HABIS</span>
                                @endif
                            </div>
                            
                            <div class="font-extrabold text-gray-800 text-lg leading-tight mb-1 line-clamp-2">{{ $product->name }}</div>
                            <div class="text-xs font-medium text-gray-400 font-mono">{{ $product->sku ?? 'No SKU' }}</div>
                        </div>
                        
                        <div class="flex justify-between items-end mt-4 relative z-10">
                            <span class="text-[#1A9BD5] font-black text-xl tracking-tight">
                                Rp {{ number_format($product->price_sell, 0, ',', '.') }}
                            </span>
                            @if($product->stock > 0)
                            <div class="bg-gradient-to-r from-[#1A9BD5] to-blue-600 text-white w-10 h-10 rounded-2xl flex items-center justify-center shadow-lg transform group-hover:scale-110 group-hover:rotate-12 transition-all duration-300">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            @else
                            <div class="bg-gray-300 text-white w-10 h-10 rounded-2xl flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            </div>
                            @endif
                        </div>
                    </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="w-full md:w-1/3 bg-white border-l border-gray-200 flex flex-col h-full shadow-2xl z-20 relative">
            
            <div class="p-6 bg-gradient-to-r from-[#1A9BD5] to-blue-700 text-white">
                <h3 class="text-xl font-black flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                        Keranjang
                    </span>
                    <span class="bg-white/20 text-white text-sm px-3 py-1 rounded-full font-bold shadow-inner" x-text="cart.length + ' Item'"></span>
                </h3>
            </div>
            
            <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50/50 pos-scroll">
                <template x-if="cart.length === 0">
                    <div class="flex flex-col items-center justify-center h-full text-gray-400 opacity-60">
                        <svg class="w-20 h-20 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                        <p class="text-lg font-bold tracking-tight">Belum ada pesanan</p>
                        <p class="text-xs">Klik menu di samping untuk mulai</p>
                    </div>
                </template>
                
                <template x-for="(item, index) in cart" :key="item.id">
                    <div class="flex justify-between items-center p-4 bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all group">
                        <div class="flex-1">
                            <div class="font-extrabold text-gray-800 text-sm mb-1 line-clamp-1" x-text="item.name"></div>
                            <div class="flex items-center gap-2 text-xs font-bold text-gray-500">
                                <span class="bg-blue-50 text-[#1A9BD5] px-2 py-0.5 rounded-md border border-blue-100" x-text="item.qty + 'x'"></span> 
                                <span>@ Rp <span x-text="formatRupiah(item.price)"></span></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="font-black text-gray-900 text-sm" x-text="'Rp ' + formatRupiah(item.qty * item.price)"></span>
                            <button @click="removeFromCart(index)" class="text-gray-300 hover:text-red-500 hover:bg-red-50 p-2 rounded-xl transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-6 bg-white border-t border-gray-100 shadow-[0_-10px_40px_-15px_rgba(0,0,0,0.1)] z-20">
                <div class="flex justify-between items-end mb-5">
                    <span class="text-gray-400 font-bold uppercase tracking-widest text-xs mb-1">Total Tagihan</span>
                    <span class="text-4xl font-black text-[#1A9BD5] tracking-tight" x-text="'Rp ' + formatRupiah(totalAmount)"></span>
                </div>

                <div @click="document.getElementById('cardInput').focus()" class="relative bg-blue-50 border-2 border-dashed border-[#1A9BD5]/40 rounded-2xl p-4 mb-4 text-center overflow-hidden transition-all scan-area-active group cursor-pointer hover:bg-blue-100">
                    <div class="absolute inset-0 bg-[#1A9BD5] opacity-0 group-focus-within:opacity-5 transition-opacity"></div>
                    <div class="flex justify-center mb-2 text-[#1A9BD5]">
                        <svg class="w-8 h-8 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                    </div>
                    <div class="text-[10px] font-black text-[#1A9BD5] uppercase tracking-widest mb-1">Tap Kartu Siswa di Sini</div>
                    <input type="password" x-model="cardId" id="cardInput" @keydown.enter="processPayment()" 
                           class="w-full bg-transparent border-none text-center text-xl font-black text-gray-800 focus:ring-0 placeholder-blue-300/50 p-0" 
                           placeholder="••••••••••••" autofocus autocomplete="off">
                </div>

                <button @click="processPayment()" 
                        :disabled="loading || cart.length === 0 || cardId === ''"
                        class="w-full py-4 bg-gradient-to-r from-[#1A9BD5] to-blue-600 hover:from-blue-600 hover:to-[#1A9BD5] text-white font-black text-lg rounded-2xl shadow-xl transition-all duration-300 transform hover:-translate-y-1 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none disabled:shadow-none">
                    <span x-show="!loading" class="tracking-widest">BAYAR SEKARANG</span>
                    <span x-show="loading" class="flex justify-center items-center gap-2">
                        <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        MEMPROSES...
                    </span>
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
                productList: @json($products),
                scannerBuffer: '',
                lastScanTime: 0,

                get totalAmount() {
                    return this.cart.reduce((total, item) => total + (item.price * item.qty), 0);
                },

                formatRupiah(number) {
                    return new Intl.NumberFormat('id-ID').format(number);
                },

                // 🔥 LOGIKA STOK DITAMBAHKAN DI SINI
                addToCart(id, name, price, sku, maxStock) {
                    // 1. Cek kalau stok di gudang emang 0
                    if (maxStock <= 0) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Stok Habis!',
                            text: `Maaf, produk ${name} sedang kosong di gudang.`,
                            confirmButtonColor: '#d33',
                            customClass: { popup: 'rounded-3xl' }
                        });
                        return;
                    }

                    let existing = this.cart.find(i => i.id === id);
                    
                    if (existing) {
                        // 2. Cek kalau kasir masukin barang melebihi stok yang ada
                        if (existing.qty >= maxStock) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Limit Stok!',
                                text: `Lu cuma bisa masukin maksimal ${maxStock} item untuk produk ${name}.`,
                                confirmButtonColor: '#1A9BD5',
                                customClass: { popup: 'rounded-3xl' }
                            });
                            return;
                        }
                        existing.qty++;
                    } else {
                        this.cart.push({ id: id, name: name, price: price, qty: 1, sku: sku, maxStock: maxStock });
                    }
                    this.playBeep();
                },

                removeFromCart(index) {
                    this.cart.splice(index, 1);
                },

                handleGlobalKeydown(e) {
                    if (document.activeElement.id === 'cardInput') return;

                    const currentTime = new Date().getTime();
                    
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
                        // Pass maxStock saat scan barcode
                        this.addToCart(product.id, product.name, product.price_sell, product.sku, product.stock);
                    } else {
                        Swal.fire({
                            toast: true, position: 'top-end', showConfirmButton: false, timer: 3000,
                            icon: 'error', title: 'Barcode tidak ditemukan!'
                        });
                    }
                },

                playBeep() {
                    const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/951/951-preview.mp3');
                    audio.volume = 0.2;
                    audio.play().catch(e => {}); 
                },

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
                            Swal.fire({
                                icon: 'success',
                                title: 'Pembayaran Sukses!',
                                html: `<p class="font-bold text-lg text-[#1A9BD5]">Sisa Saldo: Rp ${this.formatRupiah(data.sisa_saldo)}</p>`,
                                timer: 2000,
                                showConfirmButton: false,
                                customClass: { popup: 'rounded-3xl' }
                            });

                            let printUrl = "{{ url('/pos/print') }}/" + data.transaction_id;
                            let printWindow = window.open(printUrl, '_blank', 'width=300,height=600');
                            
                            if (!printWindow) {
                                Swal.fire('Struk Gagal Muncul', 'Harap izinkan popup di browser lo!', 'warning');
                            }

                            this.cart = [];
                            this.cardId = '';
                            setTimeout(() => document.getElementById('cardInput').focus(), 500);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: data.message,
                                confirmButtonColor: '#d33',
                                customClass: { popup: 'rounded-3xl' }
                            });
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