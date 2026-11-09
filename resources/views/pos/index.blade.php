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
        
        /* Mencegah zoom di HP saat tap input */
        @media screen and (max-width: 768px) {
            input, select, textarea { font-size: 16px !important; }
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="flex h-[calc(100vh-65px)] bg-gray-50 overflow-hidden relative" x-data="posSystem()" @keydown.window="handleGlobalKeydown($event)">
        
        <div class="w-full lg:w-2/3 xl:w-3/4 flex flex-col h-full relative z-10">
            
            <div class="px-4 sm:px-6 py-4 sm:py-5 bg-white border-b border-gray-200 flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-sm">
                {{-- Kiri: Judul Menu Kantin & Status Scanner --}}
                <div class="flex items-center gap-3 shrink-0">
                    <div class="p-2 sm:p-2.5 bg-[#1A9BD5] rounded-xl text-white shadow-md">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                    </div>
                    <div>
                        <h2 class="text-lg sm:text-xl font-black text-gray-800 tracking-tight">Menu Kantin</h2>
                        <p class="text-[10px] sm:text-xs text-gray-500 font-bold uppercase tracking-wider">Mode Scanner: Aktif</p>
                    </div>
                </div>

                {{-- Tengah: Search Inventory (Pencarian Barang) --}}
                <div class="flex-1 max-w-md mx-auto w-full">
                    <div class="relative w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        {{-- Penanda anti-autofill: browser mengira pasangan
                             [text + password] di halaman ini adalah form login dan
                             mengisikan email+sandi kasir ke sini. autocomplete="off"
                             saja tidak dipanuti Chrome untuk form login, jadi kita
                             pakai kombinasinya + penjaga di init(). --}}
                        <input type="text"
                               id="searchInventoryInput"
                               x-model="searchQuery"
                               placeholder="Cari barang atau kode SKU..."
                               autocomplete="off"
                               data-lpignore="true"
                               data-1p-ignore
                               data-bwignore
                               class="w-full pl-10 pr-9 py-2 sm:py-2.5 bg-gray-50 hover:bg-gray-100/80 focus:bg-white text-sm font-semibold text-gray-800 rounded-xl border border-gray-200 focus:border-[#1A9BD5] focus:ring-2 focus:ring-[#1A9BD5]/20 transition-all outline-none placeholder-gray-400 shadow-inner">
                        <button type="button"
                                x-show="searchQuery.length > 0"
                                @click="searchQuery = ''"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 transition-colors"
                                style="display: none;">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Kanan: Badge Status Scanner --}}
                <div class="flex gap-3 shrink-0 justify-end">
                    <div class="hidden sm:flex items-center gap-2 text-sm font-bold text-[#1A9BD5] bg-blue-50 px-4 py-2 rounded-xl border border-blue-100 shadow-inner">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                        Scanner Ready
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-6 overflow-y-auto pos-scroll flex-1 pb-24 lg:pb-6">
                {{-- State ketika pencarian tidak menemukan hasil --}}
                <div x-show="filteredProducts.length === 0" class="flex flex-col items-center justify-center h-64 text-gray-400 py-12 text-center" style="display: none;">
                    <div class="p-4 bg-gray-100 rounded-full mb-3 text-gray-400">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <p class="text-base font-extrabold text-gray-600">Barang Tidak Ditemukan</p>
                    <p class="text-xs text-gray-400 mt-1 max-w-xs">Tidak ada menu atau SKU yang cocok dengan kata kunci "<span class="font-bold text-[#1A9BD5]" x-text="searchQuery"></span>".</p>
                    <button type="button" @click="searchQuery = ''" class="mt-4 px-4 py-2 bg-blue-50 hover:bg-blue-100 text-[#1A9BD5] text-xs font-bold rounded-xl transition-colors">
                        Reset Pencarian
                    </button>
                </div>

                <div x-show="filteredProducts.length > 0" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
                    <template x-for="product in filteredProducts" :key="product.id">
                        <button @click="addToCart(product.id, product.name, product.price_sell, product.sku || '', product.stock)" 
                                class="group rounded-2xl sm:rounded-3xl p-4 sm:p-5 text-left flex flex-col justify-between h-full relative overflow-hidden transition-all duration-300"
                                :class="product.stock > 0 ? 'bg-white shadow-sm border border-gray-100 hover:shadow-xl hover:border-[#1A9BD5] hover:-translate-y-1' : 'bg-gray-100 border border-gray-200 opacity-60 cursor-not-allowed'">
                            
                            <template x-if="product.stock > 0">
                                <div class="absolute top-0 right-0 w-16 h-16 sm:w-24 sm:h-24 bg-gradient-to-bl from-blue-50 to-transparent rounded-bl-full -mr-4 -mt-4 sm:-mr-8 sm:-mt-8 transition-transform duration-500 group-hover:scale-150"></div>
                            </template>

                            <div class="relative z-10 w-full">
                                <div class="flex justify-between items-start mb-2">
                                    <div class="text-[9px] sm:text-[10px] font-black tracking-widest px-2 py-1 rounded-md"
                                         :class="product.stock > 0 ? 'bg-blue-100 text-[#1A9BD5]' : 'bg-red-100 text-red-500'"
                                         x-text="'STOK: ' + product.stock">
                                    </div>
                                </div>
                                
                                <div class="font-extrabold text-gray-800 text-sm sm:text-lg leading-tight mb-1 line-clamp-2" x-text="product.name"></div>
                                <div class="text-[10px] sm:text-xs font-medium text-gray-400 font-mono" x-text="product.sku || 'No SKU'"></div>
                            </div>
                            
                            <div class="flex justify-between items-end mt-3 sm:mt-4 relative z-10 w-full">
                                <span class="text-[#1A9BD5] font-black text-sm sm:text-xl tracking-tight leading-none"
                                      x-text="'Rp ' + formatRupiah(product.price_sell)">
                                </span>
                                <template x-if="product.stock > 0">
                                    <div class="bg-gradient-to-br from-[#1A9BD5] to-[#1279a8] text-white w-8 h-8 sm:w-10 sm:h-10 rounded-xl sm:rounded-2xl flex items-center justify-center shadow-lg transform group-hover:scale-110 group-hover:rotate-12 transition-all duration-300 shrink-0">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </template>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <button @click="cartOpen = true" class="lg:hidden fixed bottom-6 right-6 bg-gradient-to-br from-[#1A9BD5] to-[#1279a8] text-white p-4 rounded-full shadow-2xl flex items-center justify-center z-30 transform hover:scale-105 transition-all border-4 border-white">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
            <span x-show="cart.length > 0" class="absolute -top-2 -right-2 bg-rose-500 text-white text-[10px] sm:text-xs font-black w-6 h-6 sm:w-7 sm:h-7 flex items-center justify-center rounded-full border-2 border-white" x-text="cart.length" x-transition></span>
        </button>

        <div x-show="cartOpen" @click="cartOpen = false" x-transition.opacity class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-40 lg:hidden"></div>

        <div :class="cartOpen ? 'translate-x-0' : 'translate-x-full'" class="fixed lg:static top-0 right-0 h-full w-[85%] sm:w-96 lg:w-1/3 xl:w-1/4 bg-white border-l border-gray-200 flex flex-col shadow-2xl z-50 transition-transform duration-300 lg:translate-x-0">
            
            <div class="p-5 sm:p-6 bg-gradient-to-br from-[#1A9BD5] to-[#1279a8] text-white flex justify-between items-center">
                <h3 class="text-lg sm:text-xl font-black flex items-center gap-2">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                    Keranjang
                    <span class="bg-white/20 text-white text-xs px-2.5 py-1 rounded-full font-bold shadow-inner ml-2" x-text="cart.length + ' Item'"></span>
                </h3>
                
                <button @click="cartOpen = false" class="lg:hidden p-2 bg-white/20 hover:bg-white/30 rounded-xl transition-colors">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            
            <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50/50 pos-scroll">
                <template x-if="cart.length === 0">
                    <div class="flex flex-col items-center justify-center h-full text-gray-400 opacity-60">
                        <svg class="w-16 h-16 sm:w-20 sm:h-20 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                        <p class="text-base sm:text-lg font-bold tracking-tight">Belum ada pesanan</p>
                        <p class="text-[10px] sm:text-xs">Pilih menu untuk mulai</p>
                    </div>
                </template>
                
                <template x-for="(item, index) in cart" :key="item.id">
                    <div class="flex justify-between items-center p-3 sm:p-4 bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all group">
                        <div class="flex-1 min-w-0 pr-2">
                            <div class="font-extrabold text-gray-800 text-xs sm:text-sm mb-1 truncate" x-text="item.name"></div>
                            <div class="flex items-center gap-1 sm:gap-2 text-[10px] sm:text-xs font-bold text-gray-500">
                                <span class="bg-blue-50 text-[#1A9BD5] px-1.5 py-0.5 rounded-md border border-blue-100" x-text="item.qty + 'x'"></span> 
                                <span>@ Rp <span x-text="formatRupiah(item.price)"></span></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                            <span class="font-black text-gray-900 text-xs sm:text-sm" x-text="'Rp ' + formatRupiah(item.qty * item.price)"></span>
                            <button @click="removeFromCart(index)" class="text-gray-300 hover:text-red-500 hover:bg-red-50 p-1.5 sm:p-2 rounded-xl transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-4 sm:p-6 bg-white border-t border-gray-100 shadow-[0_-10px_40px_-15px_rgba(0,0,0,0.1)]">
                <div class="flex justify-between items-end mb-4 sm:mb-5">
                    <span class="text-gray-400 font-bold uppercase tracking-widest text-[10px] sm:text-xs mb-1">Total Tagihan</span>
                    <span class="text-2xl sm:text-4xl font-black text-[#1A9BD5] tracking-tight" x-text="'Rp ' + formatRupiah(totalAmount)"></span>
                </div>

                <div @click="document.getElementById('cardInput').focus()" class="relative bg-blue-50 border-2 border-dashed border-[#1A9BD5]/40 rounded-2xl p-3 sm:p-4 mb-4 text-center overflow-hidden transition-all scan-area-active group cursor-pointer hover:bg-blue-100">
                    <div class="absolute inset-0 bg-[#1A9BD5] opacity-0 group-focus-within:opacity-5 transition-opacity"></div>
                    <div class="flex justify-center mb-1.5 sm:mb-2 text-[#1A9BD5]">
                        <svg class="w-6 h-6 sm:w-8 sm:h-8 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                    </div>
                    <div class="text-[9px] sm:text-[10px] font-black text-[#1A9BD5] uppercase tracking-widest mb-1">Tap Kartu Siswa</div>
                    {{-- AKAR MASALAH: type="password". Chrome melihat pasangan
                         [text + password] dan menyimpulkannya sebagai form login,
                         lalu mengisikan email + sandi akun kasir ke sini.

                         Perbaikannya bukan menambal autofill, tapi menghilangkan
                         pemicunya: field ini dijadikan type="text" (tidak ada input
                         password di halaman -> tidak ada form login yang dikenali),
                         dan tetap disamarkan dengan -webkit-text-security: disc
                         supaya UID kartu tidak terbaca orang di sebelah kasir. --}}
                    <input type="text" x-model="cardId" id="cardInput" @keydown.enter="processPayment()"
                           class="w-full bg-transparent border-none text-center text-lg sm:text-xl font-black text-gray-800 focus:ring-0 placeholder-blue-300/50 p-0 h-6"
                           style="-webkit-text-security: disc; text-security: disc;"
                           placeholder="••••••••••••" autofocus autocomplete="off"
                           inputmode="text" autocapitalize="characters" autocorrect="off" spellcheck="false"
                           data-lpignore="true" data-1p-ignore data-bwignore>
                </div>

                <button @click="processPayment()" 
                        :disabled="loading || cart.length === 0 || cardId === ''"
                        class="w-full py-3.5 sm:py-4 bg-gradient-to-r from-[#1A9BD5] to-[#1279a8] text-white font-black text-base sm:text-lg rounded-2xl shadow-xl transition-all duration-300 transform hover:-translate-y-1 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none disabled:shadow-none">
                    <span x-show="!loading" class="tracking-widest">BAYAR SEKARANG</span>
                    <span x-show="loading" class="flex justify-center items-center gap-2">
                        <svg class="animate-spin h-4 w-4 sm:h-5 sm:w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        MEMPROSES...
                    </span>
                </button>
            </div>
        </div>
    </div>

    <script>
        function posSystem() {
            return {
                cartOpen: false, // State untuk Drawer Mobile
                cart: [],
                cardId: '',
                loading: false,
                searchQuery: '',
                productList: @json($products),
                scannerBuffer: '',
                lastScanTime: 0,

                /**
                 * Penjaga terhadap autofill browser.
                 *
                 * Halaman ini punya pasangan [input text + input password], jadi
                 * Chrome menganggapnya form login dan mengisikan email + sandi akun
                 * kasir ke kolom pencarian & kolom kartu. Atribut autocomplete tidak
                 * cukup (Chrome mengabaikan "off" pada form login), jadi kita kosongkan
                 * sekali lagi setelah browser selesai mengisi.
                 *
                 * Tidak ada data yang hilang: state awal memang '' dan kedua field
                 * tidak pernah diisi dari server.
                 */
                init() {
                    this.cardId = '';
                    this.searchQuery = '';
                    this.$nextTick(() => {
                        ['searchInventoryInput', 'cardInput'].forEach(id => {
                            const el = document.getElementById(id);
                            if (el) { el.value = ''; }
                        });
                    });
                },

                get filteredProducts() {
                    if (!this.searchQuery || this.searchQuery.trim() === '') {
                        return this.productList;
                    }
                    const q = this.searchQuery.toLowerCase().trim();
                    return this.productList.filter(product => {
                        const name = (product.name || '').toLowerCase();
                        const sku = (product.sku || '').toLowerCase();
                        return name.includes(q) || sku.includes(q);
                    });
                },

                get totalAmount() {
                    return this.cart.reduce((total, item) => total + (item.price * item.qty), 0);
                },

                formatRupiah(number) {
                    return new Intl.NumberFormat('id-ID').format(number);
                },

                addToCart(id, name, price, sku, maxStock) {
                    if (maxStock <= 0) {
                        Swal.fire({ icon: 'error', title: 'Stok Habis!', text: `Maaf, produk ${name} sedang kosong di gudang.`, confirmButtonColor: '#d33', customClass: { popup: 'rounded-3xl' }});
                        return;
                    }

                    let existing = this.cart.find(i => i.id === id);
                    
                    if (existing) {
                        if (existing.qty >= maxStock) {
                            Swal.fire({ icon: 'warning', title: 'Limit Stok!', text: `Maksimal ${maxStock} item untuk produk ${name}.`, confirmButtonColor: '#1A9BD5', customClass: { popup: 'rounded-3xl' }});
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
                    if (document.activeElement.id === 'cardInput' || document.activeElement.id === 'searchInventoryInput') return;
                    const currentTime = new Date().getTime();
                    if (currentTime - this.lastScanTime > 100) { this.scannerBuffer = ''; }
                    if (e.key === 'Enter') {
                        if (this.scannerBuffer.length > 2) { this.findAndAddBySku(this.scannerBuffer); }
                        this.scannerBuffer = '';
                    } else {
                        if (e.key.length === 1) { this.scannerBuffer += e.key; }
                    }
                    this.lastScanTime = currentTime;
                },

                findAndAddBySku(sku) {
                    let product = this.productList.find(p => p.sku === sku);
                    if (product) {
                        this.addToCart(product.id, product.name, product.price_sell, product.sku, product.stock);
                    } else {
                        Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, icon: 'error', title: 'Barcode tidak ditemukan!' });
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
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ nfc_card_id: this.cardId, cart: this.cart, total_amount: this.totalAmount })
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.loading = false;
                        if (data.status === 'success') {
                            Swal.fire({
                                icon: 'success', title: 'Pembayaran Sukses!',
                                html: `<p class="font-bold text-lg text-[#1A9BD5]">Sisa Saldo: Rp ${this.formatRupiah(data.sisa_saldo)}</p>`,
                                timer: 2000, showConfirmButton: false, customClass: { popup: 'rounded-3xl' }
                            });

                            let printUrl = "{{ url('/pos/print') }}/" + data.transaction_id;
                            window.open(printUrl, '_blank', 'width=300,height=600');
                            
                            this.cart = [];
                            this.cardId = '';
                            this.cartOpen = false; // Tutup drawer kalau pembayaran sukses (di mobile)
                            setTimeout(() => document.getElementById('cardInput').focus(), 500);
                        } else {
                            Swal.fire({ icon: 'error', title: 'Gagal!', text: data.message, confirmButtonColor: '#d33', customClass: { popup: 'rounded-3xl' }});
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