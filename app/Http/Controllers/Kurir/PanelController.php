<?php

namespace App\Http\Controllers\Kurir;

use App\Http\Controllers\Controller;
use App\Models\TugasAntar;
use App\Services\AntreanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    /** Halaman Tugas (data awal ikut dikirim agar langsung tampil). */
    public function tugas(Request $request, AntreanService $s)
    {
        return view('kurir.tugas', ['awal' => $this->susun($request, $s)]);
    }

    /** Data yang sama dalam bentuk JSON, dipakai untuk memuat ulang tanpa refresh halaman. */
    public function data(Request $request, AntreanService $s): JsonResponse
    {
        return response()->json($this->susun($request, $s));
    }

    private function susun(Request $request, AntreanService $s): array
    {
        $kurirId = (int) $request->user()->id;

        // Tugas aktif kurir ini, sudah berurutan sesuai rute (Linked List).
        $aktif = $s->daftarTugas($kurirId)->toArray();

        // Progres: tugas yang sudah selesai pada batch penugasan yang sama dengan tugas aktif.
        $kode = collect($aktif)->pluck('batch_kode')->filter()->unique()->values();
        $selesaiBatch = $kode->isEmpty()
            ? 0
            : TugasAntar::where('kurir_id', $kurirId)
                ->where('status', 'selesai')
                ->whereIn('batch_kode', $kode)
                ->count();

        // Untuk membedakan "Semua selesai" dari "Belum ada tugas".
        $selesaiHariIni = TugasAntar::where('kurir_id', $kurirId)
            ->where('status', 'selesai')
            ->where('updated_at', '>=', now('Asia/Jakarta')->startOfDay()->utc())
            ->count();

        $tugas = array_map(function ($t) {
            $rumah = $t->permintaan->galon->rumah;

            return [
                'id' => $t->id,
                'alamat' => $rumah->alamat,
                'rentan' => (bool) $rumah->rentan,
                'alasan' => $rumah->alasanPrioritas(),
                'status' => $t->status, // 'ditugaskan' (belum mulai) atau 'diantar'
            ];
        }, $aktif);

        return [
            'tugas' => array_values($tugas),
            'selesai' => $selesaiBatch,
            'total' => count($tugas) + $selesaiBatch,
            'selesai_hari_ini' => $selesaiHariIni,
        ];
    }
}