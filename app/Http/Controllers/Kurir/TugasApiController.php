<?php

namespace App\Http\Controllers\Kurir;

use App\Http\Controllers\Controller;
use App\Models\Titik;
use App\Models\TugasAntar;
use App\Services\AntreanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TugasApiController extends Controller
{
        /** Kurir menekan "Mulai antar". Setelah ini Undo tidak bisa lagi membatalkan penugasan tersebut. */
    public function mulai(Request $request, AntreanService $s): JsonResponse
    {
        $hasil = $s->mulaiAntar((int) $request->user()->id);

        return response()->json($hasil, $hasil['ok'] ? 200 : 422);
    }
    
    /** Kurir tiba di rumah tujuan: tugas harus yang paling depan di daftar (Linked List). */
    public function tiba(Request $request, TugasAntar $tugas, AntreanService $s): JsonResponse
    {
        $kurirId = (int) $request->user()->id;
        abort_unless((int) $tugas->kurir_id === $kurirId, 403);

        $depan = $s->daftarTugas($kurirId)->get(0);
        if (! $depan || (int) $depan->id !== (int) $tugas->id) {
            return response()->json(['ok' => false, 'pesan' => 'Selesaikan tugas sesuai urutan rute.'], 409);
        }

        if (! $s->selesai($tugas->id, $kurirId)) {
            return response()->json(['ok' => false, 'pesan' => 'Tugas tidak dapat diselesaikan.'], 422);
        }

        $sisa = $s->daftarTugas($kurirId);
        $berikutnya = $sisa->get(0);
        $titikRumah = Titik::whereNotNull('rumah_id')->pluck('id', 'rumah_id');

        return response()->json([
            'ok' => true,
            'sisa_tugas' => $sisa->count(),
            'titik_berikutnya' => $berikutnya ? ($titikRumah[$berikutnya->permintaan->galon->rumah_id] ?? null) : null,
            'selesai_semua' => $sisa->count() === 0,
        ]);
    }
}