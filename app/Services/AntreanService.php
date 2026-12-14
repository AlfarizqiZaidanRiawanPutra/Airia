<?php

namespace App\Services;

use App\DataStructures\DoublyLinkedList;
use App\DataStructures\Graph;
use App\DataStructures\PriorityQueue;
use App\DataStructures\Stack;
use App\Models\Jalur;
use App\Models\MetrikPengantaran;
use App\Models\Permintaan;
use App\Models\RiwayatAktivitas;
use App\Models\Titik;
use App\Models\TugasAntar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AntreanService
{
    /** Queue: muat permintaan 'menunggu' ke PriorityQueue (skor besar didahulukan, lalu waktu masuk). */
    public function antrean(): PriorityQueue
    {
        $q = new PriorityQueue();
        Permintaan::with('galon.rumah')
            ->where('status', 'menunggu')
            ->orderBy('waktu_masuk')
            ->orderBy('id')
            ->get()
            ->each(fn ($p) => $q->enqueue($p, $p->prioritas));

        return $q;
    }

    /** Linked List: muat tugas aktif satu kurir, diurutkan lewat prev_id dan next_id. */
    public function daftarTugas(int $kurirId): DoublyLinkedList
    {
        $rows = TugasAntar::with('permintaan.galon.rumah')
            ->where('kurir_id', $kurirId)
            ->whereIn('status', ['ditugaskan', 'diantar'])
            ->get()
            ->keyBy('id');

        $list = new DoublyLinkedList();
        $cur = $rows->first(fn ($r) => $r->prev_id === null);
        while ($cur) {
            $list->append($cur);
            $cur = $cur->next_id ? $rows->get($cur->next_id) : null;
        }

        return $list;
    }

    /** Stack: muat riwayat aktivitas, yang terakhir berada di atas. */
    public function riwayat(): Stack
    {
        $s = new Stack();
        RiwayatAktivitas::orderBy('id')->get()->each(fn ($r) => $s->push($r));

        return $s;
    }

    /** Graph: peta jalan dari tabel titiks dan jalurs. Id simpul = id titik. */
    public function graph(): Graph
    {
        $g = new Graph();
        Titik::all()->each(fn ($t) => $g->addNode($t->id));
        Jalur::all()->each(fn ($j) => $g->addEdge($j->dari_id, $j->ke_id, $j->jarak_m));

        return $g;
    }

    /** Tulis ulang prev_id dan next_id sesuai urutan isi list. */
    private function simpanUrutan(DoublyLinkedList $list): void
    {
        $items = $list->toArray();
        foreach ($items as $i => $t) {
            $t->prev_id = isset($items[$i - 1]) ? $items[$i - 1]->id : null;
            $t->next_id = isset($items[$i + 1]) ? $items[$i + 1]->id : null;
            $t->save();
        }
    }

    /**
     * Tugaskan beberapa permintaan sekaligus ke satu kurir.
     * Urutan kunjungan disusun lewat Graph (Dijkstra dari Depot, kembali ke Depot).
     *
     * @param  int[]  $permintaanIds
     */
    public function tugaskan(int $kurirId, int $adminId, array $permintaanIds): array
    {
        return DB::transaction(function () use ($kurirId, $adminId, $permintaanIds) {
            // 1) Queue: keluarkan permintaan sesuai prioritas, ambil yang dipilih admin.
            //    Urutan keluarnya = urutan antrean (pembanding "tanpa optimasi").
            $q = $this->antrean();
            $terpilih = [];
            while (! $q->isEmpty()) {
                $p = $q->dequeue();
                if (in_array($p->id, $permintaanIds, true)) {
                    $terpilih[] = $p;
                }
            }
            if (count($terpilih) === 0) {
                return ['ok' => false, 'pesan' => 'Tidak ada permintaan valid yang dipilih.'];
            }

            // 2) Graph: depot dan titik tiap rumah
            $depot = Titik::where('tipe', 'depot')->value('id');
            if (! $depot) {
                return ['ok' => false, 'pesan' => 'Titik depot belum ada di peta.'];
            }
            $titikRumah = Titik::whereNotNull('rumah_id')->pluck('id', 'rumah_id');
            $titikPer = [];
            foreach ($terpilih as $p) {
                $tid = $titikRumah[$p->galon->rumah_id] ?? null;
                if (! $tid) {
                    return ['ok' => false, 'pesan' => "Rumah {$p->galon->rumah->alamat} belum punya titik di peta."];
                }
                $titikPer[$p->id] = $tid;
            }

            // 3) Urutan kunjungan: tujuan terdekat berikutnya (Dijkstra), dibandingkan dengan urutan antrean.
            //    Dipakai yang lebih pendek, karena nearest neighbor adalah heuristik (bukan TSP optimal).
            $graph = $this->graph();
            $urutanAntrean = array_values($titikPer);
            $nn = $graph->nearestNeighborRoute($depot, $urutanAntrean);
            if (count($nn['urutan']) !== count($urutanAntrean)) {
                return ['ok' => false, 'pesan' => 'Ada rumah yang tidak terjangkau dari depot lewat jalan yang tersedia.'];
            }
            $optimal = $graph->rute($depot, $nn['urutan']);
            $biasa = $graph->rute($depot, $urutanAntrean);
            if ($optimal === null || $biasa === null) {
                return ['ok' => false, 'pesan' => 'Rute tidak dapat dihitung.'];
            }
            if ($optimal['total'] > $biasa['total']) {
                $optimal = $biasa;
            }

            // 4) Snapshot untuk Undo: urutan tugas kurir sebelum penugasan ini
            $list = $this->daftarTugas($kurirId);
            $urutanSebelumnya = array_map(fn ($t) => $t->id, $list->toArray());

            // 5) Linked List: tambahkan tugas mengikuti urutan rute
            $batch = 'B' . now()->format('ymdHis') . '-' . Str::upper(Str::random(3));
            $permPerTitik = array_flip($titikPer);
            $tugasBaru = [];
            foreach ($optimal['ruas'] as $ruas) {
                if ($ruas['ke'] === $depot) {
                    continue; // ruas terakhir: kembali ke depot, bukan tugas
                }
                $tugas = TugasAntar::create([
                    'permintaan_id' => $permPerTitik[$ruas['ke']],
                    'kurir_id' => $kurirId,
                    'batch_kode' => $batch,
                    'jarak_m' => $ruas['jarak'],
                    'jalur_json' => $ruas['jalur'],
                ]);
                $list->append($tugas);
                $tugasBaru[] = $tugas;
            }
            $this->simpanUrutan($list);

            // 6) Status, metrik, dan riwayat (Stack)
            foreach ($terpilih as $p) {
                $p->update(['status' => 'ditugaskan']);
                MetrikPengantaran::create([
                    'permintaan_id' => $p->id,
                    'kurir_id' => $kurirId,
                    'batch_kode' => $batch,
                    'jarak_optimal_m' => $optimal['total'],
                    'jarak_tanpa_optimasi_m' => $biasa['total'],
                ]);
            }

            RiwayatAktivitas::create([
                'user_id' => $adminId,
                'aksi' => 'tugaskan',
                'data' => [
                    'batch_kode' => $batch,
                    'kurir_id' => $kurirId,
                    'permintaan_ids' => array_map(fn ($p) => $p->id, $terpilih),
                    'tugas_ids' => array_map(fn ($t) => $t->id, $tugasBaru),
                    'urutan_sebelumnya' => $urutanSebelumnya,
                ],
            ]);

            $hemat = $biasa['total'] - $optimal['total'];

            return [
                'ok' => true,
                'batch' => $batch,
                'jumlah' => count($tugasBaru),
                'jarak_optimal_m' => $optimal['total'],
                'jarak_tanpa_optimasi_m' => $biasa['total'],
                'pesan' => "Batch $batch: " . count($tugasBaru) . " tugas ditugaskan. Rute {$optimal['total']} m "
                    . "(tanpa optimasi {$biasa['total']} m, hemat $hemat m).",
            ];
        });
    }

    /** Undo: pop aksi terakhir dari Stack. Kembalikan pesan hasilnya. */
    public function undo(): string
    {
        return DB::transaction(function () {
            $aksi = $this->riwayat()->pop();
            if (! $aksi) {
                return 'Tidak ada aktivitas yang bisa dibatalkan.';
            }

            $data = $aksi->data;
            $tugasIds = $data['tugas_ids'] ?? [];
            $tugas = TugasAntar::whereIn('id', $tugasIds)->get();
            $bisaDibatalkan = $tugas->count() === count($tugasIds)
                && $tugas->every(fn ($t) => $t->status === 'ditugaskan');

            if (! $bisaDibatalkan) {
                $aksi->delete();

                return 'Aktivitas dibuang dari riwayat, tetapi sebagian tugas sudah diproses kurir sehingga tidak bisa dibatalkan.';
            }

            // Hapus tugas batch ini, lalu pulihkan urutan sebelumnya dari snapshot
            TugasAntar::whereIn('id', $tugasIds)->delete();
            MetrikPengantaran::whereIn('permintaan_id', $data['permintaan_ids'] ?? [])->delete();
            Permintaan::whereIn('id', $data['permintaan_ids'] ?? [])->update(['status' => 'menunggu']);

            $sisa = TugasAntar::whereIn('id', $data['urutan_sebelumnya'] ?? [])->get()->keyBy('id');
            $list = new DoublyLinkedList();
            foreach ($data['urutan_sebelumnya'] ?? [] as $id) {
                if ($sisa->has($id)) {
                    $list->append($sisa->get($id));
                }
            }
            $this->simpanUrutan($list);

            $aksi->delete();

            return 'Penugasan batch ' . ($data['batch_kode'] ?? '') . ' dibatalkan, permintaan kembali ke antrean.';
        });
    }

    /** Kurir tiba dan selesai di satu rumah. */
    public function selesai(int $tugasId, int $kurirId): bool
    {
        return DB::transaction(function () use ($tugasId, $kurirId) {
            $tugas = TugasAntar::with('permintaan.galon')
                ->where('id', $tugasId)
                ->where('kurir_id', $kurirId)
                ->first();
            if (! $tugas || $tugas->status === 'selesai') {
                return false;
            }

            $list = $this->daftarTugas($kurirId);
            $idx = $list->search(fn ($t) => $t->id === $tugas->id);
            if ($idx !== null) {
                $list->removeAt($idx);
                $this->simpanUrutan($list);
            }

            $sekarang = now();
            $tugas->update(['status' => 'selesai', 'prev_id' => null, 'next_id' => null]);
            $tugas->permintaan->update(['status' => 'selesai', 'waktu_selesai' => $sekarang]);
            $tugas->permintaan->galon->update(['level' => 100, 'status' => 'aman']);

            MetrikPengantaran::where('permintaan_id', $tugas->permintaan_id)->update([
                'waktu_respons_detik' => (int) round(abs($tugas->permintaan->waktu_masuk->diffInSeconds($sekarang))),
            ]);

            return true;
        });
    }

        /** Kurir menekan "Mulai antar": semua tugas yang menunggu menjadi 'diantar' dan galon tujuan berstatus 'diantar'. */
    public function mulaiAntar(int $kurirId): array
    {
        return DB::transaction(function () use ($kurirId) {
            $tugas = TugasAntar::with('permintaan.galon')
                ->where('kurir_id', $kurirId)
                ->where('status', 'ditugaskan')
                ->get();

            if ($tugas->isEmpty()) {
                return ['ok' => false, 'pesan' => 'Tidak ada tugas yang menunggu untuk dimulai.'];
            }

            foreach ($tugas as $t) {
                $t->update(['status' => 'diantar']);
                $t->permintaan->galon->update(['status' => 'diantar']);
            }

            return ['ok' => true, 'jumlah' => $tugas->count(), 'pesan' => 'Pengantaran dimulai.'];
        });
    }
}