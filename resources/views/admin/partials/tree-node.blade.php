<li class="py-0.5">
    <div class="flex items-center gap-2">
        <span class="text-xs uppercase text-muted w-12">{{ $node['tipe'] }}</span>
        <span class="{{ $node['tipe'] === 'rumah' ? '' : 'font-semibold' }}">{{ $node['label'] }}</span>

        @if ($node['tipe'] === 'rumah')
            <span class="text-sm text-muted">galon {{ $node['level'] ?? '-' }}%</span>
            @if ($node['kritis'] > 0)
                <span class="px-2 py-0.5 text-xs rounded bg-status-kritis-bg text-status-kritis-text">kritis</span>
            @endif
        @else
            <span class="px-2 py-0.5 text-xs rounded {{ $node['kritis'] > 0 ? 'bg-status-kritis-bg text-status-kritis-text' : 'bg-status-aman-bg text-status-aman-text' }}">
                {{ $node['kritis'] }} galon kritis
            </span>
        @endif
    </div>

    @if (count($node['children']))
        <ul class="ml-6 border-l border-gray-200 pl-3">
            @foreach ($node['children'] as $anak)
                @include('admin.partials.tree-node', ['node' => $anak])
            @endforeach
        </ul>
    @endif
</li>
