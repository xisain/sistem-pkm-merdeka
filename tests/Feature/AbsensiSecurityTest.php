<?php

namespace Tests\Feature;

use App\Enums\Absensi\TingkatAnomali;
use App\Enums\Absensi\TipeEventAudit;
use App\Models\Absensi;
use App\Models\AbsensiAuditLog;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Pegawai;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\LokasiSeeders;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AbsensiSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_PNG_DATA_URI = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    private function createPegawaiUser(string $nama = 'Pegawai Uji'): User
    {
        $this->seed([RoleSeeders::class, LokasiSeeders::class]);
        $role = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create(['name' => $nama, 'role_id' => $role->id]);

        Pegawai::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'shift_tim' => 'A',
        ]);

        return $user;
    }

    public function test_admin_can_update_security_settings_and_rejects_invalid_cidr(): void
    {
        $this->seed(RoleSeeders::class);
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $this->actingAs($admin)
            ->from(route('admin.absensi.pengaturan'))
            ->put(route('admin.absensi.pengaturan.update'), [
                'jam_masuk' => '07:30',
                'jam_pulang_senin_kamis' => '16:00',
                'jam_pulang_jumat_sabtu_masuk' => '11:30',
                'jam_pulang_jumat_sabtu_libur' => '16:30',
                'jam_pulang_sabtu' => '11:30',
                'toleransi_terlambat_menit' => 15,
                'wajib_selfie' => '1',
                'maks_akurasi_gps_meter' => 80,
                'blokir_multi_akun_perangkat' => '1',
                'wajib_wifi_kantor' => '1',
                'daftar_ip_kantor' => '192.168.1.0/24, 10.0.0.5',
            ])
            ->assertRedirect(route('admin.absensi.pengaturan'))
            ->assertSessionHas('success');

        $pengaturan = AbsensiPengaturan::current();
        $this->assertTrue($pengaturan->wajib_selfie);
        $this->assertSame(80, $pengaturan->maks_akurasi_gps_meter);
        $this->assertTrue($pengaturan->blokir_multi_akun_perangkat);
        $this->assertTrue($pengaturan->wajib_wifi_kantor);
        $this->assertSame(['192.168.1.0/24', '10.0.0.5'], $pengaturan->parsedAllowedIps());

        $this->actingAs($admin)
            ->from(route('admin.absensi.pengaturan'))
            ->put(route('admin.absensi.pengaturan.update'), [
                'jam_masuk' => '07:30',
                'jam_pulang_senin_kamis' => '16:00',
                'jam_pulang_jumat_sabtu_masuk' => '11:30',
                'jam_pulang_jumat_sabtu_libur' => '16:30',
                'jam_pulang_sabtu' => '11:30',
                'toleransi_terlambat_menit' => 15,
                'wajib_wifi_kantor' => '1',
                'daftar_ip_kantor' => '999.999.999.999/99',
            ])
            ->assertSessionHasErrors('daftar_ip_kantor');
    }

    public function test_enforces_batas_akhir_pulang_and_logs_audit_event(): void
    {
        $user = $this->createPegawaiUser();
        $pengaturan = AbsensiPengaturan::current();
        $pengaturan->update(['batas_akhir_pulang' => '18:00:00']);

        $this->travelTo(Carbon::create(2026, 12, 3, 7, 25, 0, 'Asia/Jakarta')->utc());
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 15.0,
            ])
            ->assertOk();

        $this->travelTo(Carbon::create(2026, 12, 3, 18, 30, 0, 'Asia/Jakarta')->utc());
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.keluar'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 15.0,
                'kegiatan_harian' => 'Pelayanan poli umum dan pencatatan rekam medis pasien hari ini.',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Batas akhir presensi keluar pukul 18:00 WIB telah terlewati.');

        $this->assertDatabaseHas('absensi_audit_log', [
            'user_id' => $user->id,
            'tipe_event' => TipeEventAudit::GagalBatasWaktu->value,
        ]);
    }

    public function test_validates_gps_accuracy_against_spoofing_and_max_threshold(): void
    {
        $user = $this->createPegawaiUser();
        $pengaturan = AbsensiPengaturan::current();
        $pengaturan->update(['maks_akurasi_gps_meter' => 50]);

        $this->travelTo(Carbon::create(2026, 12, 3, 7, 25, 0, 'Asia/Jakarta')->utc());

        // Manipulative accuracy <= 0
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 0,
            ])
            ->assertUnprocessable();

        // Accuracy worse than 50m
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 120,
            ])
            ->assertUnprocessable();

        $this->assertSame(
            2,
            AbsensiAuditLog::query()
                ->where('user_id', $user->id)
                ->where('tipe_event', TipeEventAudit::GagalAkurasiGps->value)
                ->count()
        );
    }

    public function test_enforces_office_ip_and_cidr_allowlist_when_enabled(): void
    {
        $user = $this->createPegawaiUser();
        $pengaturan = AbsensiPengaturan::current();
        $pengaturan->update([
            'wajib_wifi_kantor' => true,
            'daftar_ip_kantor' => '10.10.20.0/24',
        ]);

        $this->travelTo(Carbon::create(2026, 12, 3, 7, 25, 0, 'Asia/Jakarta')->utc());

        // Disallowed IP
        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 15.0,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('absensi_audit_log', [
            'user_id' => $user->id,
            'tipe_event' => TipeEventAudit::GagalIpKantor->value,
            'ip_address' => '203.0.113.5',
        ]);

        // Allowed IP inside CIDR
        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '10.10.20.42'])
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 15.0,
            ])
            ->assertOk();
    }

    public function test_detects_multi_account_device_in_flag_and_block_modes(): void
    {
        $user1 = $this->createPegawaiUser('Pegawai Pertama');
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user2 = User::factory()->create(['name' => 'Pegawai Kedua', 'role_id' => $pegawaiRole->id]);
        Pegawai::create(['user_id' => $user2->id, 'nama' => 'Pegawai Kedua']);

        $user3 = User::factory()->create(['name' => 'Pegawai Ketiga', 'role_id' => $pegawaiRole->id]);
        Pegawai::create(['user_id' => $user3->id, 'nama' => 'Pegawai Ketiga']);

        $this->travelTo(Carbon::create(2026, 12, 3, 7, 25, 0, 'Asia/Jakarta')->utc());
        $sharedDeviceId = 'device-shared-uuid-12345';

        // User 1 checks in normally
        $this->actingAs($user1)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 12.0,
                'device_id' => $sharedDeviceId,
            ])
            ->assertOk();

        // Flag mode (blokir_multi_akun_perangkat = false): User 2 succeeds but flagged
        $this->actingAs($user2)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 12.0,
                'device_id' => $sharedDeviceId,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_anomali', true);

        $this->assertDatabaseHas('absensi_audit_log', [
            'user_id' => $user2->id,
            'tipe_event' => TipeEventAudit::MultiAkunPerangkat->value,
            'tingkat' => TingkatAnomali::Peringatan->value,
        ]);

        // Block mode (blokir_multi_akun_perangkat = true): User 3 is blocked
        AbsensiPengaturan::current()->update(['blokir_multi_akun_perangkat' => true]);

        $this->actingAs($user3)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 12.0,
                'device_id' => $sharedDeviceId,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('absensi_audit_log', [
            'user_id' => $user3->id,
            'tipe_event' => TipeEventAudit::MultiAkunPerangkat->value,
            'tingkat' => TingkatAnomali::Kritis->value,
        ]);
    }

    public function test_enforces_required_selfie_and_authorizes_private_photo_access(): void
    {
        config()->set('filesystems.default', 's3');
        Storage::fake('s3');

        $owner = $this->createPegawaiUser('Pemilik Selfie');
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $otherPegawai = User::factory()->create(['role_id' => $pegawaiRole->id]);
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        AbsensiPengaturan::current()->update(['wajib_selfie' => true]);
        $this->travelTo(Carbon::create(2026, 12, 3, 7, 25, 0, 'Asia/Jakarta')->utc());

        // Missing selfie fails
        $this->actingAs($owner)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
            ])
            ->assertUnprocessable();

        // Invalid base64 selfie fails
        $this->actingAs($owner)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
                'foto_selfie' => 'data:image/png;base64,not-a-valid-image',
            ])
            ->assertUnprocessable();

        $this->assertSame(
            2,
            AbsensiAuditLog::query()
                ->where('user_id', $owner->id)
                ->where('tipe_event', TipeEventAudit::GagalSelfie->value)
                ->count()
        );

        // Valid selfie succeeds and stores privately
        $this->actingAs($owner)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
                'foto_selfie' => self::VALID_PNG_DATA_URI,
            ])
            ->assertOk();

        $absensi = Absensi::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertSame("foto_selfie/2026/12/03/{$absensi->id}/masuk.png", $absensi->foto_masuk_path);
        Storage::disk('s3')->assertExists($absensi->foto_masuk_path);

        // Owner & admin can view; another pegawai gets 403
        $this->actingAs($owner)
            ->get(route('pegawai.absensi.foto', [$absensi, 'masuk']))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.absensi.foto', [$absensi, 'masuk']))
            ->assertOk();

        $this->actingAs($otherPegawai)
            ->get(route('pegawai.absensi.foto', [$absensi, 'masuk']))
            ->assertForbidden();

        // Check-out selfie stores under foto_selfie/2026/12/03/<id_absensi>/keluar.png on S3
        $this->travelTo(Carbon::create(2026, 12, 3, 16, 10, 0, 'Asia/Jakarta')->utc());
        $this->actingAs($owner)
            ->postJson(route('pegawai.absensi.keluar'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
                'kegiatan_harian' => 'Pelayanan poli umum selesai',
                'foto_selfie' => self::VALID_PNG_DATA_URI,
            ])
            ->assertOk();

        $absensi->refresh();
        $this->assertSame("foto_selfie/2026/12/03/{$absensi->id}/keluar.png", $absensi->foto_keluar_path);
        Storage::disk('s3')->assertExists($absensi->foto_keluar_path);

        $this->actingAs($owner)
            ->get(route('pegawai.absensi.foto', [$absensi, 'keluar']))
            ->assertOk();

        $this->actingAs($otherPegawai)
            ->get(route('pegawai.absensi.foto', [$absensi, 'keluar']))
            ->assertForbidden();
    }

    public function test_rate_limits_absensi_submit_endpoint(): void
    {
        $user = $this->createPegawaiUser();
        $this->travelTo(Carbon::create(2026, 12, 3, 7, 25, 0, 'Asia/Jakarta')->utc());

        for ($i = 0; $i < 12; $i++) {
            $this->actingAs($user)
                ->postJson(route('pegawai.absensi.keluar'), [
                    'latitude' => -6.5901240,
                    'longitude' => 106.7889410,
                    'accuracy' => 10.0,
                ])
                ->assertUnprocessable();
        }

        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.keluar'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
            ])
            ->assertTooManyRequests();
    }
}
