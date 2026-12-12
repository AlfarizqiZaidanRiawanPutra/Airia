@props(['items' => []])

@if (count($items) === 0)
    <p class="text-sm text-slate-500">Antrean kosong.</p>
@else
    <ol {{ $attributes->merge(['class' => 'space-y-2']) }}>
        @foreach ($items as $item)
            @php
                $level = $item['level'] ?? null;
                $status = is_null($level) ? null : ($level <= 10 ? 'kritis' : ($level <= 30 ? 'waspada' : 'aman'));
            @endphp
            <li class="flex items-center gap-3 rounded-card border border-line bg-white p-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-white">{{ $loop->iteration }}</span>
                <span class="min-w-0 flex-1 truncate text-sm font-medium text-slate-800">{{ $item['nama'] }}</span>
                <span class="flex flex-wrap justify-end gap-1">
                    @if (! empty($item['rentan']))
                        <x-ui.badge status="rentan" />
                    @endif
                    @if ($status)
                        <x-ui.badge :status="$status">{{ ucfirst($status) }} {{ $level }}%</x-ui.badge>
                    @endif
                </span>
            </li>
        @endforeach
    </ol>
@endif