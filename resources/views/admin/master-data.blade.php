<x-admin-layout judul="Akun">
    @php
        $galatWarga = $errors->hasBag('warga');
        // Satu gaya untuk semua kolom isian: besar, lembut, mudah disentuh.
        $input = 'mt-1 block w-full min-h-touch rounded-2xl border-2 border-line bg-white px-4 text-lg text-ink placeholder:text-muted/60 focus:border-brand-500 focus:ring-brand-500';
        $label = 'block text-base font-bold text-ink';
        $kotakCentang = 'inline-flex min-h-touch cursor-pointer items-center gap-2 rounded-full bg-brand-50 px-4 text-lg font-bold text-ink';
        $centang = 'h-6 w-6 rounded border-2 border-line text-brand-700 focus:ring-brand-500';
    @endphp

    <div class="space-y-5 lg:space-y-6">

        @if (session('pesan'))
            <div class="rounded-card bg-status-aman-bg p-4 text-lg font-bold text-status-aman-text" role="status">{{ session('pesan') }}</div>
        @endif

        {{-- KURIR --}}
        <section class="rounded-card bg-white p-5 shadow-card lg:p-6">
            <h2 class="text-xl font-extrabold text-ink">Kurir</h2>

            <ul class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($kurirs as $k)
                    <li class="rounded-[24px] bg-brand-50 p-4">
                        <p class="text-lg font-extrabold text-ink">{{ $k->name }}</p>
                        <p class="text-base text-muted">{{ $k->email }}</p>
                    </li>
                @empty
                    <li class="text-base text-muted">Belum ada kurir.</li>
                @endforelse
            </ul>

            @if ($errors->kurir->any())
                <div class="mt-4 rounded-[24px] bg-status-kritis-bg p-4 text-base font-bold text-status-kritis-text">
                    @foreach ($errors->kurir->all() as $pesan)<div>{{ $pesan }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.master-data.kurir') }}" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                @csrf
                <div>
                    <label class="{{ $label }}" for="kurir_name">Nama</label>
                    <input id="kurir_name" name="name" type="text" required class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="kurir_email">Email</label>
                    <input id="kurir_email" name="email" type="email" required placeholder="kurir3@airia.test" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="kurir_password">Kata sandi (min. 8)</label>
                    <input id="kurir_password" name="password" type="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
                </div>
                <x-ui.button type="submit" class="!min-h-[60px] !text-lg">Tambah kurir</x-ui.button>
            </form>
        </section>

        {{-- TAMBAH WARGA --}}
        <section class="rounded-card bg-white p-5 shadow-card lg:p-6">
            <h2 class="text-xl font-extrabold text-ink">Tambah warga dan rumah</h2>
            <p class="mt-1 text-base text-muted">
                Membuat akun warga, rumah di pohon wilayah, galon (level 100), dan titik di peta sekaligus.
                Pakai data dummy saja (email berakhiran @airia.test).
            </p>

            @if ($errors->warga->any())
                <div class="mt-4 rounded-[24px] bg-status-kritis-bg p-4 text-base font-bold text-status-kritis-text">
                    @foreach ($errors->warga->all() as $pesan)<div>{{ $pesan }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.master-data.warga') }}" class="mt-5 space-y-5">
                @csrf

                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="{{ $label }}" for="w_name">Nama warga</label>
                        <input id="w_name" name="name" type="text" required value="{{ $galatWarga ? old('name') : '' }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}" for="w_email">Email</label>
                        <input id="w_email" name="email" type="email" required placeholder="warga19@airia.test" value="{{ $galatWarga ? old('email') : '' }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}" for="w_password">Kata sandi (min. 8)</label>
                        <input id="w_password" name="password" type="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="{{ $label }}" for="w_gang">Gang</label>
                        <select id="w_gang" name="gang_id" required class="{{ $input }}">
                            <option value="">Pilih gang</option>
                            @foreach ($gangs as $g)
                                <option value="{{ $g->id }}" @selected($galatWarga && (int) old('gang_id') === $g->id)>{{ $g->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}" for="w_rumah">Nama rumah</label>
                        <input id="w_rumah" name="nama_rumah" type="text" required placeholder="Rumah 19" value="{{ $galatWarga ? old('nama_rumah') : '' }}" class="{{ $input }}">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-2 text-base font-bold text-muted">Kelompok rentan:</span>
                    <label class="{{ $kotakCentang }}"><input type="checkbox" name="has_elderly" value="1" class="{{ $centang }}" @checked($galatWarga && old('has_elderly'))> Lansia</label>
                    <label class="{{ $kotakCentang }}"><input type="checkbox" name="has_toddler" value="1" class="{{ $centang }}" @checked($galatWarga && old('has_toddler'))> Balita</label>
                    <label class="{{ $kotakCentang }}"><input type="checkbox" name="has_disability" value="1" class="{{ $centang }}" @checked($galatWarga && old('has_disability'))> Disabilitas</label>
                </div>

                <div class="rounded-[24px] bg-brand-50 p-4 lg:p-5">
                    <p class="text-base text-muted">
                        Peta: hubungkan titik rumah ke titik yang sudah ada dan isi jaraknya, supaya rumah ini bisa dikirimi galon.
                        Koordinat boleh dikosongkan.
                    </p>
                    <div class="mt-3 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="{{ $label }}" for="w_titik">Terhubung ke titik</label>
                            <select id="w_titik" name="titik_terhubung_id" class="{{ $input }}">
                                <option value="">Belum dihubungkan</option>
                                @foreach ($titiks as $t)
                                    <option value="{{ $t->id }}" @selected($galatWarga && (int) old('titik_terhubung_id') === $t->id)>{{ $t->nama }} ({{ $t->tipe }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $label }}" for="w_jarak">Jarak (meter)</label>
                            <input id="w_jarak" name="jarak_m" type="number" min="1" max="5000" value="{{ $galatWarga ? old('jarak_m') : '' }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="{{ $label }}" for="w_lat">Latitude</label>
                            <input id="w_lat" name="lat" type="text" inputmode="decimal" placeholder="-7.4737500" value="{{ $galatWarga ? old('lat') : '' }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="{{ $label }}" for="w_lng">Longitude</label>
                            <input id="w_lng" name="lng" type="text" inputmode="decimal" placeholder="112.7226670" value="{{ $galatWarga ? old('lng') : '' }}" class="{{ $input }}">
                        </div>
                    </div>
                </div>

                <x-ui.button type="submit" class="!min-h-[60px] !px-8 !text-lg">Tambah warga</x-ui.button>
            </form>
        </section>

        {{-- WARGA + FLAG RENTAN --}}
        <section class="rounded-card bg-white p-5 shadow-card lg:p-6">
            <h2 class="text-xl font-extrabold text-ink">Warga dan rumah</h2>
            <p class="mt-1 text-base text-muted">
                Centang kelompok rentan lalu tekan Simpan. Tiap kelompok menambah skor prioritas 1 (skor 1 sampai 4).
                Berlaku untuk permintaan berikutnya, bukan yang sudah ada di antrean.
            </p>

            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                @forelse ($warga as $w)
                    <article class="space-y-3 rounded-[24px] bg-brand-50 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-lg font-extrabold text-ink">{{ $w['nama_rumah'] }}
                                    <span class="text-base font-semibold text-muted">· {{ $w['gang'] }}</span>
                                </p>
                                <p class="truncate text-base text-muted">{{ $w['user']?->name ?? '-' }} &middot; {{ $w['user']?->email }}</p>
                            </div>

                            @if (! $w['punya_titik'])
                                <x-ui.badge status="kritis">Tanpa titik</x-ui.badge>
                            @elseif (! $w['punya_jalur'])
                                <x-ui.badge status="waspada">Belum ada jalur</x-ui.badge>
                            @else
                                <x-ui.badge status="aman">Terhubung</x-ui.badge>
                            @endif
                        </div>

                        @if ($w['level'] !== null)
                            <x-ui.gauge :level="$w['level']" />
                        @endif

                        <form method="POST" action="{{ route('admin.master-data.flag', $w['rumah']) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <label class="{{ $kotakCentang }}">
                                <input type="checkbox" name="has_elderly" value="1" class="{{ $centang }}" @checked($w['rumah']->has_elderly)> Lansia
                            </label>
                            <label class="{{ $kotakCentang }}">
                                <input type="checkbox" name="has_toddler" value="1" class="{{ $centang }}" @checked($w['rumah']->has_toddler)> Balita
                            </label>
                            <label class="{{ $kotakCentang }}">
                                <input type="checkbox" name="has_disability" value="1" class="{{ $centang }}" @checked($w['rumah']->has_disability)> Disabilitas
                            </label>
                            <span class="text-base font-bold text-muted">Skor {{ $w['rumah']->skorPrioritas() }}</span>
                            <x-ui.button type="submit" class="ml-auto">Simpan</x-ui.button>
                        </form>
                    </article>
                @empty
                    <p class="text-base text-muted">Belum ada warga.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-admin-layout>
