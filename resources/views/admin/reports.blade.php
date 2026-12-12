<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Laporan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- REKAP RT > GANG > RUMAH --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Rekap per gang dan RT</h3>
                <p class="text-sm text-gray-500 mb-3">
                    Tiap angka pada gang dan RT adalah jumlah semua rumah di bawahnya, dihitung rekursif dengan
                    <code>TreeNode::sum()</code>. Galon kritis berarti level &le; ambang.
                </p>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="py-2 pr-4">Wilayah</th>
                                <th class="py-2 pr-4 text-right">Rumah</th>
                                <th class="py-2 pr-4 text-right">Galon kritis</th>
                                <th class="py-2 pr-4 text-right">Sedang diproses</th>
                                <th class="py-2 pr-4 text-right">Rumah rentan</th>
                                <th class="py-2 text-right">Rata-rata level</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rekap as $r)
                                <tr class="border-b {{ $r['tipe'] === 'rt' ? 'bg-gray-50 font-semibold' : ($r['tipe'] === 'gang' ? 'font-medium' : 'text-gray-600') }}">
                                    <td class="py-2 pr-4" style="padding-left: {{ $r['kedalaman'] * 1.5 }}rem">
                                        {{ $r['label'] }}
                                        <span class="text-xs uppercase text-gray-400 ml-1">{{ $r['tipe'] }}</span>
                                    </td>
                                    <td class="py-2 pr-4 text-right">{{ $r['rumah'] }}</td>
                                    <td class="py-2 pr-4 text-right {{ $r['kritis'] > 0 ? 'text-red-700' : '' }}">{{ $r['kritis'] }}</td>
                                    <td class="py-2 pr-4 text-right">{{ $r['antre'] }}</td>
                                    <td class="py-2 pr-4 text-right">{{ $r['rentan'] }}</td>
                                    <td class="py-2 text-right">{{ $r['rata_level'] !== null ? $r['rata_level'] . '%' : '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-3 text-gray-500">Belum ada data wilayah.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-gray-400 mt-2">Sedang diproses = galon yang berstatus dalam antrean atau sedang diantar.</p>
            </div>

            {{-- RINGKASAN METRIK --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white p-4 shadow-sm sm:rounded-lg">
                    <div class="text-sm text-gray-500">Batch penugasan</div>
                    <div class="text-2xl font-semibold">{{ $ringkasan['batch'] }}</div>
                    <div class="text-xs text-gray-400">{{ $ringkasan['permintaan'] }} permintaan</div>
                </div>
                <div class="bg-white p-4 shadow-sm sm:rounded-lg">
                    <div class="text-sm text-gray-500">Total jarak rute Dijkstra</div>
                    <div class="text-2xl font-semibold">{{ number_format($ringkasan['optimal'], 0, ',', '.') }} m</div>
                    <div class="text-xs text-gray-400">tanpa optimasi {{ number_format($ringkasan['biasa'], 0, ',', '.') }} m</div>
                </div>
                <div class="bg-white p-4 shadow-sm sm:rounded-lg">
                    <div class="text-sm text-gray-500">Jarak dihemat</div>
                    <div class="text-2xl font-semibold">{{ number_format($ringkasan['hemat'], 0, ',', '.') }} m</div>
                    <div class="text-xs text-gray-400">{{ $ringkasan['persen'] }}% dari tanpa optimasi</div>
                </div>
                <div class="bg-white p-4 shadow-sm sm:rounded-lg">
                    <div class="text-sm text-gray-500">Rata-rata waktu respons</div>
                    <div class="text-2xl font-semibold">{{ $ringkasan['rata_respons'] }}</div>
                    <div class="text-xs text-gray-400">dari permintaan masuk sampai selesai</div>
                </div>
            </div>

            {{-- METRIK PER BATCH --}}
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold mb-1">Metrik efisiensi per batch</h3>
                <p class="text-sm text-gray-500 mb-3">
                    Jarak optimal dan jarak tanpa optimasi adalah total satu rute batch (depot, semua tujuan, kembali ke depot),
                    jadi dihitung sekali per batch.
                </p>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="py-2 pr-4">Batch</th>
                                <th class="py-2 pr-4">Kurir</th>
                                <th class="py-2 pr-4 text-right">Permintaan</th>
                                <th class="py-2 pr-4 text-right">Selesai</th>
                                <th class="py-2 pr-4 text-right">Jarak optimal</th>
                                <th class="py-2 pr-4 text-right">Tanpa optimasi</th>
                                <th class="py-2 pr-4 text-right">Hemat</th>
                                <th class="py-2 text-right">Rata-rata respons</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($batches as $b)
                                <tr class="border-b">
                                    <td class="py-2 pr-4">
                                        <div class="font-medium">{{ $b['kode'] }}</div>
                                        <div class="text-xs text-gray-400">{{ $b['dibuat'] }}</div>
                                    </td>
                                    <td class="py-2 pr-4">{{ $b['kurir'] }}</td>
                                    <td class="py-2 pr-4 text-right">{{ $b['jumlah'] }}</td>
                                    <td class="py-2 pr-4 text-right">{{ $b['selesai'] }}</td>
                                    <td class="py-2 pr-4 text-right">{{ number_format($b['optimal'], 0, ',', '.') }} m</td>
                                    <td class="py-2 pr-4 text-right">{{ number_format($b['biasa'], 0, ',', '.') }} m</td>
                                    <td class="py-2 pr-4 text-right">{{ number_format($b['hemat'], 0, ',', '.') }} m ({{ $b['persen'] }}%)</td>
                                    <td class="py-2 text-right">{{ $b['rata_respons'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="py-3 text-gray-500">Belum ada penugasan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
