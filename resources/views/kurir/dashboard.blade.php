<x-kurir-layout aktif="peta">
    @vite(['resources/js/peta/kurir.js'])

    <div class="grid gap-5 lg:grid-cols-3 lg:gap-8">

        {{-- Peta + legenda --}}
        <div class="space-y-3 lg:col-span-2">
            <div class="overflow-hidden rounded-[28px] bg-white p-3 shadow-card lg:rounded-[32px]">
                <div id="peta-kurir" class="peta-kotak !rounded-[24px]" style="height:60vh;min-height:360px"
                     data-url-peta="{{ url('/kurir/api/peta') }}"
                     data-url-tiba="{{ url('/kurir/api/tugas/__ID__/tiba') }}"></div>
            </div>

            <div class="peta-legenda !text-base px-2">
                <span><i style="background:#22c55e"></i>Aman</span>
                <span><i style="background:#facc15"></i>Waspada</span>
                <span><i style="background:#ef4444"></i>Kritis / antrean</span>
                <span><i style="background:#2563eb"></i>Depot</span>
                <span><i style="border:3px solid #7c3aed;background:#fff"></i>Rumah rentan</span>
            </div>
        </div>

        {{-- Tombol, status, dan tugas berikutnya --}}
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
                <p id="peta-status" class="text-base text-muted">Memuat data...</p>
            </div>

            <div class="rounded-[28px] bg-white p-5 shadow-card">
                <h2 class="text-xl font-extrabold text-ink">Tugas berikutnya</h2>
                <ol id="kurir-tugas" class="ml-5 mt-3 list-decimal space-y-2 text-lg text-ink"></ol>
            </div>
        </div>
    </div>
</x-kurir-layout>