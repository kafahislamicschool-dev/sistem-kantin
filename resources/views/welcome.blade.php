<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ isset($globalSetting->app_name) ? $globalSetting->app_name : config('app.name', 'Kantin Pintar') }}</title>

        @if(isset($globalSetting) && $globalSetting->favicon_path)
            <link rel="icon" type="image/png" href="{{ asset('storage/' . $globalSetting->favicon_path) }}">
        @endif

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900 bg-white selection:bg-[#1A9BD5] selection:text-white">

        <nav class="fixed w-full z-50 bg-white/80 backdrop-blur-md border-b border-gray-100 transition-all duration-300">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-20">
                    
                    <div class="flex items-center gap-3">
                        @if(isset($globalSetting) && $globalSetting->logo_path)
                            <img src="{{ asset('storage/' . $globalSetting->logo_path) }}" alt="Logo" class="h-10 w-auto drop-shadow-sm">
                            <span class="font-black text-xl tracking-tight text-gray-900 hidden sm:block">{{ $globalSetting->app_name }}</span>
                        @else
                            <div class="p-2 bg-[#1A9BD5] rounded-xl shadow-md">
                                <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            </div>
                            <span class="font-black text-xl tracking-tight text-gray-900">Smart<span class="text-[#1A9BD5]">Kantin</span></span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        @if (Route::has('login'))
                            @auth
                                <a href="{{ url('/dashboard') }}" class="inline-flex items-center justify-center gap-2 bg-gray-900 hover:bg-black text-white font-black py-2.5 px-6 rounded-full transition-all duration-300 hover:shadow-lg hover:-translate-y-0.5 text-sm tracking-wide">
                                    Masuk Dashboard
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                                </a>
                            @else
                                {{-- Staf: disembunyikan di layar kecil agar tidak berdesakan --}}
                                <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center justify-center gap-2 text-gray-500 hover:text-gray-900 font-bold py-2.5 px-4 rounded-full transition-all duration-300 text-xs tracking-wide">
                                    Login Staf
                                </a>

                                @if (Route::has('parent.login'))
                                    <a href="{{ route('parent.login') }}" class="inline-flex items-center justify-center gap-2 bg-[#1A9BD5] hover:bg-blue-600 text-white font-black py-2.5 px-5 sm:px-7 rounded-full shadow-md shadow-blue-500/30 transition-all duration-300 hover:shadow-lg hover:shadow-blue-500/40 hover:-translate-y-0.5 text-xs sm:text-sm tracking-wider uppercase">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                        <span>Portal Ortu</span>
                                    </a>
                                @endif
                            @endauth
                        @endif
                    </div>
                </div>
            </div>
        </nav>

        <div class="relative pt-32 pb-20 lg:pt-48 lg:pb-32 overflow-hidden min-h-screen flex items-center justify-center flex-col">
            
            <div class="absolute top-1/4 left-1/2 -translate-x-1/2 w-[800px] h-[400px] opacity-30 bg-gradient-to-r from-[#1A9BD5] to-blue-400 blur-[120px] rounded-full pointer-events-none"></div>
            <div class="absolute bottom-0 right-0 w-[500px] h-[500px] opacity-20 bg-gradient-to-tl from-indigo-400 to-transparent blur-[100px] rounded-full pointer-events-none"></div>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-blue-50 border border-blue-100 text-[#1A9BD5] text-[10px] sm:text-xs font-black tracking-widest uppercase mb-8 shadow-sm">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#1A9BD5] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#1A9BD5]"></span>
                    </span>
                    Sistem Kantin Sekolah Modern
                </div>

                <h1 class="text-5xl md:text-7xl font-black text-gray-900 tracking-tighter mb-6 leading-tight">
                    Revolusi Jajan Sekolah <br class="hidden md:block">
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#1A9BD5] to-blue-800">dengan Kartu Pintar</span>
                </h1>

                <p class="mt-4 max-w-2xl mx-auto text-lg md:text-xl text-gray-500 font-medium leading-relaxed mb-10 px-4">
                    Tinggalkan cara lama. Mulai transaksi tanpa uang tunai (cashless), pantau saldo secara real-time, dan nikmati kecepatan layanan di kantin sekolah Anda.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-4 px-4">
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ url('/dashboard') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#1A9BD5] hover:bg-blue-600 text-white font-black py-4 px-10 rounded-2xl shadow-lg shadow-blue-500/30 transition-all duration-300 hover:shadow-xl hover:shadow-blue-500/40 hover:-translate-y-1 text-base tracking-wide">
                                Buka Aplikasi
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                            </a>
                        @else
                            @if (Route::has('parent.login'))
                                <a href="{{ route('parent.login') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#1A9BD5] hover:bg-blue-600 text-white font-black py-4 px-10 rounded-2xl shadow-lg shadow-blue-500/30 transition-all duration-300 hover:shadow-xl hover:shadow-blue-500/40 hover:-translate-y-1 text-base tracking-wide">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                    Portal Orang Tua
                                </a>
                            @endif

                            <a href="{{ route('login') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-white hover:bg-gray-50 text-gray-700 font-black py-4 px-10 rounded-2xl border-2 border-gray-200 shadow-sm transition-all duration-300 hover:shadow-md hover:-translate-y-0.5 text-base tracking-wide">
                                Login Staf
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" /></svg>
                            </a>
                        @endauth
                    @endif
                </div>

                {{-- Penjelasan dua pintu masuk, supaya pengunjung tidak salah klik --}}
                @guest
                    @if (Route::has('parent.login'))
                        <p class="mt-6 text-xs sm:text-sm text-gray-400 font-medium px-6">
                            Orang tua murid masuk lewat <b class="text-gray-600">Portal Orang Tua</b>.
                            Guru &amp; petugas kantin masuk lewat <b class="text-gray-600">Login Staf</b>.
                        </p>
                    @endif
                @endguest
            </div>

            <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 mt-24">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-left">
                    
                    <div class="bg-white/60 backdrop-blur-md p-8 rounded-3xl border border-gray-100 shadow-sm hover:shadow-md transition-all hover:-translate-y-1 group">
                        <div class="w-14 h-14 bg-blue-50 text-[#1A9BD5] rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 group-hover:bg-[#1A9BD5] group-hover:text-white transition-all">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                        </div>
                        <h3 class="text-xl font-black text-gray-900 mb-2">Akses Terintegrasi</h3>
                        <p class="text-gray-500 text-sm font-medium leading-relaxed">Data siswa terhubung langsung dengan database pusat sekolah (PPDB). Sinkronisasi satu klik.</p>
                    </div>

                    <div class="bg-white/60 backdrop-blur-md p-8 rounded-3xl border border-gray-100 shadow-sm hover:shadow-md transition-all hover:-translate-y-1 group">
                        <div class="w-14 h-14 bg-blue-50 text-[#1A9BD5] rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 group-hover:bg-[#1A9BD5] group-hover:text-white transition-all">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                        </div>
                        <h3 class="text-xl font-black text-gray-900 mb-2">Keamanan Berlapis</h3>
                        <p class="text-gray-500 text-sm font-medium leading-relaxed">Sistem tertutup dengan pembagian peran (Admin & Kasir) yang dipisah secara ketat.</p>
                    </div>

                    <div class="bg-white/60 backdrop-blur-md p-8 rounded-3xl border border-gray-100 shadow-sm hover:shadow-md transition-all hover:-translate-y-1 group">
                        <div class="w-14 h-14 bg-blue-50 text-[#1A9BD5] rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 group-hover:bg-[#1A9BD5] group-hover:text-white transition-all">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                        </div>
                        <h3 class="text-xl font-black text-gray-900 mb-2">Transaksi Secepat Kilat</h3>
                        <p class="text-gray-500 text-sm font-medium leading-relaxed">Pembayaran menggunakan kartu NFC hanya butuh waktu sepersekian detik. Anti antre!</p>
                    </div>

                </div>
            </div>
        </div>

        <footer class="border-t border-gray-100 bg-white py-10 relative z-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center flex flex-col items-center">
                @if(isset($globalSetting) && $globalSetting->logo_path)
                    <img src="{{ asset('storage/' . $globalSetting->logo_path) }}" alt="Logo" class="h-10 w-auto mb-5 opacity-40 grayscale hover:grayscale-0 hover:opacity-100 transition-all duration-300">
                @endif
                <p class="text-xs font-black tracking-widest uppercase text-gray-400">&copy; {{ date('Y') }} {{ $globalSetting->app_name ?? 'Kantin Pintar' }}. Hak Cipta Dilindungi.</p>
            </div>
        </footer>

    </body>
</html>