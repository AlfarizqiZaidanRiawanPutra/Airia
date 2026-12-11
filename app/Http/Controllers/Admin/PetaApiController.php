<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jalur;
use App\Models\Titik;
use App\Models\User;
use App\Services\AntreanService;
use Illuminate\Http\JsonResponse;

class PetaApiController extends Controller
{
    /** Data untuk peta admin: titik (dengan status galon), jalur, kurir, dan rute aktif tiap kurir. */
    public function index(AntreanService $s): JsonResponse
    {
        $semuaTitik = Titik::with('rumah.galon')->orderBy('id')->get();

        $titik = $semuaTitik->map(fn ($t) => [
            'id' => $t->id,
            'nama' => $t->nama,
            'tipe' => $t->tipe,
            'lat' => (float) $t->lat,
            'lng' => (float) $t->lng,
            'rumah_id' => $t->rumah_id,
            'galon_id' => $t->rumah?->galon?->id,
            'level' => $t->rumah?->galon?->level,
            'ambang' => $t->rumah?->galon?->ambang,
            'status' => $t->rumah?->galon?->status,
            'rentan' => $t->rumah ? (bool) $t->rumah->rentan : false,
            'skor_prioritas' => $t->rumah?->skorPrioritas(),
        ])->values();

        $jalur = Jalur::orderBy('id')->get()->map(fn ($j) => [
            'dari' => $j->dari_id,
            'ke' => $j->ke_id,
            'jarak_m' => $j->jarak_m,
        ])->values();

        $kurirs = User::where('role', 'kurir')->orderBy('id')->get();

        return response()->json([
            'titik' => $titik,
            'jalur' => $jalur,
            'kurir' => $kurirs->map(fn ($k) => ['id' => $k->id, 'nama' => $k->name])->values(),
            'rute' => $this->ruteAktif($s, $semuaTitik, $kurirs),
        ]);
    }

    /** Rute aktif tiap kurir: Depot, rumah tugas berurutan, lalu kembali ke Depot. */
    private function ruteAktif(AntreanService $s, $semuaTitik, $kurirs): array
    {
        $depot = $semuaTitik->firstWhere('tipe', 'depot');
        if (! $depot) {
            return [];
        }

        $graph = $s->graph();
        $titikRumah = $semuaTitik->whereNotNull('rumah_id')->pluck('id', 'rumah_id');
        $hasil = [];

        foreach ($kurirs as $k) {
            $tugas = $s->daftarTugas($k->id)->toArray();
            if (count($tugas) === 0) {
                continue;
            }

            $ids = [$depot->id];
            $jarak = 0;
            $daftar = [];
            $terakhir = $depot->id;

            foreach ($tugas as $t) {
                $tid = $titikRumah[$t->permintaan->galon->rumah_id];

                // Pakai jalur tersimpan bila menyambung dari posisi terakhir; kalau tidak, hitung ulang.
                $tersimpan = $t->jalur_json;
                $ruas = ($tersimpan && ($tersimpan[0] ?? null) === $terakhir)
                    ? ['path' => $tersimpan, 'distance' => (int) $t->jarak_m]
                    : $graph->dijkstra($terakhir, $tid);
                if ($ruas === null) {
                    continue;
                }

                $ids = array_merge($ids, array_slice($ruas['path'], 1));
                $jarak += $ruas['distance'];
                $daftar[] = [
                    'id' => $t->id,
                    'titik_id' => $tid,
                    'nama' => $t->permintaan->galon->rumah->alamat,
                    'status' => $t->status,
                    'jarak_m' => $ruas['distance'],
                    'jalur' => $ruas['path'],
                ];
                $terakhir = $tid;
            }

            $kembali = $graph->dijkstra($terakhir, $depot->id);
            if ($kembali !== null) {
                $ids = array_merge($ids, array_slice($kembali['path'], 1));
                $jarak += $kembali['distance'];
            }

            $hasil[] = [
                'kurir_id' => $k->id,
                'titik_ids' => $ids,
                'jarak_m' => $jarak,
                'tugas' => $daftar,
                'kembali_ke_depot' => $kembali['path'] ?? [],
            ];
        }

        return $hasil;
    }
}