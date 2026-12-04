<?php

namespace Tests\Feature\Spm;

use App\Models\Master\Unit;
use App\Models\Spm\SpmIndikator;
use Database\Seeders\SpmSeeder;
use Database\Seeders\UnitSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpmSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_spm_seeder_is_idempotent_and_maps_twelve_indicators_to_ilp_clusters(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $this->seed(SpmSeeder::class);

        $this->assertSame(12, SpmIndikator::query()->count());

        $expectedKodes = array_map(
            static fn (int $number): string => sprintf('SPM-%02d', $number),
            range(1, 12)
        );
        $actualKodes = SpmIndikator::query()
            ->orderBy('urutan')
            ->pluck('kode')
            ->all();

        $this->assertSame($expectedKodes, $actualKodes);

        $klaster2 = Unit::query()->where('nama_unit', 'Klaster 2 - Ibu dan Anak')->firstOrFail();
        $klaster3 = Unit::query()->where('nama_unit', 'Klaster 3 - Usia Dewasa dan Lansia')->firstOrFail();
        $klaster4 = Unit::query()->where('nama_unit', 'Klaster 4 - Penanggulangan Penyakit Menular')->firstOrFail();

        $this->assertSame(5, SpmIndikator::query()->where('unit_id', $klaster2->id)->count());
        $this->assertSame(5, SpmIndikator::query()->where('unit_id', $klaster3->id)->count());
        $this->assertSame(2, SpmIndikator::query()->where('unit_id', $klaster4->id)->count());

        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();
        $this->assertSame('Ibu Hamil', $spm01->satuan_sasaran);
        $this->assertSame(1, $spm01->urutan);
        $this->assertTrue($spm01->is_active);
    }

    public function test_spm_seeder_is_safe_when_unit_seeders_has_not_run(): void
    {
        $this->assertSame(0, Unit::query()->count());

        $this->seed(SpmSeeder::class);

        $this->assertSame(12, SpmIndikator::query()->count());
        $this->assertSame(12, SpmIndikator::query()->whereNull('unit_id')->count());
    }
}
