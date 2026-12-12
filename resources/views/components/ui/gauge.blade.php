@props(['level' => 0])

@php
    $level = max(0, min(100, (int) $level));
    $status = $level <= 10 ? 'kritis' : ($level <= 30 ? 'waspada' : 'aman');
    $warnaBar = ['aman' => 'bg-status-aman', 'waspada' => 'bg-status-waspada', 'kritis' => 'bg-status-kritis'][$status];
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    <div class="flex items-center justify-between gap-2">
        <span class="text-2xl font-bold text-ink">{{ $level }}%</span>
        <x-ui.badge :status="$status" />
    </div>
    <div class="mt-2 h-3 w-full overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="Level galon" aria-valuenow="{{ $level }}" aria-valuemin="0" aria-valuemax="100">
        <div class="h-full rounded-full {{ $warnaBar }}" style="width: {{ $level }}%"></div>
    </div>
</div>