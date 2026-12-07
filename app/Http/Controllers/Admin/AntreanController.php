<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AntreanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AntreanController extends Controller
{
    public function index(AntreanService $s)
    {
        $kurirs = User::where('role', 'kurir')->orderBy('id')->get();

        return view('admin.antrean', [
            'antrean' => $s->antrean()->toArray(),
            'kurirs' => $kurirs,
            'tugasPerKurir' => $kurirs->mapWithKeys(
                fn ($k) => [$k->id => $s->daftarTugas($k->id)->toArray()]
            ),
            'riwayat' => $s->riwayat()->toArray(),
        ]);
    }

    public function tugaskan(Request $request, AntreanService $s)
    {
        $data = $request->validate([
            'kurir_id' => ['required', Rule::exists('users', 'id')->where('role', 'kurir')],
        ]);

        $tugas = $s->tugaskan((int) $data['kurir_id'], $request->user()->id);

        return back()->with('pesan', $tugas ? 'Permintaan terdepan sudah ditugaskan.' : 'Antrean kosong.');
    }

    public function undo(AntreanService $s)
    {
        return back()->with('pesan', $s->undo());
    }
}