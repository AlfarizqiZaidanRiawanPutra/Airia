@props(['aktif' => 'tugas'])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Airia Kurir</title>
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
                    <a href="{{ route('kurir.dashboard') }}"
                       @class([
                           'flex min-h-[60px] items-center justify-center gap-2 rounded-full text-lg font-bold transition',
                           'bg-brand-700 text-white' => $aktif === 'tugas',
                           'text-slate-600 hover:bg-brand-50' => $aktif !== 'tugas',
                       ])
                       @if ($aktif === 'tugas') aria-current="page" @endif>
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                        Tugas
                    </a>
                    <a href="{{ route('kurir.peta') }}"
                       @class([
                           'flex min-h-[60px] items-center justify-center gap-2 rounded-full text-lg font-bold transition',
                           'bg-brand-700 text-white' => $aktif === 'peta',
                           'text-slate-600 hover:bg-brand-50' => $aktif !== 'peta',
                       ])
                       @if ($aktif === 'peta') aria-current="page" @endif>
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        Peta
                    </a>
                </div>
            </nav>
        </div>
    </body>
</html>