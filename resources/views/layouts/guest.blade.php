<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Kantin Digital') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gradient-to-br from-primary to-blue-600 relative overflow-hidden">
            
            <div class="absolute top-0 left-0 w-64 h-64 bg-white opacity-10 rounded-full mix-blend-multiply filter blur-xl animate-blob"></div>
            <div class="absolute bottom-0 right-0 w-64 h-64 bg-purple-300 opacity-10 rounded-full mix-blend-multiply filter blur-xl animate-blob animation-delay-2000"></div>

            <div class="z-10 mb-6 bg-white p-4 rounded-full shadow-lg">
                <a href="/">
                    <x-application-logo class="w-16 h-16 fill-current text-primary" />
                </a>
            </div>

            <div class="w-full sm:max-w-md px-8 py-8 bg-white/95 backdrop-blur-sm shadow-2xl overflow-hidden sm:rounded-2xl z-10 border border-white/20">
                <div class="mb-4 text-center">
                    <h2 class="text-2xl font-bold text-gray-800">Selamat Datang 👋</h2>
                    <p class="text-sm text-gray-500">Silakan login untuk mengakses sistem</p>
                </div>
                {{ $slot }}
            </div>
            
            <div class="mt-8 text-white/60 text-sm z-10">
                &copy; {{ date('Y') }} Sistem Kantin Sekolah.
            </div>
        </div>
    </body>
</html>