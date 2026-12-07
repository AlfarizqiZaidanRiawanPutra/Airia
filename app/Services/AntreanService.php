<?php

namespace App\Services;

use App\DataStructures\DoublyLinkedList;
use App\DataStructures\PriorityQueue;
use App\DataStructures\Stack;
use App\Models\Permintaan;
use App\Models\RiwayatAktivitas;
use App\Models\TugasAntar;
use Illuminate\Support\Facades\DB;

class AntreanService
{
    /** Queue: muat permintaan 'menunggu' ke PriorityQueue. */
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

    /** Linked List: muat tugas aktif satu kurir, diurutkan lewat next_id. */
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

    public function tugaskan(int $kurirId, int $adminId): ?TugasAntar
    {
        return DB::transaction(function () use ($kurirId, $adminId) {
            $permintaan = $this->antrean()->dequeue();
            if (! $permintaan) {
                return null;
            }

            $tugas = TugasAntar::create([
                'permintaan_id' => $permintaan->id,
                'kurir_id' => $kurirId,
            ]);

            $list = $this->daftarTugas($kurirId);
            $list->append($tugas);
            $this->simpanUrutan($list);

            $permintaan->update(['status' => 'ditugaskan']);

            RiwayatAktivitas::create([
                'user_id' => $adminId,
                'aksi' => 'tugaskan',
                'data' => [
                    'tugas_id' => $tugas->id,
                    'permintaan_id' => $permintaan->id,
                    'kurir_id' => $kurirId,
                ],
            ]);

            return $tugas;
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
            $tugas = TugasAntar::find($data['tugas_id']);
            $pesan = 'Penugasan dibatalkan, permintaan kembali ke antrean.';

            if ($tugas && $tugas->status === 'ditugaskan') {
                $list = $this->daftarTugas($tugas->kurir_id);
                $idx = $list->search(fn ($t) => $t->id === $tugas->id);
                if ($idx !== null) {
                    $list->removeAt($idx);
                    $this->simpanUrutan($list);
                }
                $tugas->delete();
                Permintaan::whereKey($data['permintaan_id'])->update(['status' => 'menunggu']);
            } else {
                $pesan = 'Aktivitas dibuang dari riwayat, tetapi tugasnya sudah diproses kurir sehingga tidak bisa dibatalkan.';
            }

            $aksi->delete();
            return $pesan;
        });
    }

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

            $tugas->update(['status' => 'selesai', 'prev_id' => null, 'next_id' => null]);
            $tugas->permintaan->update(['status' => 'selesai', 'waktu_selesai' => now()]);
            $tugas->permintaan->galon->update(['level' => 100, 'status' => 'aman']);
            return true;
        });
    }
}