<x-admin-layout judul="Dashboard">
    @vite(['resources/js/peta/admin.js'])

    <div class="space-y-4">
        <div class="space-y-4 rounded-card bg-white p-4 shadow-card lg:p-6">
            <div class="peta-legenda !text-base">
                <span><i style="background:#22c55e"></i>Aman</span>
                <span><i style="background:#facc15"></i>Waspada (&le; 30%)</span>
                <span><i style="background:#ef4444"></i>Kritis / antrean</span>
                <span><i style="background:#2563eb"></i>Depot</span>
                <span><i style="background:#9ca3af"></i>Persimpangan</span>
            </div>

            <div id="peta-admin" class="peta-kotak !rounded-[24px]" style="height:65vh;min-height:420px"
                 data-url-peta="{{ route('admin.api.peta') }}"
                 data-url-level="{{ route('admin.api.galon.level', ['galon' => '__ID__']) }}"></div>

            @if (config('airia.simulasi'))
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button id="tombol-simulasi" data-url="{{ route('admin.api.simulasi') }}">▶ Mulai simulasi otomatis</x-ui.button>
                    <x-ui.button variant="secondary" id="tombol-reset" data-url="{{ route('admin.api.simulasi.reset') }}">↺ Reset</x-ui.button>
                    <span id="simulasi-status" class="text-base text-muted"></span>
                </div>
            @endif

            <div id="peta-kurir" class="flex flex-wrap gap-2"></div>
            <x-ui.button variant="secondary" id="tombol-jeda">⏸ Pause</x-ui.button>
            <ol id="urutan-antar" class="list-decimal ml-6 text-base text-ink"></ol>
            <p id="peta-status" class="text-base text-muted">Memuat data...</p>
            <p class="text-base text-muted">Klik rumah untuk mengatur level air (God Mode). Label jarak muncul saat peta di-zoom dekat.</p>
        </div>
    </div>
</x-admin-layout>