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
                <span><i style="border:3px solid #7c3aed;background:#fff"></i>Rumah rentan</span>
            </div>

            <div id="peta-admin" class="peta-kotak !rounded-[24px]" style="height:65vh;min-height:420px"
                 data-url-peta="{{ route('admin.api.peta') }}"
                 data-url-level="{{ route('admin.api.galon.level', ['galon' => '__ID__']) }}"></div>

            <div id="peta-kurir" class="flex flex-wrap gap-2"></div>
            <p id="peta-status" class="text-base text-muted">Memuat data...</p>
            <p class="text-base text-muted">Klik rumah untuk mengatur level air (God Mode). Label jarak muncul saat peta di-zoom dekat.</p>
        </div>
    </div>
</x-admin-layout>