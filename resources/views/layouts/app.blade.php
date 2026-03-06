<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Kantin Pintar') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body class="font-sans antialiased text-gray-900 bg-gray-50 overflow-hidden">
        
        <div x-data="{ sidebarOpen: false }" class="flex h-screen w-full">

            @if(auth()->user()->role === 'admin')
                <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-20 bg-gray-900 bg-opacity-50 lg:hidden" @click="sidebarOpen = false"></div>

                <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-30 w-64 bg-gradient-to-b from-[#1A9BD5] to-[#1279a8] transition-transform duration-300 lg:static lg:translate-x-0 flex flex-col shadow-xl">
                    
                    <div class="flex items-center justify-center h-20 border-b border-white/10">
                        <div class="flex items-center gap-3 group cursor-pointer">
                            <div class="p-2 bg-white rounded-xl shadow-lg transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            </div>
                            <h1 class="text-xl font-extrabold tracking-tight text-white transition-all duration-300">
                                Smart<span class="text-blue-200">Kantin</span>
                            </h1>
                        </div>
                    </div>

                    <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
                        <a href="{{ route('dashboard') }}" class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 font-semibold {{ request()->routeIs('dashboard') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white hover:translate-x-2' }}">
                            <svg class="w-5 h-5 transition-transform duration-300 {{ request()->routeIs('dashboard') ? 'text-[#1A9BD5]' : 'text-white/70 group-hover:scale-110 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                            Dashboard
                        </a>

                        <a href="{{ route('products.index') }}" class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 font-semibold {{ request()->routeIs('products.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white hover:translate-x-2' }}">
                            <svg class="w-5 h-5 transition-transform duration-300 {{ request()->routeIs('products.*') ? 'text-[#1A9BD5]' : 'text-white/70 group-hover:scale-110 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                            Inventory Gudang
                        </a>

                        <a href="{{ route('suppliers.index') }}" class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 font-semibold {{ request()->routeIs('suppliers.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white hover:translate-x-2' }}">
                            <svg class="w-5 h-5 transition-transform duration-300 {{ request()->routeIs('suppliers.*') ? 'text-[#1A9BD5]' : 'text-white/70 group-hover:scale-110 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            Mitra Supplier
                        </a>

                        <a href="{{ route('students.index') }}" class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 font-semibold {{ request()->routeIs('students.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white hover:translate-x-2' }}">
                            <svg class="w-5 h-5 transition-transform duration-300 {{ request()->routeIs('students.*') ? 'text-[#1A9BD5]' : 'text-white/70 group-hover:scale-110 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                            Data Siswa (NFC)
                        </a>

                        <a href="{{ route('classes.index') }}" class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 font-semibold {{ request()->routeIs('classes.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white hover:translate-x-2' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 {{ request()->routeIs('classes.*') ? 'text-[#1A9BD5]' : 'text-white/70 group-hover:scale-110 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        Manajemen Kelas
                    </a>

                        <div class="pt-5 pb-2">
                            <p class="px-4 text-[10px] font-black tracking-widest text-white/50 uppercase">Sistem Laporan</p>
                        </div>

                        <a href="{{ route('topups.index') }}" class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 font-semibold {{ request()->routeIs('topups.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white hover:translate-x-2' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 {{ request()->routeIs('topups.*') ? 'text-[#1A9BD5]' : 'text-white/70 group-hover:scale-110 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        Dana Top-Up Masuk
                    </a>

                        <a href="{{ route('transactions.index') }}" class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 font-semibold {{ request()->routeIs('transactions.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white hover:translate-x-2' }}">
                            <svg class="w-5 h-5 transition-transform duration-300 {{ request()->routeIs('transactions.*') ? 'text-[#1A9BD5]' : 'text-white/70 group-hover:scale-110 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            Laporan Penjualan
                        </a>

                        <a href="{{ route('reports.profit') }}" class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 font-semibold {{ request()->routeIs('reports.profit') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white hover:translate-x-2' }}">
                        <svg class="w-5 h-5 transition-transform duration-300 {{ request()->routeIs('reports.profit') ? 'text-[#1A9BD5]' : 'text-white/70 group-hover:scale-110 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                        Laba Rugi & Supplier
                    </a>

                        <div class="pt-5 pb-2">
                            <p class="px-4 text-[10px] font-black tracking-widest text-white/50 uppercase">Pengaturan</p>
                        </div>

                        <a href="{{ route('integrations.index') }}" class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 font-semibold {{ request()->routeIs('integrations.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white hover:translate-x-2' }}">
                            <svg class="w-5 h-5 transition-transform duration-300 {{ request()->routeIs('integrations.*') ? 'text-[#1A9BD5]' : 'text-white/70 group-hover:scale-110 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" /></svg>
                            Koneksi Database
                        </a>

                        <a href="{{ route('users.index') }}" class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300 font-semibold {{ request()->routeIs('users.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white hover:translate-x-2' }}">
                            <svg class="w-5 h-5 transition-transform duration-300 {{ request()->routeIs('users.*') ? 'text-[#1A9BD5]' : 'text-white/70 group-hover:scale-110 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                            Admin & Kasir
                        </a>
                    </nav>

                    <div class="p-5 border-t border-white/10 bg-black/10">
                        <div class="flex items-center gap-3 group">
                            <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-[#1A9BD5] font-black shadow-md transition-transform duration-300 group-hover:scale-110">
                                {{ substr(Auth::user()->name, 0, 1) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-white truncate">{{ Auth::user()->name }}</p>
                                <p class="text-[10px] font-medium text-blue-200 uppercase tracking-wide truncate">{{ Auth::user()->role }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="mt-4">
                            @csrf
                            <button type="submit" class="group w-full flex items-center justify-center gap-2 px-4 py-2 text-sm font-bold text-white bg-red-500/80 hover:bg-red-500 rounded-xl transition-all duration-300 hover:shadow-lg hover:shadow-red-500/40">
                                <svg class="w-4 h-4 transition-transform duration-300 group-hover:-translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                                Logout Sistem
                            </button>
                        </form>
                    </div>
                </aside>
            @endif

            <div class="flex-1 flex flex-col min-w-0 overflow-hidden bg-gray-50">
                
                @if(auth()->user()->role === 'admin')
                    <header class="bg-white border-b border-gray-100 lg:hidden shadow-sm">
                        <div class="flex items-center justify-between px-4 py-3">
                            <div class="flex items-center gap-2">
                                <div class="p-1.5 bg-[#1A9BD5] rounded-lg">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                </div>
                                <span class="font-extrabold text-lg text-gray-800 tracking-tight">Smart<span class="text-[#1A9BD5]">Kantin</span></span>
                            </div>
                            <button @click="sidebarOpen = true" class="p-2 text-gray-500 rounded-lg hover:bg-gray-100 focus:outline-none transition-colors">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                            </button>
                        </div>
                    </header>

                    @isset($header)
                        <div class="bg-white border-b border-gray-100 shadow-sm hidden lg:block">
                            <div class="px-8 py-5">
                                {{ $header }}
                            </div>
                        </div>
                    @endisset
                @else
                    <header class="bg-white border-b border-gray-200 shadow-sm z-10">
                        <div class="flex items-center justify-between px-6 py-3">
                            <div class="flex items-center gap-3">
                                <div class="p-2 bg-[#1A9BD5] rounded-lg shadow-md">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                </div>
                                <h1 class="text-xl font-extrabold tracking-tight text-gray-800">
                                    Smart<span class="text-[#1A9BD5]">Kantin</span>
                                </h1>
                                <span class="hidden sm:inline-flex items-center gap-1 px-3 py-1 ml-4 bg-blue-50 text-[#1A9BD5] border border-blue-100 text-xs font-bold rounded-full">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    Mode Mesin Kasir
                                </span>
                            </div>

                            <div class="flex items-center gap-4">
                                <div class="hidden sm:flex flex-col text-right">
                                    <span class="text-sm font-bold text-gray-800">{{ Auth::user()->name }}</span>
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Kasir Bertugas</span>
                                </div>
                                <div class="h-8 w-px bg-gray-200 hidden sm:block"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex items-center gap-2 px-4 py-2 text-sm font-bold text-red-600 bg-red-50 hover:bg-red-100 rounded-xl transition-colors border border-red-100 shadow-sm">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                                        <span class="hidden sm:inline-block">Tutup Kasir</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </header>
                @endif

                <main class="flex-1 overflow-y-auto {{ auth()->user()->role === 'admin' ? 'p-4 sm:p-6 lg:p-8' : 'p-2 sm:p-4 bg-gray-100' }}">
                    {{ $slot }}
                </main>

            </div>
            </div>
    </body>
</html>