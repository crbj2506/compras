<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#FF6A00">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="Compras">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <title>{{ config('app.name', 'Fluxo de Compras') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/js/app.js'])
    </head>
    <body class="font-sans text-[#2C2C2C] antialiased bg-[radial-gradient(circle_at_20%_0%,#ffd6b0_0%,#fff2e4_42%,#f4f4f4_100%)]">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4 pb-14 sm:pb-16">
            <div>
                <a href="/" wire:navigate>
                    <x-application-logo class="w-44 h-auto drop-shadow-lg" />
                </a>
                <p class="mt-3 text-center text-xs font-semibold uppercase tracking-[0.18em] text-[#FF6A00]">Fluxo de Compras</p>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-5 bg-white/95 border border-orange-100 shadow-xl shadow-orange-100/40 overflow-hidden rounded-2xl">
                {{ $slot }}
            </div>
        </div>

        <x-app-footer />
    </body>
</html>
