<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($globalSetting->app_name) ? $globalSetting->app_name : config('app.name', 'Kantin Pintar') }}</title>
        
        @if(isset($globalSetting) && $globalSetting->favicon_path)
            <link rel="icon" type="image/png" href="{{ asset('storage/' . $globalSetting->favicon_path) }}">
        @endif

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <style>
            /* Scrollbar Sidebar (Super Tipis & Transparan) */
            .sidebar-scroll {
                scrollbar-width: thin;
                scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
            }
            .sidebar-scroll::-webkit-scrollbar {
                width: 3px; /* Sangat tipis */
            }
            .sidebar-scroll::-webkit-scrollbar-track {
                background: transparent; 
            }
            .sidebar-scroll::-webkit-scrollbar-thumb {
                background: rgba(255, 255, 255, 0.2); 
                border-radius: 10px;
            }
            .sidebar-scroll:hover::-webkit-scrollbar-thumb {
                background: rgba(255, 255, 255, 0.4); /* Nyala pas di hover */
            }

            /* Scrollbar Konten Utama */
            .main-scroll {
                scrollbar-width: thin;
                scrollbar-color: #cbd5e1 transparent;
            }
            .main-scroll::-webkit-scrollbar {
                width: 5px;
            }
            .main-scroll::-webkit-scrollbar-track {
                background: transparent;
            }
            .main-scroll::-webkit-scrollbar-thumb {
                background: #cbd5e1;
                border-radius: 10px;
            }
            .main-scroll:hover::-webkit-scrollbar-thumb {
                background: #94a3b8;
            }

            /* Animasi Masuk Menu */
            .menu-item { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
            .menu-item:hover { transform: translateX(6px); }
        </style>
    </head>
    <body class="font-sans antialiased text-gray-900 bg-gray-50 overflow-hidden">
        
        <div x-data="{ sidebarOpen: false }" class="flex h-screen w-full">

            @if(auth()->user()->role === 'admin')
                <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-20 bg-gray-900/60 backdrop-blur-sm lg:hidden" @click="sidebarOpen = false"></div>

                <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-30 w-72 bg-gradient-to-b from-[#1A9BD5] to-[#1279a8] transition-transform duration-500 cubic-bezier(0.4, 0, 0.2, 1) lg:static lg:translate-x-0 flex flex-col shadow-2xl">
                    
                    <div class="flex items-center justify-center h-24 border-b border-white/10 px-6">
                        <div class="flex items-center gap-3 group cursor-pointer w-full justify-center">
                            @if(isset($globalSetting) && $globalSetting->logo_path)
                                <img src="{{ asset('storage/' . $globalSetting->logo_path) }}" alt="Logo" class="h-12 w-auto drop-shadow-md transition-transform duration-500 group-hover:scale-110">
                                <h1 class="text-xl font-black tracking-tight text-white transition-all duration-300 hidden lg:block leading-tight truncate">
                                    {{ $globalSetting->app_name }}
                                </h1>
                            @else
                                <div class="p-2 bg-white rounded-xl shadow-lg transition-transform duration-500 group-hover:scale-110 group-hover:rotate-3">
                                    <svg class="h-7 w-7 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                </div>
                                <h1 class="text-xl font-black tracking-tight text-white transition-all duration-300 hidden lg:block leading-tight">
                                    Smart<span class="text-blue-200">Kantin</span>
                                </h1>
                            @endif
                        </div>
                    </div>

                    <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto sidebar-scroll">
                        
                        <div class="pb-2 pt-2"><p class="px-4 text-[10px] font-black tracking-widest text-white/50 uppercase">Menu Utama</p></div>
                        
                        <a href="{{ route('dashboard') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('dashboard') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('dashboard') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                            Dashboard
                        </a>
                        <a href="{{ route('pos.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold text-white/80 hover:bg-white/10 hover:text-white">
                            <svg class="w-5 h-5 text-white/70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                            Buka Mesin POS (Kasir)
                        </a>

                        <div class="pb-2 pt-6"><p class="px-4 text-[10px] font-black tracking-widest text-white/50 uppercase">Master Data</p></div>

                        <a href="{{ route('products.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('products.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('products.*') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                            Inventory Gudang
                        </a>
                        <a href="{{ route('suppliers.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('suppliers.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('suppliers.*') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            Mitra Supplier
                        </a>
                        <a href="{{ route('students.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('students.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('students.*') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>
                            Data Siswa (NFC)
                        </a>
                        <a href="{{ route('classes.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('classes.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('classes.*') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                            Manajemen Kelas
                        </a>

                        <div class="pb-2 pt-6"><p class="px-4 text-[10px] font-black tracking-widest text-white/50 uppercase">Laporan & Keuangan</p></div>

                        <a href="{{ route('topups.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('topups.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('topups.*') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Dana Top-Up Masuk
                        </a>
                        <a href="{{ route('activity-logs.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('activity-logs.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('activity-logs.*') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Tracking Log
                        </a>
                        <a href="{{ route('transactions.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('transactions.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('transactions.*') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            Laporan Penjualan
                        </a>
                        <a href="{{ route('reports.profit') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('reports.profit') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('reports.profit') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                            Laba Rugi & Supplier
                        </a>

                        <div class="pb-2 pt-6"><p class="px-4 text-[10px] font-black tracking-widest text-white/50 uppercase">Pengaturan Sistem</p></div>
                        
                        <a href="{{ route('settings.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('settings.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('settings.*') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            Identitas Kantin
                        </a>
                        <a href="{{ route('users.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('users.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('users.*') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                            Akses Admin & Kasir
                        </a>
                        <a href="{{ route('integrations.index') }}" class="menu-item flex items-center gap-3 px-4 py-3 rounded-xl font-bold {{ request()->routeIs('integrations.*') ? 'bg-white text-[#1A9BD5] shadow-lg shadow-black/10 translate-x-1' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 {{ request()->routeIs('integrations.*') ? 'text-[#1A9BD5]' : 'text-white/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" /></svg>
                            Koneksi PPDB
                        </a>

                    </nav>

                    <div class="p-5 border-t border-white/10 bg-black/10 mt-auto">
                        
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 group p-2 -mx-2 rounded-xl hover:bg-white/10 transition-colors cursor-pointer mb-3">
                            <div class="w-12 h-12 rounded-xl bg-white flex items-center justify-center text-[#1A9BD5] font-black text-xl shadow-md transition-transform duration-500 group-hover:scale-110 overflow-hidden border-2 border-transparent group-hover:border-blue-200">
                                @if(Auth::user()->avatar)
                                    <img src="{{ asset('storage/' . Auth::user()->avatar) }}" class="w-full h-full object-cover" alt="Avatar">
                                @else
                                    {{ substr(Auth::user()->name, 0, 1) }}
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-black text-white truncate group-hover:text-blue-100 transition-colors">{{ Auth::user()->name }}</p>
                                <p class="text-[10px] font-bold text-blue-200 uppercase tracking-widest truncate group-hover:text-white transition-colors flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                    Pengaturan Akun
                                </p>
                            </div>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="group w-full flex items-center justify-center gap-2 px-4 py-3 text-xs font-black tracking-widest uppercase text-white bg-red-500/80 hover:bg-red-500 rounded-xl transition-all duration-300 hover:shadow-lg hover:shadow-red-500/40">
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
                        <div class="flex items-center justify-between px-6 py-4">
                            <div class="flex items-center gap-3">
                                @if(isset($globalSetting) && $globalSetting->logo_path)
                                    <img src="{{ asset('storage/' . $globalSetting->logo_path) }}" alt="Logo" class="h-8 w-auto">
                                    <span class="font-black text-lg text-gray-800 tracking-tight">{{ $globalSetting->app_name }}</span>
                                @else
                                    <div class="p-1.5 bg-[#1A9BD5] rounded-lg">
                                        <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                    </div>
                                    <span class="font-black text-lg text-gray-800 tracking-tight">Smart<span class="text-[#1A9BD5]">Kantin</span></span>
                                @endif
                            </div>
                            <button @click="sidebarOpen = true" class="p-2 text-gray-500 rounded-xl hover:bg-gray-100 focus:outline-none transition-colors">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                            </button>
                        </div>
                    </header>

                    @isset($header)
                        <div class="bg-white border-b border-gray-100 shadow-sm hidden lg:block relative z-10">
                            <div class="px-8 py-5">
                                {{ $header }}
                            </div>
                        </div>
                    @endisset
                @else
                    <header class="bg-white border-b border-gray-200 shadow-sm z-10">
                        <div class="flex items-center justify-between px-6 py-4">
                            <div class="flex items-center gap-3">
                                @if(isset($globalSetting) && $globalSetting->logo_path)
                                    <img src="{{ asset('storage/' . $globalSetting->logo_path) }}" alt="Logo" class="h-8 w-auto">
                                    <span class="font-black text-xl text-gray-800 tracking-tight hidden sm:block">{{ $globalSetting->app_name }}</span>
                                @else
                                    <div class="p-2 bg-[#1A9BD5] rounded-xl shadow-md">
                                        <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                    </div>
                                    <span class="font-black text-xl text-gray-800 tracking-tight hidden sm:block">Smart<span class="text-[#1A9BD5]">Kantin</span></span>
                                @endif
                                <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 ml-4 bg-blue-50 text-[#1A9BD5] border border-blue-100 text-[10px] font-black uppercase tracking-widest rounded-full shadow-sm">
                                    <svg class="h-3 w-3 animate-pulse" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    Mode Mesin Kasir
                                </span>
                            </div>

                            <div class="flex items-center gap-5">
                                
                                <a href="{{ route('profile.edit') }}" class="hidden sm:flex items-center gap-3 text-right group cursor-pointer p-1.5 rounded-xl hover:bg-gray-100 transition-colors">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-black text-gray-800 group-hover:text-[#1A9BD5] transition-colors">{{ Auth::user()->name }}</span>
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest group-hover:text-[#1A9BD5] transition-colors flex items-center justify-end gap-1">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            Edit Profil
                                        </span>
                                    </div>
                                    <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-[#1A9BD5] font-black text-lg border-2 border-gray-200 overflow-hidden group-hover:scale-105 group-hover:border-[#1A9BD5] transition-all shadow-sm">
                                        @if(Auth::user()->avatar)
                                            <img src="{{ asset('storage/' . Auth::user()->avatar) }}" class="w-full h-full object-cover" alt="Avatar">
                                        @else
                                            {{ substr(Auth::user()->name, 0, 1) }}
                                        @endif
                                    </div>
                                </a>

                                <div class="h-8 w-px bg-gray-200 hidden sm:block"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex items-center gap-2 px-5 py-2.5 text-xs font-black tracking-widest uppercase text-rose-600 bg-rose-50 hover:bg-rose-500 hover:text-white rounded-xl transition-all border border-rose-100 shadow-sm hover:shadow-md">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                                        <span class="hidden sm:inline-block">Tutup Kasir</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </header>
                @endif

                <main class="flex-1 overflow-y-auto main-scroll {{ auth()->user()->role === 'admin' ? 'p-4 sm:p-6 lg:p-8' : 'p-2 sm:p-4 bg-gray-100' }}">
                    {{ $slot }}
                </main>

            </div>
        </div>
    </body>
</html>