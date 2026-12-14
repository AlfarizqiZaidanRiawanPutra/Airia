<?php

namespace App\Http\Controllers\Admin;

use App\DataStructures\TreeNode;
use App\Http\Controllers\Controller;
use App\Models\MetrikPengantaran;
use App\Models\Rumah;
use App\Models\User;
use App\Models\Wilayah;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports', [
            'rekap' => $this->rekapWilayah(),
            ...$this->metrik(),
        ]);
    }

    /** Tree wilayah RT > gang > rumah. Tiap rekap dijumlahkan rekursif oleh TreeNode::sum(). */
    private function rekapWilayah(): array
    {
        $wilayahs = Wilayah::orderBy('id')->get();
        $rumahPer = Rumah::with('galon')->get()->keyBy('wilayah_id');

        $node = [];
        foreach ($wilayahs as $w) {
            $d = ['tipe' => $w->tipe, 'rumah' => 0, 'galon' => 0, 'kritis' => 0, 'antre' => 0, 'rentan' => 0, 'level' => 0];

            if ($w->tipe === 'rumah' && ($rumah = $rumahPer->get($w->id))) {
                $d['rumah'] = 1;
                $d['rentan'] = $rumah->rentan ? 1 : 0;

                $galon = $rumah->galon;
                if ($galon) {
                    $d['galon'] = 1;
                    $d['level'] = (int) $galon->level;
                    $d['kritis'] = $galon->level <= $galon->ambang ? 1 : 0;
                    $d['antre'] = $galon->status !== 'aman' ? 1 : 0;
                }
            }
            $node[$w->id] = new TreeNode($w->id, $w->nama, $d);
        }

        $akar = [];
        foreach ($wilayahs as $w) {
            if ($w->parent_id && isset($node[$w->parent_id])) {
                $node[$w->parent_id]->addChild($node[$w->id]);
            } else {
                $akar[] = $node[$w->id];
            }
        }

        $baris = [];
        foreach ($akar as $a) {
            $this->ratakan($a, 0, $baris);
        }
        return $baris;
    }

    /** Ubah pohon menjadi daftar baris datar (pre-order) lengkap dengan kedalamannya, untuk tabel. */
    private function ratakan(TreeNode $n, int $kedalaman, array &$baris): void
    {
        $ambil = fn (string $kunci) => fn (TreeNode $x) => $x->data[$kunci] ?? 0;

        $galon = $n->sum($ambil('galon'));
        $baris[] = [
            'label' => $n->label,
            'tipe' => $n->data['tipe'],
            'kedalaman' => $kedalaman,
            'rumah' => $n->sum($ambil('rumah')),
            'kritis' => $n->sum($ambil('kritis')),
            'antre' => $n->sum($ambil('antre')),
            'rentan' => $n->sum($ambil('rentan')),
            'rata_level' => $galon > 0 ? round($n->sum($ambil('level')) / $galon) : null,
        ];

        foreach ($n->children() as $anak) {
            $this->ratakan($anak, $kedalaman + 1, $baris);
        }
    }

    /**
     * Metrik per batch penugasan.
     * Catatan: jarak_optimal_m dan jarak_tanpa_optimasi_m disimpan sama di setiap baris dalam satu batch
     * (nilai total rute batch), jadi diambil SEKALI per batch, bukan dijumlahkan per baris.
     */
    private function metrik(): array
    {
        $perBatch = MetrikPengantaran::orderByDesc('id')->get()->groupBy('batch_kode');
        $namaKurir = User::whereIn('id', MetrikPengantaran::pluck('kurir_id')->filter()->unique())
            ->pluck('name', 'id');

        $batches = [];
        $totalOptimal = 0;
        $totalBiasa = 0;
        $totalPermintaan = 0;
        $semuaWaktu = [];

        foreach ($perBatch as $kode => $baris) {
            $pertama = $baris->first();
            $optimal = (int) $pertama->jarak_optimal_m;
            $biasa = (int) $pertama->jarak_tanpa_optimasi_m;
            $waktu = $baris->pluck('waktu_respons_detik')->filter(fn ($v) => $v !== null)->map(fn ($v) => (int) $v);

            $batches[] = [
                'kode' => $kode,
                'kurir' => $namaKurir[$pertama->kurir_id] ?? '-',
                'jumlah' => $baris->count(),
                'selesai' => $waktu->count(),
                'optimal' => $optimal,
                'biasa' => $biasa,
                'hemat' => $biasa - $optimal,
                'persen' => $biasa > 0 ? round(($biasa - $optimal) / $biasa * 100, 1) : 0,
                'rata_respons' => $waktu->isNotEmpty() ? $this->durasi((int) round($waktu->avg())) : '-',
                'dibuat' => $pertama->created_at,
            ];

            $totalOptimal += $optimal;
            $totalBiasa += $biasa;
            $totalPermintaan += $baris->count();
            $semuaWaktu = array_merge($semuaWaktu, $waktu->all());
        }

        return [
            'batches' => $batches,
            'ringkasan' => [
                'batch' => count($batches),
                'permintaan' => $totalPermintaan,
                'optimal' => $totalOptimal,
                'biasa' => $totalBiasa,
                'hemat' => $totalBiasa - $totalOptimal,
                'persen' => $totalBiasa > 0 ? round(($totalBiasa - $totalOptimal) / $totalBiasa * 100, 1) : 0,
                'rata_respons' => $semuaWaktu ? $this->durasi((int) round(array_sum($semuaWaktu) / count($semuaWaktu))) : '-',
            ],
        ];
    }

    private function durasi(int $detik): string
    {
        $menit = intdiv($detik, 60);
        $sisa = $detik % 60;
        return $menit > 0 ? "{$menit} mnt {$sisa} dtk" : "{$sisa} dtk";
    }
}
