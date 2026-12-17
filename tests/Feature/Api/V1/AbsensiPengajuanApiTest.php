<?php

namespace Tests\Feature\Api\V1;

use App\Enums\Absensi\JenisPengajuanAbsensi;
use App\Enums\Absensi\StatusPengajuanAbsensi;
use App\Models\AbsensiPengajuan;
use App\Models\Master\Pegawai;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AbsensiPengajuanApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_own_pengajuan_with_metadata(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        AbsensiPengajuan::create([
            'user_id' => $user->id,
            'jenis' => JenisPengajuanAbsensi::Izin,
            'tanggal_mulai' => '2026-06-10',
            'tanggal_selesai' => '2026-06-11',
            'alasan' => 'Urusan keluarga',
            'status' => StatusPengajuanAbsensi::Menunggu,
        ]);

        AbsensiPengajuan::create([
            'user_id' => $otherUser->id,
            'jenis' => JenisPengajuanAbsensi::Sakit,
            'tanggal_mulai' => '2026-06-12',
            'tanggal_selesai' => '2026-06-12',
            'alasan' => 'Demam tinggi',
            'status' => StatusPengajuanAbsensi::Menunggu,
        ]);

        Sanctum::actingAs($user);

        $this->getJson(route('api.v1.absensi.pengajuan.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.jenis', JenisPengajuanAbsensi::Izin->value)
            ->assertJsonPath('meta.pending_count', 1)
            ->assertJsonStructure([
                'meta' => ['pending_count', 'jenis_options', 'status_options'],
            ]);
    }

    public function test_store_creates_izin_with_lampiran_and_koreksi_masuk(): void
    {
        Storage::fake();

        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $user = User::factory()->create(['role_id' => $pegawaiRole->id]);
        Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Dewi Lestari',
        ]);

        Sanctum::actingAs($user);

        $lampiran = UploadedFile::fake()->create('surat-dokter.pdf', 120, 'application/pdf');

        $response = $this->post(route('api.v1.absensi.pengajuan.store'), [
            'jenis' => JenisPengajuanAbsensi::Sakit->value,
            'tanggal_mulai' => '2026-06-15',
            'tanggal_selesai' => '2026-06-16',
            'alasan' => 'Rawat jalan sesuai surat dokter.',
            'lampiran' => $lampiran,
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.jenis', JenisPengajuanAbsensi::Sakit->value)
            ->assertJsonPath('data.status', 'Menunggu')
            ->assertJsonPath('data.has_lampiran', true);

        $pengajuanId = (string) $response->json('data.id');
        $pengajuan = AbsensiPengajuan::query()->findOrFail($pengajuanId);

        $this->assertNotNull($pengajuan->lampiran_path);
        Storage::disk()->assertExists($pengajuan->lampiran_path);

        // Koreksi masuk requires jam_koreksi
        $this->postJson(route('api.v1.absensi.pengajuan.store'), [
            'jenis' => JenisPengajuanAbsensi::KoreksiMasuk->value,
            'tanggal_mulai' => '2026-06-14',
            'jam_koreksi' => '07:35',
            'alasan' => 'Lupa menekan tombol masuk saat apel pagi.',
        ])->assertCreated()
            ->assertJsonPath('data.jenis', JenisPengajuanAbsensi::KoreksiMasuk->value)
            ->assertJsonPath('data.tanggal_selesai', '2026-06-14')
            ->assertJsonPath('data.jam_koreksi', '07:35');
    }

    public function test_show_and_lampiran_enforce_ownership_and_approver_access(): void
    {
        Storage::fake();

        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $owner = User::factory()->create(['role_id' => $pegawaiRole->id]);
        $otherPegawai = User::factory()->create(['role_id' => $pegawaiRole->id]);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $path = UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf')->store('absensi/pengajuan');

        $pengajuan = AbsensiPengajuan::create([
            'user_id' => $owner->id,
            'jenis' => JenisPengajuanAbsensi::Cuti,
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-07-03',
            'alasan' => 'Cuti tahunan',
            'lampiran_path' => $path,
            'status' => StatusPengajuanAbsensi::Menunggu,
        ]);

        Sanctum::actingAs($owner);
        $this->getJson(route('api.v1.absensi.pengajuan.show', $pengajuan))
            ->assertOk()
            ->assertJsonPath('data.id', $pengajuan->id);
        $this->get(route('api.v1.absensi.pengajuan.lampiran', $pengajuan))
            ->assertOk();

        Sanctum::actingAs($otherPegawai);
        $this->getJson(route('api.v1.absensi.pengajuan.show', $pengajuan))
            ->assertForbidden();
        $this->getJson(route('api.v1.absensi.pengajuan.lampiran', $pengajuan))
            ->assertForbidden();

        Sanctum::actingAs($admin);
        $this->getJson(route('api.v1.absensi.pengajuan.show', $pengajuan))
            ->assertOk();
        $this->get(route('api.v1.absensi.pengajuan.lampiran', $pengajuan))
            ->assertOk();
    }
}
