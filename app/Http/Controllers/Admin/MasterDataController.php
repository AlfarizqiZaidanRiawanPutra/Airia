<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Galon;
use App\Models\Jalur;
use App\Models\Rumah;
use App\Models\Titik;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MasterDataController extends Controller
{
    public function index()
    {
        $wilayah = Wilayah::all()->keyBy('id');
        $titikPerRumah = Titik::whereNotNull('rumah_id')->get()->keyBy('rumah_id');
        // id titik yang punya minimal satu jalur (di sisi mana pun)
        $terhubung = Jalur::pluck('dari_id')->merge(Jalur::pluck('ke_id'))->unique()->flip();
        $users = User::where('role', 'warga')->get()->keyBy('id');

        $warga = Rumah::with('galon')->get()->map(function (Rumah $r) use ($wilayah, $titikPerRumah, $terhubung, $users) {
            $node = $wilayah->get($r->wilayah_id);
            $gang = $node ? $wilayah->get($node->parent_id) : null;
            $titik = $titikPerRumah->get($r->id);

            return [
                'rumah' => $r,
                'user' => $users->get($r->user_id),
                'gang' => $gang?->nama ?? '-',
                'nama_rumah' => $node?->nama ?? '-',
                'level' => $r->galon?->level,
                'punya_titik' => $titik !== null,
                'punya_jalur' => $titik !== null && $terhubung->has($titik->id),
            ];
        })->sortBy(fn ($b) => $b['gang'] . '|' . str_pad((string) $b['rumah']->id, 6, '0', STR_PAD_LEFT))->values();

        return view('admin.master-data', [
            'kurirs' => User::where('role', 'kurir')->orderBy('id')->get(),
            'warga' => $warga,
            'gangs' => Wilayah::where('tipe', 'gang')->orderBy('id')->get(),
            'titiks' => Titik::orderBy('id')->get(),
        ]);
    }

    public function storeKurir(Request $request)
    {
        $data = $request->validateWithBag('kurir', [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::forceCreate([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // di-hash otomatis oleh cast 'hashed' pada model User
            'role' => 'kurir',
        ]);

        return back()->with('pesan', "Akun kurir {$data['name']} dibuat.");
    }

    /** Buat akun warga beserta rumah, galon, node pohon wilayah, dan titik di graf, dalam satu transaksi. */
    public function storeWarga(Request $request)
    {
        $data = $request->validateWithBag('warga', [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'gang_id' => ['required', Rule::exists('wilayahs', 'id')->where('tipe', 'gang')],
            'nama_rumah' => ['required', 'string', 'max:100', Rule::unique('wilayahs', 'nama')->where('tipe', 'rumah')],
            'titik_terhubung_id' => ['nullable', 'integer', 'exists:titiks,id', 'required_with:jarak_m'],
            'jarak_m' => ['nullable', 'integer', 'min:1', 'max:5000', 'required_with:titik_terhubung_id'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $gang = Wilayah::findOrFail($data['gang_id']);

            $user = User::forceCreate([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'warga',
            ]);

            $node = Wilayah::create(['nama' => $data['nama_rumah'], 'tipe' => 'rumah', 'parent_id' => $gang->id]);

            $rumah = Rumah::create([
                'wilayah_id' => $node->id,
                'user_id' => $user->id,
                'alamat' => $gang->nama . ' - ' . $data['nama_rumah'],
                'has_elderly' => $request->boolean('has_elderly'),
                'has_toddler' => $request->boolean('has_toddler'),
                'has_disability' => $request->boolean('has_disability'),
            ]);

            Galon::create(['rumah_id' => $rumah->id, 'level' => 100]);

            $titik = Titik::create([
                'nama' => $data['nama_rumah'],
                'tipe' => 'rumah',
                'rumah_id' => $rumah->id,
                'lat' => $data['lat'] ?? null,
                'lng' => $data['lng'] ?? null,
            ]);

            if (! empty($data['titik_terhubung_id'])) {
                Jalur::create([
                    'dari_id' => $titik->id,
                    'ke_id' => (int) $data['titik_terhubung_id'],
                    'jarak_m' => (int) $data['jarak_m'],
                ]);
            }
        });

        return back()->with('pesan', "Akun warga {$data['name']} ({$data['nama_rumah']}) dibuat.");
    }

    /** Ubah tiga flag rentan. Berlaku untuk permintaan berikutnya, bukan yang sudah ada di antrean. */
    public function updateFlag(Request $request, Rumah $rumah)
    {
        $rumah->update([
            'has_elderly' => $request->boolean('has_elderly'),
            'has_toddler' => $request->boolean('has_toddler'),
            'has_disability' => $request->boolean('has_disability'),
        ]);

        return back()->with('pesan', "Flag rentan {$rumah->alamat} diperbarui (skor prioritas {$rumah->skorPrioritas()}).");
    }
}
