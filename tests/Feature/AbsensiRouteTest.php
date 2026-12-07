<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\LokasiSeeders;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AbsensiRouteTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['admin', 'admin.absensi'])]
    #[TestWith(['programmer', 'programmer.absensi'])]
    #[TestWith(['kapus', 'kepala-puskesmas.absensi'])]
    #[TestWith(['kepala_tu', 'kepala-tu.absensi'])]
    #[TestWith(['pegawai', 'pegawai.absensi'])]
    public function test_allows_every_authenticated_role_to_open_role_prefixed_and_shared_absensi_routes(
        string $roleSlug,
        string $roleRoutePrefix,
    ): void {
        $this->seed([RoleSeeders::class, LokasiSeeders::class]);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create([
            'name' => "User {$roleSlug}",
            'role_id' => $role->id,
        ]);

        $this->actingAs($user)
            ->get(route("{$roleRoutePrefix}.dashboard"))
            ->assertOk()
            ->assertSeeText('Dashboard Absensi');

        $this->actingAs($user)
            ->get(route("{$roleRoutePrefix}.index"))
            ->assertOk()
            ->assertSeeText('Data Absensi');

        $this->actingAs($user)
            ->get(route("{$roleRoutePrefix}.rekap"))
            ->assertOk()
            ->assertSeeText('Rekap Absensi');

        $this->actingAs($user)
            ->get(route('absensi.dashboard'))
            ->assertOk()
            ->assertSeeText('Dashboard Absensi');
    }

    public function test_verifies_gps_location_with_free_radius_and_identifies_nearest_puskesmas(): void
    {
        $this->seed([RoleSeeders::class, LokasiSeeders::class]);
        $role = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->actingAs($user)->postJson(route('pegawai.absensi.cek-lokasi'), [
            'latitude' => -6.5901500,
            'longitude' => 106.7889600,
            'akurasi' => 18.4,
        ]);

        $response->assertOk();
        $response->assertJson([
            'valid' => true,
            'lokasi' => 'Merdeka Bogor',
            'radius' => null,
        ]);
    }

    public function test_records_check_in_and_check_out_with_hadir_status_and_prevents_duplicates(): void
    {
        $this->seed([RoleSeeders::class, LokasiSeeders::class]);
        $this->travelTo('2026-11-25 08:15:00');

        $role = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'dr. Siti Rahmawati',
            'nip' => '199205182019032011',
        ]);

        // Cannot check out before checking in
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.keluar'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 12.0,
                'kegiatan_harian' => 'Pelayanan poli umum dan pencatatan rekam medis pasien hari ini.',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Silakan lakukan presensi masuk terlebih dahulu sebelum presensi keluar.');

        // Check in succeeds with status Hadir even past 08:00
        $masukResponse = $this->actingAs($user)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 12.0,
            ]);

        $masukResponse->assertOk()
            ->assertJsonPath('data.status', 'Hadir')
            ->assertJsonPath('data.lokasi_masuk', 'Merdeka Bogor');

        // Duplicate check in on the same day is rejected
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 12.0,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Anda sudah melakukan presensi masuk hari ini.');

        // Travel forward and check out
        $this->travelTo('2026-11-25 16:30:00');

        $keluarResponse = $this->actingAs($user)
            ->postJson(route('pegawai.absensi.keluar'), [
                'latitude' => -6.5901300,
                'longitude' => 106.7889500,
                'accuracy' => 10.5,
                'kegiatan_harian' => 'Pelayanan poli umum dan pencatatan rekam medis pasien hari ini.',
            ]);

        $keluarResponse->assertOk()
            ->assertJsonPath('data.lokasi_keluar', 'Merdeka Bogor');

        $record = Absensi::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame($pegawai->id, $record->pegawai_id);
        $this->assertSame('Hadir', $record->status);
        $this->assertNotNull($record->jam_masuk);
        $this->assertNotNull($record->jam_keluar);
    }

    public function test_scopes_pegawai_attendance_history_to_own_records_while_admin_sees_all(): void
    {
        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $userA = User::factory()->create(['name' => 'Pegawai Satu', 'role_id' => $pegawaiRole->id]);
        $userB = User::factory()->create(['name' => 'Pegawai Dua', 'role_id' => $pegawaiRole->id]);
        $admin = User::factory()->create(['name' => 'Admin Utama', 'role_id' => $adminRole->id]);

        $lokasi = Lokasi::create([
            'nama_lokasi' => 'Merdeka Bogor',
            'alamat' => 'Jl. Merdeka',
            'latitude' => -6.5901240,
            'longitude' => 106.7889410,
        ]);

        Absensi::factory()->create([
            'user_id' => $userA->id,
            'lokasi_masuk_id' => $lokasi->id,
        ]);
        Absensi::factory()->create([
            'user_id' => $userB->id,
            'lokasi_masuk_id' => $lokasi->id,
        ]);

        $this->actingAs($userA)
            ->get(route('pegawai.absensi.index'))
            ->assertOk()
            ->assertSeeText('Pegawai Satu')
            ->assertDontSeeText('Pegawai Dua');

        $this->actingAs($admin)
            ->get(route('admin.absensi.index'))
            ->assertOk()
            ->assertSeeText('Pegawai Satu')
            ->assertSeeText('Pegawai Dua');
    }

    public function test_redirects_guest_to_login_when_opening_absensi_routes(): void
    {
        $this->get(route('absensi.dashboard'))
            ->assertRedirect(route('login'));

        $this->get(route('pegawai.absensi.dashboard'))
            ->assertRedirect(route('login'));
    }
}
