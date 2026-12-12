<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Airia') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-800 antialiased">
        <div class="relative min-h-screen overflow-hidden flex flex-col sm:justify-center items-center px-4 pt-10 sm:pt-0 bg-gradient-to-b from-brand-50 to-page">
            <!-- Gelombang dekoratif -->
            <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-32 w-full text-brand-100" viewBox="0 0 1440 160" preserveAspectRatio="none" aria-hidden="true">
                <path fill="currentColor" d="M0 80C240 120 480 40 720 70S1200 130 1440 80V160H0Z"/>
            </svg>

            <div class="relative z-10 flex flex-col items-center text-center">
                <a href="/">
                    <x-application-logo class="h-16 w-16" />
                </a>
                <p class="mt-3 text-2xl font-bold text-ink">Airia</p>
                <p class="mt-1 text-sm text-slate-600">Pemantauan dan distribusi galon air minum RT</p>
            </div>

            <div class="relative z-10 mt-6 w-full sm:max-w-md px-6 py-6 bg-white border border-line shadow-card rounded-card">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>