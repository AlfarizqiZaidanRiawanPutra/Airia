<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Titik;
use App\Services\AntreanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenugasanApiController extends Controller
{
    /** Isi antrean (urut prioritas) dan apakah Undo tersedia. */
    public function antrean(AntreanService $s): JsonResponse
    {
        $titikRumah = Titik::whereNotNull('rumah_id')->pluck('id', 'rumah_id');

        $antrean = array_map(fn ($p) => [
            'permintaan_id' => $p->id,
            'galon_id' => $p->galon_id,
            'titik_id' => $titikRumah[$p->galon->rumah_id] ?? null,
            'alamat' => $p->galon->rumah->alamat,
            'level' => $p->galon->level,
            'prioritas' => $p->prioritas,
            'alasan_prioritas' => $p->alasan_prioritas,
            'waktu_masuk' => $p->waktu_masuk?->toIso8601String(),
        ], $s->antrean()->toArray());

        return response()->json([
            'antrean' => $antrean,
            'bisa_undo' => ! $s->riwayat()->isEmpty(),
        ]);
    }

    /** Tugaskan beberapa permintaan ke satu kurir (rute disusun lewat Graph). */
    public function tugaskan(Request $request, AntreanService $s): JsonResponse
    {
        $data = $request->validate([
            'kurir_id' => ['required', Rule::exists('users', 'id')->where('role', 'kurir')],
            'permintaan_ids' => ['required', 'array', 'min:1'],
            'permintaan_ids.*' => ['integer'],
        ]);

        $hasil = $s->tugaskan(
            (int) $data['kurir_id'],
            $request->user()->id,
            array_map('intval', $data['permintaan_ids'])
        );

        return response()->json($hasil, $hasil['ok'] ? 200 : 422);
    }

    /** Batalkan aktivitas terakhir (pop dari Stack). */
    public function undo(AntreanService $s): JsonResponse
    {
        return response()->json(['ok' => true, 'pesan' => $s->undo()]);
    }
}