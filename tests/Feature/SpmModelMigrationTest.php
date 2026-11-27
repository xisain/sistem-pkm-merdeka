<?php

namespace Tests\Feature;

use App\Enums\SPM\AksiRiwayatData;
use App\Enums\SPM\PeriodeEvaluasi;
use App\Enums\SPM\StatusDataBulanan;
use App\Enums\SPM\StatusRtl;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\SPM\DataBulanan;
use App\Models\SPM\Evaluasi;
use App\Models\SPM\Indikator;
use App\Models\SPM\RiwayatData;
use App\Models\SPM\Target;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SpmModelMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_spm_tables_and_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('spm_indikator', [
            'id',
            'kode_indikator',
            'nama_indikator',
            'definisi_operasional',
            'satuan',
            'unit_id',
            'penanggung_jawab_id',
            'is_active',
            'urutan',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('spm_target', [
            'id',
            'indikator_id',
            'tahun',
            'jumlah_sasaran',
            'target_persentase',
            'keterangan',
            'created_by',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('spm_data_bulanan', [
            'id',
            'target_id',
            'bulan',
            'jumlah_terlayani',
            'capaian_persentase',
            'status',
            'catatan',
            'bukti_dukung_path',
            'input_by',
            'verified_by',
            'verified_at',
            'catatan_verifikasi',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('spm_riwayat_data', [
            'id',
            'data_bulanan_id',
            'aksi',
            'nilai_sebelum',
            'nilai_sesudah',
            'alasan_perubahan',
            'changed_by',
            'created_at',
        ]));

        $this->assertTrue(Schema::hasColumns('spm_evaluasi', [
            'id',
            'target_id',
            'data_bulanan_id',
            'periode_tipe',
            'periode_nilai',
            'analisis_masalah',
            'akar_penyebab',
            'rencana_tindak_lanjut',
            'pic_pegawai_id',
            'tenggat_waktu',
            'status_rtl',
            'evaluated_by',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_spm_models_relations_casts_and_domain_helpers_work(): void
    {
        $unit = Unit::create([
            'nama_unit' => 'Klaster 2 - Ibu dan Anak',
            'is_active' => true,
        ]);
        $pj = Pegawai::create([
            'nama' => 'Bidan Siti Aminah',
            'unit_id' => $unit->id,
        ]);
        $petugas = User::factory()->create();
        $kapus = User::factory()->create();

        $indikator = Indikator::create([
            'kode_indikator' => 'SPM-01',
            'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil',
            'definisi_operasional' => 'Ibu hamil mendapatkan pelayanan antenatal sesuai standar.',
            'satuan' => 'Ibu Hamil',
            'unit_id' => $unit->id,
            'penanggung_jawab_id' => $pj->id,
            'is_active' => true,
            'urutan' => 1,
        ]);

        Indikator::create([
            'kode_indikator' => 'SPM-NONAKTIF',
            'nama_indikator' => 'Indikator Arsip',
            'is_active' => false,
            'urutan' => 99,
        ]);

        $target = Target::create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 200,
            'target_persentase' => 100.00,
            'keterangan' => 'Proyeksi Dinkes 2026',
            'created_by' => $kapus->id,
        ]);

        $januari = DataBulanan::create([
            'target_id' => $target->id,
            'bulan' => 1,
            'jumlah_terlayani' => 50,
            'capaian_persentase' => 25.00,
            'status' => StatusDataBulanan::Diverifikasi,
            'input_by' => $petugas->id,
            'verified_by' => $kapus->id,
            'verified_at' => now(),
        ]);

        $februari = DataBulanan::create([
            'target_id' => $target->id,
            'bulan' => 2,
            'jumlah_terlayani' => 30,
            'capaian_persentase' => 15.00,
            'status' => StatusDataBulanan::Draft,
            'input_by' => $petugas->id,
        ]);

        $riwayat = RiwayatData::create([
            'data_bulanan_id' => $januari->id,
            'aksi' => AksiRiwayatData::Verified,
            'nilai_sebelum' => ['status' => 'diajukan'],
            'nilai_sesudah' => ['status' => 'diverifikasi', 'jumlah_terlayani' => 50],
            'alasan_perubahan' => 'Data sesuai rekap KIA',
            'changed_by' => $kapus->id,
        ]);

        $evaluasi = Evaluasi::create([
            'target_id' => $target->id,
            'data_bulanan_id' => $februari->id,
            'periode_tipe' => PeriodeEvaluasi::Bulanan,
            'periode_nilai' => 2,
            'analisis_masalah' => 'Capaian Februari lebih rendah dari Januari.',
            'akar_penyebab' => 'Kunjungan posyandu menurun saat hujan.',
            'rencana_tindak_lanjut' => 'Sweeping ibu hamil bersama kader.',
            'pic_pegawai_id' => $pj->id,
            'tenggat_waktu' => '2026-03-15',
            'status_rtl' => StatusRtl::Berjalan,
            'evaluated_by' => $kapus->id,
        ]);

        // UUID & Casts
        $this->assertTrue(Str::isUuid($indikator->id));
        $this->assertTrue(Str::isUuid($target->id));
        $this->assertTrue(Str::isUuid($januari->id));
        $this->assertSame(StatusDataBulanan::Diverifikasi, $januari->status);
        $this->assertSame(AksiRiwayatData::Verified, $riwayat->aksi);
        $this->assertSame(['status' => 'diajukan'], $riwayat->nilai_sebelum);
        $this->assertSame(PeriodeEvaluasi::Bulanan, $evaluasi->periode_tipe);
        $this->assertSame(StatusRtl::Berjalan, $evaluasi->status_rtl);

        // Forward & HasManyThrough Relations
        $this->assertTrue($indikator->unit->is($unit));
        $this->assertTrue($indikator->penanggungJawab->is($pj));
        $this->assertCount(1, $indikator->targets);
        $this->assertCount(2, $indikator->dataBulanan);
        $this->assertCount(1, $indikator->evaluasi);
        $this->assertTrue($target->creator->is($kapus));
        $this->assertTrue($januari->inputBy->is($petugas));
        $this->assertTrue($januari->verifiedBy->is($kapus));
        $this->assertCount(1, $januari->riwayat);
        $this->assertTrue($riwayat->changedBy->is($kapus));
        $this->assertTrue($evaluasi->picPegawai->is($pj));
        $this->assertTrue($evaluasi->evaluatedBy->is($kapus));
        $this->assertTrue($evaluasi->dataBulanan->is($februari));

        // Inverse Relations on existing models
        $this->assertCount(1, $unit->indikatorSpm);
        $this->assertCount(1, $pj->indikatorTanggungJawab);
        $this->assertCount(1, $pj->evaluasiRtl);
        $this->assertCount(2, $petugas->spmDataInput);
        $this->assertCount(1, $kapus->spmDataVerified);

        // Scopes & Domain Helpers
        $this->assertSame(1, Indikator::aktif()->count());
        $this->assertTrue($indikator->targetForYear(2026)?->is($target) ?? false);
        $this->assertNull($indikator->targetForYear(2025));
        $this->assertSame(80, $target->totalTerlayani());
        $this->assertSame(50, $target->totalTerlayani(verifiedOnly: true));
        $this->assertSame(40.0, $target->persentaseKumulatif());
        $this->assertSame(25.0, $target->persentaseKumulatif(verifiedOnly: true));
        $this->assertSame(25.0, $januari->hitungCapaianPersentase());
        $this->assertFalse($januari->isEditable());
        $this->assertTrue($februari->isEditable());
    }

    public function test_unique_constraints_prevent_duplicate_target_and_monthly_data(): void
    {
        $indikator = Indikator::create([
            'kode_indikator' => 'SPM-02',
            'nama_indikator' => 'Pelayanan Kesehatan Ibu Bersalin',
        ]);

        $target = Target::create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 150,
        ]);

        DataBulanan::create([
            'target_id' => $target->id,
            'bulan' => 1,
            'jumlah_terlayani' => 12,
        ]);

        $duplicateTargetFailed = false;
        try {
            Target::create([
                'indikator_id' => $indikator->id,
                'tahun' => 2026,
                'jumlah_sasaran' => 160,
            ]);
        } catch (QueryException) {
            $duplicateTargetFailed = true;
        }
        $this->assertTrue($duplicateTargetFailed);

        $duplicateMonthlyFailed = false;
        try {
            DataBulanan::create([
                'target_id' => $target->id,
                'bulan' => 1,
                'jumlah_terlayani' => 15,
            ]);
        } catch (QueryException) {
            $duplicateMonthlyFailed = true;
        }
        $this->assertTrue($duplicateMonthlyFailed);
    }
}
