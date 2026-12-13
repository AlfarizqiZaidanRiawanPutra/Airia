<?php

namespace App\Console\Commands;

use App\Models\Galon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetDemo extends Command
{
    protected $signature = 'airia:reset-demo';

    protected $description = 'Kosongkan antrean, tugas, riwayat, dan metrik, lalu kembalikan level galon (akun dan peta tidak diubah).';

    public function handle(): int
    {
        DB::transaction(function () {
            DB::table('metrik_pengantarans')->delete();
            DB::table('tugas_antars')->delete();
            DB::table('riwayat_aktivitas')->delete();
            DB::table('permintaans')->delete();

            mt_srand(2026);
            foreach (Galon::orderBy('id')->get() as $galon) {
                $galon->update(['level' => mt_rand(40, 100), 'status' => 'aman']);
            }
        });

        $this->info('Data demo direset: antrean, tugas, riwayat, dan metrik kosong; level galon dikembalikan.');

        return self::SUCCESS;
    }
}