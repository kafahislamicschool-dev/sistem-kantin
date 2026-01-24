<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="flex h-[calc(100vh-65px)] bg-gray-100" x-data="posSystem()">
        
        <div class="w-full md:w-2/3 p-6 overflow-y-auto">
            
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Menu Kantin</h2>
                    <p class="text-sm text-gray-500">Silakan pilih menu di bawah</p>
                </div>
                <div class="text-sm font-semibold text-gray-500 bg-white px-3 py-1 rounded-lg shadow-sm border border-gray-200">
                    📅 {{ now()->format('d M Y') }}
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach($products as $product)
                <button @click="addToCart({{ $product->id }}, '{{ $product->name }}', {{ $product->price_sell }})" 
                        class="group bg-white rounded-xl shadow-sm hover:shadow-md transition-all duration-200 p-4 border border-gray-100 text-left flex flex-col justify-between h-full hover:ring-2 hover:ring-primary/50 relative overflow-hidden">
                    
                    <div class="absolute top-0 right-0 w-16 h-16 bg-blue-100 rounded-bl-full -mr-8 -mt-8 transition-transform group-hover:scale-150"></div>

                    <div>
                        <div class="font-bold text-gray-800 text-lg mb-1 leading-tight">{{ $product->name }}</div>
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
            
            <div class="p-5 border-b border-gray-100 bg-white shadow-sm">
                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                    🛒 Keranjang
                    <span class="ml-2 bg-blue-100 text-blue-700 text-xs px-2 py-1 rounded-full" x-text="cart.length + ' item'"></span>
                </h3>
            </div>
            
            <div class="flex-1 overflow-y-auto p-5 space-y-3 bg-gray-50/50">
                <template x-if="cart.length === 0">
                    <div class="flex flex-col items-center justify-center h-full text-gray-400 opacity-60">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-20 w-20 mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <p class="text-sm font-medium">Belum ada menu yang dipilih</p>
                    </div>
                </template>
                
                <template x-for="(item, index) in cart" :key="item.id">
                    <div class="flex justify-between items-center p-3 bg-white rounded-xl border border-gray-200 shadow-sm">
                        <div>
                            <div class="font-bold text-gray-800 text-sm" x-text="item.name"></div>
                            <div class="text-xs text-gray-500 mt-1">
                                <span x-text="item.qty"></span> x Rp <span x-text="formatRupiah(item.price)"></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-bold text-blue-600 text-sm" x-text="'Rp ' + formatRupiah(item.qty * item.price)"></span>
                            <button @click="removeFromCart(index)" class="text-gray-400 hover:text-red-500 transition p-1 hover:bg-red-50 rounded-full">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-6 bg-white border-t border-gray-200 shadow-[0_-4px_20px_-5px_rgba(0,0,0,0.1)] z-20">
                <div class="flex justify-between items-end mb-6">
                    <span class="text-gray-500 text-sm font-medium">Total Tagihan</span>
                    <span class="text-3xl font-extrabold text-gray-900 tracking-tight" x-text="'Rp ' + formatRupiah(totalAmount)"></span>
                </div>

                <div class="relative mb-4">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </div>
                    <input type="text" x-model="cardId" @keydown.enter="processPayment()" 
                           class="pl-10 block w-full rounded-xl border-gray-300 bg-gray-50 focus:border-blue-500 focus:ring-blue-500 text-gray-800 placeholder-gray-400 py-3 transition shadow-sm" 
                           placeholder="Tap Kartu Siswa disini..." autofocus autocomplete="off">
                </div>

                <button @click="processPayment()" 
                        :disabled="loading || cart.length === 0 || cardId === ''"
                        class="w-full py-4 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all transform active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed flex justify-center items-center gap-2">
                    <span x-show="!loading" class="flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                        </svg>
                        BAYAR SEKARANG
                    </span>
                    <span x-show="loading" class="flex items-center gap-2">
                        <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Memproses...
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
                    const audio = new Audio('https://codeskulptor-demos.commondatastorage.googleapis.com/pang/pop.mp3');
                    audio.volume = 0.5;
                    audio.play().catch(e => {}); 
                },

                removeFromCart(index) {
                    this.cart.splice(index, 1);
                },

                processPayment() {
                    if (this.cart.length === 0 || this.cardId === '') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Oops...',
                            text: 'Keranjang kosong atau Kartu belum di-scan!',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        return;
                    }
                    
                    this.loading = true;

                    // --- INI DIA LOGIC FIX-NYA ---
                    fetch('{{ route('pos.pay') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json' // Paksa terima JSON biar gak redirect 302
                        },
                        body: JSON.stringify({
                            nfc_card_id: this.cardId, // <--- PERBAIKAN: Ganti card_id jadi nfc_card_id
                            cart: this.cart,
                            total_amount: this.totalAmount // <--- PERBAIKAN: Kirim Total juga
                        })
                    })
                    .then(async response => {
                        const data = await response.json();
                        if (!response.ok) {
                            // Kalau error (400, 404, 422), lempar ke catch
                            throw new Error(data.message || 'Terjadi kesalahan sistem');
                        }
                        return data;
                    })
                    .then(data => {
                        this.loading = false;
                        
                        // SUKSES!
                        Swal.fire({
                            icon: 'success',
                            title: 'Transaksi Berhasil!',
                            html: `<div class="text-lg">Sisa Saldo: <b>Rp ${this.formatRupiah(data.new_balance || 0)}</b></div>`,
                            showConfirmButton: true,
                            confirmButtonText: 'OK',
                            timer: 3000
                        });

                        // Reset
                        this.cart = [];
                        this.cardId = '';
                        document.querySelector('input[type="text"]').focus();
                    })
                    .catch(error => {
                        this.loading = false;
                        
                        // TAMPILKAN ERROR YANG SEBENARNYA
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: error.message,
                            confirmButtonColor: '#d33'
                        });
                        
                        // Reset input kartu biar bisa coba lagi
                        this.cardId = '';
                        document.querySelector('input[type="text"]').focus();
                    });
                }
            }
        }
    </script>
</x-app-layout>