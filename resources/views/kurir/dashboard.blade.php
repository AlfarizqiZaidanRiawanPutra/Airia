<x-kurir-layout aktif="peta">
    @vite(['resources/js/peta/kurir.js'])

    <div class="grid gap-5 lg:grid-cols-3 lg:gap-8">

        {{-- Peta + legenda --}}
        <div class="space-y-3 lg:col-span-2">
            <div class="overflow-hidden rounded-[28px] bg-white p-3 shadow-card lg:rounded-[32px]">
                <div id="peta-kurir" class="peta-kotak !rounded-[24px]" style="height:60vh;min-height:360px"
                     data-url-peta="{{ url('/kurir/api/peta') }}"
                     data-url-tiba="{{ url('/kurir/api/tugas/__ID__/tiba') }}"
                     data-url-mulai="{{ route('kurir.api.mulai') }}"
                     data-url-posisi="{{ route('kurir.api.posisi') }}"></div>
            </div>

            <div class="peta-legenda !text-base px-2">
                <span><i style="background:#22c55e"></i>Aman</span>
                <span><i style="background:#facc15"></i>Waspada</span>
                <span><i style="background:#ef4444"></i>Kritis / antrean</span>
                <span><i style="background:#2563eb"></i>Depot</span>
            </div>
        </div>

        {{-- Tombol, status, dan tugas --}}
        <div class="space-y-5">
            <div class="space-y-3 rounded-[28px] bg-white p-5 shadow-card">
                <button id="kurir-mulai" type="button" disabled
                        class="flex min-h-[60px] w-full items-center justify-center rounded-full bg-brand-700 text-lg font-extrabold text-white transition hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 disabled:opacity-50">
                    Mulai antar
                </button>
                <button id="kurir-henti" type="button" disabled
                        class="flex min-h-[48px] w-full items-center justify-center rounded-full border-2 border-brand-700 bg-white text-lg font-bold text-brand-700 transition hover:bg-brand-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 disabled:opacity-50">
                    Berhenti
                </button>

                <label class="flex min-h-[48px] items-center justify-between gap-3 text-lg text-ink">
                    <span class="font-bold">Kecepatan</span>
                    <select id="kurir-kecepatan"
                            class="min-h-[48px] rounded-full border-2 border-line bg-white px-4 text-lg text-ink focus:border-brand-500 focus:ring-brand-500">
                        <option value="4">Lambat</option>
                        <option value="8" selected>Normal</option>
                        <option value="16">Cepat</option>
                    </select>
                </label>

                <label class="flex min-h-[48px] cursor-pointer items-center gap-3 text-lg text-ink">
                    <input id="kurir-otomatis" type="checkbox"
                           class="h-6 w-6 rounded border-2 border-line text-brand-700 focus:ring-brand-500">
                    <span class="font-bold">Mode otomatis</span>
                </label>

                <p id="peta-status" class="text-base text-muted">Memuat data...</p>
                <p id="kurir-progres" class="text-base text-ink"></p>
                <p id="kurir-total" class="text-sm text-muted"></p>
                <p id="kurir-hasil" class="text-lg font-extrabold text-ink"></p>
            </div>

            <div class="rounded-[28px] bg-white p-5 shadow-card">
                <h2 class="text-xl font-extrabold text-ink">Tugas berikutnya</h2>
                <ol id="kurir-tugas" class="ml-5 mt-3 list-decimal space-y-2 text-lg text-ink"></ol>
            </div>

            <div class="rounded-[28px] bg-white p-5 shadow-card">
                <h2 class="text-xl font-extrabold text-ink">Sudah diantar</h2>
                <ul id="kurir-log" class="ml-1 mt-3 space-y-2 text-lg text-status-aman-text"></ul>
            </div>
        </div>
    </div>
</x-kurir-layout>