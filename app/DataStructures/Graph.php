<?php

namespace App\DataStructures;

class Graph
{
    /** Adjacency list: [simpul => [tetangga => jarak]] */
    private array $adj = [];

    public function addNode(int $id): void
    {
        $this->adj[$id] ??= [];
    }

    /** Jalan dua arah. */
    public function addEdge(int $a, int $b, int $jarak): void
    {
        $this->addNode($a);
        $this->addNode($b);
        $this->adj[$a][$b] = $jarak;
        $this->adj[$b][$a] = $jarak;
    }

    public function nodes(): array
    {
        return array_keys($this->adj);
    }

    public function neighbors(int $id): array
    {
        return $this->adj[$id] ?? [];
    }

    /** Jalur terpendek. Kembalikan ['path' => [...], 'distance' => int] atau null. */
    public function dijkstra(int $from, int $to): ?array
    {
        if (!isset($this->adj[$from]) || !isset($this->adj[$to])) {
            return null;
        }

        $dist = [];
        $prev = [];
        $visited = [];
        foreach (array_keys($this->adj) as $n) {
            $dist[$n] = PHP_INT_MAX;
            $prev[$n] = null;
        }
        $dist[$from] = 0;

        while (true) {
            $u = null;
            $min = PHP_INT_MAX;
            foreach ($dist as $n => $d) {
                if (!isset($visited[$n]) && $d < $min) {
                    $min = $d;
                    $u = $n;
                }
            }
            if ($u === null || $u === $to) {
                break;
            }
            $visited[$u] = true;
            foreach ($this->adj[$u] as $v => $w) {
                if (isset($visited[$v])) {
                    continue;
                }
                $alt = $dist[$u] + $w;
                if ($alt < $dist[$v]) {
                    $dist[$v] = $alt;
                    $prev[$v] = $u;
                }
            }
        }

        if ($dist[$to] === PHP_INT_MAX) {
            return null;
        }

        $path = [];
        for ($n = $to; $n !== null; $n = $prev[$n]) {
            array_unshift($path, $n);
        }
        return ['path' => $path, 'distance' => $dist[$to]];
    }

    /**
     * Urutan antar: selalu ke tujuan terdekat berikutnya (nearest neighbor).
     * Kembalikan ['urutan' => [...], 'jalur' => [...], 'total' => int].
     */
    public function nearestNeighborRoute(int $depot, array $targets): array
    {
        $sisa = array_values(array_unique($targets));
        $sekarang = $depot;
        $urutan = [];
        $jalur = [$depot];
        $total = 0;

        while (count($sisa) > 0) {
            $terbaik = null;
            $idx = null;
            foreach ($sisa as $i => $tujuan) {
                $r = $this->dijkstra($sekarang, $tujuan);
                if ($r !== null && ($terbaik === null || $r['distance'] < $terbaik['distance'])) {
                    $terbaik = $r;
                    $idx = $i;
                }
            }
            if ($terbaik === null) {
                break;
            }
            $urutan[] = $sisa[$idx];
            $jalur = array_merge($jalur, array_slice($terbaik['path'], 1));
            $total += $terbaik['distance'];
            $sekarang = $sisa[$idx];
            unset($sisa[$idx]);
        }

        return ['urutan' => $urutan, 'jalur' => $jalur, 'total' => $total];
    }

        /**
     * Rute berurutan: Depot -> tujuan 1 -> tujuan 2 -> ... (kembali ke Depot bila $kembali).
     * Tiap ruas memakai Dijkstra. Kembalikan null jika ada ruas yang tidak terjangkau.
     * Hasil: ['jalur' => [semua simpul berurutan], 'total' => int,
     *         'ruas' => [['ke' => id, 'jarak' => int, 'jalur' => [...]], ...]]
     */
    public function rute(int $depot, array $urutan, bool $kembali = true): ?array
    {
        $tujuanList = $kembali ? array_merge($urutan, [$depot]) : $urutan;
        $sekarang = $depot;
        $jalur = [$depot];
        $total = 0;
        $ruas = [];

        foreach ($tujuanList as $tujuan) {
            $r = $this->dijkstra($sekarang, $tujuan);
            if ($r === null) {
                return null;
            }
            $ruas[] = ['ke' => $tujuan, 'jarak' => $r['distance'], 'jalur' => $r['path']];
            $jalur = array_merge($jalur, array_slice($r['path'], 1));
            $total += $r['distance'];
            $sekarang = $tujuan;
        }

        return ['jalur' => $jalur, 'total' => $total, 'ruas' => $ruas];
    }
}