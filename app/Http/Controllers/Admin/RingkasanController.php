<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Galon;
use App\Models\Permintaan;
use App\Models\TugasAntar;
use App\Models\User;
use App\Services\AntreanService;
use Illuminate\Http\JsonResponse;

/**
 * Data ringkas untuk tab Peta: kartu, tabel permintaan, dan panel kurir.
 * Hanya MEMBACA data (tidak mengubah apa pun), dan dipanggil ulang setiap peta memuat data baru.
 */
class RingkasanController extends Controller
{
    public function index(AntreanService $s): JsonResponse
    {
        $kurirs = User::where('role', 'kurir')->orderBy('id')->get();

        // Daftar tugas aktif tiap kurir dimuat sekali, dipakai tabel (urutan antar) dan panel kurir.
        $daftar = [];
        $urutan = [];
        foreach ($kurirs as $k) {
            $aktif = $s->daftarTugas($k->id)->toArray();
            $daftar[$k->id] = $aktif;
            foreach ($aktif as $i => $t) {
                $urutan[$t->id] = ['ke' => $i + 1, 'dari' => count($aktif)];
            }
        }

        return response()->json([
            'kartu' => $this->kartu(),
            'permintaan' => $this->tabel($kurirs, $urutan),
            'kurir' => $this->panelKurir($kurirs, $daftar),
        ]);
    }

    /** Aturan warna sama dengan marker di peta (peta.js: warnaRumah), supaya kartu dan peta selalu cocok. */
    private function kartu(): array
    {
        $kritis = $waspada = $aman = 0;
        $galons = Galon::all(['level', 'ambang', 'status']);

        foreach ($galons as $g) {
            if (in_array($g->status, ['dalam_antrean', 'diantar'], true) || $g->level <= $g->ambang) {
                $kritis++;
            } elseif ($g->level <= 30) {
                $waspada++;
            } else {
                $aman++;
            }
        }

        return ['kritis' => $kritis, 'waspada' => $waspada, 'aman' => $aman, 'total' => $galons->count()];
    }

    /** Semua permintaan aktif (menunggu / ditugaskan) ditambah 5 yang terakhir selesai. */
    private function tabel($kurirs, array $urutan)
    {
        $aktif = Permintaan::with('galon.rumah')
            ->whereIn('status', ['menunggu', 'ditugaskan'])
            ->orderByDesc('prioritas')->orderBy('waktu_masuk')->orderBy('id')
            ->get();

        $selesai = Permintaan::with('galon.rumah')
            ->where('status', 'selesai')
            ->orderByDesc('waktu_selesai')->orderByDesc('id')
            ->limit(5)
            ->get();

        $semua = $aktif->concat($selesai);
        $tugas = TugasAntar::whereIn('permintaan_id', $semua->pluck('id'))
            ->orderBy('id')->get()->keyBy('permintaan_id'); // bila ada beberapa, yang terbaru dipakai
        $namaKurir = $kurirs->pluck('name', 'id');

        return $semua->map(function ($p) use ($tugas, $namaKurir, $urutan) {
            $t = $tugas->get($p->id);
            $u = $t ? ($urutan[$t->id] ?? null) : null;
            $rumah = $p->galon?->rumah;

            return [
                'nomor' => $p->id,
                'tugas_id' => $t?->id,
                'rumah' => $rumah?->alamat ?? '-',
                'level' => $p->galon?->level,
                'ambang' => $p->galon?->ambang ?? 10,
                'status' => $t?->status === 'diantar' ? 'diantar' : $p->status,
                'kurir' => $t ? ($namaKurir[$t->kurir_id] ?? null) : null,
                'urutan_ke' => $u['ke'] ?? null,
                'urutan_dari' => $u['dari'] ?? null,
                'rentan' => (bool) $rumah?->rentan,
            ];
        })->values();
    }

    /** Status tiap kurir: tujuan sekarang dan progres batch terakhirnya. */
    private function panelKurir($kurirs, array $daftar)
    {
        return $kurirs->map(function ($k) use ($daftar) {
            $aktif = $daftar[$k->id] ?? [];

            // Progres dihitung dari batch penugasan terakhir kurir ini.
            $batch = TugasAntar::where('kurir_id', $k->id)->orderByDesc('id')->value('batch_kode');
            $total = $selesai = 0;
            if ($batch) {
                $total = TugasAntar::where('kurir_id', $k->id)->where('batch_kode', $batch)->count();
                $selesai = TugasAntar::where('kurir_id', $k->id)->where('batch_kode', $batch)->where('status', 'selesai')->count();
            }

            $mengantar = collect($aktif)->contains(fn ($t) => $t->status === 'diantar');

            return [
                'id' => $k->id,
                'nama' => $k->name,
                'status' => $aktif === [] ? 'bebas' : ($mengantar ? 'mengantar' : 'siap'),
                'tujuan' => $aktif[0]?->permintaan?->galon?->rumah?->alamat ?? null,
                // Daftar tugas aktif sesuai urutan antar (dipakai panel "Tugas kurir" di Dashboard).
                'tugas' => collect($aktif)->map(fn ($t) => [
                    'id' => $t->id,
                    'rumah' => $t->permintaan?->galon?->rumah?->alamat ?? '-',
                    'status' => $t->status,
                ])->values(),
                'sisa' => count($aktif),
                'selesai' => $selesai,
                'total' => $total,
            ];
        })->values();
    }
}
