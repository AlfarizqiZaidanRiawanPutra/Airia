<x-admin-layout judul="Perangkat & Simulasi">
    @vite(['resources/js/peta/admin.js'])

    <div id="halaman-simulasi" class="flex flex-col gap-5 lg:gap-6">

        {{-- 1. Kontrol simulasi --}}
        <div class="order-1 flex flex-wrap items-center gap-3 rounded-card bg-white p-4 shadow-card">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-status-rentan-bg px-3 py-1 text-sm font-bold text-status-rentan-text">Simulasi</span>
            @if (config('airia.simulasi'))
                <x-ui.button id="tombol-simulasi" data-url="{{ route('admin.api.simulasi') }}">▶ Mulai simulasi otomatis</x-ui.button>
            @endif
            <x-ui.button variant="secondary" id="tombol-jeda">⏸ Pause</x-ui.button>
            @if (config('airia.simulasi'))
                <x-ui.button variant="secondary" id="tombol-reset" data-url="{{ route('admin.api.simulasi.reset') }}">↺ Reset</x-ui.button>
                <span id="simulasi-status" class="text-base text-muted">Biarkan halaman ini tetap terbuka saat simulasi berjalan.</span>
            @else
                <span class="text-base text-muted">Simulasi otomatis nonaktif (AIRIA_SIMULASI di .env).</span>
            @endif
        </div>

        {{-- 2. Alat galon pintar (simulasi) --}}
        <div class="order-3 rounded-card bg-white p-4 shadow-card lg:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-extrabold text-ink">Alat galon pintar</h2>
                <label class="flex items-center gap-2 text-base font-bold text-ink" for="alat-rumah">
                    Rumah
                    <select id="alat-rumah" class="min-h-touch rounded-full border-2 border-line bg-white px-4 text-lg text-ink focus:border-brand-500 focus:ring-brand-500"></select>
                </label>
            </div>
            <p class="mt-1 text-base text-muted">
                Tampilan alat mengikuti data galon rumah yang dipilih. Ini simulasi di browser: tidak ada alat atau kiriman sensor sungguhan.
            </p>

            <svg viewBox="0 0 920 540" class="mt-4 h-auto w-full font-sans" role="img"
                 aria-label="Galon di atas timbangan terhubung ke kotak kontrol, lalu ke web Airia lewat WiFi">
                <defs>
                    <clipPath id="alat-badan"><rect x="70" y="150" width="200" height="250" rx="42"/></clipPath>
                    <marker id="alat-panah" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#2F9E7B"/></marker>
                </defs>

                {{-- pompa --}}
                <path d="M148 66V40H218V90" fill="none" stroke="#8AA4B0" stroke-width="8" stroke-linecap="round"/>
                <rect x="120" y="62" width="90" height="48" rx="12" fill="#EEF6F9" stroke="#8AA4B0" stroke-width="3"/>
                <rect x="142" y="110" width="56" height="42" rx="6" fill="#EEF6F9" stroke="#8AA4B0" stroke-width="3"/>

                {{-- galon + air --}}
                <rect x="70" y="150" width="200" height="250" rx="42" fill="#F3FAFC"/>
                <g clip-path="url(#alat-badan)"><rect id="alat-air" x="70" y="150" width="200" height="250" fill="#4AA8CF" opacity=".7" style="transition: y .6s ease, height .6s ease, fill .6s ease;"/></g>
                <rect x="70" y="150" width="200" height="250" rx="42" fill="none" stroke="#146E93" stroke-width="7"/>
                <text x="170" y="285" text-anchor="middle" font-size="30" font-weight="800" fill="#15313D">Air galon</text>

                {{-- tatakan + load cell --}}
                <rect x="40" y="405" width="260" height="22" rx="6" fill="#EEF6F9" stroke="#8AA4B0" stroke-width="2.5"/>
                <rect x="130" y="427" width="80" height="26" rx="5" fill="#FDE68A" stroke="#A16207" stroke-width="2.5"/>
                <rect x="40" y="453" width="260" height="22" rx="6" fill="#EEF6F9" stroke="#8AA4B0" stroke-width="2.5"/>
                <path d="M210 440H480" stroke="#CA8A04" stroke-width="6" fill="none"/>
                <text x="170" y="510" text-anchor="middle" font-size="22" font-weight="700" fill="#4F6C7A">Tatakan + load cell</text>

                {{-- kotak kontrol --}}
                <rect x="480" y="240" width="230" height="250" rx="28" fill="#DDF1F8" stroke="#146E93" stroke-width="3"/>
                <rect x="505" y="262" width="180" height="95" rx="12" fill="#0D4259"/>
                <text id="alat-oled-level" x="595" y="306" text-anchor="middle" font-size="30" font-weight="800" fill="#fff">Air: 100%</text>
                <text id="alat-oled-status" x="595" y="338" text-anchor="middle" font-size="18" font-weight="700" fill="#7FE0B9">Status: aman</text>
                <circle id="alat-led-hijau" cx="530" cy="396" r="15" fill="#2F9E7B" style="transition: opacity .2s;"/>
                <circle id="alat-led-merah" cx="595" cy="396" r="15" fill="#E4683F" opacity=".18" style="transition: opacity .2s;"/>
                <circle cx="660" cy="396" r="22" fill="#15313D"/><circle cx="660" cy="396" r="8" fill="#8AA4B0"/>
                <g id="alat-gelombang" fill="none" stroke="#E4683F" stroke-width="3" opacity="0" style="transition: opacity .15s;"><circle cx="660" cy="396" r="30"/><circle cx="660" cy="396" r="38"/></g>
                <rect x="505" y="425" width="180" height="42" rx="10" fill="#fff" stroke="#8AA4B0" stroke-width="2"/>
                <text x="595" y="453" text-anchor="middle" font-size="19" font-weight="700" fill="#4F6C7A">ESP32 + HX711</text>
                <text x="595" y="520" text-anchor="middle" font-size="22" font-weight="700" fill="#4F6C7A">Kotak kontrol</text>

                {{-- WiFi + web --}}
                <path id="alat-wifi" d="M710 340H738V222H756" fill="none" stroke="#2F9E7B" stroke-width="4" stroke-dasharray="10 8" marker-end="url(#alat-panah)"/>
                <text x="724" y="372" text-anchor="middle" font-size="20" font-weight="700" fill="#4F6C7A">WiFi</text>
                <circle id="alat-paket" r="8" fill="#F59E0B" opacity="0"/>
                <rect x="760" y="150" width="150" height="150" rx="26" fill="#F3FAFC" stroke="#146E93" stroke-width="3"/>
                <text x="835" y="188" text-anchor="middle" font-size="24" font-weight="800" fill="#146E93">Web Airia</text>
                <text id="alat-web-1" x="835" y="222" text-anchor="middle" font-size="17" font-weight="700" fill="#15313D">Antrean: 0</text>
                <text id="alat-web-2" x="835" y="247" text-anchor="middle" font-size="17" font-weight="700" fill="#15313D">Diantar: 0</text>
                <text id="alat-web-3" x="835" y="272" text-anchor="middle" font-size="17" font-weight="700" fill="#15313D">Rumah ini: hijau</text>
            </svg>

            <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-3">
                <label class="flex min-w-[240px] flex-1 items-center gap-3 text-base font-bold text-ink" for="alat-slider">
                    Level air
                    <input id="alat-slider" type="range" min="0" max="100" value="100" class="h-3 flex-1 accent-brand-700">
                    <span id="alat-slider-nilai" class="w-14 text-right text-lg font-extrabold">100%</span>
                </label>
                <label class="flex min-h-touch cursor-pointer items-center gap-2 text-base font-bold text-ink">
                    <input id="alat-suara" type="checkbox" class="h-6 w-6 rounded border-2 border-line text-brand-700 focus:ring-brand-500"> Suara buzzer
                </label>
                <x-ui.button variant="secondary" id="alat-kuras">💧 Kuras perlahan</x-ui.button>
                <x-ui.button variant="secondary" id="alat-b8">Turunkan ke 8%</x-ui.button>
                <x-ui.button id="alat-isi">Isi ulang (galon diganti)</x-ui.button>
            </div>
            <p class="mt-2 text-sm text-muted">Level dikirim saat slider dilepas (memakai God Mode). Di bawah 10%, rumah masuk antrean.</p>
            <ul id="alat-log" class="mt-3 space-y-1 text-base text-muted"></ul>
        </div>

        {{-- 3. Simulasi rute di peta --}}
        <div class="order-2 grid gap-5 lg:grid-cols-3 lg:gap-6">
            <div class="space-y-3 rounded-card bg-white p-3 shadow-card lg:col-span-2 lg:p-4">
                <div id="peta-admin" class="peta-kotak !rounded-[24px]" style="height:60vh;min-height:380px"
                     data-url-peta="{{ route('admin.api.peta') }}"
                     data-url-level="{{ route('admin.api.galon.level', ['galon' => '__ID__']) }}"></div>
                <p id="peta-status" class="px-2 text-base text-muted">Memuat data...</p>
            </div>

            <div class="rounded-card bg-white p-5 shadow-card">
                <h2 class="text-xl font-extrabold text-ink">Simulasi rute</h2>
                <p class="mt-1 text-base text-muted">Tugaskan kurir lewat halaman Antrean, lalu jalankan rutenya di sini.</p>
                <div id="peta-kurir" class="mt-3 flex flex-wrap gap-2"></div>
                <ol id="urutan-antar" class="ml-6 mt-3 list-decimal space-y-1 text-base text-ink"></ol>
            </div>
        </div>
    </div>
</x-admin-layout>
