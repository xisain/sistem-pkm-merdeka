<?php

namespace Tests\Feature;

use App\Enums\Absensi\JenisPengajuanAbsensi;
use App\Enums\Absensi\StatusPengajuanAbsensi;
use App\Enums\Absensi\TipeEventAudit;
use App\Models\Absensi;
use App\Models\AbsensiPengajuan;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Pegawai;
use App\Models\Role;
use App\Models\User;
use App\Services\Absensi\AbsensiRekapService;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AbsensiPengajuanTest extends TestCase
{
    use RefreshDatabase;

    public function test_pegawai_can_submit_dinas_luar_with_private_attachment_and_other_pegawai_cannot_read_it(): void
    {
        Storage::fake('local');
        $this->seed(RoleSeeders::class);

        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $kepalaTuRole = Role::query()->where('slug', 'kepala_tu')->firstOrFail();

        $owner = User::factory()->create(['name' => 'Bidan Ani', 'role_id' => $pegawaiRole->id]);
        $pegawai = Pegawai::create(['user_id' => $owner->id, 'nama' => 'Bidan Ani', 'shift_tim' => 'A']);

        $otherPegawai = User::factory()->create(['name' => 'Pegawai Lain', 'role_id' => $pegawaiRole->id]);
        $kepalaTu = User::factory()->create(['name' => 'Kepala TU', 'role_id' => $kepalaTuRole->id]);

        $file = UploadedFile::fake()->create('surat-tugas-posyandu.pdf', 120, 'application/pdf');

        $this->actingAs($owner)
            ->post(route('pegawai.absensi.pengajuan.store'), [
                'jenis' => JenisPengajuanAbsensi::DinasLuar->value,
                'tanggal_mulai' => '2026-12-03',
                'tanggal_selesai' => '2026-12-04',
                'alasan' => 'Posyandu RW 05 Kelurahan Merdeka',
                'lampiran' => $file,
            ])
            ->assertRedirect(route('pegawai.absensi.pengajuan.index'));

        $pengajuan = AbsensiPengajuan::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertSame($pegawai->id, $pengajuan->pegawai_id);
        $this->assertSame(StatusPengajuanAbsensi::Menunggu, $pengajuan->status);
        $this->assertNotNull($pengajuan->lampiran_path);
        Storage::disk('local')->assertExists($pengajuan->lampiran_path);

        // Private attachment authorization
        $this->actingAs($owner)
            ->get(route('pegawai.absensi.pengajuan.lampiran', $pengajuan))
            ->assertOk();

        $this->actingAs($kepalaTu)
            ->get(route('kepala-tu.absensi.pengajuan.lampiran', $pengajuan))
            ->assertOk();

        $this->actingAs($otherPegawai)
            ->get(route('pegawai.absensi.pengajuan.lampiran', $pengajuan))
            ->assertForbidden();
    }

    public function test_correction_request_requires_jam_koreksi_and_approval_syncs_absensi_and_rekap(): void
    {
        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $pegawaiUser = User::factory()->create(['name' => 'Perawat Budi', 'role_id' => $pegawaiRole->id]);
        $pegawai = Pegawai::create([
            'user_id' => $pegawaiUser->id,
            'nama' => 'Perawat Budi',
            'nip' => '199103032019031002',
            'shift_tim' => 'A',
        ]);
        $admin = User::factory()->create(['name' => 'Admin PKM', 'role_id' => $adminRole->id]);

        // Missing jam_koreksi fails validation
        $this->actingAs($pegawaiUser)
            ->post(route('pegawai.absensi.pengajuan.store'), [
                'jenis' => JenisPengajuanAbsensi::KoreksiKeluar->value,
                'tanggal_mulai' => '2026-12-03',
                'alasan' => 'Lupa klik presensi keluar',
            ])
            ->assertSessionHasErrors('jam_koreksi');

        // Submit Dinas Luar for Dec 3-4 and Koreksi Keluar for Dec 7
        Absensi::create([
            'user_id' => $pegawaiUser->id,
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-12-07',
            'jam_masuk' => '07:25:00',
            'status' => 'Hadir',
        ]);

        $dinasLuar = AbsensiPengajuan::create([
            'user_id' => $pegawaiUser->id,
            'pegawai_id' => $pegawai->id,
            'jenis' => JenisPengajuanAbsensi::DinasLuar,
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-04',
            'alasan' => 'Kegiatan Pusling',
        ]);

        $koreksi = AbsensiPengajuan::create([
            'user_id' => $pegawaiUser->id,
            'pegawai_id' => $pegawai->id,
            'jenis' => JenisPengajuanAbsensi::KoreksiKeluar,
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-07',
            'jam_koreksi' => '16:05:00',
            'alasan' => 'Lupa presensi keluar',
        ]);

        // Pegawai cannot approve
        $this->actingAs($pegawaiUser)
            ->post(route('pegawai.absensi.pengajuan.approve', $dinasLuar))
            ->assertForbidden();

        // Admin approves both
        $this->actingAs($admin)
            ->post(route('admin.absensi.pengajuan.approve', $dinasLuar), [
                'catatan_penyetuju' => 'Surat tugas sesuai.',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.absensi.pengajuan.approve', $koreksi))
            ->assertRedirect();

        $this->assertDatabaseHas('absensi', [
            'user_id' => $pegawaiUser->id,
            'tanggal' => '2026-12-03 00:00:00',
            'status' => 'Dinas Luar',
        ]);
        $this->assertDatabaseHas('absensi', [
            'user_id' => $pegawaiUser->id,
            'tanggal' => '2026-12-04 00:00:00',
            'status' => 'Dinas Luar',
        ]);
        $this->assertDatabaseHas('absensi', [
            'user_id' => $pegawaiUser->id,
            'tanggal' => '2026-12-07 00:00:00',
            'jam_keluar' => '16:05:00',
            'status' => 'Hadir',
        ]);

        $this->assertDatabaseHas('absensi_audit_log', [
            'user_id' => $pegawaiUser->id,
            'actor_user_id' => $admin->id,
            'tipe_event' => TipeEventAudit::PengajuanDisetujui->value,
        ]);

        // Check Rekap matrix & CSV export
        $this->travelTo(Carbon::create(2026, 12, 8, 10, 0, 0, 'Asia/Jakarta')->utc());
        $rekapService = app(AbsensiRekapService::class);
        $matrix = $rekapService->buildMonthlyMatrix(
            collect([$pegawai]),
            Carbon::create(2026, 12, 1, 0, 0, 0, 'Asia/Jakarta'),
            AbsensiPengaturan::current(),
        );

        $row = $matrix['rows'][0];
        $this->assertSame('DL', $row['cells'][3]['kode_status']);
        $this->assertSame('DL', $row['cells'][4]['kode_status']);
        $this->assertSame(2, $row['summary']['dinas_luar']);
        $this->assertSame(1, $row['summary']['hadir']);
        $this->assertSame(1, $row['summary']['lengkap']);

        $this->actingAs($admin)
            ->get(route('admin.absensi.rekap', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSeeText('DL');

        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.absensi.rekap.export', ['bulan' => '2026-12']))
            ->assertOk();

        $stripped = preg_replace('/^\xEF\xBB\xBF/', '', (string) $csvResponse->getContent()) ?? '';
        $lines = preg_split('/\r\n|\n|\r/', trim($stripped));
        $header = str_getcsv($lines[0]);
        $csvRow = array_combine($header, str_getcsv($lines[1]));

        $this->assertSame('DL', $csvRow['03 Masuk']);
        $this->assertSame('2', $csvRow['Dinas Luar']);
    }

    public function test_privileged_role_can_reject_pengajuan_and_logs_audit(): void
    {
        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $pegawaiUser = User::factory()->create(['role_id' => $pegawaiRole->id]);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $pengajuan = AbsensiPengajuan::create([
            'user_id' => $pegawaiUser->id,
            'jenis' => JenisPengajuanAbsensi::Izin,
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => '2026-12-09',
            'alasan' => 'Keperluan keluarga',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.absensi.pengajuan.reject', $pengajuan), [
                'catatan_penyetuju' => 'Jadwal pelayanan padat.',
            ])
            ->assertRedirect();

        $this->assertSame(StatusPengajuanAbsensi::Ditolak, $pengajuan->fresh()->status);
        $this->assertDatabaseHas('absensi_audit_log', [
            'user_id' => $pegawaiUser->id,
            'actor_user_id' => $admin->id,
            'tipe_event' => TipeEventAudit::PengajuanDitolak->value,
        ]);
    }
}
