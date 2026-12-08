<?php

namespace Tests\Feature\Spm;

use App\Enums\Spm\KategoriCapaianSpm;
use App\Enums\Spm\StatusPeriodeSpm;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmPeriode;
use App\Models\Spm\SpmTargetTahunan;
use App\Models\User;
use App\Services\Spm\SpmKalkulasiService;
use Database\Seeders\SpmSeeder;
use Database\Seeders\UnitSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SpmKalkulasiServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculates_ytd_proportional_target_and_categories_across_months(): void
    {
        $indikatorTercapai = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'urutan' => 1]);
        $indikatorHampir = SpmIndikator::factory()->create(['kode' => 'SPM-02', 'urutan' => 2]);
        $indikatorPerlu = SpmIndikator::factory()->create(['kode' => 'SPM-03', 'urutan' => 3]);

        foreach ([$indikatorTercapai, $indikatorHampir, $indikatorPerlu] as $indikator) {
            SpmTargetTahunan::factory()->create([
                'indikator_id' => $indikator->id,
                'tahun' => 2026,
                'jumlah_sasaran' => 100,
            ]);
        }

        // Tercapai: Jan (20) + Jun (30) = 50 -> 50.0% (target proporsional Juni = 50.0%)
        // Bulan Juli (40) wajib diabaikan pada perhitungan YTD Juni.
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikatorTercapai->id,
            'tahun' => 2026,
            'bulan' => 1,
            'jumlah_dilayani' => 20,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikatorTercapai->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 30,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikatorTercapai->id,
            'tahun' => 2026,
            'bulan' => 7,
            'jumlah_dilayani' => 40,
        ]);

        // HampirTercapai: 40% >= round(50.0 * 0.8, 2) = 40.0%
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikatorHampir->id,
            'tahun' => 2026,
            'bulan' => 3,
            'jumlah_dilayani' => 25,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikatorHampir->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 15,
        ]);

        // PerluPerhatian: 39% < 40.0%
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikatorPerlu->id,
            'tahun' => 2026,
            'bulan' => 5,
            'jumlah_dilayani' => 39,
        ]);

        $service = app(SpmKalkulasiService::class);
        $summary = $service->getDashboardSummary(2026, 6);

        $rowsByKode = collect($summary['indikator_rows'])->keyBy('kode');

        $rowTercapai = $rowsByKode->get('SPM-01');
        $this->assertSame(100, $rowTercapai['target_tahunan']);
        $this->assertSame(30, $rowTercapai['capaian_bulan']);
        $this->assertSame(50, $rowTercapai['capaian_ytd']);
        $this->assertSame(50.0, $rowTercapai['target_proporsional_persen']);
        $this->assertSame(50.0, $rowTercapai['persen_ytd']);
        $this->assertSame(30.0, $rowTercapai['persen_bulan']);
        $this->assertSame(50, $rowTercapai['gap_sasaran']);
        $this->assertSame(KategoriCapaianSpm::Tercapai, $rowTercapai['kategori']);

        $rowHampir = $rowsByKode->get('SPM-02');
        $this->assertSame(40.0, $rowHampir['persen_ytd']);
        $this->assertSame(60, $rowHampir['gap_sasaran']);
        $this->assertSame(KategoriCapaianSpm::HampirTercapai, $rowHampir['kategori']);

        $rowPerlu = $rowsByKode->get('SPM-03');
        $this->assertSame(0, $rowPerlu['capaian_bulan']);
        $this->assertSame(39, $rowPerlu['capaian_ytd']);
        $this->assertSame(39.0, $rowPerlu['persen_ytd']);
        $this->assertSame(0.0, $rowPerlu['persen_bulan']);
        $this->assertSame(61, $rowPerlu['gap_sasaran']);
        $this->assertSame(KategoriCapaianSpm::PerluPerhatian, $rowPerlu['kategori']);
    }

    public function test_handles_zero_target_safely_without_division_by_zero(): void
    {
        $indikatorTanpaTarget = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'urutan' => 1]);
        $indikatorTargetNol = SpmIndikator::factory()->create(['kode' => 'SPM-02', 'urutan' => 2]);

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikatorTargetNol->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 0,
        ]);

        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikatorTanpaTarget->id,
            'tahun' => 2026,
            'bulan' => 4,
            'jumlah_dilayani' => 12,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikatorTargetNol->id,
            'tahun' => 2026,
            'bulan' => 4,
            'jumlah_dilayani' => 8,
        ]);

        $service = app(SpmKalkulasiService::class);
        $summary = $service->getDashboardSummary(2026, 4);

        foreach ($summary['indikator_rows'] as $row) {
            $this->assertSame(0, $row['target_tahunan']);
            $this->assertNull($row['persen_ytd']);
            $this->assertNull($row['persen_bulan']);
            $this->assertSame(KategoriCapaianSpm::BelumAdaTarget, $row['kategori']);
            $this->assertSame(0, $row['gap_sasaran']);
            $this->assertSame(0.0, $row['progress_bar_width']);
            $this->assertFalse($row['melebihi_target']);
        }
    }

    public function test_handles_over_hundred_percent_achievement_correctly(): void
    {
        $indikator = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'urutan' => 1]);

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 100,
        ]);

        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'bulan' => 5,
            'jumlah_dilayani' => 60,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 55,
        ]);

        $service = app(SpmKalkulasiService::class);
        $summary = $service->getDashboardSummary(2026, 6);
        $row = $summary['indikator_rows'][0];

        $this->assertSame(115, $row['capaian_ytd']);
        $this->assertSame(115.0, $row['persen_ytd']);
        $this->assertSame(55.0, $row['persen_bulan']);
        $this->assertSame(0, $row['gap_sasaran']);
        $this->assertTrue($row['melebihi_target']);
        $this->assertSame(100.0, $row['progress_bar_width']);
        $this->assertSame(KategoriCapaianSpm::Tercapai, $row['kategori']);
    }

    public function test_builds_monthly_matrix_and_klaster_summary_without_n_plus_one(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);

        $indikators = SpmIndikator::query()->orderBy('urutan')->get();
        $user = User::factory()->create();

        SpmPeriode::factory()->create([
            'tahun' => 2026,
            'bulan' => 6,
            'status' => StatusPeriodeSpm::Terkunci,
            'dikunci_oleh' => $user->id,
            'dikunci_pada' => now('Asia/Jakarta'),
        ]);

        foreach ($indikators as $index => $indikator) {
            SpmTargetTahunan::factory()->create([
                'indikator_id' => $indikator->id,
                'tahun' => 2026,
                'jumlah_sasaran' => 100 + ($index * 10),
            ]);

            // Bulan 1 = 10, Bulan 6 = 15 (total YTD Juni = 25, semuanya PerluPerhatian karena < 40%)
            SpmCapaianBulanan::factory()->create([
                'indikator_id' => $indikator->id,
                'tahun' => 2026,
                'bulan' => 1,
                'jumlah_dilayani' => 10,
            ]);
            SpmCapaianBulanan::factory()->create([
                'indikator_id' => $indikator->id,
                'tahun' => 2026,
                'bulan' => 6,
                'jumlah_dilayani' => 15,
                'kendala' => 'Kendala '.$indikator->kode,
                'rencana_tindak_lanjut' => 'RTL '.$indikator->kode,
            ]);
            // Bulan 12 = 5 untuk menguji matriks 12 bulan
            SpmCapaianBulanan::factory()->create([
                'indikator_id' => $indikator->id,
                'tahun' => 2026,
                'bulan' => 12,
                'jumlah_dilayani' => 5,
            ]);
        }

        $service = app(SpmKalkulasiService::class);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $summary = $service->getDashboardSummary(2026, 6);
        $dashboardQueryCount = count(DB::getQueryLog());

        $this->assertLessThanOrEqual(6, $dashboardQueryCount, "Expected <= 6 queries, got {$dashboardQueryCount}");
        $this->assertCount(12, $summary['indikator_rows']);
        $this->assertNotNull($summary['periode']);
        $this->assertSame(StatusPeriodeSpm::Terkunci, $summary['periode']->status);

        // 3 klaster ILP: Klaster 2 (5), Klaster 3 (5), Klaster 4 (2)
        $this->assertCount(3, $summary['klaster_summary']);
        $klasterByName = collect($summary['klaster_summary'])->keyBy('nama_klaster');
        $this->assertSame(5, $klasterByName->get('Klaster 2 - Ibu dan Anak')['total_indikator']);
        $this->assertSame(5, $klasterByName->get('Klaster 3 - Usia Dewasa dan Lansia')['total_indikator']);
        $this->assertSame(2, $klasterByName->get('Klaster 4 - Penanggulangan Penyakit Menular')['total_indikator']);

        // Top 3 gap terbesar adalah SPM-12 (target 210, ytd 25 => gap 185), SPM-11 (175), SPM-10 (165)
        $this->assertCount(3, $summary['top_gaps']);
        $this->assertSame('SPM-12', $summary['top_gaps'][0]['kode']);
        $this->assertSame(185, $summary['top_gaps'][0]['gap_sasaran']);
        $this->assertSame('Kendala SPM-12', $summary['top_gaps'][0]['kendala']);
        $this->assertSame('RTL SPM-12', $summary['top_gaps'][0]['rencana_tindak_lanjut']);
        $this->assertSame('SPM-11', $summary['top_gaps'][1]['kode']);
        $this->assertSame('SPM-10', $summary['top_gaps'][2]['kode']);

        DB::flushQueryLog();
        $matriks = $service->getRekapMatriksBulanan(2026);
        $matriksQueryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(6, $matriksQueryCount, "Expected <= 6 queries, got {$matriksQueryCount}");
        $this->assertCount(12, $matriks['rows']);
        $this->assertSame(120, $matriks['bulan_totals'][1]);
        $this->assertSame(0, $matriks['bulan_totals'][2]);
        $this->assertSame(180, $matriks['bulan_totals'][6]);
        $this->assertSame(60, $matriks['bulan_totals'][12]);
        $this->assertSame([1 => 120, 2 => 180, 3 => 0, 4 => 60], $matriks['triwulan_totals']);

        $firstMatriksRow = $matriks['rows'][0];
        $this->assertSame(10, $firstMatriksRow['bulan_values'][1]);
        $this->assertSame(0, $firstMatriksRow['bulan_values'][2]);
        $this->assertSame(15, $firstMatriksRow['bulan_values'][6]);
        $this->assertSame(5, $firstMatriksRow['bulan_values'][12]);
        $this->assertSame([1 => 10, 2 => 15, 3 => 0, 4 => 5], $firstMatriksRow['triwulan_values']);
        $this->assertSame(30, $firstMatriksRow['total_ytd']);
        $this->assertSame(100, $firstMatriksRow['target_tahunan']);
        $this->assertSame(30.0, $firstMatriksRow['persen_ytd']);
    }
}
