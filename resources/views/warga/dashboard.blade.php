<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Peta Rumah Saya</h2>
    </x-slot>

    @vite(['resources/js/peta/warga.js'])

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-4 shadow-sm sm:rounded-lg space-y-3">
                <div id="warga-info" class="text-sm text-gray-800 space-y-1">Memuat data...</div>

                <div id="peta-warga" class="peta-kotak" style="height:60vh"
                     data-url-peta="{{ url('/warga/api/peta') }}"></div>

                <p id="peta-status" class="text-xs text-gray-500"></p>
                <p class="text-xs text-gray-500">Lingkaran biru menandai rumah Anda. Posisi kurir adalah perkiraan.</p>
            </div>
        </div>
    </div>
</x-app-layout>