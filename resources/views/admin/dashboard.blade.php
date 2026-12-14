<x-admin-layout judul="Peta">
    @vite(['resources/js/peta/admin.js'])

    <div id="halaman-peta" class="space-y-5 lg:space-y-6" data-url-ringkasan="{{ route('admin.ringkasan') }}">

        {{-- 1. Kartu ringkasan (diisi ringkasan.js, ikut diperbarui bersama data peta) --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-5">
            <x-admin.kartu-ringkasan id="kartu-kritis" label="Kritis / antrean" nada="kritis" ikon="M12 4L3 20h18L12 4ZM12 10v4M12 17h.01" />
            <x-admin.kartu-ringkasan id="kartu-waspada" label="Waspada" nada="waspada" ikon="M12 7v6M12 17h.01" />
            <x-admin.kartu-ringkasan id="kartu-aman" label="Aman" nada="aman" ikon="M5 13l4 4L19 7" />
            <x-admin.kartu-ringkasan id="kartu-total" label="Total rumah" nada="total" ikon="M3 11l9-7 9 7v9H3v-9Z" />
        </div>

        {{-- 2. Simulasi, pause, reset --}}
        <div class="flex flex-wrap items-center gap-3 rounded-card bg-white p-4 shadow-card">
            @if (config('airia.simulasi'))
                <x-ui.button id="tombol-simulasi" data-url="{{ route('admin.api.simulasi') }}">▶ Mulai simulasi otomatis</x-ui.button>
            @endif
            <x-ui.button variant="secondary" id="tombol-jeda">⏸ Pause</x-ui.button>
            @if (config('airia.simulasi'))
                <x-ui.button variant="secondary" id="tombol-reset" data-url="{{ route('admin.api.simulasi.reset') }}">↺ Reset</x-ui.button>
                <span id="simulasi-status" class="text-base text-muted"></span>
            @endif
        </div>

        {{-- 3. Peta + panel status kurir (di kanan pada layar lebar) --}}
        <div class="grid gap-5 lg:grid-cols-3 lg:gap-6">
            <div class="space-y-3 rounded-card bg-white p-3 shadow-card lg:col-span-2 lg:p-4">
                <div id="peta-admin" class="peta-kotak !rounded-[24px]" style="height:65vh;min-height:420px"
                     data-url-peta="{{ route('admin.api.peta') }}"
                     data-url-level="{{ route('admin.api.galon.level', ['galon' => '__ID__']) }}"></div>

                <div class="peta-legenda !text-base px-2">
                    <span><i style="background:#22c55e"></i>Aman</span>
                    <span><i style="background:#facc15"></i>Waspada (&le; 30%)</span>
                    <span><i style="background:#ef4444"></i>Kritis / antrean</span>
                    <span><i style="background:#2563eb"></i>Depot</span>
                    <span><i style="background:#9ca3af"></i>Persimpangan</span>
                </div>
                <p id="peta-status" class="px-2 text-base text-muted">Memuat data...</p>
                <p class="px-2 text-base text-muted">Klik rumah untuk mengatur level air (God Mode). Label jarak muncul saat peta di-zoom dekat.</p>
            </div>

            <div class="space-y-5">
                <div class="rounded-card bg-white p-5 shadow-card">
                    <h2 class="text-xl font-extrabold text-ink">Kurir</h2>
                    <div id="panel-kurir" class="mt-3 space-y-3">
                        <p class="text-base text-muted">Memuat data...</p>
                    </div>
                </div>

                <div class="rounded-card bg-white p-5 shadow-card">
                    <h2 class="text-xl font-extrabold text-ink">Simulasi rute</h2>
                    <div id="peta-kurir" class="mt-3 flex flex-wrap gap-2"></div>
                    <ol id="urutan-antar" class="ml-6 mt-3 list-decimal space-y-1 text-base text-ink"></ol>
                </div>
            </div>
        </div>

        {{-- 4. Tabel permintaan: semua yang aktif dan 5 terakhir selesai --}}
        <div class="rounded-card bg-white p-4 shadow-card lg:p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-xl font-extrabold text-ink">Permintaan</h2>
                <p id="ringkasan-waktu" class="text-base text-muted"></p>
            </div>

            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-base">
                    <thead>
                        <tr class="border-b border-line text-sm font-bold uppercase tracking-wide text-muted">
                            <th class="py-3 pr-3">No</th>
                            <th class="py-3 pr-3">Rumah</th>
                            <th class="py-3 pr-3">Level</th>
                            <th class="py-3 pr-3">Status</th>
                            <th class="py-3 pr-3">Kurir</th>
                            <th class="py-3">Urutan</th>
                        </tr>
                    </thead>
                    <tbody id="isi-permintaan">
                        <tr><td colspan="6" class="py-6 text-center text-muted">Memuat data...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
