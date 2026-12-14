@props(['role' => 'warga', 'aktif' => '', 'judul' => null, 'lebar' => false])
@php
    $ikon = [
        'drop'   => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11Z"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check'  => '<path d="M5 13l4 4L19 7"/>',
        'pin'    => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
        'keluar' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'grid'   => '<rect x="4" y="4" width="6" height="6" rx="1.5"/><rect x="14" y="4" width="6" height="6" rx="1.5"/><rect x="4" y="14" width="6" height="6" rx="1.5"/><rect x="14" y="14" width="6" height="6" rx="1.5"/>',
        'list'   => '<path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
        'layers' => '<path d="M12 3l9 5-9 5-9-5 9-5Z"/><path d="M3 13l9 5 9-5"/>',
        'chart'  => '<path d="M5 20V10M12 20V4M19 20v-7"/>',
        'chip'   => '<rect x="7" y="7" width="10" height="10" rx="2"/><path d="M9 3v4M15 3v4M9 17v4M15 17v4M3 9h4M3 15h4M17 9h4M17 15h4"/>',
        'users'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M17 4.5a3.5 3.5 0 0 1 0 7M21.5 20c0-2.6-1.4-4.6-3.5-5.4"/>',
    ];

    // [kunci, tulisan, nama route, ikon, tulisan pendek untuk menu bawah di ponsel (boleh kosong)]
    $menu = match ($role) {
        'kurir' => [['tugas', 'Tugas', 'kurir.dashboard', 'check'], ['peta', 'Peta', 'kurir.peta', 'pin']],
        'admin' => array_values(array_filter([
            ['dashboard', 'Dashboard', 'admin.dashboard', 'grid'],
            ['antrean', 'Antrean', 'admin.antrean', 'list'],
            \Illuminate\Support\Facades\Route::has('admin.perangkat') ? ['perangkat', 'Perangkat & Simulasi', 'admin.perangkat', 'chip', 'Perangkat'] : null,
            \Illuminate\Support\Facades\Route::has('admin.master-data') ? ['rumah', 'Akun', 'admin.master-data', 'users'] : null,
            ['laporan', 'Laporan', 'admin.reports', 'chart'],
            ['struktur', 'Struktur Data', 'admin.data-structures', 'layers', 'Struktur'],
        ])),
        default => [['galon', 'Galon', 'warga.dashboard', 'drop'], ['riwayat', 'Riwayat', 'warga.riwayat', 'clock']],
    };
    $menu = array_map(fn ($m) => array_pad($m, 5, null), $menu);
    $padat = count($menu) > 2;
@endphp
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

        {{-- Deretan ikon di sisi kiri (desktop) --}}
        <aside class="fixed bottom-4 left-4 top-4 z-20 hidden w-24 flex-col items-center gap-3 overflow-y-auto rounded-[32px] bg-white py-5 shadow-card lg:flex">
            <span class="mb-2 flex h-14 w-14 items-center justify-center rounded-full bg-brand-700 text-white">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon['drop'] !!}</svg>
            </span>

            <nav class="flex w-full flex-col items-center gap-2 px-2" aria-label="Menu utama">
                @foreach ($menu as [$kunci, $nama, $rute, $ik, $pendek])
                    <a href="{{ route($rute) }}"
                       @class([
                           'flex w-full flex-col items-center gap-1 rounded-[24px] py-3 text-base font-bold transition',
                           'bg-brand-700 text-white' => $aktif === $kunci,
                           'text-muted hover:bg-brand-50' => $aktif !== $kunci,
                       ])
                       @if ($aktif === $kunci) aria-current="page" @endif>
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon[$ik] !!}</svg>
                        <span class="text-center leading-tight">{{ $nama }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="mt-auto w-full px-2">
                @csrf
                <button type="submit" class="flex w-full flex-col items-center gap-1 rounded-[24px] py-3 text-base font-bold text-muted transition hover:bg-brand-50">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon['keluar'] !!}</svg>
                    Keluar
                </button>
            </form>
        </aside>

        <div class="min-h-screen lg:pl-28">
            <div class="mx-auto flex min-h-screen w-full flex-col {{ $lebar ? 'max-w-none lg:max-w-7xl' : 'max-w-md lg:max-w-6xl' }}">

                {{-- Kepala (ponsel) --}}
                <header class="flex items-center justify-between px-5 pt-5 lg:hidden">
                    <p class="text-2xl font-extrabold text-ink">Airia</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="min-h-[48px] rounded-full px-5 text-base font-semibold text-muted hover:bg-white">Keluar</button>
                    </form>
                </header>

                <main class="flex-1 px-5 pb-32 pt-4 lg:px-10 lg:pb-12 lg:pt-10">
                    @if ($judul)
                        <h1 class="mb-6 text-2xl font-extrabold text-ink lg:mb-8 lg:text-3xl">{{ $judul }}</h1>
                    @endif
                    {{ $slot }}
                </main>

                {{-- Navigasi bawah (ponsel) --}}
                <nav class="fixed inset-x-0 bottom-0 z-20 mx-auto max-w-md rounded-t-[28px] border-t border-line bg-white px-4 pb-4 pt-3 shadow-card lg:hidden" aria-label="Menu utama">
                    <div class="grid {{ $padat ? 'gap-1' : 'gap-3' }}" style="grid-template-columns: repeat({{ count($menu) }}, minmax(0, 1fr))">
                        @foreach ($menu as [$kunci, $nama, $rute, $ik, $pendek])
                            <a href="{{ route($rute) }}"
                               @class([
                                   'flex min-h-[60px] items-center justify-center rounded-full font-bold transition',
                                   'flex-col gap-0.5 text-sm' => $padat,
                                   'gap-2 text-lg' => ! $padat,
                                   'bg-brand-700 text-white' => $aktif === $kunci,
                                   'text-muted hover:bg-brand-50' => $aktif !== $kunci,
                               ])
                               @if ($aktif === $kunci) aria-current="page" @endif>
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon[$ik] !!}</svg>
                                {{ $pendek ?? $nama }}
                            </a>
                        @endforeach
                    </div>
                </nav>
            </div>
        </div>
    </body>
</html>