@props(['aktif' => 'galon'])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Airia</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <style>[x-cloak] { display: none !important; }</style>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-page font-sans text-lg text-ink antialiased">
        <div class="mx-auto flex min-h-screen max-w-md flex-col">
            <header class="flex items-center justify-between px-5 pt-5">
                <p class="text-2xl font-extrabold text-ink">Airia</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-[48px] rounded-full px-5 text-base font-semibold text-slate-600 hover:bg-white">Keluar</button>
                </form>
            </header>

            <main class="flex-1 px-5 pb-32 pt-4">
                {{ $slot }}
            </main>

            <nav class="fixed inset-x-0 bottom-0 z-20 mx-auto max-w-md rounded-t-[28px] border-t border-line bg-white px-4 pb-4 pt-3 shadow-card" aria-label="Menu utama">
                <div class="grid grid-cols-2 gap-3">
                    <a href="{{ route('warga.dashboard') }}"
                       @class([
                           'flex min-h-[60px] items-center justify-center gap-2 rounded-full text-lg font-bold transition',
                           'bg-brand-700 text-white' => $aktif === 'galon',
                           'text-slate-600 hover:bg-brand-50' => $aktif !== 'galon',
                       ])
                       @if ($aktif === 'galon') aria-current="page" @endif>
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11Z"/></svg>
                        Galon
                    </a>
                    <a href="{{ route('warga.riwayat') }}"
                       @class([
                           'flex min-h-[60px] items-center justify-center gap-2 rounded-full text-lg font-bold transition',
                           'bg-brand-700 text-white' => $aktif === 'riwayat',
                           'text-slate-600 hover:bg-brand-50' => $aktif !== 'riwayat',
                       ])
                       @if ($aktif === 'riwayat') aria-current="page" @endif>
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        Riwayat
                    </a>
                </div>
            </nav>
        </div>
    </body>
</html>