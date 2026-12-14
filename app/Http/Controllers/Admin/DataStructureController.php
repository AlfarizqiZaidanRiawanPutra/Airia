<?php

namespace App\Http\Controllers\Admin;

use App\DataStructures\Graph;
use App\DataStructures\TreeNode;
use App\Http\Controllers\Controller;
use App\Models\Jalur;
use App\Models\Rumah;
use App\Models\Titik;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\AntreanService;
use Illuminate\Http\Request;

class DataStructureController extends Controller
{
    private const LEBAR = 760;
    private const TINGGI = 520;

    public function index(Request $request, AntreanService $antrean)
    {
        $request->validate([
            'dari' => ['nullable', 'integer', 'exists:titiks,id'],
            'ke' => ['nullable', 'integer', 'exists:titiks,id'],
        ]);

        $kurirs = User::where('role', 'kurir')->orderBy('id')->get();

        return view('admin.data-structures', [
            'antrean' => $antrean->antrean()->toArray(),
            'kurirs' => $kurirs,
            'tugasPerKurir' => $kurirs->mapWithKeys(
                fn ($k) => [$k->id => $antrean->daftarTugas($k->id)->toArray()]
            ),
            'riwayat' => $antrean->riwayat()->toArray(),
            ...$this->bangunPohon(),
            ...$this->bangunGraf($request),
        ]);
    }

    /** Tree: wilayah RT > gang > rumah, lengkap dengan jumlah galon kritis per node. */
    private function bangunPohon(): array
    {
        $wilayahs = Wilayah::orderBy('id')->get();
        $rumahPerWilayah = Rumah::with('galon')->get()->keyBy('wilayah_id');

        $node = [];
        foreach ($wilayahs as $w) {
            $data = ['tipe' => $w->tipe, 'level' => null, 'kritis' => 0];
            if ($w->tipe === 'rumah') {
                $galon = $rumahPerWilayah->get($w->id)?->galon;
                if ($galon) {
                    $data['level'] = (int) $galon->level;
                    $data['kritis'] = $galon->level <= $galon->ambang ? 1 : 0;
                }
            }
            $node[$w->id] = new TreeNode($w->id, $w->nama, $data);
        }

        $akar = [];
        foreach ($wilayahs as $w) {
            if ($w->parent_id && isset($node[$w->parent_id])) {
                $node[$w->parent_id]->addChild($node[$w->id]);
            } else {
                $akar[] = $node[$w->id];
            }
        }

        return [
            'pohon' => array_map(fn (TreeNode $a) => $this->nodeKeArray($a), $akar),
            'tinggiPohon' => $akar ? max(array_map(fn (TreeNode $a) => $a->height(), $akar)) : 0,
        ];
    }

    private function nodeKeArray(TreeNode $n): array
    {
        return [
            'label' => $n->label,
            'tipe' => $n->data['tipe'],
            'level' => $n->data['level'],
            // sum() rekursif: jumlah galon kritis di node ini + semua keturunannya
            'kritis' => $n->sum(fn (TreeNode $x) => $x->data['kritis'] ?? 0),
            'children' => array_map(fn (TreeNode $c) => $this->nodeKeArray($c), $n->children()),
        ];
    }

