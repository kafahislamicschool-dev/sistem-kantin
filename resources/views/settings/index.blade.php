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
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
            </div>
            <div>
                <h2 class="font-black text-xl text-gray-800 tracking-tight">Pengaturan Sistem</h2>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5">Identitas & Branding Web</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="w-full px-4 sm:px-6 lg:px-8 max-w-full">
            
            <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-800 rounded-3xl shadow-xl p-8 flex items-center justify-between text-white relative overflow-hidden group opacity-0 animate-fade-in-up mb-8" style="animation-delay: 0.1s;">
                <div class="absolute top-0 right-0 w-40 h-40 bg-white opacity-10 rounded-full blur-2xl transform translate-x-10 -translate-y-10 group-hover:scale-110 transition-transform duration-700"></div>
                <div class="relative z-10 max-w-3xl">
                    <h3 class="text-2xl font-black tracking-tight mb-2">Identitas Kantin Pintar</h3>
                    <p class="text-sm text-blue-100 font-medium leading-relaxed">
                        Atur nama dan logo yang akan merepresentasikan identitas sekolah Anda. Perubahan di sini akan secara otomatis diterapkan pada seluruh halaman sistem, termasuk mesin kasir POS dan struk pembayaran.
                    </p>
                </div>
                <div class="hidden md:block p-4 bg-white/20 rounded-2xl backdrop-blur-sm relative z-10 transform group-hover:rotate-12 transition-transform duration-300">
                    <svg class="h-12 w-12 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                </div>
            </div>

            <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden opacity-0 animate-fade-in-up" style="animation-delay: 0.2s;">
                    
                    <div class="grid grid-cols-1 xl:grid-cols-3 gap-0">
                        
                        <div class="xl:col-span-1 bg-gray-50/50 p-8 xl:p-10 border-b xl:border-b-0 xl:border-r border-gray-100">
                            <h3 class="text-lg font-black text-gray-900 mb-3">Informasi Publik</h3>
                            <p class="text-sm text-gray-500 font-medium leading-relaxed mb-6">
                                Pastikan menggunakan gambar dengan resolusi yang baik. Untuk logo utama, kami merekomendasikan format PNG transparan agar menyatu dengan sempurna di atas latar belakang warna apapun.
                            </p>
                            
                            <div class="hidden xl:flex justify-center mt-10 opacity-50">
                                <svg class="w-48 h-48 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="0.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                            </div>
                        </div>

                        <div class="xl:col-span-2 p-8 xl:p-10 space-y-8">
                            
                            <div>
                                <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-3">Nama Representasi Web / Kantin</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none">
                                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>
                                    </div>
                                    <input type="text" name="app_name" value="{{ $setting->app_name ?? 'Kantin Pintar' }}" class="w-full rounded-2xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-4 pl-14 pr-5 font-black text-xl text-gray-800 transition-all shadow-sm bg-gray-50 focus:bg-white" placeholder="Contoh: Koperasi SMAN 1" required>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-3">Nomor WhatsApp Admin / Konfirmasi Top-Up</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none">
                                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                    </div>
                                    <input type="text" name="admin_whatsapp" value="{{ $setting->admin_whatsapp ?? '' }}" class="w-full rounded-2xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-4 pl-14 pr-5 font-bold text-base text-gray-800 transition-all shadow-sm bg-gray-50 focus:bg-white" placeholder="Contoh: 08123456789 atau 628123456789">
                                </div>
                                <p class="text-[11px] text-gray-400 mt-2 font-medium">Nomor ini yang akan dituju saat orang tua/siswa klik tombol konfirmasi WhatsApp pembayaran top-up manual.</p>
                            </div>

                            <div class="p-6 bg-sky-50/60 rounded-3xl border border-sky-100 space-y-5">
                                <div class="flex items-center gap-3">
                                    <div class="p-2 bg-[#1A9BD5] text-white rounded-xl shadow-sm">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                                    </div>
                                    <div>
                                        <h4 class="font-black text-sm text-gray-900">Rekening Tujuan Transfer (Top-Up Manual)</h4>
                                        <p class="text-xs text-gray-500 font-medium">Informasi ini yang tampil di halaman konfirmasi saat orang tua mengajukan top-up.</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-2">Nama Bank</label>
                                        <input type="text" name="bank_name" value="{{ $setting->bank_name ?? 'Bank Syariah Indonesia (BSI)' }}" class="w-full rounded-xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3 px-4 font-bold text-sm text-gray-800 transition-all shadow-sm bg-white" placeholder="Misal: Bank Syariah Indonesia (BSI)">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-2">Nomor Rekening</label>
                                        <input type="text" name="bank_account_number" value="{{ $setting->bank_account_number ?? '7123456789' }}" class="w-full rounded-xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3 px-4 font-bold text-sm text-gray-800 transition-all shadow-sm bg-white" placeholder="Misal: 7123456789">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-black text-gray-500 uppercase tracking-widest mb-2">Atas Nama (A/N)</label>
                                        <input type="text" name="bank_account_name" value="{{ $setting->bank_account_name ?? 'Kantin Kaffah Islamic School' }}" class="w-full rounded-xl border-gray-200 focus:border-[#1A9BD5] focus:ring focus:ring-[#1A9BD5] focus:ring-opacity-20 py-3 px-4 font-bold text-sm text-gray-800 transition-all shadow-sm bg-white" placeholder="Misal: Kantin Sekolah">
                                    </div>
                                </div>
                            </div>

                            <hr class="border-gray-100">

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                
                                <div>
                                    <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-3">Logo Utama Sistem</label>
                                    <div class="border-2 border-dashed border-gray-200 rounded-3xl p-5 text-center hover:border-[#1A9BD5] transition-all bg-gray-50 group flex flex-col items-center">
                                        
                                        <div class="w-full h-48 bg-white rounded-2xl border border-gray-200 mb-5 flex items-center justify-center p-4 shadow-inner overflow-hidden relative">
                                            @if(isset($setting->logo_path))
                                                <img src="{{ asset('storage/' . $setting->logo_path) }}" class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-105" alt="Current Logo">
                                            @else
                                                <div class="text-gray-300 flex flex-col items-center">
                                                    <svg class="w-12 h-12 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                                    <span class="text-[10px] font-bold uppercase tracking-widest">Belum Ada Logo</span>
                                                </div>
                                            @endif
                                        </div>

                                        <input type="file" name="logo_path" accept="image/png, image/jpeg, image/jpg, image/svg+xml" class="block w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-6 file:rounded-xl file:border-0 file:text-xs file:font-black file:uppercase file:tracking-widest file:bg-[#1A9BD5] file:text-white hover:file:bg-blue-600 hover:file:cursor-pointer transition-all shadow-sm">
                                        <p class="text-[10px] text-gray-400 mt-3 font-bold uppercase tracking-widest">Maksimal 2MB (PNG / JPG)</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-black text-gray-400 uppercase tracking-widest mb-3">Favicon (Ikon Tab Browser)</label>
                                    <div class="border-2 border-dashed border-gray-200 rounded-3xl p-5 text-center hover:border-gray-500 transition-all bg-gray-50 group flex flex-col items-center">
                                        
                                        <div class="w-full h-48 bg-white rounded-2xl border border-gray-200 mb-5 flex items-center justify-center p-4 shadow-inner overflow-hidden relative">
                                            @if(isset($setting->favicon_path))
                                                <img src="{{ asset('storage/' . $setting->favicon_path) }}" class="h-20 w-20 object-contain transition-transform duration-300 group-hover:scale-105 drop-shadow-md" alt="Favicon">
                                            @else
                                                <div class="text-gray-300 flex flex-col items-center">
                                                    <svg class="w-12 h-12 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c1.657 0 3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>
                                                    <span class="text-[10px] font-bold uppercase tracking-widest">Belum Ada Icon</span>
                                                </div>
                                            @endif
                                        </div>

                                        <input type="file" name="favicon_path" accept="image/png, image/x-icon" class="block w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-6 file:rounded-xl file:border-0 file:text-xs file:font-black file:uppercase file:tracking-widest file:bg-gray-800 file:text-white hover:file:bg-gray-900 hover:file:cursor-pointer transition-all shadow-sm">
                                        <p class="text-[10px] text-gray-400 mt-3 font-bold uppercase tracking-widest">Maksimal 1MB (.PNG / .ICO)</p>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="bg-gray-50/80 px-8 py-5 border-t border-gray-100 flex justify-end">
                        <button type="submit" class="bg-[#1A9BD5] hover:bg-blue-600 text-white font-black py-4 px-10 rounded-2xl shadow-md transition-all duration-300 hover:shadow-lg hover:-translate-y-1 flex items-center gap-3 text-sm tracking-wide">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            SIMPAN KONFIGURASI
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>

    <script>
        @if(session('success'))
            Swal.fire({ icon: 'success', title: 'Berhasil Disimpan!', text: '{{ session('success') }}', timer: 3000, showConfirmButton: false, toast: true, position: 'top-end', customClass: { popup: 'rounded-3xl shadow-lg border border-gray-100' } });
        @endif
        @if($errors->any())
            Swal.fire({ icon: 'error', title: 'Validasi Gagal!', html: '<ul class="text-sm font-bold text-rose-500 space-y-1">@foreach ($errors->all() as $error)<li>• {{ $error }}</li>@endforeach</ul>', customClass: { popup: 'rounded-3xl', confirmButton: 'rounded-xl px-6 py-2.5 font-black bg-rose-500 text-white' }, buttonsStyling: false });
        @endif
    </script>
</x-app-layout>