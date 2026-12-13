<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Peta Pengantaran</h2>
    </x-slot>

    @vite(['resources/js/peta/kurir.js'])

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-4 shadow-sm sm:rounded-lg space-y-3">
                <div class="peta-legenda">
                    <span><i style="background:#22c55e"></i>Aman</span>
                    <span><i style="background:#facc15"></i>Waspada</span>
                    <span><i style="background:#ef4444"></i>Kritis / antrean</span>
                    <span><i style="background:#2563eb"></i>Depot</span>
                    <span><i style="border:3px solid #7c3aed;background:#fff"></i>Rumah rentan</span>
                </div>

                <div id="peta-kurir" class="peta-kotak" style="height:60vh"
                     data-url-peta="{{ url('/kurir/api/peta') }}"
                     data-url-tiba="{{ url('/kurir/api/tugas/__ID__/tiba') }}"></div>

                <div class="flex flex-wrap items-center gap-2">
                    <button id="kurir-mulai" type="button" class="px-4 py-2 rounded bg-blue-600 text-white text-sm disabled:opacity-50" disabled>▶ Mulai antar</button>
                    <button id="kurir-henti" type="button" class="px-4 py-2 rounded bg-gray-600 text-white text-sm disabled:opacity-50" disabled>■ Berhenti</button>
                    <label class="text-sm text-gray-700">Kecepatan
                        <select id="kurir-kecepatan" class="text-sm border-gray-300 rounded">
                            <option value="4">Lambat</option>
                            <option value="8" selected>Normal</option>
                            <option value="16">Cepat</option>
                        </select>
                    </label>
                    <label class="text-sm text-gray-700 inline-flex items-center gap-1">
                        <input id="kurir-otomatis" type="checkbox" class="rounded border-gray-300">
                        Mode otomatis
                    </label>
                    <span id="peta-status" class="text-sm text-gray-600">Memuat data...</span>
                </div>

                <p id="kurir-progres" class="text-sm text-gray-700"></p>
                <p id="kurir-total" class="text-xs text-gray-500"></p>
                <p id="kurir-hasil" class="text-sm font-semibold"></p>

                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-700">Tugas berikutnya</h3>
                        <ol id="kurir-tugas" class="list-decimal ml-5 text-sm text-gray-700"></ol>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-gray-700">Sudah diantar</h3>
                        <ul id="kurir-log" class="ml-1 text-sm text-green-700"></ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>