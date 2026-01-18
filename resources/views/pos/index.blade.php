<x-app-layout>
    <div class="flex h-[calc(100vh-65px)] bg-gray-100" x-data="posSystem()">
        
        <div class="w-full md:w-2/3 p-6 overflow-y-auto">
            
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Menu Kantin</h2>
                <div class="text-sm text-gray-500">
                    {{ now()->format('d M Y') }}
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach($products as $product)
                <button @click="addToCart({{ $product->id }}, '{{ $product->name }}', {{ $product->price_sell }})" 
                        class="group bg-white rounded-xl shadow-sm hover:shadow-md transition-all duration-200 p-4 border border-gray-100 text-left flex flex-col justify-between h-full hover:ring-2 hover:ring-primary/50 relative overflow-hidden">
                    
                    <div class="absolute top-0 right-0 w-16 h-16 bg-primary/10 rounded-bl-full -mr-8 -mt-8 transition-transform group-hover:scale-150"></div>

                    <div>
                        <div class="font-bold text-gray-800 text-lg mb-1">{{ $product->name }}</div>
                        <div class="text-xs text-gray-400 mb-2">Stok: {{ $product->stock }}</div>
                    </div>
                    
                    <div class="flex justify-between items-end mt-2">
                        <span class="text-primary font-bold text-lg">
                            Rp {{ number_format($product->price_sell, 0, ',', '.') }}
                        </span>
                        <div class="bg-primary text-white w-8 h-8 rounded-full flex items-center justify-center shadow-lg transform group-hover:scale-110 transition">
                            +
                        </div>
                    </div>
                </button>
                @endforeach
            </div>
        </div>

        <div class="w-full md:w-1/3 bg-white border-l border-gray-200 flex flex-col h-full shadow-xl z-10">
            
            <div class="p-5 border-b border-gray-100 bg-white">
                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                    🛒 Keranjang Belanja
                    <span class="ml-2 bg-primary/10 text-primary text-xs px-2 py-1 rounded-full" x-text="cart.length + ' item'"></span>
                </h3>
            </div>
            
            <div class="flex-1 overflow-y-auto p-5 space-y-4">
                <template x-if="cart.length === 0">
                    <div class="flex flex-col items-center justify-center h-full text-gray-400 opacity-50">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <p class="text-sm font-medium">Keranjang masih kosong</p>
                    </div>
                </template>
                
                <template x-for="(item, index) in cart" :key="item.id">
                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg border border-gray-100 hover:border-primary/30 transition">
                        <div>
                            <div class="font-bold text-gray-800" x-text="item.name"></div>
                            <div class="text-xs text-gray-500 mt-1">
                                <span x-text="item.qty"></span> x Rp <span x-text="formatRupiah(item.price)"></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-bold text-primary" x-text="'Rp ' + formatRupiah(item.qty * item.price)"></span>
                            <button @click="removeFromCart(index)" class="text-gray-400 hover:text-red-500 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-6 bg-white border-t border-gray-100 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)]">
                <div class="flex justify-between items-end mb-6">
                    <span class="text-gray-500 text-sm">Total Tagihan</span>
                    <span class="text-3xl font-bold text-gray-800" x-text="'Rp ' + formatRupiah(totalAmount)"></span>
                </div>

                <div class="relative mb-4">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                        </svg>
                    </div>
                    <input type="text" x-model="cardId" @keydown.enter="processPayment()" 
                           class="pl-10 block w-full rounded-lg border-gray-300 bg-gray-50 focus:border-primary focus:ring-primary text-gray-800 placeholder-gray-400 py-3" 
                           placeholder="Tap Kartu Siswa disini..." autofocus autocomplete="off">
                </div>

                <button @click="processPayment()" 
                        :disabled="loading || cart.length === 0 || cardId === ''"
                        class="w-full py-4 bg-primary hover:bg-sky-600 text-white font-bold rounded-lg shadow-lg hover:shadow-xl transition-all transform active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed flex justify-center items-center gap-2">
                    <span x-show="!loading">BAYAR SEKARANG</span>
                    <span x-show="loading">
                        <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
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

                get totalAmount() {
                    return this.cart.reduce((total, item) => total + (item.price * item.qty), 0);
                },

                formatRupiah(number) {
                    return new Intl.NumberFormat('id-ID').format(number);
                },

                addToCart(id, name, price) {
                    let existing = this.cart.find(i => i.id === id);
                    if (existing) {
                        existing.qty++;
                    } else {
                        this.cart.push({ id: id, name: name, price: price, qty: 1 });
                    }
                    // Sound effect optional: new Audio('/beep.mp3').play();
                },

                removeFromCart(index) {
                    this.cart.splice(index, 1);
                },

                processPayment() {
                    if (this.cart.length === 0 || this.cardId === '') return;
                    
                    this.loading = true;

                    fetch('{{ route('pos.pay') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            card_id: this.cardId,
                            cart: this.cart
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        this.loading = false;
                        if (data.status === 'success') {
                            // Pakai SweetAlert atau Alert biasa
                            alert('✅ TRANSAKSI SUKSES!\n\nSisa Saldo: Rp ' + this.formatRupiah(data.sisa_saldo));
                            this.cart = [];
                            this.cardId = '';
                            // Fokus balik ke input biar bisa scan lagi
                            document.querySelector('input[type="text"]').focus();
                        } else {
                            alert('❌ GAGAL: ' + data.message);
                        }
                    })
                    .catch(error => {
                        this.loading = false;
                        alert('❌ ERROR SYSTEM');
                    });
                }
            }
        }
    </script>
</x-app-layout>