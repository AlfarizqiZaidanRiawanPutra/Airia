<?php

namespace App\Http\Controllers;

use App\Models\TugasAntar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PosisiKurirController extends Controller
{
    /** Kurir melaporkan ruas yang baru mulai ditempuh: daftar titik dan kecepatannya. */
    public function simpan(Request $request): JsonResponse
    {
        $ruas = $request->validate([
            'titik' => ['required', 'array', 'min:1', 'max:200'],
            'titik.*' => ['array', 'size:2'],
            'titik.*.*' => ['numeric'],
            'mps' => ['required', 'numeric', 'between:0,100'],
        ]);

        Cache::put('airia.posisi.' . $request->user()->id, $ruas + ['mulai' => microtime(true)], now()->addMinutes(10));

        return response()->json(['ok' => true]);
    }

    /** Warga hanya melihat posisi kurir yang sedang mengantar ke rumahnya sendiri. */
    public function warga(Request $request): JsonResponse
    {
        $tugas = TugasAntar::where('status', 'diantar')
            ->whereHas('permintaan.galon.rumah', fn ($q) => $q->where('user_id', $request->user()->id))
            ->first();

        $ruas = $tugas ? Cache::get('airia.posisi.' . $tugas->kurir_id) : null;
        if ($ruas) {
            $ruas['umur'] = microtime(true) - $ruas['mulai'];
        }

        return response()->json(['ruas' => $ruas]);
    }
}
