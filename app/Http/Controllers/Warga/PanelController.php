<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\Permintaan;
use App\Models\Rumah;
use App\Models\TugasAntar;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    /** Rumah milik warga yang login, lengkap dengan galonnya. */
    private function rumahSaya(Request $request): Rumah
    {
        $rumah = Rumah::with('galon')->where('user_id', $request->user()->id)->first();
        abort_unless($rumah && $rumah->galon, 404, 'Galon untuk akun ini tidak ditemukan.');

        return $rumah;
    }

    public function beranda(Request $request)
    {
        $rumah = $this->rumahSaya($request);

        return view('warga.beranda', ['rumah' => $rumah, 'galon' => $rumah->galon]);
    }

    public function lacak(Request $request)
    {
        $galon = $this->rumahSaya($request)->galon;

        // Langkah awal: 0 = belum ada permintaan, 1 = Diterima, 2 = Diantar, 3 = Tiba.
        $langkah = match ($galon->status) {
            'dalam_antrean' => 1,
            'diantar' => 2,
            default => 0,
        };

        if ($langkah === 0) {
            $terakhir = Permintaan::where('galon_id', $galon->id)->orderByDesc('id')->first();
            if ($terakhir && $terakhir->status === 'selesai'
                && $terakhir->waktu_selesai && $terakhir->waktu_selesai->gt(now()->subMinutes(30))) {
                $langkah = 3; // baru saja tiba
            }
        }

        return view('warga.lacak', ['langkah' => $langkah]);
    }

    public function riwayat(Request $request)
    {
        $galon = $this->rumahSaya($request)->galon;

        $permintaans = Permintaan::where('galon_id', $galon->id)
            ->orderByDesc('waktu_masuk')
            ->limit(20)
            ->get();

        // Waktu "Diantar" tidak disimpan di database, jadi hanya diketahui sudah/belum.
        $adaTugas = TugasAntar::whereIn('permintaan_id', $permintaans->pluck('id'))
            ->pluck('permintaan_id')
            ->unique()
            ->all();

        $daftar = $permintaans->map(function ($p) use ($adaTugas) {
            $masuk = $p->waktu_masuk->copy()->timezone('Asia/Jakarta')->locale('id');
            $selesai = $p->waktu_selesai?->copy()->timezone('Asia/Jakarta')->locale('id');

            return [
                'id' => $p->id,
                'tanggal' => $masuk->translatedFormat('j M Y'),
                'status' => $p->status,
                'diminta' => $masuk->translatedFormat('H:i'),
                'diantar' => in_array($p->id, $adaTugas, true),
                'tiba' => $selesai?->translatedFormat('H:i'),
            ];
        });

        return view('warga.riwayat', ['daftar' => $daftar]);
    }
}