@props(['status' => 'aman'])

@php
    $map = [
        'aman'    => ['Aman',         'bg-status-aman-bg text-status-aman-text',       'M5 13l4 4L19 7'],
        'waspada' => ['Waspada',      'bg-status-waspada-bg text-status-waspada-text', 'M12 7v6M12 17h.01'],
        'kritis'  => ['Kritis',       'bg-status-kritis-bg text-status-kritis-text',   'M12 4L3 20h18L12 4ZM12 10v4M12 17h.01'],
        'depot'   => ['Depot',        'bg-status-depot-bg text-status-depot-text',     'M3 11l9-7 9 7v9H3v-9Z'],
        'rentan'  => ['Rumah rentan', 'bg-status-rentan-bg text-status-rentan-text',   'M12 5v14M5 12h14'],
    ];
    [$label, $warna, $ikon] = $map[$status] ?? $map['aman'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold $warna"]) }}>
    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon }}"/></svg>
    {{ $slot->isEmpty() ? $label : $slot }}
</span>