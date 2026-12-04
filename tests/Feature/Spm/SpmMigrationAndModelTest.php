<?php

namespace Tests\Feature\Spm;

use App\Enums\Spm\KategoriCapaianSpm;
use App\Enums\Spm\StatusPeriodeSpm;
use App\Models\Master\Unit;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmPeriode;
use App\Models\Spm\SpmTargetTahunan;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SpmMigrationAndModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_spm_tables_and_uuid_models_exist_with_expected_relationships_and_casts(): void
    {
        foreach (['spm_indikator', 'spm_target_tahunan', 'spm_periode', 'spm_capaian_bulanan'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }

        $unit = Unit::create(['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true]);
        $indikator = SpmIndikator::factory()->create([
            'unit_id' => $unit->id,
            'kode' => 'SPM-01',
            'urutan' => 1,
            'is_active' => true,
        ])->fresh();
        $user = User::factory()->create();
        $updater = User::factory()->create();

        $target = SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 450,
            'created_by' => $user->id,
            'updated_by' => $updater->id,
        ])->fresh();

        $lockedAt = now('Asia/Jakarta');
        $periode = SpmPeriode::factory()->create([
            'tahun' => 2026,
            'bulan' => 6,
            'status' => StatusPeriodeSpm::Terkunci,
            'dikunci_oleh' => $user->id,
            'dikunci_pada' => $lockedAt,
            'catatan_kunci' => 'Periode Juni telah diverifikasi.',
        ])->fresh();

        $capaian = SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 45,
            'diinput_oleh' => $user->id,
            'diubah_oleh' => $updater->id,
        ])->fresh();

        $this->assertTrue(Str::isUuid($indikator->id));
        $this->assertTrue(Str::isUuid($target->id));
        $this->assertTrue(Str::isUuid($periode->id));
        $this->assertTrue(Str::isUuid($capaian->id));

        $this->assertIsInt($indikator->urutan);
        $this->assertIsBool($indikator->is_active);
        $this->assertIsInt($target->tahun);
        $this->assertIsInt($target->jumlah_sasaran);
        $this->assertIsInt($periode->tahun);
        $this->assertIsInt($periode->bulan);
        $this->assertSame(StatusPeriodeSpm::Terkunci, $periode->status);
        $this->assertTrue($periode->isLocked());
        $this->assertInstanceOf(Carbon::class, $periode->dikunci_pada);
        $this->assertIsInt($capaian->tahun);
        $this->assertIsInt($capaian->bulan);
        $this->assertIsInt($capaian->jumlah_dilayani);

        $this->assertTrue($indikator->unit->is($unit));
        $this->assertCount(1, $indikator->targets);
        $this->assertCount(1, $indikator->capaianBulanan);
        $this->assertTrue($target->indikator->is($indikator));
        $this->assertTrue($target->pembuat->is($user));
        $this->assertTrue($target->pengubah->is($updater));
        $this->assertTrue($periode->pengunci->is($user));
        $this->assertTrue($capaian->indikator->is($indikator));
        $this->assertTrue($capaian->penginput->is($user));
        $this->assertTrue($capaian->pengubah->is($updater));
    }

    public function test_spm_enums_expose_expected_labels_lock_states_and_ui_metadata(): void
    {
        $this->assertSame('terbuka', StatusPeriodeSpm::Terbuka->value);
        $this->assertSame('terkunci', StatusPeriodeSpm::Terkunci->value);
        $this->assertFalse(StatusPeriodeSpm::Terbuka->isLocked());
        $this->assertTrue(StatusPeriodeSpm::Terkunci->isLocked());
        $this->assertNotEmpty(StatusPeriodeSpm::Terbuka->label());
        $this->assertNotEmpty(StatusPeriodeSpm::Terkunci->label());

        foreach (KategoriCapaianSpm::cases() as $kategori) {
            $this->assertNotEmpty($kategori->label());
            $this->assertNotEmpty($kategori->badgeClasses());
            $this->assertStringContainsString('fa-', $kategori->iconClass());
        }
    }

    public function test_spm_target_tahunan_unique_composite_constraint_prevents_duplicates(): void
    {
        $indikator = SpmIndikator::factory()->create();

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
        ]);

        $this->expectException(QueryException::class);

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
        ]);
    }

    public function test_spm_periode_unique_composite_constraint_prevents_duplicates(): void
    {
        SpmPeriode::factory()->create([
            'tahun' => 2026,
            'bulan' => 6,
        ]);

        $this->expectException(QueryException::class);

        SpmPeriode::factory()->create([
            'tahun' => 2026,
            'bulan' => 6,
        ]);
    }

    public function test_spm_capaian_bulanan_unique_composite_constraint_prevents_duplicates(): void
    {
        $indikator = SpmIndikator::factory()->create();

        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'bulan' => 6,
        ]);

        $this->expectException(QueryException::class);

        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'bulan' => 6,
        ]);
    }
}
