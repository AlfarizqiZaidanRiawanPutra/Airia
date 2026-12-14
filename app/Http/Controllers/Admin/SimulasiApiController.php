<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class SimulasiApiController extends Controller
{
    /** Jalankan satu putaran airia:simulasi (dipanggil berulang oleh tombol di dasbor). */
    public function putaran(Request $request): JsonResponse
    {
        // Kunci supaya dua tab tidak menjalankan putaran bersamaan.
        $kunci = Cache::lock('airia:simulasi', 30);
        if (! $kunci->get()) {
            return response()->json(['ok' => true, 'dilewati' => true]);
        }

        try {
            $kode = Artisan::call('airia:simulasi', [
                '--sekali' => true,
                '--acak-awal' => $request->boolean('acak_awal'),
            ]);

            return response()->json(
                ['ok' => $kode === 0, 'pesan' => trim(Artisan::output())],
                $kode === 0 ? 200 : 422
            );
        } finally {
            $kunci->release();
        }
    }

    /** Kembalikan semua rumah ke hijau dan kosongkan antrean serta tugas. */
    public function reset(): JsonResponse
    {
        abort_unless(config('airia.simulasi'), 403, 'Simulasi nonaktif.');

        // Tunggu putaran yang sedang berjalan selesai dulu.
        Cache::lock('airia:simulasi', 30)->block(10, function () {
            Artisan::call('airia:reset-demo');
            Cache::forget('airia.simulasi.state');
        });

        return response()->json(['ok' => true]);
    }
}
