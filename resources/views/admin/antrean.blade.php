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

            {{-- QUEUE --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Antrean permintaan (Queue)</h3>
                <p class="text-sm text-gray-500 mb-3">Urutan: prioritas dulu, lalu siapa yang lebih dulu masuk.</p>

                @forelse ($antrean as $i => $p)
                    <div class="flex items-center gap-3 py-2 border-b">
                        <span class="w-8 text-gray-500">#{{ $i + 1 }}</span>
                        <span class="flex-1">{{ $p->galon->rumah->alamat }} (galon {{ $p->galon->level }}%)</span>
                        @if ($p->prioritas == 1)
                            <span class="px-2 py-1 text-xs rounded bg-purple-100 text-purple-800">Prioritas {{ $p->prioritas }}: {{ $p->alasan_prioritas }}</span>
                        @endif
                        <span class="text-sm text-gray-500">{{ $p->waktu_masuk }}</span>
                    </div>
                @empty
                    <p class="text-gray-500">Antrean kosong.</p>
                @endforelse

                @if (count($antrean))
                    <form method="POST" action="{{ route('admin.antrean.tugaskan') }}" class="mt-4 flex gap-2">
                        @csrf
                        <select name="kurir_id" class="border-gray-300 rounded">
                            @foreach ($kurirs as $k)
                                <option value="{{ $k->id }}">{{ $k->name }}</option>
                            @endforeach
                        </select>
                        <button class="px-4 py-2 bg-gray-800 text-white rounded">Tugaskan permintaan terdepan</button>
                    </form>
                @endif
            </div>

            {{-- LINKED LIST --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-3">Daftar tugas tiap kurir (Linked List)</h3>
                @foreach ($kurirs as $k)
                    <div class="mb-3">
                        <div class="text-sm font-medium">{{ $k->name }}</div>
                        <div class="flex flex-wrap items-center gap-2 mt-1">
                            @forelse ($tugasPerKurir[$k->id] as $i => $t)
                                @if ($i > 0)<span>→</span>@endif
                                <span class="px-3 py-1 border rounded bg-gray-50">{{ $t->permintaan->galon->rumah->alamat }}</span>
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
                        {{ $i === 0 ? '▶' : '·' }} {{ $r->aksi }} (permintaan #{{ $r->data['permintaan_id'] }}, kurir #{{ $r->data['kurir_id'] }}) pada {{ $r->created_at }}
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
        </div>
    </div>
</x-app-layout>