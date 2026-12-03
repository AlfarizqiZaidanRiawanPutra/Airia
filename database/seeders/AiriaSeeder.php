<?php

namespace Database\Seeders;

use App\Models\Galon;
use App\Models\Jalur;
use App\Models\Rumah;
use App\Models\Titik;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AiriaSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026); // angka acak yang sama setiap kali seeder dijalankan
        $pass = Hash::make('password');

        // Akun pengurus dan kurir
        User::forceCreate(['name' => 'Pengurus RT', 'email' => 'admin@airia.test',  'password' => $pass, 'role' => 'admin']);
        User::forceCreate(['name' => 'Kurir Satu',  'email' => 'kurir1@airia.test', 'password' => $pass, 'role' => 'kurir']);
        User::forceCreate(['name' => 'Kurir Dua',   'email' => 'kurir2@airia.test', 'password' => $pass, 'role' => 'kurir']);

        // Tree wilayah: RT -> Gang -> Rumah
        $rt = Wilayah::create(['nama' => 'RT 01', 'tipe' => 'rt']);

        // Graph: titik depot
        $depot = Titik::create(['nama' => 'Depot Galon', 'tipe' => 'depot']);

        $namaGang = ['Gang Mawar', 'Gang Melati', 'Gang Anggrek'];
        $titikAwal = [];
        $titikAkhir = [];
        $no = 1;

        foreach ($namaGang as $g => $nama) {
            $gang = Wilayah::create(['nama' => $nama, 'tipe' => 'gang', 'parent_id' => $rt->id]);
            $sebelumnya = $depot;

            for ($j = 1; $j <= 6; $j++, $no++) {
                $warga = User::forceCreate([
                    'name' => "Warga $no",
                    'email' => "warga{$no}@airia.test",
                    'password' => $pass,
                    'role' => 'warga',
                ]);

                $nodeRumah = Wilayah::create(['nama' => "Rumah $no", 'tipe' => 'rumah', 'parent_id' => $gang->id]);

                $rentan = $no % 5 === 0; // rumah no. 5, 10, 15 dianggap rentan
                $rumah = Rumah::create([
                    'wilayah_id' => $nodeRumah->id,
                    'user_id' => $warga->id,
                    'alamat' => "$nama No. $j",
                    'rentan' => $rentan,
                    'keterangan_rentan' => $rentan ? 'Ada lansia' : null,
                ]);

                Galon::create(['rumah_id' => $rumah->id, 'level' => mt_rand(40, 100)]);

                $titik = Titik::create(['nama' => "Rumah $no", 'tipe' => 'rumah', 'rumah_id' => $rumah->id]);
                $this->jalur($sebelumnya, $titik);
                $sebelumnya = $titik;

                if ($j === 1) { $titikAwal[$g] = $titik; }
                if ($j === 6) { $titikAkhir[$g] = $titik; }
            }
        }

        // Jalur penghubung antar gang supaya ada beberapa pilihan rute
        $this->jalur($titikAkhir[0], $titikAkhir[1]);
        $this->jalur($titikAkhir[1], $titikAkhir[2]);
        $this->jalur($titikAwal[1], $titikAwal[2]);
    }

    private function jalur(Titik $a, Titik $b): void
    {
        Jalur::create(['dari_id' => $a->id, 'ke_id' => $b->id, 'jarak_m' => mt_rand(20, 60)]);
    }
}