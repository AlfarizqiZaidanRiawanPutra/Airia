<x-kurir-layout aktif="tugas">
    @php
        $konfig = $awal + [
            'url_data'  => route('kurir.data'),
            'url_mulai' => route('kurir.api.mulai'),
            'url_tiba'  => url('/kurir/api/tugas/__ID__/tiba'),
        ];
    @endphp

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('tugasKurir', (k) => ({
                tugas: k.tugas,
                total: k.total,
                selesai: k.selesai,
                hariIni: k.selesai_hari_ini,
                sibuk: false,
                galat: '',

                get sekarang() { return this.tugas[0] ?? null; },
                get sisa() { return this.tugas.slice(1); },
                get belumMulai() { return this.sekarang?.status === 'ditugaskan'; },
                get persen() {
                    if (this.total > 0) return this.selesai / this.total;
                    return this.hariIni > 0 ? 1 : 0;
                },

                mulai() {
                    setInterval(() => { if (! this.sibuk) this.muat(); }, 10000);
                },

                async kirim(url, metode) {
                    const res = await fetch(url, {
                        method: metode,
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: metode === 'POST' ? '{}' : undefined,
                    });
                    const j = await res.json().catch(() => ({}));
                    if (! res.ok) throw new Error(j.pesan || j.message || 'HTTP ' + res.status);
                    return j;
                },

                terapkan(d) {
                    this.tugas = d.tugas;
                    this.total = d.total;
                    this.selesai = d.selesai;
                    this.hariIni = d.selesai_hari_ini;
                },

                async muat() {
                    try { this.terapkan(await this.kirim(k.url_data, 'GET')); } catch (e) { /* coba lagi 10 detik lagi */ }
                },

                async aksiUtama() {
                    if (this.sibuk || ! this.sekarang) return;
                    this.sibuk = true;
                    this.galat = '';
                    try {
                        if (this.belumMulai) await this.kirim(k.url_mulai, 'POST');
                        else await this.kirim(k.url_tiba.replace('__ID__', this.sekarang.id), 'POST');
                        await this.muat();
                    } catch (e) {
                        this.galat = e.message;
                    } finally {
                        this.sibuk = false;
                    }
                },
            }));
        });
    </script>

    <div x-data="tugasKurir(@js($konfig))" x-init="mulai()" class="grid gap-5 lg:grid-cols-5 lg:items-start lg:gap-8">

        {{-- Kiri: cincin progres --}}
        <div class="lg:col-span-2 lg:rounded-[32px] lg:bg-white lg:p-10 lg:shadow-card">
            <div class="relative mx-auto h-40 w-40 lg:h-56 lg:w-56">
                <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90" aria-hidden="true">
                    <circle cx="50" cy="50" r="44" fill="none" stroke-width="9" class="stroke-line"/>
                    <circle cx="50" cy="50" r="44" fill="none" stroke-width="9" stroke-linecap="round"
                            stroke-dasharray="276.46" :stroke-dashoffset="276.46 * (1 - persen)"
                            class="stroke-brand-600 transition-all duration-700 motion-reduce:transition-none"/>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center" role="img"
                     :aria-label="total > 0 ? selesai + ' dari ' + total + ' tugas selesai' : 'Tidak ada tugas aktif'">
                    <template x-if="total > 0">
                        <div class="text-center">
                            <p class="text-4xl font-extrabold leading-none text-ink lg:text-5xl" x-text="selesai + '/' + total"></p>
                            <p class="mt-1 text-base font-semibold text-muted">selesai</p>
                        </div>
                    </template>
                    <template x-if="total === 0 && hariIni > 0">
                        <svg class="h-14 w-14 text-status-aman lg:h-20 lg:w-20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                    </template>
                </div>
            </div>
        </div>

        {{-- Kanan: tujuan sekarang, sisa tugas, keadaan kosong --}}
        <div class="flex flex-col gap-5 lg:col-span-3">

            <template x-if="sekarang">
                <div class="rounded-[32px] bg-white p-6 shadow-card lg:p-8">
                    <p class="text-2xl font-extrabold text-ink lg:text-3xl" x-text="sekarang.alamat"></p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <x-ui.badge status="rentan" x-show="sekarang.rentan" class="!px-4 !py-1.5 !text-lg"><span x-text="sekarang.alasan"></span></x-ui.badge>
                        <x-ui.badge status="depot" x-show="! sekarang.rentan" class="!px-4 !py-1.5 !text-lg">Reguler</x-ui.badge>
                    </div>

                    <button type="button" x-on:click="aksiUtama()" x-bind:disabled="sibuk"
                            class="mt-5 flex min-h-[72px] w-full items-center justify-center rounded-full bg-brand-700 text-2xl font-extrabold text-white transition hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 disabled:opacity-60">
                        <span x-text="belumMulai ? 'Mulai antar' : 'Selesai'"></span>
                    </button>
                    <p x-show="galat" x-cloak role="alert" class="mt-3 text-center text-base font-semibold text-status-kritis-text" x-text="galat"></p>
                </div>
            </template>

            <template x-if="sekarang">
                <ol class="space-y-2">
                    <template x-for="(t, i) in sisa" :key="t.id">
                        <li class="flex min-h-[56px] items-center gap-3 rounded-full bg-white px-4 py-2 shadow-card">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-base font-extrabold text-brand-800" x-text="i + 2"></span>
                            <span class="min-w-0 flex-1 truncate text-lg font-semibold text-ink" x-text="t.alamat"></span>
                            <x-ui.badge status="rentan" x-show="t.rentan" class="!text-base">Prioritas</x-ui.badge>
                        </li>
                    </template>
                    <li class="flex min-h-[56px] items-center gap-3 rounded-full bg-status-depot-bg px-4 py-2 text-status-depot-text">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-7 9 7v9H3v-9Z"/></svg>
                        </span>
                        <span class="text-lg font-bold">Kembali ke depot</span>
                    </li>
                </ol>
            </template>

            <div x-show="! sekarang && hariIni > 0" x-cloak class="rounded-[32px] bg-status-aman-bg p-6 text-center text-status-aman-text shadow-card lg:p-10">
                <p class="text-2xl font-extrabold">Semua selesai</p>
            </div>

            <div x-show="! sekarang && hariIni === 0" x-cloak class="rounded-[32px] bg-white p-6 text-center shadow-card lg:p-10">
                <p class="text-xl font-bold text-muted">Belum ada tugas</p>
            </div>
        </div>
    </div>
</x-kurir-layout>