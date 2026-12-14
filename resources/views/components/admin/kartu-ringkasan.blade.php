{{-- Kartu angka besar: ikon bulat + angka + satu kata. Angkanya diisi oleh ringkasan.js lewat id. --}}
@props(['id', 'label', 'nada' => 'total', 'ikon'])

@php
    $warna = [
        'kritis'  => 'bg-status-kritis-bg text-status-kritis-text',
        'waspada' => 'bg-status-waspada-bg text-status-waspada-text',
        'aman'    => 'bg-status-aman-bg text-status-aman-text',
        'total'   => 'bg-brand-100 text-brand-800',
    ][$nada] ?? 'bg-brand-100 text-brand-800';
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-card bg-white p-4 shadow-card lg:gap-4 lg:p-5']) }}>
    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full lg:h-14 lg:w-14 {{ $warna }}">
        <svg class="h-6 w-6 lg:h-7 lg:w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon }}"/></svg>
    </span>
    <div class="min-w-0">
        <p id="{{ $id }}" class="text-3xl font-extrabold leading-none text-ink lg:text-4xl">&ndash;</p>
        <p class="mt-1 truncate text-base font-bold text-muted">{{ $label }}</p>
    </div>
</div>
