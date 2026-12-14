<?php

namespace Tests\Feature;

use App\Models\Galon;
use App\Models\User;
use Database\Seeders\AiriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RingkasanAdminTest extends TestCase
{
    use RefreshDatabase;

    /** Pengaman: tes ini tidak boleh menyentuh MySQL proyek. */
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite') {
            throw new \RuntimeException('Tes harus memakai SQLite (cek phpunit.xml). Database MySQL tidak boleh dihapus.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AiriaSeeder::class);
    }

    public function test_admin_mendapat_kartu_tabel_dan_panel_kurir(): void
    {
        $admin = User::where('role', 'admin')->orderBy('id')->first();

        $res = $this->actingAs($admin)->getJson(route('admin.ringkasan'));

        $res->assertOk()->assertJsonStructure([
            'kartu' => ['kritis', 'waspada', 'aman', 'total'],
            'permintaan',
            'kurir',
        ]);

        $kartu = $res->json('kartu');
        $this->assertSame(Galon::count(), $kartu['total']);
        $this->assertSame($kartu['total'], $kartu['kritis'] + $kartu['waspada'] + $kartu['aman']);
    }

    public function test_warga_dan_kurir_tidak_boleh_membuka_ringkasan(): void
    {
        foreach (['warga', 'kurir'] as $peran) {
            $u = User::where('role', $peran)->orderBy('id')->first();
            $this->actingAs($u)->getJson(route('admin.ringkasan'))->assertForbidden();
        }
    }
}
