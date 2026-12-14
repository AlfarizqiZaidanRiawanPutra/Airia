<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Airia') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-800 antialiased">
        <div class="relative min-h-screen overflow-hidden flex flex-col items-center justify-center px-4 py-12 text-center bg-gradient-to-b from-brand-50 to-page">
            <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-32 w-full text-brand-100" viewBox="0 0 1440 160" preserveAspectRatio="none" aria-hidden="true">
                <path fill="currentColor" d="M0 80C240 120 480 40 720 70S1200 130 1440 80V160H0Z"/>
            </svg>

            <main class="relative z-10 w-full max-w-3xl">
                <x-application-logo class="mx-auto h-20 w-20" />
                <h1 class="mt-4 text-4xl font-bold text-ink">Airia</h1>
                <p class="mx-auto mt-3 max-w-xl text-lg text-slate-700">
                    Pantau level galon tiap rumah. Saat air hampir habis, permintaan otomatis masuk antrean
                    dan kurir mengantar lewat rute terpendek.
                </p>

                <div class="mt-8">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex min-h-touch items-center justify-center rounded-full bg-brand-700 px-8 text-sm font-semibold text-white hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Buka dasbor
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex min-h-touch items-center justify-center rounded-full bg-brand-700 px-8 text-sm font-semibold text-white hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                            Masuk
                        </a>
                    @endauth
                </div>

                <div class="mt-12 grid gap-4 sm:grid-cols-3">
                    <div class="rounded-card border border-line bg-white p-5 shadow-card">
                        <p class="text-3xl font-bold text-ink">&lt;10%</p>
                        <p class="mt-1 text-sm text-slate-600">level galon: permintaan otomatis masuk antrean</p>
                    </div>
                    <div class="rounded-card border border-line bg-white p-5 shadow-card">
                        <p class="text-3xl font-bold text-ink">3</p>
                        <p class="mt-1 text-sm text-slate-600">kelompok didahulukan: lansia, balita, disabilitas</p>
                    </div>
                    <div class="rounded-card border border-line bg-white p-5 shadow-card">
                        <p class="text-3xl font-bold text-ink">Dijkstra</p>
                        <p class="mt-1 text-sm text-slate-600">algoritma penentu rute terpendek kurir</p>
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>