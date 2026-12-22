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
use Database\Seeders\LokasiSeeders;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ParsesXlsxWorkbook;
use Tests\TestCase;

class AbsensiPengajuanTest extends TestCase
{
    use ParsesXlsxWorkbook, RefreshDatabase;

    public function test_pegawai_can_submit_dinas_luar_with_private_attachment_and_other_pegawai_cannot_read_it(): void
    {
        config()->set('filesystems.default', 's3');
        Storage::fake('s3');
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
        Storage::disk('s3')->assertExists($pengajuan->lampiran_path);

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

        $xlsxResponse = $this->actingAs($admin)
            ->get(route('admin.absensi.rekap.export', ['bulan' => '2026-12']))
            ->assertOk();

        $parsed = $this->parseXlsx((string) $xlsxResponse->getContent());
        $xlsxRow = $this->mapMatrixXlsxRow($parsed['rows'], 7);

        $this->assertSame('DL', $xlsxRow['03 Masuk']['value']);
        $this->assertSame('FFDBEAFE', $xlsxRow['03 Masuk']['fill']);
        $this->assertSame('2', $xlsxRow['Dinas Luar']['value']);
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

    public function test_check_in_followed_by_approved_dinas_luar_preserves_jam_masuk_and_counts_as_dl_in_rekap(): void
    {
        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $pegawaiUser = User::factory()->create(['name' => 'Bidan Sari', 'role_id' => $pegawaiRole->id]);
        $pegawai = Pegawai::create([
            'user_id' => $pegawaiUser->id,
            'nama' => 'Bidan Sari',
            'nip' => '199205052020012003',
            'shift_tim' => 'A',
        ]);
        $admin = User::factory()->create(['name' => 'Admin PKM', 'role_id' => $adminRole->id]);

        // Employee checks in first for morning proof, then submits Dinas Luar for the same date
        Absensi::create([
            'user_id' => $pegawaiUser->id,
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-12-03',
            'jam_masuk' => '07:28:00',
            'status' => 'Hadir',
        ]);

        $dinasLuar = AbsensiPengajuan::create([
            'user_id' => $pegawaiUser->id,
            'pegawai_id' => $pegawai->id,
            'jenis' => JenisPengajuanAbsensi::DinasLuar,
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-03',
            'alasan' => 'Rapat koordinasi di Dinas Kesehatan',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.absensi.pengajuan.approve', $dinasLuar))
            ->assertRedirect();

        $this->assertDatabaseHas('absensi', [
            'user_id' => $pegawaiUser->id,
            'tanggal' => '2026-12-03 00:00:00',
            'jam_masuk' => '07:28:00',
            'status' => 'Dinas Luar',
        ]);

        $this->travelTo(Carbon::create(2026, 12, 4, 10, 0, 0, 'Asia/Jakarta')->utc());

        $matrix = app(AbsensiRekapService::class)->buildMonthlyMatrix(
            collect([$pegawai]),
            Carbon::create(2026, 12, 1, 0, 0, 0, 'Asia/Jakarta'),
            AbsensiPengaturan::current(),
        );

        $row = $matrix['rows'][0];
        $this->assertSame('07:28', $row['cells'][3]['masuk']);
        $this->assertSame('DL', $row['cells'][3]['kode_status']);
        $this->assertSame(1, $row['summary']['dinas_luar']);
        $this->assertSame(0, $row['summary']['hadir']);
        $this->assertSame(0, $row['summary']['belum_pulang']);

        $this->actingAs($admin)
            ->get(route('admin.absensi.rekap', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSeeText('07:28')
            ->assertSeeText('DL');

        $xlsxResponse = $this->actingAs($admin)
            ->get(route('admin.absensi.rekap.export', ['bulan' => '2026-12']))
            ->assertOk();

        $parsed = $this->parseXlsx((string) $xlsxResponse->getContent());
        $xlsxRow = $this->mapMatrixXlsxRow($parsed['rows'], 7);

        $this->assertSame('07:28', $xlsxRow['03 Masuk']['value']);
        $this->assertSame('DL', $xlsxRow['03 Keluar']['value']);
        $this->assertSame('FFDBEAFE', $xlsxRow['03 Keluar']['fill']);
        $this->assertSame('1', $xlsxRow['Dinas Luar']['value']);
        $this->assertSame('0', $xlsxRow['Total Hadir']['value']);
        $this->assertSame('0', $xlsxRow['Belum Pulang']['value']);
    }

    public function test_approved_dinas_luar_allows_check_in_proof_without_overwriting_status_while_izin_blocks_check_in(): void
    {
        $this->seed([RoleSeeders::class, LokasiSeeders::class]);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $dlUser = User::factory()->create(['name' => 'Perawat DL', 'role_id' => $pegawaiRole->id]);
        $dlPegawai = Pegawai::create([
            'user_id' => $dlUser->id,
            'nama' => 'Perawat DL',
            'shift_tim' => 'A',
        ]);

        $izinUser = User::factory()->create(['name' => 'Perawat Izin', 'role_id' => $pegawaiRole->id]);
        $izinPegawai = Pegawai::create([
            'user_id' => $izinUser->id,
            'nama' => 'Perawat Izin',
            'shift_tim' => 'A',
        ]);

        $this->travelTo(Carbon::create(2026, 12, 3, 7, 25, 0, 'Asia/Jakarta')->utc());

        // Pre-approved Dinas Luar for today
        Absensi::create([
            'user_id' => $dlUser->id,
            'pegawai_id' => $dlPegawai->id,
            'tanggal' => '2026-12-03',
            'status' => 'Dinas Luar',
            'keterangan' => 'Posyandu RW 02',
        ]);

        // Pre-approved Izin for today
        Absensi::create([
            'user_id' => $izinUser->id,
            'pegawai_id' => $izinPegawai->id,
            'tanggal' => '2026-12-03',
            'status' => 'Izin',
            'keterangan' => 'Urusan keluarga',
        ]);

        // Coordinates far outside Puskesmas radius (~9 km away) should bypass radius check for approved Dinas Luar
        $this->actingAs($dlUser)
            ->postJson(route('pegawai.absensi.cek-lokasi'), [
                'latitude' => -6.6500000,
                'longitude' => 106.8500000,
            ])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('dinas_luar', true);

        $this->actingAs($dlUser)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.6500000,
                'longitude' => 106.8500000,
                'accuracy' => 10.0,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'Dinas Luar')
            ->assertJsonPath('data.jam_masuk', '07:25');

        $this->assertDatabaseHas('absensi', [
            'user_id' => $dlUser->id,
            'tanggal' => '2026-12-03 00:00:00',
            'jam_masuk' => '07:25:00',
            'status' => 'Dinas Luar',
            'keterangan' => 'Posyandu RW 02',
        ]);

        $this->actingAs($izinUser)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
            ])
            ->assertStatus(422);
    }

    public function test_approved_koreksi_masuk_syncs_checked_in_at_and_rekap_minus_minutes(): void
    {
        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $pegawaiUser = User::factory()->create(['role_id' => $pegawaiRole->id]);
        $pegawai = Pegawai::create([
            'user_id' => $pegawaiUser->id,
            'nama' => 'dr. Koreksi Sinkron',
            'shift_tim' => 'A',
        ]);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $pengaturan = AbsensiPengaturan::current();
        $pengaturan->update([
            'jam_masuk' => '07:30:00',
            'jam_pulang_senin_kamis' => '16:00:00',
            'toleransi_terlambat_menit' => 0,
        ]);

        $absensi = Absensi::create([
            'user_id' => $pegawaiUser->id,
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-12-03',
            'jam_masuk' => '07:30:00',
            'checked_in_at' => Carbon::create(2026, 12, 3, 7, 30, 0, 'Asia/Jakarta')->utc(),
            'jam_keluar' => '16:00:00',
            'checked_out_at' => Carbon::create(2026, 12, 3, 16, 0, 0, 'Asia/Jakarta')->utc(),
            'status' => 'Hadir',
        ]);

        $koreksi = AbsensiPengajuan::create([
            'user_id' => $pegawaiUser->id,
            'pegawai_id' => $pegawai->id,
            'jenis' => JenisPengajuanAbsensi::KoreksiMasuk,
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-03',
            'jam_koreksi' => '07:31:00',
            'alasan' => 'Penyesuaian jam masuk aktual.',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.absensi.pengajuan.approve', $koreksi), [
                'catatan_penyetuju' => 'Disetujui.',
            ])
            ->assertRedirect();

        $fresh = $absensi->fresh();
        $this->assertSame('07:31:00', $fresh->jam_masuk);
        $this->assertSame('07:31', $fresh->checked_in_at->copy()->timezone('Asia/Jakarta')->format('H:i'));

        $matrix = app(AbsensiRekapService::class)->buildMonthlyMatrix(
            collect([$pegawai]),
            Carbon::create(2026, 12, 1, 0, 0, 0, 'Asia/Jakarta'),
            $pengaturan,
        );

        $this->assertSame(1, $matrix['rows'][0]['summary']['total_terlambat_menit']);
        $this->assertSame('1m', $matrix['rows'][0]['summary']['total_terlambat_label']);
        $this->assertSame('-1m', $matrix['rows'][0]['summary']['total_minus_label']);
        $this->assertSame('8j 29m', $matrix['rows'][0]['summary']['total_kerja_label']);
    }
}
