<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jalur;
use App\Models\Rumah;
use App\Models\Titik;
use App\Models\User;
use App\Services\AntreanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PetaApiController extends Controller
{
    /** Admin: semua titik dengan status galon, semua kurir, dan rute aktif semua kurir. */
    public function index(AntreanService $s): JsonResponse
    {
        $semuaTitik = Titik::with('rumah.galon')->orderBy('id')->get();
        $kurirs = User::where('role', 'kurir')->orderBy('id')->get();

        return response()->json([
            'titik' => $this->susunTitik($semuaTitik),
            'jalur' => $this->susunJalur(),
            'kurir' => $kurirs->map(fn ($k) => ['id' => $k->id, 'nama' => $k->name])->values(),
            'rute' => $this->ruteAktif($s, $semuaTitik, $kurirs),
        ]);
    }

    /** Kurir: peta lengkap, tetapi hanya rute miliknya. Status galon hanya dibuka untuk rumah tujuannya. */
    public function kurir(Request $request, AntreanService $s): JsonResponse
    {
        $semuaTitik = Titik::with('rumah.galon')->orderBy('id')->get();
        $kurirs = User::where('id', $request->user()->id)->get();

        $rute = $this->ruteAktif($s, $semuaTitik, $kurirs);
        $tujuan = collect($rute)->pluck('tugas')->flatten(1)->pluck('titik_id')->all();

        return response()->json([
            'titik' => $this->susunTitik($semuaTitik, $tujuan),
            'jalur' => $this->susunJalur(),
            'kurir' => $kurirs->map(fn ($k) => ['id' => $k->id, 'nama' => $k->name])->values(),
            'rute' => $rute,
        ]);
    }

    /**
     * Warga: peta tanpa status galon rumah lain (privasi). Hanya rumah sendiri yang dibuka,
     * ditambah rute kurir yang sedang menuju rumahnya.
     */
    public function warga(Request $request, AntreanService $s): JsonResponse
    {
        $rumah = Rumah::where('user_id', $request->user()->id)->first();
        abort_unless($rumah, 404, 'Rumah untuk akun ini tidak ditemukan.');

        $semuaTitik = Titik::with('rumah.galon')->orderBy('id')->get();
        $milikku = $semuaTitik->firstWhere('rumah_id', $rumah->id);
        abort_unless($milikku, 404, 'Titik rumah belum ada di peta.');

        $kurirs = User::where('role', 'kurir')->orderBy('id')->get();
        $rute = array_values(array_filter(
            $this->ruteAktif($s, $semuaTitik, $kurirs, [$milikku->id]),
            fn ($r) => collect($r['tugas'])->contains('titik_id', $milikku->id)
        ));

        $antar = null;
        if (count($rute) > 0) {
            $tugas = $rute[0]['tugas'];
            $indeks = collect($tugas)->search(fn ($t) => $t['titik_id'] === $milikku->id);
            $antar = [
                'kurir_id' => $rute[0]['kurir_id'],
                'kurir' => optional($kurirs->firstWhere('id', $rute[0]['kurir_id']))->name,
                'urutan_ke' => $indeks + 1,
                'dari_total' => count($tugas),
                'sisa_sebelum_rumahmu' => $indeks,
            ];
        }

        $galon = $milikku->rumah?->galon;

        return response()->json([
            'titik' => $this->susunTitik($semuaTitik, [$milikku->id]),
            'jalur' => $this->susunJalur(),
            'kurir' => collect($rute)->map(fn ($r) => [
                'id' => $r['kurir_id'],
                'nama' => optional($kurirs->firstWhere('id', $r['kurir_id']))->name,
            ])->values(),
            'rute' => $rute,
            'rumahku' => [
                'titik_id' => $milikku->id,
                'galon_id' => $galon?->id,
                'level' => $galon?->level,
                'ambang' => $galon?->ambang,
                'status' => $galon?->status,
                'antar' => $antar,
            ],
        ]);
    }

    /**
     * Titik untuk peta. Bila $rumahTerbuka diisi (daftar id titik), status galon rumah lain disembunyikan.
     */
    private function susunTitik($semuaTitik, ?array $rumahTerbuka = null)
    {
        return $semuaTitik->map(function ($t) use ($rumahTerbuka) {
            $tertutup = $t->tipe === 'rumah' && $rumahTerbuka !== null && ! in_array($t->id, $rumahTerbuka, true);
            $galon = $tertutup ? null : $t->rumah?->galon;

            return [
                'id' => $t->id,
                'nama' => $t->nama,
                'tipe' => $t->tipe,
                'lat' => (float) $t->lat,
                'lng' => (float) $t->lng,
                'rumah_id' => $t->rumah_id,
                'galon_id' => $galon?->id,
                'level' => $galon?->level,
                'ambang' => $galon?->ambang,
                'status' => $galon?->status,
                'rentan' => $tertutup ? false : ($t->rumah ? (bool) $t->rumah->rentan : false),
                'skor_prioritas' => $tertutup ? null : $t->rumah?->skorPrioritas(),
            ];
        })->values();
    }

    private function susunJalur()
    {
        return Jalur::orderBy('id')->get()->map(fn ($j) => [
            'dari' => $j->dari_id,
            'ke' => $j->ke_id,
            'jarak_m' => $j->jarak_m,
        ])->values();
    }

    /**
     * Rute aktif tiap kurir: Depot, rumah tugas berurutan, lalu kembali ke Depot.
     * Bila $namaTerbuka diisi (daftar id titik), nama rumah lain disamarkan.
     */
    private function ruteAktif(AntreanService $s, $semuaTitik, $kurirs, ?array $namaTerbuka = null): array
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
                $terbuka = $namaTerbuka === null || in_array($tid, $namaTerbuka, true);
                $daftar[] = [
                    'id' => $t->id,
                    'titik_id' => $tid,
                    'nama' => $terbuka ? $t->permintaan->galon->rumah->alamat : 'Rumah warga lain',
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