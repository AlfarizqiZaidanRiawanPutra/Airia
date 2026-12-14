<x-admin-layout judul="Dashboard">
    @vite(['resources/js/peta/admin.js'])

    <div id="halaman-peta" class="space-y-5 lg:space-y-6" data-url-ringkasan="{{ route('admin.ringkasan') }}">

        {{-- Peta + tugas kurir (di kanan pada layar lebar) --}}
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

            <div class="rounded-card bg-white p-5 shadow-card">
                <h2 class="text-xl font-extrabold text-ink">Tugas kurir</h2>
                <div id="panel-kurir" class="mt-3 space-y-3">
                    <p class="text-base text-muted">Memuat data...</p>
                </div>
            </div>
        </div>

        {{-- Permintaan warga: semua yang aktif dan 5 terakhir selesai --}}
        <div class="rounded-card bg-white p-4 shadow-card lg:p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-xl font-extrabold text-ink">Permintaan warga</h2>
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
