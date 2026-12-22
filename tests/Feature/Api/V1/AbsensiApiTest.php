<?php

namespace Tests\Feature\Api\V1;

use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\LokasiSeeders;
use Database\Seeders\RoleSeeders;
use Database\Seeders\ShiftScheduleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AbsensiApiTest extends TestCase
{
    use RefreshDatabase;

    private const string SAMPLE_BASE64_PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_status_returns_today_context_and_hides_office_ip_list(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 8, 0, 0, 'Asia/Jakarta'));

        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);

        Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Ani Wijaya',
            'shift_tim' => 'A',
        ]);

        Lokasi::create([
            'nama_lokasi' => 'Puskesmas Merdeka',
            'alamat' => 'Jl. Merdeka No. 1',
            'latitude' => -2.9761,
            'longitude' => 104.7754,
            'radius_meter' => 100,
        ]);

        AbsensiPengaturan::current()->update([
            'wajib_selfie' => true,
            'wajib_wifi_kantor' => true,
            'daftar_ip_kantor' => '10.10.10.0/24',
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson(route('api.v1.absensi.status'));

        $response->assertOk()
            ->assertJsonPath('data.today', '2026-06-10')
            ->assertJsonPath('data.absensi_hari_ini', null)
            ->assertJsonPath('data.pengaturan.wajib_selfie', true)
            ->assertJsonPath('data.pengaturan.wajib_wifi_kantor', true)
            ->assertJsonCount(1, 'data.lokasi_terdaftar')
            ->assertJsonMissingPath('data.pengaturan.daftar_ip_kantor');
    }

    public function test_cek_lokasi_validates_coordinates_inside_and_outside_radius(): void
    {
        $user = User::factory()->create();
        Lokasi::create([
            'nama_lokasi' => 'Puskesmas Merdeka',
            'latitude' => -2.9761,
            'longitude' => 104.7754,
            'radius_meter' => 100,
        ]);

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.absensi.cek-lokasi'), [
            'latitude' => -2.9761,
            'longitude' => 104.7754,
            'akurasi' => 10,
        ])->assertOk()
            ->assertJsonPath('valid', true);

        $this->postJson(route('api.v1.absensi.cek-lokasi'), [
            'latitude' => -2.9900,
            'longitude' => 104.7900,
            'akurasi' => 10,
        ])->assertUnprocessable()
            ->assertJsonPath('valid', false);
    }

    public function test_masuk_and_keluar_support_multipart_selfie_upload_and_serve_private_photo(): void
    {
        Storage::fake();
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 7, 25, 0, 'Asia/Jakarta'));

        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $user = User::factory()->create(['role_id' => $pegawaiRole->id]);
        $otherUser = User::factory()->create(['role_id' => $pegawaiRole->id]);

        Lokasi::create([
            'nama_lokasi' => 'Puskesmas Merdeka',
            'latitude' => -2.9761,
            'longitude' => 104.7754,
            'radius_meter' => 100,
        ]);

        AbsensiPengaturan::current()->update([
            'wajib_selfie' => true,
            'wajib_wifi_kantor' => false,
        ]);

        Sanctum::actingAs($user);

        // Missing selfie when required must fail
        $this->postJson(route('api.v1.absensi.masuk'), [
            'latitude' => -2.9761,
            'longitude' => 104.7754,
            'accuracy' => 12,
            'device_id' => 'flutter-device-001',
        ])->assertUnprocessable();

        $pngBinary = (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
            true,
        );
        $selfieMasuk = UploadedFile::fake()->createWithContent('masuk.png', $pngBinary);

        $masukResponse = $this->post(route('api.v1.absensi.masuk'), [
            'latitude' => -2.9761,
            'longitude' => 104.7754,
            'accuracy' => 12,
            'device_id' => 'flutter-device-001',
            'foto_selfie' => $selfieMasuk,
        ], ['Accept' => 'application/json']);

        $masukResponse->assertOk()
            ->assertJsonPath('data.status', 'Hadir')
            ->assertJsonPath('data.has_foto_masuk', true)
            ->assertJsonPath('data.has_foto_keluar', false);

        $absensiId = (string) $masukResponse->json('data.id');
        $absensi = Absensi::query()->findOrFail($absensiId);

        $this->assertNotNull($absensi->foto_masuk_path);
        Storage::disk()->assertExists($absensi->foto_masuk_path);

        // Check-out requires kegiatan_harian (min 10 chars)
        Carbon::setTestNow(Carbon::create(2026, 6, 10, 16, 10, 0, 'Asia/Jakarta'));

        $this->post(route('api.v1.absensi.keluar'), [
            'latitude' => -2.9761,
            'longitude' => 104.7754,
            'accuracy' => 10,
            'device_id' => 'flutter-device-001',
            'kegiatan_harian' => 'pendek',
            'foto_selfie' => self::SAMPLE_BASE64_PNG,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kegiatan_harian']);

        $selfieKeluar = UploadedFile::fake()->createWithContent('keluar.png', $pngBinary);

        $this->post(route('api.v1.absensi.keluar'), [
            'latitude' => -2.9761,
            'longitude' => 104.7754,
            'accuracy' => 10,
            'device_id' => 'flutter-device-001',
            'kegiatan_harian' => 'Pelayanan pasien poli umum dan pencatatan rekam medis.',
            'foto_selfie' => $selfieKeluar,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.id', $absensiId)
            ->assertJsonPath('data.has_foto_keluar', true);

        $absensi->refresh();
        $this->assertNotNull($absensi->foto_keluar_path);
        Storage::disk()->assertExists($absensi->foto_keluar_path);

        // Owner can download selfie
        $this->get(route('api.v1.absensi.foto', ['absensi' => $absensi->id, 'tipe' => 'masuk']))
            ->assertOk();

        // Another regular user is forbidden
        Sanctum::actingAs($otherUser);
        $this->getJson(route('api.v1.absensi.foto', ['absensi' => $absensi->id, 'tipe' => 'masuk']))
            ->assertForbidden();
    }

    public function test_riwayat_and_rekap_only_return_authenticated_users_records(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 15, 9, 0, 0, 'Asia/Jakarta'));

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Absensi::create([
            'user_id' => $user->id,
            'tanggal' => '2026-06-02',
            'jam_masuk' => '07:20:00',
            'jam_keluar' => '16:05:00',
            'status' => 'Hadir',
            'kegiatan_harian' => 'Pemeriksaan rutin pasien poli umum.',
        ]);

        Absensi::create([
            'user_id' => $user->id,
            'tanggal' => '2026-06-10',
            'jam_masuk' => '07:50:00',
            'status' => 'Hadir',
        ]);

        Absensi::create([
            'user_id' => $otherUser->id,
            'tanggal' => '2026-06-10',
            'jam_masuk' => '07:15:00',
            'status' => 'Hadir',
        ]);

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.absensi.riwayat', [
            'tanggal_dari' => '2026-06-05',
            'tanggal_sampai' => '2026-06-15',
        ]))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.tanggal', '2026-06-10');

        $this->getJson(route('api.v1.absensi.rekap', ['bulan' => '2026-06']))
            ->assertOk()
            ->assertJsonPath('data.bulan', '2026-06')
            ->assertJsonPath('data.summary.hadir', 2)
            ->assertJsonPath('data.summary.lengkap', 1)
            ->assertJsonCount(30, 'data.days');
    }

    public function test_status_returns_open_cross_day_attendance_and_satpam_shift_schedule(): void
    {
        $this->seed([LokasiSeeders::class, ShiftScheduleSeeder::class]);

        AbsensiPengaturan::current()->update([
            'wajib_selfie' => false,
            'wajib_wifi_kantor' => false,
            'blokir_multi_akun_perangkat' => false,
        ]);

        $yadi = Pegawai::query()->with('user')->where('nama', 'Pak Yadi')->firstOrFail();
        $malamShift = Shift::query()->where('kode', 'MALAM')->firstOrFail();

        // Pak Yadi clocked in for MALAM shift on 2026-12-02 19:05
        Absensi::query()->create([
            'user_id' => $yadi->user_id,
            'pegawai_id' => $yadi->id,
            'shift_id' => $malamShift->id,
            'tanggal' => '2026-12-02',
            'shift_date' => '2026-12-02',
            'jam_masuk' => '19:05:00',
            'checked_in_at' => Carbon::parse('2026-12-02 19:05:00', 'Asia/Jakarta')->timezone(config('app.timezone')),
            'status' => 'Hadir',
        ]);

        // Next morning 2026-12-03 07:05 (Pak Yadi's Dec 3 schedule is OFF, but Dec 2 MALAM is still open before 12:00 cutoff)
        Carbon::setTestNow(Carbon::parse('2026-12-03 07:05:00', 'Asia/Jakarta'));

        Sanctum::actingAs($yadi->user);

        $this->getJson(route('api.v1.absensi.status'))
            ->assertOk()
            ->assertJsonPath('data.today', '2026-12-03')
            ->assertJsonPath('data.is_cross_day_active', true)
            ->assertJsonPath('data.absensi_hari_ini.shift_date', '2026-12-02')
            ->assertJsonPath('data.absensi_hari_ini.shift_kode', 'MALAM')
            ->assertJsonPath('data.absensi_hari_ini.is_cross_day', true)
            ->assertJsonPath('data.absensi_hari_ini.jam_masuk', '19:05')
            ->assertJsonPath('data.absensi_hari_ini.jam_keluar', null)
            ->assertJsonPath('data.jadwal_hari_ini.shift_kode', 'OFF')
            ->assertJsonPath('data.jadwal_hari_ini.is_off', true);
    }
}
