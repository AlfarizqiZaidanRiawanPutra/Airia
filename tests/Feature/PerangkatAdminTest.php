<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AiriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerangkatAdminTest extends TestCase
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

    public function test_admin_bisa_membuka_dashboard_dan_perangkat(): void
    {
        $admin = User::where('role', 'admin')->orderBy('id')->first();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Tugas kurir');
        $this->actingAs($admin)->get(route('admin.perangkat'))->assertOk()->assertSee('Alat galon pintar');
    }

    public function test_warga_tidak_boleh_membuka_perangkat(): void
    {
        $warga = User::where('role', 'warga')->orderBy('id')->first();

        $this->actingAs($warga)->get(route('admin.perangkat'))->assertForbidden();
    }
}
