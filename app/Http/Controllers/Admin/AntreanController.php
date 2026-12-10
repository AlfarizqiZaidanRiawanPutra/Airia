<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetrikPengantaran;
use App\Models\User;
use App\Services\AntreanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AntreanController extends Controller
{
    public function index(AntreanService $s)
    {
        $kurirs = User::where('role', 'kurir')->orderBy('id')->get();

        $metrik = MetrikPengantaran::selectRaw(
            'batch_kode, COUNT(*) AS jumlah, MAX(jarak_optimal_m) AS optimal, MAX(jarak_tanpa_optimasi_m) AS biasa'
        )->groupBy('batch_kode')->orderByDesc('batch_kode')->limit(5)->get();

        return view('admin.antrean', [
            'antrean' => $s->antrean()->toArray(),
            'kurirs' => $kurirs,
            'tugasPerKurir' => $kurirs->mapWithKeys(
                fn ($k) => [$k->id => $s->daftarTugas($k->id)->toArray()]
            ),
            'riwayat' => $s->riwayat()->toArray(),
            'metrik' => $metrik,
        ]);
    }

    public function tugaskan(Request $request, AntreanService $s)
    {
        $data = $request->validate([
            'kurir_id' => ['required', Rule::exists('users', 'id')->where('role', 'kurir')],
            'permintaan_ids' => ['required', 'array', 'min:1'],
            'permintaan_ids.*' => ['integer'],
        ], [
            'permintaan_ids.required' => 'Centang minimal satu permintaan dari antrean.',
            'permintaan_ids.min' => 'Centang minimal satu permintaan dari antrean.',
        ]);

        $hasil = $s->tugaskan(
            (int) $data['kurir_id'],
            $request->user()->id,
            array_map('intval', $data['permintaan_ids'])
        );

        return back()->with('pesan', $hasil['pesan']);
    }

    public function undo(AntreanService $s)
    {
        return back()->with('pesan', $s->undo());
    }
}