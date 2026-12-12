@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])

@php
    $dasar = 'inline-flex items-center justify-center min-h-touch px-6 py-2 rounded-full text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed';
    $varian = [
        'primary'   => 'bg-brand-700 text-white hover:bg-brand-800 focus:ring-brand-500',
        'secondary' => 'bg-white text-brand-700 border border-brand-700 hover:bg-brand-50 focus:ring-brand-500',
        'danger'    => 'bg-status-kritis text-white hover:bg-red-700 focus:ring-status-kritis',
    ];
    $kelas = $dasar . ' ' . ($varian[$variant] ?? $varian['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</button>
@endif