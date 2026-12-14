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
        mt_srand(2026); // level awal galon sama di semua laptop
        $pass = Hash::make(env('SEED_PASSWORD', 'password'));

        User::forceCreate(['name' => 'Pengurus RT', 'email' => 'admin@airia.test',  'password' => $pass, 'role' => 'admin']);
        User::forceCreate(['name' => 'Kurir Satu',  'email' => 'kurir1@airia.test', 'password' => $pass, 'role' => 'kurir']);
        User::forceCreate(['name' => 'Kurir Dua',   'email' => 'kurir2@airia.test', 'password' => $pass, 'role' => 'kurir']);

        $baris = $this->dataKomplek();

        $rt = Wilayah::create(['nama' => 'RT 01', 'tipe' => 'rt']);
        $gangId = [];
        $titikId = [];
        $koordinat = [];

        // 1) Titik (depot, persimpangan, rumah) + data rumah
        foreach ($baris as $r) {
            $koordinat[$r['nama']] = [(float) $r['lat'], (float) $r['lng']];

            if ($r['tipe'] === 'rumah') {
                $gang = $r['gang'];
                $gangId[$gang] ??= Wilayah::create(['nama' => $gang, 'tipe' => 'gang', 'parent_id' => $rt->id])->id;

                $no = (int) preg_replace('/\D/', '', $r['nama']);
                $warga = User::forceCreate([
                    'name' => "Warga $no",
                    'email' => "warga{$no}@airia.test",
                    'password' => $pass,
                    'role' => 'warga',
                ]);

                $nodeRumah = Wilayah::create(['nama' => $r['nama'], 'tipe' => 'rumah', 'parent_id' => $gangId[$gang]]);

                $rumah = Rumah::create([
                    'wilayah_id' => $nodeRumah->id,
                    'user_id' => $warga->id,
                    'alamat' => $gang . ' - ' . $r['nama'],
                    'has_elderly' => $r['has_elderly'] === '1',
                    'has_toddler' => $r['has_toddler'] === '1',
                    'has_disability' => $r['has_disability'] === '1',
                ]);

                Galon::create(['rumah_id' => $rumah->id, 'level' => mt_rand(40, 100)]);

                $titik = Titik::create([
                    'nama' => $r['nama'], 'tipe' => 'rumah', 'rumah_id' => $rumah->id,
                    'lat' => $r['lat'], 'lng' => $r['lng'],
                ]);
            } else {
                $titik = Titik::create([
                    'nama' => $r['nama'], 'tipe' => $r['tipe'],
                    'lat' => $r['lat'], 'lng' => $r['lng'],
                ]);
            }

            $titikId[$r['nama']] = $titik->id;
        }

        // 2) Jalur: satu baris per pasangan, jarak dari koordinat (Haversine)
        $sudah = [];
        foreach ($baris as $r) {
            foreach (array_filter(explode(';', $r['terhubung_ke'])) as $tujuan) {
                if (! isset($titikId[$tujuan])) {
                    throw new \RuntimeException("Data komplek: '{$r['nama']}' terhubung ke '$tujuan' yang tidak ada.");
                }
                $pasangan = [$r['nama'], $tujuan];
                sort($pasangan);
                $kunci = implode('|', $pasangan);
                if (isset($sudah[$kunci])) {
                    continue;
                }
                $sudah[$kunci] = true;

                Jalur::create([
                    'dari_id' => $titikId[$r['nama']],
                    'ke_id' => $titikId[$tujuan],
                    'jarak_m' => $this->jarakMeter($koordinat[$r['nama']], $koordinat[$tujuan]),
                ]);
            }
        }
    }

    /** Pakai data/komplek.csv bila ada (dari Teman A); kalau tidak, pakai data bawaan. */
    private function dataKomplek(): array
    {
        $path = base_path('data/komplek.csv');

        return is_file($path) ? $this->bacaCsv($path) : $this->dataBawaan();
    }

    private function bacaCsv(string $path): array
    {
        $h = fopen($path, 'r');
        $header = fgetcsv($h, 0, ',', '"', '');
        $header[0] = ltrim($header[0], "\xEF\xBB\xBF"); // buang BOM bila ada

        $baris = [];
        while (($cols = fgetcsv($h, 0, ',', '"', '')) !== false) {
            if ($cols === [null] || count($cols) < count($header)) {
                continue;
            }
            $baris[] = array_combine($header, $cols);
        }
        fclose($h);

        return $baris;
    }

    /** Data bawaan: 1 depot, 9 persimpangan (cincin + tengah), 16 rumah di 4 gang. */
    private function dataBawaan(): array
    {
        $lat0 = -7.473750;
        $lng0 = 112.722667;
        $ll = fn (float $x, float $y) => [$lat0 - $y * 0.00030, $lng0 + $x * 0.00040];
        $f = fn (float $v) => number_format($v, 7, '.', '');

        $baris = [];
        $hub = [];

        $tambah = function (string $nama, string $tipe, array $p, array $extra = []) use (&$baris, &$hub, $f) {
            $baris[$nama] = array_merge([
                'nama' => $nama, 'tipe' => $tipe, 'gang' => '',
                'lat' => $f($p[0]), 'lng' => $f($p[1]),
                'terhubung_ke' => '',
                'has_elderly' => '', 'has_toddler' => '', 'has_disability' => '',
            ], $extra);
            $hub[$nama] = [];
        };
        $sambung = function (string $a, string $b) use (&$hub) {
            $hub[$a][$b] = true;
            $hub[$b][$a] = true;
        };

        $grid = [1 => [0, 0], 2 => [1, 0], 3 => [2, 0], 4 => [2, 1], 5 => [2, 2],
                 6 => [1, 2], 7 => [0, 2], 8 => [0, 1], 9 => [1, 1]];
        $jalan = [[1, 2], [2, 3], [3, 4], [4, 5], [5, 6], [6, 7], [7, 8], [8, 1],
                  [2, 9], [4, 9], [6, 9], [8, 9]];

        $tambah('Depot Galon', 'depot', $ll(-0.45, -0.45));
        foreach ($grid as $i => $p) {
            $tambah("Simpang $i", 'junction', $ll($p[0], $p[1]));
        }
        $sambung('Depot Galon', 'Simpang 1');
        foreach ($jalan as $j) {
            $sambung("Simpang {$j[0]}", "Simpang {$j[1]}");
        }

        $namaGang = ['Gang Mawar', 'Gang Melati', 'Gang Anggrek', 'Gang Kenanga'];
        $lansia = [3, 12];
        $balita = [7, 12];
        $disabilitas = [14];
        $geser = [[-0.28, -0.28], [0.28, 0.28]];

        $no = 1;
        foreach ($grid as $i => $p) {
            if ($i === 9) {
                continue; // simpang tengah tidak punya rumah
            }
            foreach ($geser as $g) {
                $nama = "Rumah $no";
                $tambah($nama, 'rumah', $ll($p[0] + $g[0], $p[1] + $g[1]), [
                    'gang' => $namaGang[intdiv($no - 1, 4)],
                    'has_elderly' => in_array($no, $lansia, true) ? '1' : '0',
                    'has_toddler' => in_array($no, $balita, true) ? '1' : '0',
                    'has_disability' => in_array($no, $disabilitas, true) ? '1' : '0',
                ]);
                $sambung($nama, "Simpang $i");
                $no++;
            }
        }

        foreach ($baris as $nama => &$r) {
            $r['terhubung_ke'] = implode(';', array_keys($hub[$nama]));
        }
        unset($r);

        return array_values($baris);
    }

    /** Jarak garis lurus dua koordinat dalam meter (rumus Haversine). */
    private function jarakMeter(array $a, array $b): int
    {
        $r = 6371000;
        $p1 = deg2rad($a[0]);
        $p2 = deg2rad($b[0]);
        $dp = deg2rad($b[0] - $a[0]);
        $dl = deg2rad($b[1] - $a[1]);
        $h = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;

        return max(1, (int) round(2 * $r * asin(sqrt($h))));
    }
}