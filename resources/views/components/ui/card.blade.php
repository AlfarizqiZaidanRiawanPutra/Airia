@props(['title' => null])

<div {{ $attributes->merge(['class' => 'rounded-card border border-line bg-white p-5 shadow-card']) }}>
    @if ($title)
        <h2 class="text-base font-semibold text-ink">{{ $title }}</h2>
    @endif
    <div @class(['mt-3' => $title])>
        {{ $slot }}
    </div>
</div>