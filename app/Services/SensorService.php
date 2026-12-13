<?php

namespace App\Services;

use App\Models\Galon;
use App\Models\Permintaan;
use Illuminate\Support\Facades\DB;

class SensorService
{
    /**
     * Terima level terbaru sebuah galon.
     * Kembalikan Permintaan baru kalau terbentuk, atau null.
     */
    public function terima(Galon $galon, int $level): ?Permintaan
    {
        return DB::transaction(function () use ($galon, $level) {
            $galon->level = $level;

            $sudahAda = Permintaan::where('galon_id', $galon->id)
                ->whereIn('status', ['menunggu', 'ditugaskan'])
                ->exists();

            $baru = null;
            if ($level <= $galon->ambang && ! $sudahAda) {
                $rumah = $galon->rumah;
                $baru = Permintaan::create([
                    'galon_id'         => $galon->id,
                    'prioritas'        => $rumah->skorPrioritas(),
                    'alasan_prioritas' => $rumah->alasanPrioritas(),
                    'waktu_masuk'      => now(),
                    
                ]);
                $sudahAda = true;
            }

            $galon->status = $sudahAda ? ($galon->status === 'diantar' ? 'diantar' : 'dalam_antrean') : 'aman';
            $galon->save();

            return $baru;
        });
    }
}