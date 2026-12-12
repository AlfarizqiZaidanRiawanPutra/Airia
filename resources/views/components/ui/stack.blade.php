@props(['items' => []])

@if (count($items) === 0)
    <p class="text-sm text-slate-500">Tumpukan kosong.</p>
@else
    <div {{ $attributes->merge(['class' => 'w-full max-w-sm']) }}>
        <ol class="space-y-1">
            @foreach ($items as $item)
                <li @class([
                    'flex items-center justify-between gap-3 rounded-btn border px-3 py-2 text-sm',
                    'border-brand-700 bg-brand-50 font-semibold text-ink' => $loop->first,
                    'border-line bg-white text-slate-700' => ! $loop->first,
                ])>
                    <span>{{ $item }}</span>
                    @if ($loop->first)
                        <span class="rounded-full bg-brand-700 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-white">Top</span>
                    @endif
                </li>
            @endforeach
        </ol>
        <div class="mt-1 h-1.5 rounded-full bg-slate-300" aria-hidden="true"></div>
    </div>
@endif