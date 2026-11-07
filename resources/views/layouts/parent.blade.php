<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1A9BD5">

    <title>{{ $title ?? 'Portal Orang Tua' }}</title>

    @if(isset($globalSetting) && $globalSetting->favicon_path)
        <link rel="icon" type="image/png" href="{{ asset('storage/' . $globalSetting->favicon_path) }}">
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* MOBILE-FIRST: kontainer sempit, tidak ada tabel lebar, card-based. */
        .parent-shell { max-width: 30rem; margin-inline: auto; }
        .tap { min-height: 44px; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="font-sans text-gray-900 antialiased bg-gray-100" x-data="{ sidebarOpen: false }">

    <div class="parent-shell min-h-screen bg-gray-50 shadow-xl relative pb-8">

        {{-- HEADER DENGAN HAMBURGER MENU --}}
        <header class="sticky top-0 z-30 bg-[#1A9BD5] text-white shadow-md">
            <div class="px-4 pt-4 pb-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @auth
                        @if(auth()->user()->role === 'parent')
                            <button type="button"
                                    @click="sidebarOpen = true"
                                    class="w-10 h-10 -ml-1 rounded-2xl bg-white/15 hover:bg-white/25 active:scale-95 flex items-center justify-center transition cursor-pointer"
                                    aria-label="Buka Menu">
                                <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>
                        @endif
                    @endauth
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-white/70">Portal Orang Tua</p>
                        <h1 class="text-lg font-black truncate leading-tight">{{ $header ?? 'Kantin Digital' }}</h1>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @auth
                        @if(auth()->user()->role === 'parent')
                            <a href="{{ route('parent.profile') }}"
                               class="w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center transition active:scale-95"
                               aria-label="Profil">
                                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            {{-- Pemilih anak (multi-anak) --}}
            @isset($children)
                @if($children->count() > 1)
                    <div class="px-4 pb-3 -mt-1">
                        <div class="flex gap-2 overflow-x-auto pb-1">
                            @foreach($children as $child)
                                <a href="{{ route('parent.dashboard', ['child_id' => $child->id]) }}"
                                   class="tap shrink-0 px-4 py-2 rounded-full text-xs font-bold transition
                                          {{ (isset($selected) && $selected && $selected->id === $child->id) ? 'bg-white text-[#1A9BD5]' : 'bg-white/15 text-white hover:bg-white/25' }}">
                                    {{ $child->name }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endisset
        </header>

        {{-- FLASH MESSAGES --}}
        <div class="px-4 pt-4 space-y-3">
            @if(session('success'))
                <div class="flex items-start gap-2 p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="flex items-start gap-2 p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-medium">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if(session('status'))
                <div class="flex items-start gap-2 p-3 rounded-2xl bg-sky-50 border border-sky-200 text-sky-700 text-sm font-medium">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif
        </div>

        {{-- CONTENT --}}
        <main class="px-4 py-4">
            {{ $slot }}
        </main>

        {{-- SLIDE-OVER MOBILE SIDEBAR (BUKA-TUTUP) --}}
        @auth
            @if(auth()->user()->role === 'parent')
                @php
                    // Prioritas anak aktif (TIDAK lewat variabel view: komponen
                    // x-parent tidak mewarisi $selected/$children/$student dari
                    // view pemanggil, jadi fallback lama selalu students()->first()
                    // → tombol "Ajukan Topup" selalu membawa anak pertama walau
                    // ortu sedang melihat anak keduanya → tagihan salah anak).
                    // 1. Siswa ter-bound di route ({student}) — halaman anak-spesifik.
                    // 2. child_id di query string (dashboard) — HARUS milik ortu ini.
                    // 3. Fallback terakhir: anak pertama.
                    $activeChild = request()->route('student');
                    if (!$activeChild && request()->filled('child_id')) {
                        $activeChild = auth()->user()->students()->find(request()->integer('child_id'));
                    }
                    if (!$activeChild) {
                        $activeChild = auth()->user()->students()->first();
                    }
                @endphp

                <div x-cloak
                     x-show="sidebarOpen"
                     class="fixed inset-0 z-50 overflow-hidden"
                     aria-labelledby="slide-over-title"
                     role="dialog"
                     aria-modal="true">

                    {{-- Backdrop hitam transparan --}}
                    <div x-show="sidebarOpen"
                         x-transition:enter="ease-in-out duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="ease-in-out duration-300"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         @click="sidebarOpen = false"
                         class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity"></div>

                    <div class="fixed inset-y-0 left-0 max-w-full flex">
                        <div x-show="sidebarOpen"
                             x-transition:enter="transform transition ease-in-out duration-300"
                             x-transition:enter-start="-translate-x-full"
                             x-transition:enter-end="translate-x-0"
                             x-transition:leave="transform transition ease-in-out duration-300"
                             x-transition:leave-start="translate-x-0"
                             x-transition:leave-end="-translate-x-full"
                             class="w-72 max-w-[80vw] bg-white shadow-2xl flex flex-col justify-between">

                            {{-- Sidebar Header --}}
                            <div>
                                <div class="bg-gradient-to-br from-[#1A9BD5] to-blue-700 text-white p-5">
                                    <div class="flex items-center justify-between mb-4">
                                        <span class="text-[10px] font-black uppercase tracking-widest text-white/70">Menu Navigasi</span>
                                        <button type="button"
                                                @click="sidebarOpen = false"
                                                class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-white transition active:scale-95 cursor-pointer">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="w-11 h-11 rounded-2xl bg-white/20 flex items-center justify-center font-black text-lg">
                                            {{ substr(auth()->user()->name, 0, 1) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-bold text-sm truncate">{{ auth()->user()->name }}</p>
                                            <p class="text-xs text-white/75 truncate">{{ auth()->user()->email }}</p>
                                        </div>
                                    </div>
                                    @if($activeChild)
                                        <div class="mt-3 pt-3 border-t border-white/20 flex items-center justify-between text-xs text-white/80">
                                            <span>Siswa aktif:</span>
                                            <span class="font-bold text-white">{{ $activeChild->name }}</span>
                                        </div>
                                    @endif
                                </div>

                                {{-- Navigation Links --}}
                                <nav class="p-3 space-y-1">
                                    <a href="{{ route('parent.dashboard') }}"
                                       class="flex items-center gap-3 px-3.5 py-3 rounded-2xl font-bold text-sm transition {{ request()->routeIs('parent.dashboard') ? 'bg-sky-50 text-[#1A9BD5]' : 'text-gray-700 hover:bg-gray-50' }}">
                                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                        </svg>
                                        <span>Beranda</span>
                                    </a>

                                    <a href="{{ $activeChild ? route('parent.transactions', $activeChild) : '#' }}"
                                       class="flex items-center gap-3 px-3.5 py-3 rounded-2xl font-bold text-sm transition {{ request()->routeIs('parent.transactions*') || request()->routeIs('parent.transaction.detail') ? 'bg-sky-50 text-[#1A9BD5]' : 'text-gray-700 hover:bg-gray-50' }}">
                                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span>Struk Jajan</span>
                                    </a>

                                    {{-- TAGIHAN SEKOLAH (katering & antar jemput) --}}
                                    @if($activeChild)
                                        <a href="{{ route('parent.billing', $activeChild) }}"
                                           class="flex items-center gap-3 px-3.5 py-3 rounded-2xl font-bold text-sm transition {{ request()->routeIs('parent.billing*') || request()->routeIs('parent.refunds') ? 'bg-sky-50 text-[#1A9BD5]' : 'text-gray-700 hover:bg-gray-50' }}">
                                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <span>Tagihan Sekolah</span>
                                        </a>
                                    @endif

                                    <a href="{{ $activeChild ? route('parent.topup', $activeChild) : '#' }}"
                                       class="flex items-center gap-3 px-3.5 py-3 rounded-2xl font-bold text-sm transition {{ request()->routeIs('parent.topup') ? 'bg-sky-50 text-[#1A9BD5]' : 'text-gray-700 hover:bg-gray-50' }}">
                                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Ajukan Topup</span>
                                    </a>

                                    @if($activeChild)
                                        <a href="{{ route('parent.balance', $activeChild) }}"
                                           class="flex items-center gap-3 px-3.5 py-3 rounded-2xl font-bold text-sm transition {{ request()->routeIs('parent.balance') ? 'bg-sky-50 text-[#1A9BD5]' : 'text-gray-700 hover:bg-gray-50' }}">
                                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                            </svg>
                                            <span>Mutasi Saldo</span>
                                        </a>
                                    @endif

                                    <a href="{{ route('parent.topup.history') }}"
                                       class="flex items-center gap-3 px-3.5 py-3 rounded-2xl font-bold text-sm transition {{ request()->routeIs('parent.topup.history') ? 'bg-sky-50 text-[#1A9BD5]' : 'text-gray-700 hover:bg-gray-50' }}">
                                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Riwayat Topup</span>
                                    </a>

                                    <a href="{{ route('parent.claim-child') }}"
                                       class="flex items-center gap-3 px-3.5 py-3 rounded-2xl font-bold text-sm transition {{ request()->routeIs('parent.claim-child') ? 'bg-sky-50 text-[#1A9BD5]' : 'text-gray-700 hover:bg-gray-50' }}">
                                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                        </svg>
                                        <span>+ Klaim Anak Lain</span>
                                    </a>

                                    <div class="pt-2 border-t border-gray-100 my-1"></div>

                                    <a href="{{ route('parent.profile') }}"
                                       class="flex items-center gap-3 px-3.5 py-3 rounded-2xl font-bold text-sm transition {{ request()->routeIs('parent.profile') ? 'bg-sky-50 text-[#1A9BD5]' : 'text-gray-700 hover:bg-gray-50' }}">
                                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span>Profil & Akun</span>
                                    </a>
                                </nav>
                            </div>

                            {{-- Logout Button at Bottom of Sidebar --}}
                            <div class="p-4 border-t border-gray-100">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full flex items-center justify-center gap-2 px-4 py-3 rounded-2xl bg-rose-50 text-rose-600 font-bold text-sm hover:bg-rose-100 transition active:scale-98 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                        </svg>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            @endif
        @endauth
    </div>

    {{-- Slot skrip tambahan (mis. reCAPTCHA). --}}
    @stack('scripts')
</body>
</html>
