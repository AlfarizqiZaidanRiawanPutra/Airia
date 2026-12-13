<?php

namespace Tests\Feature;

use App\Models\Galon;
use App\Models\MetrikPengantaran;
use App\Models\Permintaan;
use App\Models\Rumah;
use App\Models\TugasAntar;
use App\Models\User;
use App\Services\AntreanService;
use Database\Seeders\AiriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlurAiriaTest extends TestCase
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
        config(['services.sensor.token' => 'token-uji']);
    }

    private function sensor(int $galonId, int $level)
    {
        return $this->postJson('/api/sensor', ['galon_id' => $galonId, 'level' => $level], ['X-Sensor-Token' => 'token-uji']);
    }

    private function admin(): User
    {
        return User::where('role', 'admin')->orderBy('id')->first();
    }

    private function kurir(): User
    {
        return User::where('role', 'kurir')->orderBy('id')->first();
    }

    /** @return int[] id galon rumah tanpa kelompok rentan */
    private function galonBiasa(int $jumlah): array
    {
        return Galon::whereHas('rumah', fn ($q) => $q->where('has_elderly', false)->where('has_toddler', false)->where('has_disability', false))
            ->orderBy('id')->limit($jumlah)->pluck('id')->all();
    }

    private function galonRentan(): int
    {
        return (int) Galon::whereHas('rumah', fn ($q) => $q->where('has_elderly', true))->orderBy('id')->value('id');
    }

    public function test_sensor_tanpa_token_ditolak(): void
    {
        $this->postJson('/api/sensor', ['galon_id' => 1, 'level' => 8])->assertStatus(401);
    }

    public function test_permintaan_dibuat_sekali_saja_dan_input_divalidasi(): void
    {
        $this->sensor(1, 8)->assertOk()->assertJson(['permintaan_baru' => true, 'status' => 'dalam_antrean']);
        $this->sensor(1, 5)->assertOk()->assertJson(['permintaan_baru' => false]);
        $this->assertSame(1, Permintaan::count());

        $this->sensor(2, 50)->assertOk()->assertJson(['permintaan_baru' => false, 'status' => 'aman']);
        $this->sensor(3, 150)->assertStatus(422);
        $this->sensor(99999, 8)->assertStatus(422);
    }

    public function test_rumah_rentan_didahulukan_di_antrean(): void
    {
        $biasa = $this->galonBiasa(1)[0];
        $rentan = $this->galonRentan();

        $this->sensor($biasa, 8);   // masuk lebih dulu
        $this->sensor($rentan, 8);

        $depan = app(AntreanService::class)->antrean()->peek();
        $this->assertSame($rentan, (int) $depan->galon_id);
        $this->assertGreaterThan(1, $depan->prioritas);
    }

    public function test_tugaskan_undo_dan_selesai(): void
    {
        $admin = $this->admin();
        $kurir = $this->kurir();
        $galon = array_merge($this->galonBiasa(2), [$this->galonRentan()]);
        foreach ($galon as $g) {
            $this->sensor($g, 8)->assertJson(['permintaan_baru' => true]);
        }
        $ids = Permintaan::orderBy('id')->pluck('id')->all();
        $badan = ['kurir_id' => $kurir->id, 'permintaan_ids' => $ids];

        // Tugaskan tiga permintaan sekaligus
        $res = $this->actingAs($admin)->postJson('/admin/api/tugaskan', $badan)->assertOk();
        $this->assertSame(3, $res->json('jumlah'));
        $this->assertLessThanOrEqual($res->json('jarak_tanpa_optimasi_m'), $res->json('jarak_optimal_m'));
        $this->assertSame(3, TugasAntar::count());
        $this->assertSame(3, MetrikPengantaran::count());
        $this->assertSame(0, Permintaan::where('status', 'menunggu')->count());

        // Undo mengembalikan semuanya ke antrean
        $this->actingAs($admin)->postJson('/admin/api/undo')->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(0, TugasAntar::count());
        $this->assertSame(0, MetrikPengantaran::count());
        $this->assertSame(3, Permintaan::where('status', 'menunggu')->count());

        // Tugaskan lagi, lalu kurir tiba sesuai urutan
        $this->actingAs($admin)->postJson('/admin/api/tugaskan', $badan)->assertOk();
        $tugas = TugasAntar::orderBy('id')->get();

        $this->actingAs($kurir)->postJson("/kurir/api/tugas/{$tugas[1]->id}/tiba")->assertStatus(409);   // melompati urutan

        foreach ($tugas as $t) {
            $this->actingAs($kurir)->postJson("/kurir/api/tugas/{$t->id}/tiba")->assertOk()->assertJson(['ok' => true]);
        }

        $this->assertSame(3, Permintaan::where('status', 'selesai')->count());
        $this->assertSame(3, Galon::whereIn('id', $galon)->where('level', 100)->where('status', 'aman')->count());
        $this->assertNotNull(MetrikPengantaran::first()->waktu_respons_detik);
    }

    public function test_mulai_antar_mengunci_undo_dan_status_tidak_tertimpa(): void
    {
        $admin = $this->admin();
        $kurir = $this->kurir();
        $galon = $this->galonBiasa(2);
        foreach ($galon as $g) {
            $this->sensor($g, 8);
        }
        $this->actingAs($admin)->postJson('/admin/api/tugaskan', [
            'kurir_id' => $kurir->id,
            'permintaan_ids' => Permintaan::pluck('id')->all(),
        ])->assertOk();

        $this->actingAs($kurir)->postJson('/kurir/api/mulai')->assertOk()->assertJson(['jumlah' => 2]);
        $this->actingAs($kurir)->postJson('/kurir/api/mulai')->assertStatus(422);   // tidak ada yang menunggu lagi
        $this->assertSame(2, Galon::where('status', 'diantar')->count());

        // Sensor tetap mengirim data saat diantar: status tidak boleh kembali ke dalam_antrean
        $this->sensor($galon[0], 3)->assertJson(['status' => 'diantar']);

        $pesan = $this->actingAs($admin)->postJson('/admin/api/undo')->json('pesan');
        $this->assertStringContainsString('tidak bisa dibatalkan', $pesan);
        $this->assertSame(2, TugasAntar::count());
    }

    public function test_hak_akses_per_peran(): void
    {
        $warga = User::where('role', 'warga')->orderBy('id')->first();
        $kurir = $this->kurir();
        $admin = $this->admin();

        $this->getJson('/admin/api/peta')->assertStatus(401);
        $this->actingAs($warga)->getJson('/admin/api/peta')->assertForbidden();
        $this->actingAs($kurir)->getJson('/admin/api/peta')->assertForbidden();
        $this->actingAs($warga)->postJson('/admin/api/galon/1/level', ['level' => 5])->assertForbidden();
        $this->actingAs($admin)->getJson('/warga/api/peta')->assertForbidden();
        $this->actingAs($admin)->getJson('/admin/api/peta')->assertOk()->assertJsonStructure(['titik', 'jalur', 'kurir', 'rute']);
    }

    public function test_level_galon_admin_dan_warga(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->postJson('/admin/api/galon/1/level', ['level' => 8])->assertOk()->assertJson(['permintaan_baru' => true]);
        $this->actingAs($admin)->postJson('/admin/api/galon/1/level', ['level' => 150])->assertStatus(422);
        $this->actingAs($admin)->postJson('/admin/api/galon/99999/level', ['level' => 8])->assertNotFound();

        $warga = User::where('role', 'warga')->orderBy('id')->first();
        $galonSendiri = Rumah::where('user_id', $warga->id)->first()->galon;
        $this->actingAs($warga)->postJson('/warga/api/galon/level', ['level' => 8])
            ->assertOk()->assertJson(['galon_id' => $galonSendiri->id]);
    }

    public function test_warga_tidak_melihat_status_rumah_lain(): void
    {
        $warga = User::where('role', 'warga')->orderBy('id')->first();
        $this->sensor((int) Galon::orderByDesc('id')->value('id'), 8);

        $json = $this->actingAs($warga)->getJson('/warga/api/peta')->assertOk()->json();
        $milikku = $json['rumahku']['titik_id'];
        $this->assertNotNull($json['rumahku']['level']);

        foreach ($json['titik'] as $t) {
            if ($t['tipe'] === 'rumah' && $t['id'] !== $milikku) {
                $this->assertNull($t['level']);
                $this->assertNull($t['status']);
                $this->assertFalse($t['rentan']);
            }
        }
    }

    public function test_registrasi_publik_ditutup_dan_beranda_ke_login(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Penyusup', 'email' => 'penyusup@example.test',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'penyusup@example.test']);

        $this->get('/')->assertRedirect('/login');
    }
}