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
        .parent-shell { max-width: 30rem; margin-inline: auto; }
        .tap { min-height: 44px; }
    </style>
</head>
<body class="font-sans text-gray-900 antialiased bg-gradient-to-b from-[#1A9BD5] to-blue-800 min-h-screen">

    <div class="parent-shell min-h-screen flex flex-col px-5 py-8">

        <div class="text-center mb-6">
            @if(isset($globalSetting) && $globalSetting->logo_path)
                <div class="bg-white p-3 rounded-3xl shadow-xl inline-block">
                    <img src="{{ asset('storage/' . $globalSetting->logo_path) }}" alt="Logo" class="h-16 w-auto">
                </div>
            @else
                <div class="bg-white p-3 rounded-full shadow-lg inline-block">
                    <svg class="w-14 h-14 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                </div>
            @endif
            <h1 class="mt-4 text-2xl font-black text-white tracking-tight">Portal Orang Tua</h1>
            <p class="text-sm text-white/70 font-medium">{{ $subtitle ?? 'Pantau saldo & jajan anak Anda' }}</p>
        </div>

            <div class="bg-white rounded-3xl shadow-2xl p-6 flex-1">
                {{-- Catatan: pesan error/status SUDAH ditampilkan mandiri oleh
                     tiap halaman (mis. parent/login) agar tidak tampil ganda. --}}
                {{ $slot }}
        </div>

        <p class="text-center text-white/60 text-xs mt-6">
            &copy; {{ date('Y') }} {{ $globalSetting->app_name ?? 'Kantin Digital' }}
        </p>
    </div>

    {{-- Slot skrip tambahan (mis. reCAPTCHA hanya di halaman masuk). --}}
    @stack('scripts')
</body>
</html>
