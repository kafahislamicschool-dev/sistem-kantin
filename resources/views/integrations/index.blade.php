<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.4s ease-out forwards;
        }
    </style>

    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-[#1A9BD5] rounded-xl text-white shadow-md">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" /></svg>
            </div>
            <div>
                <h2 class="font-black text-xl text-gray-800 tracking-tight">Koneksi Database PPDB</h2>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">Integrasi & Sinkronisasi Siswa</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto">
            
            <div class="bg-gradient-to-br from-indigo-600 to-purple-800 rounded-3xl shadow-xl p-8 flex items-center justify-between text-white relative overflow-hidden group opacity-0 animate-fade-in-up mb-8" style="animation-delay: 0.1s;">
                <div class="absolute top-0 right-0 w-48 h-48 bg-white opacity-10 rounded-full blur-2xl transform translate-x-10 -translate-y-10 group-hover:scale-110 transition-transform duration-700"></div>
                <div class="relative z-10 max-w-2xl">
                    <h3 class="text-2xl font-black tracking-tight mb-2">Jembatan Server Kesiswaan</h3>
                    <p class="text-sm text-indigo-100 font-medium leading-relaxed">
                        Masukkan detail kredensial server pusat untuk menarik data siswa secara otomatis. Pastikan IP Address dan Port yang Anda tuju mengizinkan koneksi luar (Remote MySQL) demi kelancaran sinkronisasi.
                    </p>
                </div>
                <div class="hidden md:block p-4 bg-white/10 rounded-2xl backdrop-blur-sm relative z-10 border border-white/20 transform group-hover:-translate-y-2 transition-transform duration-300">
                    <svg class="h-12 w-12 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" /></svg>
                </div>
            </div>

            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden opacity-0 animate-fade-in-up mb-8" style="animation-delay: 0.2s;">
                <div class="p-8 border-b border-gray-100 bg-indigo-50/30 flex items-center gap-3">
                    <div class="p-2 bg-white rounded-lg shadow-sm text-indigo-600">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 tracking-tight">Kredensial Remote Database</h3>
                </div>

                <form action="{{ route('integrations.update') }}" method="POST" class="p-8">
                    @csrf
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-2">IP Address / Host Server</label>
                            <input type="text" name="host" value="{{ $setting->host ?? '' }}" class="w-full rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring focus:ring-indigo-500 focus:ring-opacity-20 py-3.5 px-4 font-black text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-colors" placeholder="Contoh: 192.168.1.100 atau 127.0.0.1" required>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-2">Port Database</label>
                            <input type="text" name="port" value="{{ $setting->port ?? '3306' }}" class="w-full rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring focus:ring-indigo-500 focus:ring-opacity-20 py-3.5 px-4 font-black text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-colors" placeholder="3306" required>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-2">Nama Database</label>
                            <input type="text" name="database_name" value="{{ $setting->database_name ?? '' }}" class="w-full rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring focus:ring-indigo-500 focus:ring-opacity-20 py-3.5 px-4 font-black text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-colors" placeholder="Contoh: db_sekolah_ppdb" required>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-2">Username Database</label>
                            <input type="text" name="username" value="{{ $setting->username ?? '' }}" class="w-full rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring focus:ring-indigo-500 focus:ring-opacity-20 py-3.5 px-4 font-black text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-colors" placeholder="Contoh: root" required>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-gray-500 uppercase tracking-widest mb-2">Password Database</label>
                            {{-- Password TIDAK pernah dirender ke HTML (dulu value berisi plaintext). --}}
                            <input type="password" name="password" value="" autocomplete="new-password" class="w-full rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring focus:ring-indigo-500 focus:ring-opacity-20 py-3.5 px-4 font-black text-gray-800 shadow-sm bg-gray-50 focus:bg-white transition-colors tracking-widest" placeholder="{{ $setting->hasStoredPassword() ? '•••••••• (tersimpan)' : 'Belum ada password' }}">
                            <p class="text-[10px] text-gray-400 mt-2 font-bold">
                                @if ($setting->hasStoredPassword())
                                    Password sudah tersimpan (terenkripsi). Isi hanya jika ingin menggantinya.
                                @else
                                    Kosongkan jika database tidak menggunakan password.
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end pt-6 border-t border-gray-100">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-black py-3.5 px-8 rounded-2xl shadow-md transition-all duration-300 hover:shadow-lg hover:-translate-y-0.5 flex items-center gap-2 text-sm tracking-wide">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            SIMPAN KONFIGURASI
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-3xl shadow-sm border-2 border-[#1A9BD5] overflow-hidden opacity-0 animate-fade-in-up flex flex-col md:flex-row items-center justify-between p-8" style="animation-delay: 0.3s;">
                <div class="mb-6 md:mb-0 md:pr-8">
                    <h4 class="text-xl font-black text-gray-900 tracking-tight mb-1">Tes Koneksi & Tarik Data Siswa</h4>
                    <p class="text-sm text-gray-500 font-medium">Sistem akan melakukan percobaan *Login* ke database remote yang telah disimpan di atas. Jika berhasil, data siswa akan disalin dan disinkronisasi dengan database kantin secara otomatis.</p>
                </div>
                
                <form id="syncForm" action="{{ route('integrations.sync') }}" method="POST" class="shrink-0 w-full md:w-auto">
                    @csrf
                    <button type="button" onclick="confirmSync()" class="w-full md:w-auto bg-[#1A9BD5] hover:bg-blue-600 text-white font-black py-4 px-8 rounded-2xl shadow-lg hover:shadow-xl hover:shadow-[#1A9BD5]/30 transition-all duration-300 hover:-translate-y-1 active:scale-95 flex items-center justify-center gap-3 tracking-widest text-sm">
                        <svg class="w-5 h-5 animate-spin-slow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        JALANKAN SINKRONISASI
                    </button>
                </form>
            </div>

        </div>
    </div>

    <script>
        function confirmSync() {
            Swal.fire({
                title: 'Mulai Sinkronisasi?',
                text: "Proses ini akan menarik data siswa dari database pusat dan mungkin memakan waktu beberapa saat tergantung jumlah data.",
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#1A9BD5',
                cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Ya, Tarik Data Sekarang!',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { 
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl px-6 py-2.5 font-black shadow-md',
                    cancelButton: 'rounded-xl px-6 py-2.5 font-black text-white shadow-sm'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Sedang Menarik Data...',
                        text: 'Mohon tunggu, jangan tutup halaman ini.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        },
                        customClass: { popup: 'rounded-3xl' }
                    });
                    document.getElementById('syncForm').submit();
                }
            });
        }

        @if(session('success'))
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: '{{ session('success') }}', timer: 3000, showConfirmButton: false, customClass: { popup: 'rounded-3xl shadow-lg border border-gray-100' } });
        @endif
        @if(session('error'))
            Swal.fire({ icon: 'error', title: 'Sinkronisasi Gagal!', text: '{{ session('error') }}', confirmButtonColor: '#f43f5e', customClass: { popup: 'rounded-3xl', confirmButton: 'rounded-xl px-6 py-2.5 font-black bg-rose-500 text-white shadow-md' }, buttonsStyling: false });
        @endif
    </script>
</x-app-layout>