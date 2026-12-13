<x-warga-layout aktif="galon">
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('berandaWarga', (awal) => ({
                level: awal.level,
                ambang: awal.ambang,
                status: awal.status,
                galat: '',
                timer: null,

                get kritis() { return this.level <= this.ambang; },

                jadwal() {
                    this.galat = '';
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.simpan(), 400);
                },

                async simpan() {
                    try {
                        const res = await fetch(awal.url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            },
                            body: JSON.stringify({ level: Number(this.level) }),
                        });
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        const data = await res.json();
                        this.status = data.status;
                    } catch (e) {
                        this.galat = 'Belum terkirim. Coba lagi.';
                    }
                },
            }));
        });
    </script>

    <div x-data="berandaWarga(@js(['level' => $galon->level, 'ambang' => $galon->ambang, 'status' => $galon->status, 'url' => route('warga.api.galon.level')]))"
         class="flex flex-col gap-6 lg:gap-8">

        <p class="self-center rounded-full bg-white px-5 py-2 text-base font-semibold text-muted shadow-card lg:self-start">{{ $rumah->alamat }}</p>

        <div class="grid gap-6 lg:grid-cols-2 lg:items-stretch lg:gap-8">

            {{-- Kiri: galon, persen, status --}}
            <div class="flex flex-col items-center gap-6 text-center lg:justify-center lg:rounded-[32px] lg:bg-white lg:p-10 lg:shadow-card">
                <x-warga.galon class="lg:w-64" />

                <div>
                    <p class="text-7xl font-extrabold leading-none text-ink lg:text-8xl" x-text="level + '%'">{{ $galon->level }}%</p>
                    <div class="mt-4 flex justify-center">
                        <x-ui.badge status="aman" x-show="! kritis" class="!px-5 !py-2 !text-lg">Aman</x-ui.badge>
                        <x-ui.badge status="kritis" x-show="kritis" x-cloak class="!px-5 !py-2 !text-lg">Hampir habis</x-ui.badge>
                    </div>
                </div>
            </div>

            {{-- Kanan: slider simulasi dan kartu permintaan --}}
            <div class="flex flex-col gap-6 lg:justify-center">
                <div class="w-full rounded-[28px] bg-white p-5 shadow-card lg:p-8">
                    <label for="slider-level" class="block text-lg font-bold text-ink">Simulasi sensor</label>
                    <input id="slider-level" type="range" min="0" max="100" step="1"
                           x-model.number="level" @input="jadwal()"
                           class="mt-3 h-12 w-full cursor-pointer accent-brand-600">
                    <p x-show="galat" x-cloak role="alert" class="mt-2 text-base font-semibold text-status-kritis-text" x-text="galat"></p>
                </div>

                <div x-show="status !== 'aman'" x-cloak x-transition
                     class="w-full rounded-[32px] bg-status-aman-bg p-5 text-center text-status-aman-text shadow-card lg:p-8">
                    <p class="flex items-center justify-center gap-2 text-xl font-extrabold">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                        <span x-text="status === 'diantar' ? 'Sedang diantar' : 'Permintaan terkirim'">Permintaan terkirim</span>
                    </p>
                    <x-ui.button :href="route('warga.lacak')" class="mt-4 w-full !min-h-[60px] !text-lg">Lacak galon</x-ui.button>
                </div>
            </div>
        </div>
    </div>
</x-warga-layout>