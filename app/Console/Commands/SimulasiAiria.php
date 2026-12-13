<?php

namespace App\Console\Commands;

use App\Models\Galon;
use App\Models\Permintaan;
use App\Models\User;
use App\Services\AntreanService;
use App\Services\SensorService;
use Illuminate\Console\Command;

/**
 * Simulasi demo: level air semua rumah turun terus secara acak. Rumah yang menyentuh ambang
 * otomatis masuk antrean (lewat SensorService, sama seperti sensor sungguhan), lalu antrean
 * otomatis ditugaskan ke kurir (lewat AntreanService::tugaskan). Admin tetap bisa mengubah
 * level lewat God Mode, karena setiap putaran simulasi membaca level terbaru dari database.
 *
 * Jalankan di terminal tersendiri:  php artisan airia:simulasi
 * Hentikan dengan Ctrl+C.
 */
class SimulasiAiria extends Command
{
    protected $signature = 'airia:simulasi
        {--interval=1 : Detik antar putaran}
        {--laju-min=0.5 : Laju turun minimum (persen per detik)}
        {--laju-maks=3 : Laju turun maksimum (persen per detik)}
        {--kurir=kurir1@airia.test : Email kurir penerima tugas otomatis}
        {--batas=3 : Tugaskan otomatis kalau permintaan menunggu sudah sebanyak ini}
        {--tunggu=20 : ...atau kalau permintaan tertua sudah menunggu sekian detik}
        {--acak-awal : Acak level awal semua galon (20-100) agar antrean cepat terbentuk}
        {--tanpa-tugas : Hanya turunkan level, jangan tugaskan otomatis}
        {--sekali : Jalankan satu putaran lalu berhenti}
        {--paksa : Izinkan di luar lingkungan local/testing}';

    protected $description = 'Simulasi demo: level galon turun acak, antrean dan penugasan kurir berjalan otomatis';

    /** @var array<int,float> laju dasar tiap galon (persen per detik) */
    private array $laju = [];

    /** @var array<int,float> pecahan level yang belum genap 1% */
    private array $sisa = [];

    public function handle(SensorService $sensor, AntreanService $antrean): int
    {
        if (! app()->environment(['local', 'testing']) && ! $this->option('paksa')) {
            $this->error('Simulasi hanya boleh di lingkungan local/testing. Pakai --paksa kalau memang disengaja.');

            return self::FAILURE;
        }

        $interval = max(0.2, (float) $this->option('interval'));
        $min = (float) $this->option('laju-min');
        $maks = (float) $this->option('laju-maks');
        if ($maks < $min) {
            [$min, $maks] = [$maks, $min];
        }
        $batas = max(1, (int) $this->option('batas'));
        $tunggu = max(0, (int) $this->option('tunggu'));
        $otomatis = ! $this->option('tanpa-tugas');

        $kurir = $admin = null;
        if ($otomatis) {
            $kurir = User::where('role', 'kurir')->where('email', $this->option('kurir'))->first();
            $admin = User::where('role', 'admin')->first();
            if (! $kurir || ! $admin) {
                $this->error('Kurir (' . $this->option('kurir') . ') atau akun admin tidak ditemukan. Jalankan migrate:fresh --seed dulu.');

                return self::FAILURE;
            }
        }

        if ($this->option('acak-awal')) {
            Galon::with('rumah')->get()->each(fn ($g) => $sensor->terima($g, random_int(20, 100)));
            $this->info('Level awal semua galon diacak (20-100).');
        }

        $this->info(sprintf(
            'Simulasi berjalan: laju %.2f-%.2f %%/detik, putaran tiap %.1f detik%s. Ctrl+C untuk berhenti.',
            $min, $maks, $interval, $otomatis ? ", penugasan otomatis ke {$kurir->name}" : ', tanpa penugasan otomatis'
        ));

        do {
            $this->putaran($sensor, $interval, $min, $maks);
            if ($otomatis) {
                $this->tugaskanOtomatis($antrean, $kurir, $admin, $batas, $tunggu);
            }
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

    /** Tugaskan antrean ke kurir kalau jumlahnya cukup atau yang tertua sudah menunggu lama. */
    private function tugaskanOtomatis(AntreanService $antrean, User $kurir, User $admin, int $batas, int $tunggu): void
    {
        $menunggu = Permintaan::where('status', 'menunggu')->orderBy('waktu_masuk')->orderBy('id')->get();
        if ($menunggu->isEmpty()) {
            return;
        }
        $tertua = abs($menunggu->first()->waktu_masuk->diffInSeconds(now()));
        if ($menunggu->count() < $batas && $tertua < $tunggu) {
            return;
        }

        $hasil = $antrean->tugaskan($kurir->id, $admin->id, $menunggu->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->info('      ' . ($hasil['pesan'] ?? 'Penugasan otomatis selesai.'));
    }

    private function acak(float $a, float $b): float
    {
        return $a + (mt_rand() / mt_getrandmax()) * ($b - $a);
    }
}