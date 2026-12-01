<?php

namespace Tests\Feature;

use App\Enums\SPM\AksiRiwayatData;
use App\Enums\SPM\PeriodeEvaluasi;
use App\Enums\SPM\StatusDataBulanan;
use App\Enums\SPM\StatusRtl;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\SPM\DataBulanan;
use App\Models\SPM\Evaluasi;
use App\Models\SPM\Indikator;
use App\Models\SPM\Target;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpmControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $role = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['nama' => 'administrator', 'tugas' => 'Administrator sistem']
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_spm_dashboard_and_all_create_views_render(): void
    {
        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->get(route('admin.spm.dashboard'))
            ->assertOk()
            ->assertSeeText('Dashboard Standar Pelayanan Minimal');

        $this->actingAs($admin)
            ->get(route('admin.spm.indikator.index'))
            ->assertOk()
            ->assertSeeText('Master Indikator SPM');

        $this->actingAs($admin)
            ->get(route('admin.spm.target.index'))
            ->assertOk()
            ->assertSeeText('Target Tahunan SPM');

        $this->actingAs($admin)
            ->get(route('admin.spm.capaian.index'))
            ->assertOk()
            ->assertSeeText('Capaian Bulanan SPM');

        $this->actingAs($admin)
            ->get(route('admin.spm.evaluasi.index'))
            ->assertOk()
            ->assertSeeText('Evaluasi & Rencana Tindak Lanjut');

        $this->actingAs($admin)
            ->get(route('admin.spm.riwayat.index'))
            ->assertOk()
            ->assertSeeText('Riwayat Perubahan Data SPM');

        $this->actingAs($admin)
            ->get(route('admin.spm.indikator.create'))
            ->assertOk()
            ->assertSeeText('Tambah Indikator SPM Baru')
            ->assertSee('name="kode_indikator"', false);

        $this->actingAs($admin)
            ->get(route('admin.spm.target.create'))
            ->assertOk()
            ->assertSeeText('Tambah Target Tahunan SPM')
            ->assertSee('name="jumlah_sasaran"', false);

        $this->actingAs($admin)
            ->get(route('admin.spm.capaian.create'))
            ->assertOk()
            ->assertSeeText('Input Capaian Bulanan SPM')
            ->assertSee('name="jumlah_terlayani"', false);

        $this->actingAs($admin)
            ->get(route('admin.spm.evaluasi.create'))
            ->assertOk()
            ->assertSeeText('Tambah Evaluasi & Rencana Tindak Lanjut')
            ->assertSee('name="analisis_masalah"', false);
    }

    public function test_indikator_store_update_and_destroy_flow(): void
    {
        $admin = $this->createAdminUser();
        $unit = Unit::create(['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true]);
        $pj = Pegawai::create(['nama' => 'Bidan Ratna', 'unit_id' => $unit->id]);

        $this->actingAs($admin)
            ->post(route('admin.spm.indikator.store'), [
                'kode_indikator' => 'SPM-01',
                'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil',
                'definisi_operasional' => 'Standar K6 ibu hamil.',
                'satuan' => 'Ibu Hamil',
                'unit_id' => $unit->id,
                'penanggung_jawab_id' => $pj->id,
                'is_active' => '1',
                'urutan' => 1,
            ])
            ->assertRedirect(route('admin.spm.indikator.index'))
            ->assertSessionHas('success');

        $indikator = Indikator::query()->where('kode_indikator', 'SPM-01')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.spm.indikator.update', $indikator), [
                'kode_indikator' => 'SPM-01',
                'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil (Revisi)',
                'satuan' => 'Ibu Hamil',
                'unit_id' => $unit->id,
                'penanggung_jawab_id' => $pj->id,
                'is_active' => '1',
                'urutan' => 1,
            ])
            ->assertRedirect(route('admin.spm.indikator.index'));

        $this->assertDatabaseHas('spm_indikator', [
            'id' => $indikator->id,
            'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil (Revisi)',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.spm.indikator.destroy', $indikator))
            ->assertRedirect(route('admin.spm.indikator.index'));

        $this->assertDatabaseMissing('spm_indikator', ['id' => $indikator->id]);
    }

    public function test_target_store_update_and_copy_previous_year_flow(): void
    {
        $admin = $this->createAdminUser();
        $indikator = Indikator::create([
            'kode_indikator' => 'SPM-02',
            'nama_indikator' => 'Pelayanan Kesehatan Ibu Bersalin',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.spm.target.store'), [
                'indikator_id' => $indikator->id,
                'tahun' => 2025,
                'jumlah_sasaran' => 180,
                'target_persentase' => 100.00,
                'keterangan' => 'Proyeksi 2025',
            ])
            ->assertRedirect(route('admin.spm.target.index', ['tahun' => 2025]));

        $target = Target::query()->where('indikator_id', $indikator->id)->where('tahun', 2025)->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.spm.target.update', $target), [
                'indikator_id' => $indikator->id,
                'tahun' => 2025,
                'jumlah_sasaran' => 200,
                'target_persentase' => 100.00,
            ])
            ->assertRedirect(route('admin.spm.target.index', ['tahun' => 2025]));

        $this->actingAs($admin)
            ->post(route('admin.spm.target.copy-previous-year'), [
                'tahun_sumber' => 2025,
                'tahun_tujuan' => 2026,
            ])
            ->assertRedirect(route('admin.spm.target.index', ['tahun' => 2026]));

        $this->assertDatabaseHas('spm_target', [
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 200,
        ]);
    }

    public function test_data_bulanan_workflow_and_audit_riwayat(): void
    {
        $admin = $this->createAdminUser();
        $indikator = Indikator::create([
            'kode_indikator' => 'SPM-03',
            'nama_indikator' => 'Pelayanan Kesehatan Bayi Baru Lahir',
        ]);
        $target = Target::create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 100,
            'target_persentase' => 100.00,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.spm.capaian.store'), [
                'target_id' => $target->id,
                'bulan' => 1,
                'jumlah_terlayani' => 20,
                'catatan' => 'Input Januari',
            ])
            ->assertRedirect(route('admin.spm.capaian.index', ['tahun' => 2026]));

        $dataBulanan = DataBulanan::query()->where('target_id', $target->id)->where('bulan', 1)->firstOrFail();
        $this->assertSame(StatusDataBulanan::Draft, $dataBulanan->status);
        $this->assertEquals(20.0, (float) $dataBulanan->capaian_persentase);

        $this->actingAs($admin)
            ->post(route('admin.spm.capaian.submit', $dataBulanan))
            ->assertSessionHas('success');

        $this->assertSame(StatusDataBulanan::Diajukan, $dataBulanan->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.spm.capaian.reject', $dataBulanan), [
                'catatan_verifikasi' => 'Mohon cocokkan dengan register KIA.',
            ])
            ->assertSessionHas('success');

        $this->assertSame(StatusDataBulanan::Ditolak, $dataBulanan->fresh()->status);

        $this->actingAs($admin)
            ->put(route('admin.spm.capaian.update', $dataBulanan), [
                'target_id' => $target->id,
                'bulan' => 1,
                'jumlah_terlayani' => 25,
                'catatan' => 'Sudah dicocokkan',
                'alasan_perubahan' => 'Koreksi 5 bayi dari register KIA',
            ])
            ->assertRedirect(route('admin.spm.capaian.index', ['tahun' => 2026]));

        $this->actingAs($admin)->post(route('admin.spm.capaian.submit', $dataBulanan));
        $this->actingAs($admin)->post(route('admin.spm.capaian.verify', $dataBulanan), [
            'catatan_verifikasi' => 'Sesuai.',
        ]);

        $verified = $dataBulanan->fresh();
        $this->assertSame(StatusDataBulanan::Diverifikasi, $verified->status);
        $this->assertEquals(25.0, (float) $verified->capaian_persentase);
        $this->assertSame(6, $verified->riwayat()->count());
        $this->assertSame(
            AksiRiwayatData::Verified,
            $verified->riwayat()->latest('created_at')->first()->aksi
        );

        // Data terverifikasi tidak dapat diubah atau dihapus
        $this->actingAs($admin)
            ->delete(route('admin.spm.capaian.destroy', $verified))
            ->assertSessionHasErrors('status');
    }

    public function test_evaluasi_store_and_status_update_flow(): void
    {
        $admin = $this->createAdminUser();
        $indikator = Indikator::create([
            'kode_indikator' => 'SPM-08',
            'nama_indikator' => 'Pelayanan Kesehatan Penderita Hipertensi',
        ]);
        $target = Target::create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 500,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.spm.evaluasi.store'), [
                'target_id' => $target->id,
                'periode_tipe' => PeriodeEvaluasi::Triwulan->value,
                'periode_nilai' => 1,
                'analisis_masalah' => 'Capaian TW 1 baru 15%.',
                'akar_penyebab' => 'Skrining posbindu belum optimal.',
                'rencana_tindak_lanjut' => 'Jadwalkan skrining keliling RW.',
                'tenggat_waktu' => '2026-04-30',
                'status_rtl' => StatusRtl::BelumMulai->value,
            ])
            ->assertRedirect(route('admin.spm.evaluasi.index'));

        $evaluasi = Evaluasi::query()->where('target_id', $target->id)->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.spm.evaluasi.update-status', $evaluasi), [
                'status_rtl' => StatusRtl::Selesai->value,
            ])
            ->assertSessionHas('success');

        $this->assertSame(StatusRtl::Selesai, $evaluasi->fresh()->status_rtl);
    }

    public function test_spm_dashboard_renders_stitch_metrics_quarters_and_filters(): void
    {
        $admin = $this->createAdminUser();
        $unitKia = Unit::create(['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true]);
        $unitPtm = Unit::create(['nama_unit' => 'Klaster 3 - Usia Dewasa', 'is_active' => true]);

        $indikator1 = Indikator::create([
            'kode_indikator' => 'SPM-01',
            'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil',
            'satuan' => 'Ibu Hamil',
            'unit_id' => $unitKia->id,
            'is_active' => true,
            'urutan' => 1,
        ]);

        $indikator2 = Indikator::create([
            'kode_indikator' => 'SPM-08',
            'nama_indikator' => 'Pelayanan Kesehatan Penderita Hipertensi',
            'satuan' => 'Orang',
            'unit_id' => $unitPtm->id,
            'is_active' => true,
            'urutan' => 2,
        ]);

        $target1 = Target::create([
            'indikator_id' => $indikator1->id,
            'tahun' => 2025,
            'jumlah_sasaran' => 200,
            'target_persentase' => 100.00,
        ]);

        $target2 = Target::create([
            'indikator_id' => $indikator2->id,
            'tahun' => 2025,
            'jumlah_sasaran' => 500,
            'target_persentase' => 100.00,
        ]);

        // TW 1: 45/200 = 22.5% | TW 2: 83/200 = 41.5%
        DataBulanan::create([
            'target_id' => $target1->id,
            'bulan' => 2,
            'jumlah_terlayani' => 45,
            'capaian_persentase' => 22.50,
            'status' => StatusDataBulanan::Diverifikasi,
            'input_by' => $admin->id,
        ]);

        DataBulanan::create([
            'target_id' => $target1->id,
            'bulan' => 5,
            'jumlah_terlayani' => 83,
            'capaian_persentase' => 41.50,
            'status' => StatusDataBulanan::Diverifikasi,
            'input_by' => $admin->id,
        ]);

        DataBulanan::create([
            'target_id' => $target2->id,
            'bulan' => 4,
            'jumlah_terlayani' => 100,
            'capaian_persentase' => 20.00,
            'status' => StatusDataBulanan::Ditolak,
            'input_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.spm.dashboard', ['tahun' => 2025]))
            ->assertOk();

        $response->assertSeeText('Total Indikator')
            ->assertSeeText('Data Terinput')
            ->assertSeeText('Laporan Tertunda')
            ->assertSeeText('Periode Pelaporan')
            ->assertSeeText('Data Tervalidasi')
            ->assertSeeText('Tren Capaian Bulanan')
            ->assertSeeText('Distribusi Status Pelaporan')
            ->assertSeeText('Tabel Monitoring Indikator SPM')
            ->assertSeeText('SPM-01')
            ->assertSeeText('SPM-08')
            ->assertSeeText('22,5%')
            ->assertSeeText('41,5%')
            ->assertSeeText('Tervalidasi')
            ->assertSeeText('Perlu Revisi')
            ->assertViewHas('totalIndikator', 2)
            ->assertViewHas('indikatorTerinput', 2)
            ->assertViewHas('laporanTertunda', 0)
            ->assertViewHas('indikatorTervalidasi', 1)
            ->assertViewHas('triwulanAktif', 4);

        // Filter by unit_id should scope indicators and aggregates
        $this->actingAs($admin)
            ->get(route('admin.spm.dashboard', ['tahun' => 2025, 'unit_id' => $unitKia->id]))
            ->assertOk()
            ->assertSeeText('SPM-01')
            ->assertDontSeeText('SPM-08')
            ->assertViewHas('totalIndikator', 1)
            ->assertViewHas('indikatorTervalidasi', 1);

        // Filter by year without targets should show 0% and no quarterly percentages
        $this->actingAs($admin)
            ->get(route('admin.spm.dashboard', ['tahun' => 2024]))
            ->assertOk()
            ->assertViewHas('indikatorTerinput', 0)
            ->assertViewHas('laporanTertunda', 2);
    }
}
