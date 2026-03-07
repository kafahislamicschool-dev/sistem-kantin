<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($globalSetting->app_name) ? $globalSetting->app_name : config('app.name', 'Kantin Digital') }}</title>

        @if(isset($globalSetting) && $globalSetting->favicon_path)
            <link rel="icon" type="image/png" href="{{ asset('storage/' . $globalSetting->favicon_path) }}">
        @endif

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,900&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gradient-to-br from-[#1A9BD5] to-blue-800 relative overflow-hidden">
            
            <div class="absolute top-0 left-0 w-64 h-64 bg-white opacity-10 rounded-full mix-blend-multiply filter blur-xl animate-blob"></div>
            <div class="absolute bottom-0 right-0 w-64 h-64 bg-blue-300 opacity-10 rounded-full mix-blend-multiply filter blur-xl animate-blob animation-delay-2000"></div>

            <div class="z-10 mb-6 text-center">
                <a href="/">
                    @if(isset($globalSetting) && $globalSetting->logo_path)
                        <div class="bg-white p-4 rounded-3xl shadow-xl border border-gray-100 inline-block transform transition-transform hover:scale-105">
                            <img src="{{ asset('storage/' . $globalSetting->logo_path) }}" alt="App Logo" class="h-20 w-auto drop-shadow-sm">
                        </div>
                    @else
                        <div class="bg-white p-4 rounded-full shadow-lg inline-block transform transition-transform hover:scale-105">
                            <svg class="w-16 h-16 text-[#1A9BD5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                        </div>
                    @endif
                </a>
            </div>

            <div class="w-full sm:max-w-md px-8 py-8 bg-white/95 backdrop-blur-sm shadow-2xl overflow-hidden sm:rounded-3xl z-10 border border-white/20">
                <div class="mb-6 text-center">
                    <h2 class="text-2xl font-black text-gray-800 tracking-tight">Selamat Datang 👋</h2>
                    <p class="text-sm font-bold text-gray-500 mt-1">Silakan login untuk mengakses sistem</p>
                </div>
                {{ $slot }}
            </div>
            
            <div class="mt-8 text-white/60 text-xs font-bold tracking-widest uppercase z-10">
                &copy; {{ date('Y') }} {{ $globalSetting->app_name ?? 'Sistem Kantin Sekolah' }}.
            </div>
        </div>
    </body>
</html>