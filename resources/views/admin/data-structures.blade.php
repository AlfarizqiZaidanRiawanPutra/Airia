<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Inspektor Struktur Data</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('pesan'))
                <div class="p-3 rounded bg-green-100 text-green-800">{{ session('pesan') }}</div>
            @endif
            @error('kurir_id')
                <div class="p-3 rounded bg-red-100 text-red-800">{{ $message }}</div>
            @enderror

            {{-- TREE --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Pohon wilayah (Tree)</h3>
                <p class="text-sm text-gray-500 mb-3">
                    RT &gt; gang &gt; rumah. Jumlah galon kritis (level &le; ambang) dihitung rekursif dengan
                    <code>TreeNode::sum()</code>. Tinggi pohon: {{ $tinggiPohon }}.
                </p>
                <ul>
                    @forelse ($pohon as $akar)
                        @include('admin.partials.tree-node', ['node' => $akar])
                    @empty
                        <li class="text-gray-500">Belum ada data wilayah.</li>
                    @endforelse
                </ul>
            </div>

            {{-- PRIORITY QUEUE --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Antrean permintaan (Priority Queue)</h3>
                <p class="text-sm text-gray-500 mb-3">Skor lebih besar didahulukan. Skor sama: yang lebih dulu masuk (FIFO).</p>

                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="py-2 pr-4">Posisi</th>
                            <th class="py-2 pr-4">Rumah</th>
                            <th class="py-2 pr-4">Level galon</th>
                            <th class="py-2 pr-4">Skor</th>
                            <th class="py-2">Waktu masuk</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($antrean as $i => $p)
                            <tr class="border-b">
                                <td class="py-2 pr-4">#{{ $i + 1 }}</td>
                                <td class="py-2 pr-4">{{ $p->galon->rumah->alamat }}</td>
                                <td class="py-2 pr-4">{{ $p->galon->level }}%</td>
                                <td class="py-2 pr-4">
                                    <span class="px-2 py-0.5 rounded {{ $p->prioritas == 2 ? 'bg-purple-100 text-purple-800' : 'bg-gray-100 text-gray-700' }}">
                                        {{ $p->prioritas }}{{ $p->prioritas == 2 ? ' (rentan)' : ' (biasa)' }}
                                    </span>
                                </td>
                                <td class="py-2">{{ $p->waktu_masuk }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-3 text-gray-500">Antrean kosong.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                @if (count($antrean))
                    <form method="POST" action="{{ route('admin.antrean.tugaskan') }}" class="mt-4 flex gap-2">
                        @csrf
                        <select name="kurir_id" class="border-gray-300 rounded">
                            @foreach ($kurirs as $k)
                                <option value="{{ $k->id }}">{{ $k->name }}</option>
                            @endforeach
                        </select>
                        <button class="px-4 py-2 bg-gray-800 text-white rounded">Dequeue: tugaskan permintaan terdepan</button>
                    </form>
                @endif
            </div>

            {{-- LINKED LIST --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Daftar tugas tiap kurir (Doubly Linked List)</h3>
                <p class="text-sm text-gray-500 mb-3">Tiap kotak menyimpan penunjuk ke tugas sebelumnya (prev) dan berikutnya (next).</p>

                @foreach ($kurirs as $k)
                    <div class="mb-4">
                        <div class="text-sm font-medium mb-1">{{ $k->name }}</div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs text-gray-400">HEAD</span>
                            @forelse ($tugasPerKurir[$k->id] as $t)
                                <span class="text-gray-400">&rarr;</span>
                                <div class="border rounded bg-gray-50 px-3 py-2 text-sm">
                                    <div class="font-medium">{{ $t->permintaan->galon->rumah->alamat }}</div>
                                    <div class="text-xs text-gray-500">
                                        tugas #{{ $t->id }} &middot; prev: {{ $t->prev_id ? '#' . $t->prev_id : 'null' }} &middot; next: {{ $t->next_id ? '#' . $t->next_id : 'null' }}
                                    </div>
                                </div>
                            @empty
                                <span class="text-gray-400">&rarr;</span>
                                <span class="text-gray-500 text-sm">kosong (null)</span>
                            @endforelse
                            @if (count($tugasPerKurir[$k->id]))
                                <span class="text-gray-400">&rarr;</span>
                                <span class="text-xs text-gray-400">null</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- STACK --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Riwayat aktivitas (Stack) dan Undo</h3>
                <p class="text-sm text-gray-500 mb-3">Elemen paling atas (TOP) adalah aksi terakhir; itu yang dibatalkan oleh pop saat Undo.</p>

                <div class="max-w-md">
                    @forelse ($riwayat as $i => $r)
                        <div class="px-3 py-2 border {{ $i === 0 ? 'border-gray-800 bg-gray-100 font-semibold' : 'border-gray-200 text-gray-600' }} {{ $i > 0 ? '-mt-px' : '' }}">
                            @if ($i === 0)<span class="text-xs mr-1">TOP</span>@endif
                            {{ $r->aksi }}
                            (permintaan #{{ $r->data['permintaan_id'] ?? '-' }}, kurir #{{ $r->data['kurir_id'] ?? '-' }})
                            <span class="block text-xs font-normal text-gray-500">{{ $r->created_at }}</span>
                        </div>
                    @empty
                        <p class="text-gray-500">Stack kosong.</p>
                    @endforelse
                </div>

                @if (count($riwayat))
                    <form method="POST" action="{{ route('admin.antrean.undo') }}" class="mt-4">
                        @csrf
                        <button class="px-4 py-2 bg-red-600 text-white rounded">Undo (pop aksi teratas)</button>
                    </form>
                @endif
            </div>

            {{-- GRAPH + DIJKSTRA --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Peta jalur (Graph) dan Dijkstra</h3>
                <p class="text-sm text-gray-500 mb-3">Angka pada garis adalah jarak dalam meter. Pilih dua titik untuk mencari jalur terpendek.</p>

                <form method="GET" action="{{ route('admin.data-structures') }}" class="flex flex-wrap items-end gap-3 mb-4">
                    <div>
                        <label class="block text-sm text-gray-600" for="dari">Dari</label>
                        <select id="dari" name="dari" class="border-gray-300 rounded" required>
                            <option value="">Pilih titik</option>
                            @foreach ($titiks as $t)
                                <option value="{{ $t->id }}" @selected($dari === $t->id)>{{ $t->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600" for="ke">Ke</label>
                        <select id="ke" name="ke" class="border-gray-300 rounded" required>
                            <option value="">Pilih titik</option>
                            @foreach ($titiks as $t)
                                <option value="{{ $t->id }}" @selected($ke === $t->id)>{{ $t->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="px-4 py-2 bg-gray-800 text-white rounded">Cari jalur terpendek</button>
                </form>
                @error('dari')<div class="p-3 mb-3 rounded bg-red-100 text-red-800">{{ $message }}</div>@enderror
                @error('ke')<div class="p-3 mb-3 rounded bg-red-100 text-red-800">{{ $message }}</div>@enderror

                @if ($dari !== null && $ke !== null)
                    @if ($hasilDijkstra)
                        <div class="p-3 mb-4 rounded bg-blue-50 text-blue-900 text-sm">
                            Jalur:
                            {{ collect($hasilDijkstra['path'])->map(fn ($id) => $namaTitik[$id] ?? $id)->implode(' → ') }}
                            <br>Jarak total: <strong>{{ $hasilDijkstra['distance'] }} m</strong>
                        </div>
                    @else
                        <div class="p-3 mb-4 rounded bg-yellow-50 text-yellow-900 text-sm">Tidak ada jalur antara kedua titik itu.</div>
                    @endif
                @endif

                <svg viewBox="0 0 {{ $lebar }} {{ $tinggi }}" class="w-full border rounded bg-gray-50" role="img" aria-label="Graf jalur antar titik">
                    @foreach ($sisi as $e)
                        <line x1="{{ $e['x1'] }}" y1="{{ $e['y1'] }}" x2="{{ $e['x2'] }}" y2="{{ $e['y2'] }}"
                              stroke="{{ $e['dipilih'] ? '#2563eb' : '#cbd5e1' }}" stroke-width="{{ $e['dipilih'] ? 4 : 1.5 }}" />
                    @endforeach
                    @foreach ($sisi as $e)
                        <text x="{{ ($e['x1'] + $e['x2']) / 2 }}" y="{{ ($e['y1'] + $e['y2']) / 2 }}"
                              font-size="10" text-anchor="middle" fill="{{ $e['dipilih'] ? '#1d4ed8' : '#94a3b8' }}">{{ $e['jarak'] }}</text>
                    @endforeach
                    @foreach ($simpul as $n)
                        <circle cx="{{ $n['x'] }}" cy="{{ $n['y'] }}" r="{{ $n['tipe'] === 'depot' ? 14 : 10 }}"
                                fill="{{ $n['dipilih'] ? '#2563eb' : ($n['tipe'] === 'depot' ? '#111827' : '#ffffff') }}"
                                stroke="#334155" stroke-width="1.5" />
                        <text x="{{ $n['x'] }}" y="{{ $n['y'] - 16 }}" font-size="10" text-anchor="middle" fill="#334155">{{ $n['nama'] }}</text>
                    @endforeach
                </svg>
            </div>
        </div>
    </div>
</x-app-layout>
