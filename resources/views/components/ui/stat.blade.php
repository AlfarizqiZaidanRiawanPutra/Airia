@props(['label', 'value', 'hint' => null])

<div {{ $attributes->merge(['class' => 'rounded-card border border-line bg-white p-5 shadow-card']) }}>
    <p class="text-3xl font-bold text-ink">{{ $value }}</p>
    <p class="mt-1 text-sm font-medium text-slate-700">{{ $label }}</p>
    @if ($hint)
        <p class="mt-0.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>