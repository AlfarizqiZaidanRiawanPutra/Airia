<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Master Data</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('pesan'))
                <div class="p-3 rounded bg-green-100 text-green-800">{{ session('pesan') }}</div>
            @endif

            @php $galatWarga = $errors->hasBag('warga'); @endphp

            {{-- DAFTAR KURIR + FORM --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-3">Akun kurir</h3>

                <table class="min-w-full text-sm mb-4">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="py-2 pr-4">Nama</th>
                            <th class="py-2">Email</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kurirs as $k)
                            <tr class="border-b">
                                <td class="py-2 pr-4">{{ $k->name }}</td>
                                <td class="py-2">{{ $k->email }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-3 text-gray-500">Belum ada kurir.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($errors->kurir->any())
                    <div class="p-3 mb-3 rounded bg-red-100 text-red-800 text-sm">
                        @foreach ($errors->kurir->all() as $pesan)<div>{{ $pesan }}</div>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.master-data.kurir') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label class="block text-sm text-gray-600" for="kurir_name">Nama</label>
                        <input id="kurir_name" name="name" type="text" required class="border-gray-300 rounded">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600" for="kurir_email">Email</label>
                        <input id="kurir_email" name="email" type="email" required placeholder="kurir3@airia.test" class="border-gray-300 rounded">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600" for="kurir_password">Kata sandi (min. 8)</label>
                        <input id="kurir_password" name="password" type="password" required minlength="8" class="border-gray-300 rounded">
                    </div>
                    <button class="px-4 py-2 bg-gray-800 text-white rounded">Tambah kurir</button>
                </form>
            </div>

            {{-- DAFTAR WARGA + UBAH FLAG --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Akun warga dan rumah</h3>
                <p class="text-sm text-gray-500 mb-3">
                    Centang kelompok rentan lalu klik Simpan. Tiap kelompok menambah skor prioritas 1 (skor 1 sampai 4).
                    Perubahan hanya berlaku untuk permintaan berikutnya, bukan yang sudah ada di antrean.
                </p>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="py-2 pr-4">Warga</th>
                                <th class="py-2 pr-4">Rumah</th>
                                <th class="py-2 pr-4">Galon</th>
                                <th class="py-2 pr-4">Titik peta</th>
                                <th class="py-2">Flag rentan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($warga as $w)
                                <tr class="border-b align-top">
                                    <td class="py-2 pr-4">
                                        <div class="font-medium">{{ $w['user']?->name ?? '-' }}</div>
                                        <div class="text-xs text-gray-500">{{ $w['user']?->email }}</div>
                                    </td>
                                    <td class="py-2 pr-4">
                                        <div>{{ $w['nama_rumah'] }}</div>
                                        <div class="text-xs text-gray-500">{{ $w['gang'] }}</div>
                                    </td>
                                    <td class="py-2 pr-4">{{ $w['level'] !== null ? $w['level'] . '%' : '-' }}</td>
                                    <td class="py-2 pr-4">
                                        @if (! $w['punya_titik'])
                                            <span class="px-2 py-0.5 text-xs rounded bg-red-100 text-red-800">Tanpa titik</span>
                                        @elseif (! $w['punya_jalur'])
                                            <span class="px-2 py-0.5 text-xs rounded bg-yellow-100 text-yellow-800">Belum ada jalur</span>
                                        @else
                                            <span class="px-2 py-0.5 text-xs rounded bg-green-100 text-green-800">Terhubung</span>
                                        @endif
                                    </td>
                                    <td class="py-2">
                                        <form method="POST" action="{{ route('admin.master-data.flag', $w['rumah']) }}" class="flex flex-wrap items-center gap-3">
                                            @csrf
                                            @method('PATCH')
                                            <label class="inline-flex items-center gap-1">
                                                <input type="checkbox" name="has_elderly" value="1" class="rounded border-gray-300" @checked($w['rumah']->has_elderly)> Lansia
                                            </label>
                                            <label class="inline-flex items-center gap-1">
                                                <input type="checkbox" name="has_toddler" value="1" class="rounded border-gray-300" @checked($w['rumah']->has_toddler)> Balita
                                            </label>
                                            <label class="inline-flex items-center gap-1">
                                                <input type="checkbox" name="has_disability" value="1" class="rounded border-gray-300" @checked($w['rumah']->has_disability)> Disabilitas
                                            </label>
                                            <span class="text-xs text-gray-500">skor {{ $w['rumah']->skorPrioritas() }}</span>
                                            <button class="px-3 py-1 bg-gray-800 text-white rounded text-xs">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-3 text-gray-500">Belum ada warga.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- FORM TAMBAH WARGA --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Tambah warga dan rumah</h3>
                <p class="text-sm text-gray-500 mb-3">
                    Membuat akun warga, rumah di pohon wilayah, galon (level 100), dan titik di peta sekaligus.
                    Pakai data dummy saja (email berakhiran @airia.test).
                </p>

                @if ($errors->warga->any())
                    <div class="p-3 mb-3 rounded bg-red-100 text-red-800 text-sm">
                        @foreach ($errors->warga->all() as $pesan)<div>{{ $pesan }}</div>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.master-data.warga') }}" class="space-y-4">
                    @csrf
                    <div class="flex flex-wrap gap-3">
                        <div>
                            <label class="block text-sm text-gray-600" for="w_name">Nama warga</label>
                            <input id="w_name" name="name" type="text" required value="{{ $galatWarga ? old('name') : '' }}" class="border-gray-300 rounded">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600" for="w_email">Email</label>
                            <input id="w_email" name="email" type="email" required placeholder="warga19@airia.test" value="{{ $galatWarga ? old('email') : '' }}" class="border-gray-300 rounded">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600" for="w_password">Kata sandi (min. 8)</label>
                            <input id="w_password" name="password" type="password" required minlength="8" class="border-gray-300 rounded">
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <div>
                            <label class="block text-sm text-gray-600" for="w_gang">Gang</label>
                            <select id="w_gang" name="gang_id" required class="border-gray-300 rounded">
                                <option value="">Pilih gang</option>
                                @foreach ($gangs as $g)
                                    <option value="{{ $g->id }}" @selected($galatWarga && (int) old('gang_id') === $g->id)>{{ $g->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600" for="w_rumah">Nama rumah</label>
                            <input id="w_rumah" name="nama_rumah" type="text" required placeholder="Rumah 19" value="{{ $galatWarga ? old('nama_rumah') : '' }}" class="border-gray-300 rounded">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        <span class="text-gray-600">Kelompok rentan:</span>
                        <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_elderly" value="1" class="rounded border-gray-300" @checked($galatWarga && old('has_elderly'))> Lansia</label>
                        <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_toddler" value="1" class="rounded border-gray-300" @checked($galatWarga && old('has_toddler'))> Balita</label>
                        <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_disability" value="1" class="rounded border-gray-300" @checked($galatWarga && old('has_disability'))> Disabilitas</label>
                    </div>

                    <div class="border-t pt-4">
                        <p class="text-sm text-gray-500 mb-2">
                            Peta (opsional, tapi wajib diisi agar rumah ini bisa dikirimi galon): hubungkan titik rumah ke titik yang sudah ada dan isi jaraknya.
                            Koordinat boleh dikosongkan.
                        </p>
                        <div class="flex flex-wrap gap-3">
                            <div>
                                <label class="block text-sm text-gray-600" for="w_titik">Terhubung ke titik</label>
                                <select id="w_titik" name="titik_terhubung_id" class="border-gray-300 rounded">
                                    <option value="">Belum dihubungkan</option>
                                    @foreach ($titiks as $t)
                                        <option value="{{ $t->id }}" @selected($galatWarga && (int) old('titik_terhubung_id') === $t->id)>{{ $t->nama }} ({{ $t->tipe }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600" for="w_jarak">Jarak (meter)</label>
                                <input id="w_jarak" name="jarak_m" type="number" min="1" max="5000" value="{{ $galatWarga ? old('jarak_m') : '' }}" class="border-gray-300 rounded w-32">
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600" for="w_lat">Latitude</label>
                                <input id="w_lat" name="lat" type="text" inputmode="decimal" placeholder="-7.4737500" value="{{ $galatWarga ? old('lat') : '' }}" class="border-gray-300 rounded w-40">
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600" for="w_lng">Longitude</label>
                                <input id="w_lng" name="lng" type="text" inputmode="decimal" placeholder="112.7226670" value="{{ $galatWarga ? old('lng') : '' }}" class="border-gray-300 rounded w-40">
                            </div>
                        </div>
                    </div>

                    <button class="px-4 py-2 bg-gray-800 text-white rounded">Tambah warga</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
