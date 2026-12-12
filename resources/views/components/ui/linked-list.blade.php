@props(['items' => [], 'doubly' => false])

@if (count($items) === 0)
    <p class="text-sm text-slate-500">Daftar kosong.</p>
@else
    <ol {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-y-4 pt-4']) }}>
        @foreach ($items as $item)
            @php
                $penanda = $loop->first && $loop->last ? 'head • tail' : ($loop->first ? 'head' : ($loop->last ? 'tail' : null));
            @endphp
            <li class="flex items-center">
                <div class="relative">
                    @if ($penanda)
                        <span class="absolute -top-4 left-0 whitespace-nowrap text-[11px] font-semibold uppercase tracking-wide text-brand-700">{{ $penanda }}</span>
                    @endif
                    <span class="block rounded-btn border-2 border-brand-700 bg-white px-3 py-2 text-sm font-semibold text-ink">{{ $item }}</span>
                </div>
                @unless ($loop->last)
                    <span class="mx-2 text-lg font-bold text-brand-700" aria-hidden="true">{{ $doubly ? '↔' : '→' }}</span>
                @endunless
            </li>
        @endforeach
    </ol>
@endif