    /** Graph: simpul = titik, sisi = jalur. Opsional hitung Dijkstra dari ?dari=&ke= */
    private function bangunGraf(Request $request): array
    {
        $titiks = Titik::orderBy('id')->get();
        $jalurs = Jalur::orderBy('id')->get();

        $graph = new Graph();
        foreach ($titiks as $t) {
            $graph->addNode($t->id);
        }
        foreach ($jalurs as $j) {
            $graph->addEdge($j->dari_id, $j->ke_id, $j->jarak_m);
        }

        $hasil = null;
        $dari = $request->filled('dari') ? (int) $request->input('dari') : null;
        $ke = $request->filled('ke') ? (int) $request->input('ke') : null;
        if ($dari !== null && $ke !== null) {
            $hasil = $graph->dijkstra($dari, $ke);
        }

        $jalurDipilih = $hasil['path'] ?? [];
        $sisiDipilih = [];
        for ($i = 0; $i < count($jalurDipilih) - 1; $i++) {
            $a = $jalurDipilih[$i];
            $b = $jalurDipilih[$i + 1];
            $sisiDipilih[min($a, $b) . '-' . max($a, $b)] = true;
        }

        $pos = $this->tataLetak($titiks);

        $simpul = [];
        foreach ($titiks as $t) {
            $simpul[] = [
                'id' => $t->id,
                'nama' => $t->nama,
                'tipe' => $t->tipe,
                'x' => $pos[$t->id][0],
                'y' => $pos[$t->id][1],
                'dipilih' => in_array($t->id, $jalurDipilih, true),
            ];
        }

        $sisi = [];
        foreach ($jalurs as $j) {
            if (! isset($pos[$j->dari_id], $pos[$j->ke_id])) {
                continue;
            }
            $sisi[] = [
                'x1' => $pos[$j->dari_id][0],
                'y1' => $pos[$j->dari_id][1],
                'x2' => $pos[$j->ke_id][0],
                'y2' => $pos[$j->ke_id][1],
                'jarak' => $j->jarak_m,
                'dipilih' => isset($sisiDipilih[min($j->dari_id, $j->ke_id) . '-' . max($j->dari_id, $j->ke_id)]),
            ];
        }

        return [
            'titiks' => $titiks,
            'simpul' => $simpul,
            'sisi' => $sisi,
            'dari' => $dari,
            'ke' => $ke,
            'hasilDijkstra' => $hasil,
            'namaTitik' => $titiks->pluck('nama', 'id')->all(),
            'lebar' => self::LEBAR,
            'tinggi' => self::TINGGI,
        ];
    }

    /**
     * Posisi tiap titik di kanvas SVG: [id => [x, y]].
     * Pakai lat/lng bila SEMUA titik sudah punya koordinat; kalau belum, depot di tengah
     * dan titik lain di lingkaran.
     */
    private function tataLetak($titiks): array
    {
        $pad = 50;
        $pos = [];

        $adaKoordinat = $titiks->isNotEmpty()
            && $titiks->every(fn ($t) => $t->lat !== null && $t->lng !== null);

        if ($adaKoordinat) {
            $lat = $titiks->pluck('lat')->map(fn ($v) => (float) $v);
            $lng = $titiks->pluck('lng')->map(fn ($v) => (float) $v);
            $rentangLat = max($lat->max() - $lat->min(), 1e-9);
            $rentangLng = max($lng->max() - $lng->min(), 1e-9);

            foreach ($titiks as $t) {
                $x = $pad + (((float) $t->lng - $lng->min()) / $rentangLng) * (self::LEBAR - 2 * $pad);
                $y = $pad + (($lat->max() - (float) $t->lat) / $rentangLat) * (self::TINGGI - 2 * $pad);
                $pos[$t->id] = [round($x, 1), round($y, 1)];
            }
            return $pos;
        }

        $cx = self::LEBAR / 2;
        $cy = self::TINGGI / 2;
        $radius = min(self::LEBAR, self::TINGGI) / 2 - $pad;

        $pusat = $titiks->firstWhere('tipe', 'depot');
        if ($pusat) {
            $pos[$pusat->id] = [$cx, $cy];
        }

        $lain = $titiks->filter(fn ($t) => ! $pusat || $t->id !== $pusat->id)->values();
        $n = max($lain->count(), 1);
        foreach ($lain as $i => $t) {
            $sudut = -M_PI / 2 + 2 * M_PI * $i / $n;
            $pos[$t->id] = [round($cx + $radius * cos($sudut), 1), round($cy + $radius * sin($sudut), 1)];
        }

        return $pos;
    }
}
