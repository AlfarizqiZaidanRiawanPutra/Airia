<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Antrean dan Penugasan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('pesan'))
                <div class="p-3 rounded bg-green-100 text-green-800">{{ session('pesan') }}</div>
            @endif
            @error('kurir_id')
                <div class="p-3 rounded bg-red-100 text-red-800">{{ $message }}</div>
            @enderror
            @error('permintaan_ids')
                <div class="p-3 rounded bg-red-100 text-red-800">{{ $message }}</div>
            @enderror

            {{-- QUEUE --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Antrean permintaan (Priority Queue)</h3>
                <p class="text-sm text-gray-500 mb-3">
                    Urutan: skor prioritas dulu (lansia, balita, disabilitas), lalu siapa yang lebih dulu masuk.
                    Centang permintaan yang akan dibawa dalam satu rute.
                </p>

                @if (count($antrean))
                    <form method="POST" action="{{ route('admin.antrean.tugaskan') }}">
                        @csrf
                        @foreach ($antrean as $i => $p)
                            <label class="flex items-center gap-3 py-2 border-b cursor-pointer">
                                <input type="checkbox" name="permintaan_ids[]" value="{{ $p->id }}" class="pilih-antrean rounded border-gray-300">
                                <span class="w-8 text-gray-500">#{{ $i + 1 }}</span>
                                <span class="flex-1">{{ $p->galon->rumah->alamat }} (galon {{ $p->galon->level }}%)</span>
                                @if ($p->prioritas > 1)
                                    <span class="px-2 py-1 text-xs rounded bg-purple-100 text-purple-800">Prioritas {{ $p->prioritas }}: {{ $p->alasan_prioritas }}</span>
                                @endif
                                <span class="text-sm text-gray-500">{{ $p->waktu_masuk }}</span>
                            </label>
                        @endforeach

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <button type="button" class="px-3 py-2 border rounded"
                                onclick="document.querySelectorAll('.pilih-antrean').forEach(c => c.checked = true)">Pilih semua</button>
                            <select name="kurir_id" class="border-gray-300 rounded">
                                @foreach ($kurirs as $k)
                                    <option value="{{ $k->id }}">{{ $k->name }}</option>
                                @endforeach
                            </select>
                            <button class="px-4 py-2 bg-gray-800 text-white rounded">Tugaskan yang dipilih</button>
                        </div>
                    </form>
                @else
                    <p class="text-gray-500">Antrean kosong.</p>
                @endif
            </div>

            {{-- LINKED LIST --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Daftar tugas tiap kurir (Doubly Linked List)</h3>
                <p class="text-sm text-gray-500 mb-3">Urutan mengikuti rute hasil Dijkstra dari depot. Angka adalah jarak dari titik sebelumnya.</p>
                @foreach ($kurirs as $k)
                    <div class="mb-3">
                        <div class="text-sm font-medium">{{ $k->name }}</div>
                        <div class="flex flex-wrap items-center gap-2 mt-1">
                            @forelse ($tugasPerKurir[$k->id] as $i => $t)
                                @if ($i > 0)<span>⇄</span>@endif
                                <span class="px-3 py-1 border rounded bg-gray-50">
                                    {{ $t->permintaan->galon->rumah->alamat }}
                                    <span class="text-xs text-gray-500">({{ $t->jarak_m }} m)</span>
                                </span>
                            @empty
                                <span class="text-gray-500 text-sm">Belum ada tugas.</span>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- STACK --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Riwayat aktivitas (Stack)</h3>
                <p class="text-sm text-gray-500 mb-3">Yang paling atas adalah aksi terakhir dan yang akan dibatalkan oleh Undo.</p>

                @forelse ($riwayat as $i => $r)
                    <div class="py-1 {{ $i === 0 ? 'font-semibold' : 'text-gray-600' }}">
                        {{ $i === 0 ? '▶' : '·' }}
                        {{ $r->aksi }} batch {{ $r->data['batch_kode'] ?? '-' }}
                        ({{ count($r->data['permintaan_ids'] ?? []) }} permintaan, kurir #{{ $r->data['kurir_id'] ?? '-' }})
                        pada {{ $r->created_at }}
                    </div>
                @empty
                    <p class="text-gray-500">Riwayat kosong.</p>
                @endforelse

                @if (count($riwayat))
                    <form method="POST" action="{{ route('admin.antrean.undo') }}" class="mt-4">
                        @csrf
                        <button class="px-4 py-2 bg-red-600 text-white rounded">Undo aksi terakhir</button>
                    </form>
                @endif
            </div>

            {{-- METRIK --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Efisiensi rute (5 batch terakhir)</h3>
                <p class="text-sm text-gray-500 mb-3">Jarak total depot, semua tujuan, kembali ke depot: rute Dijkstra dibandingkan urutan antrean.</p>
                @forelse ($metrik as $m)
                    <div class="py-1">
                        {{ $m->batch_kode }}: {{ $m->jumlah }} tujuan, rute {{ $m->optimal }} m,
                        tanpa optimasi {{ $m->biasa }} m, hemat {{ $m->biasa - $m->optimal }} m
                    </div>
                @empty
                    <p class="text-gray-500">Belum ada penugasan.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>