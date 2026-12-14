<x-warga-layout aktif="galon">
    @vite(['resources/js/peta/warga.js'])

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('lacakWarga', (awal) => ({
                langkah: awal.langkah,
                eta: null,
                nama: ['Diterima', 'Diantar', 'Tiba'],
                MENIT_PER_RUMAH: 5, // perkiraan kasar saja, bukan hitungan jarak

                mulai() {
                    this.ambil();
                    setInterval(() => this.ambil(), 3000);
                },

                async ambil() {
                    try {
                        const res = await fetch(awal.url, { headers: { Accept: 'application/json' } });
                        if (!res.ok) return;
                        const g = (await res.json()).rumahku;
                        if (!g) return;
                        this.eta = g.antar ? (g.antar.sisa_sebelum_rumahmu + 1) * this.MENIT_PER_RUMAH : null;
                        if (g.status === 'dalam_antrean') this.langkah = 1;
                        else if (g.status === 'diantar') this.langkah = 2;
                        else if (this.langkah > 0 && this.langkah < 3) this.langkah = 3;
                    } catch (e) { /* abaikan, coba lagi 10 detik lagi */ }
                },
            }));
        });
    </script>

    <div x-data="lacakWarga(@js(['langkah' => $langkah, 'url' => url('/warga/api/peta')]))" x-init="mulai()" class="flex flex-col gap-5 lg:gap-8">
        <h1 class="text-2xl font-extrabold text-ink lg:text-3xl">Lacak galon</h1>

        <div class="grid gap-5 lg:grid-cols-3 lg:items-start lg:gap-8">

            {{-- Langkah (di ponsel tampil lebih dulu, di desktop di kanan) --}}
            <div class="order-1 flex flex-col gap-5 lg:order-2">
                <div class="rounded-[28px] bg-white p-5 shadow-card lg:p-8">
                    <ol class="grid grid-cols-3 gap-2 text-center">
                        <template x-for="(teks, i) in nama" :key="i">
                            <li class="flex flex-col items-center gap-2">
                                <span class="flex h-12 w-12 items-center justify-center rounded-full border-2 transition"
                                      :class="langkah > i + 1 || (langkah === 3 && i === 2)
                                          ? 'border-status-aman bg-status-aman-bg text-status-aman-text'
                                          : (langkah === i + 1 ? 'border-brand-700 bg-brand-700 text-white' : 'border-line bg-white text-slate-400')">
                                    <svg x-show="langkah > i + 1 || (langkah === 3 && i === 2)" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                    <span x-show="! (langkah > i + 1 || (langkah === 3 && i === 2))" class="text-lg font-extrabold" x-text="i + 1"></span>
                                </span>
                                <span class="text-base font-bold" :class="langkah === i + 1 ? 'text-ink' : 'text-muted'" x-text="teks"></span>
                            </li>
                        </template>
                    </ol>

                    <p class="mt-4 text-center text-lg font-bold text-brand-700" x-cloak>
                        <span x-show="langkah === 0">Belum ada permintaan</span>
                        <span x-show="langkah === 3">Galon sudah tiba</span>
                        <span x-show="langkah > 0 && langkah < 3 && eta !== null">Sekitar <span x-text="eta"></span> menit lagi</span>
                    </p>
                </div>

                <x-ui.button :href="route('warga.dashboard')" variant="secondary" class="hidden w-full !min-h-[60px] !text-lg lg:inline-flex">Kembali</x-ui.button>
            </div>

            {{-- Peta --}}
            <div class="order-2 flex flex-col gap-3 lg:order-1 lg:col-span-2">
                <div class="overflow-hidden rounded-[28px] shadow-card lg:rounded-[32px]">
                    <div id="peta-warga" class="peta-kotak !h-[45vh] !rounded-[28px] lg:!h-[70vh] lg:!rounded-[32px]"
                         data-url-peta="{{ url('/warga/api/peta') }}"
                         data-url-posisi="{{ route('warga.api.posisi') }}"></div>
                </div>
                <p id="peta-status" class="text-center text-sm text-muted"></p>
                <div id="warga-info" class="hidden"></div>
            </div>
        </div>

        <x-ui.button :href="route('warga.dashboard')" variant="secondary" class="w-full !min-h-[60px] !text-lg lg:hidden">Kembali</x-ui.button>
    </div>
</x-warga-layout>