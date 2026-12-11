<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Galon;
use App\Models\Rumah;
use App\Services\SensorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GalonController extends Controller
{
    /** Admin (God Mode): ubah level galon rumah mana pun. */
    public function adminLevel(Request $request, Galon $galon, SensorService $sensor): JsonResponse
    {
        return $this->terapkan($request, $galon, $sensor);
    }

    /** Warga: ubah level galon rumahnya sendiri. */
    public function wargaLevel(Request $request, SensorService $sensor): JsonResponse
    {
        $rumah = Rumah::where('user_id', $request->user()->id)->first();
        $galon = $rumah?->galon;
        abort_unless($galon, 404, 'Galon untuk akun ini tidak ditemukan.');

        return $this->terapkan($request, $galon, $sensor);
    }

    private function terapkan(Request $request, Galon $galon, SensorService $sensor): JsonResponse
    {
        $data = $request->validate([
            'level' => ['required', 'integer', 'between:0,100'],
        ]);

        $baru = $sensor->terima($galon->loadMissing('rumah'), (int) $data['level']);
        $galon->refresh();

        return response()->json([
            'ok' => true,
            'galon_id' => $galon->id,
            'level' => $galon->level,
            'status' => $galon->status,
            'permintaan_baru' => $baru !== null,
            'prioritas' => $baru?->prioritas,
            'alasan_prioritas' => $baru?->alasan_prioritas,
        ]);
    }
}