<?php

namespace App\Console\Commands;

use App\Models\Galon;
use App\Models\TugasAntar;
use App\Models\User;
use App\Services\AntreanService;
use App\Services\SensorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Simulasi demo: level air semua rumah turun terus secara acak. Rumah yang menyentuh ambang
 * otomatis masuk antrean (lewat SensorService, sama seperti sensor sungguhan), lalu antrean
 * otomatis ditugaskan ke kurir yang tugasnya paling sedikit (AntreanService::tugaskan). Admin tetap bisa mengubah
 * level lewat God Mode, karena setiap putaran simulasi membaca level terbaru dari database.
 *
 * Jalankan di terminal tersendiri:  php artisan airia:simulasi
 * Hentikan dengan Ctrl+C.
 */
class SimulasiAiria extends Command
{
    protected $signature = 'airia:simulasi
        {--interval=1 : Detik antar putaran}
        {--acak-awal : Acak level awal semua galon (20-100) agar antrean cepat terbentuk}
        {--tanpa-tugas : Hanya turunkan level, jangan tugaskan otomatis}
        {--sekali : Jalankan satu putaran lalu berhenti}';

    protected $description = 'Simulasi demo: level galon turun acak, antrean dan penugasan kurir berjalan otomatis';

    /** @var array<int,float> laju dasar tiap galon (persen per detik) */
    private array $laju = [];

    /** @var array<int,float> pecahan level yang belum genap 1% */
    private array $sisa = [];

    public function handle(SensorService $sensor, AntreanService $antrean): int
    {
        if (! config('airia.simulasi')) {
            $this->error('Simulasi nonaktif. Set AIRIA_SIMULASI=true di .env.');

            return self::FAILURE;
        }

        $interval = max(0.2, (float) $this->option('interval'));
        $min = config('airia.laju_min');
        $maks = config('airia.laju_maks');
        if ($maks < $min) {
            [$min, $maks] = [$maks, $min];
        }
        $otomatis = ! $this->option('tanpa-tugas');

        $admin = null;
        if ($otomatis) {
            $admin = User::where('role', 'admin')->first();
            if (! $admin || ! User::where('role', 'kurir')->exists()) {
                $this->error('Akun admin atau kurir tidak ditemukan. Jalankan migrate:fresh --seed dulu.');

                return self::FAILURE;
            }
        }

        if ($this->option('acak-awal')) {
            Galon::with('rumah')->get()->each(fn ($g) => $sensor->terima($g, random_int(20, 100)));
            $this->info('Level awal semua galon diacak (20-100).');
        }

        $this->info(sprintf(
            'Simulasi berjalan: laju %.2f-%.2f %%/detik, putaran tiap %.1f detik%s. Ctrl+C untuk berhenti.',
            $min, $maks, $interval, $otomatis ? ', dengan penugasan otomatis' : ', tanpa penugasan otomatis'
        ));

        // Disimpan di cache supaya tombol web (satu putaran per request) tetap ingat laju tiap rumah.
        if ($this->option('acak-awal')) {
            Cache::forget('airia.simulasi.state');
        }
        [$this->laju, $this->sisa] = Cache::get('airia.simulasi.state', [[], []]);

        do {
            $this->putaran($sensor, $interval, $min, $maks);
            if ($otomatis) {
                $this->tugaskanOtomatis($antrean, $admin);
            }
            Cache::put('airia.simulasi.state', [$this->laju, $this->sisa], now()->addHour());
            if ($this->option('sekali')) {
                break;
            }
            usleep((int) ($interval * 1_000_000));
        } while (true);

        return self::SUCCESS;
    }

    /** Turunkan level tiap galon. Selalu mulai dari level di database, jadi God Mode dan pengantaran ikut terbaca. */
    private function putaran(SensorService $sensor, float $interval, float $min, float $maks): void
    {
        foreach (Galon::with('rumah')->get() as $g) {
            if ($g->level <= 0) {
                continue;
            }
            $this->laju[$g->id] ??= $this->acak($min, $maks);                  // tiap rumah punya laju sendiri
            $this->sisa[$g->id] = ($this->sisa[$g->id] ?? 0.0)
                + $this->laju[$g->id] * $interval * $this->acak(0.5, 1.5);     // plus riak acak tiap putaran

            $turun = (int) floor($this->sisa[$g->id]);
            if ($turun < 1) {
                continue;
            }
            $this->sisa[$g->id] -= $turun;

            $lama = $g->level;                       // simpan dulu: terima() mengubah objek $g
            $baru = max(0, $lama - $turun);
            $permintaan = $sensor->terima($g, $baru);
            $nama = $g->rumah->alamat ?? ('galon ' . $g->id);
            $this->line(sprintf('[%s] %s: %d%% -> %d%%', now()->format('H:i:s'), $nama, $lama, $baru));
            if ($permintaan) {
                $this->warn("      -> {$nama} masuk antrean (prioritas {$permintaan->prioritas})");
            }
        }
    }

    /** Tiap permintaan yang menunggu langsung ditugaskan ke kurir dengan tugas aktif paling sedikit. */
    private function tugaskanOtomatis(AntreanService $antrean, User $admin): void
    {
        foreach ($antrean->antrean()->toArray() as $p) {
            $kurir = User::where('role', 'kurir')->orderBy('id')->get()
                ->sortBy(fn ($k) => TugasAntar::where('kurir_id', $k->id)
                    ->whereIn('status', ['ditugaskan', 'diantar'])
                    ->count())
                ->first();

            $hasil = $antrean->tugaskan($kurir->id, $admin->id, [$p->id]);
            $this->info('      ' . $kurir->name . ': ' . $hasil['pesan']);
        }
    }

    private function acak(float $a, float $b): float
    {
        return $a + (mt_rand() / mt_getrandmax()) * ($b - $a);
    }
}