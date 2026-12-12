<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard Admin</h2>
    </x-slot>

    @vite(['resources/js/peta/admin.js'])

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-3">
            <div class="bg-white p-4 shadow-sm sm:rounded-lg space-y-3">
                <div class="peta-legenda">
                    <span><i style="background:#22c55e"></i>Aman</span>
                    <span><i style="background:#facc15"></i>Waspada (&le; 30%)</span>
                    <span><i style="background:#ef4444"></i>Kritis / antrean</span>
                    <span><i style="background:#2563eb"></i>Depot</span>
                    <span><i style="background:#9ca3af"></i>Persimpangan</span>
                    <span><i style="border:3px solid #7c3aed;background:#fff"></i>Rumah rentan</span>
                </div>

                <div id="peta-admin" class="peta-kotak" style="height:65vh"
                     data-url-peta="{{ route('admin.api.peta') }}"
                     data-url-level="{{ route('admin.api.galon.level', ['galon' => '__ID__']) }}"></div>

                <div id="peta-kurir" class="flex flex-wrap gap-2"></div>
                <p id="peta-status" class="text-xs text-gray-500">Memuat data...</p>
                <p class="text-xs text-gray-500">Klik rumah untuk mengatur level air (God Mode). Label jarak muncul saat peta di-zoom dekat.</p>
            </div>
        </div>
    </div>
</x-app-layout>
