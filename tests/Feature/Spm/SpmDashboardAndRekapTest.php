<?php

namespace Tests\Feature\Spm;

use App\Enums\Spm\StatusPeriodeSpm;
use App\Models\Role;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmPeriode;
use App\Models\Spm\SpmTargetTahunan;
use App\Models\User;
use App\Services\Spm\SpmExportService;
use Database\Seeders\RoleSeeders;
use Database\Seeders\SpmSeeder;
use Database\Seeders\UnitSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpmDashboardAndRekapTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleSlug): User
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'name' => "User {$roleSlug}",
            'role_id' => $role->id,
        ]);
    }

    #[TestWith(['pegawai', 'pegawai.spm'])]
    #[TestWith(['kapus', 'kepala-puskesmas.spm'])]
    #[TestWith(['kepala_tu', 'kepala-tu.spm'])]
    #[TestWith(['admin', 'admin.spm'])]
    #[TestWith(['programmer', 'programmer.spm'])]
    public function test_all_roles_can_view_dashboard_and_rekap_with_role_prefixed_and_shared_routes(
        string $roleSlug,
        string $rolePrefix,
    ): void {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $user = $this->createUserWithRole($roleSlug);

        // 2027-01-01 01:30 WIB is 2026-12-31 18:30 UTC: verifies Asia/Jakarta default year & month.
        Carbon::setTestNow(Carbon::create(2027, 1, 1, 1, 30, 0, 'Asia/Jakarta'));

        try {
            foreach ([$rolePrefix, 'spm'] as $prefix) {
                $dashboardResponse = $this->actingAs($user)->get(route("{$prefix}.dashboard"));
                $dashboardResponse->assertOk();
                $dashboardResponse->assertViewIs('spm.dashboard');
                $dashboardResponse->assertViewHas('tahun', 2027);
                $dashboardResponse->assertViewHas('bulan', 1);

                $rekapResponse = $this->actingAs($user)->get(route("{$prefix}.rekap.index"));
                $rekapResponse->assertOk();
                $rekapResponse->assertViewIs('spm.rekap.index');
                $rekapResponse->assertViewHas('tahun', 2027);
            }

            $fallbackResponse = $this->actingAs($user)->get(route("{$rolePrefix}.dashboard", [
                'tahun' => 2019,
                'bulan' => 99,
            ]));
            $fallbackResponse->assertOk();
            $fallbackResponse->assertViewHas('tahun', 2027);
            $fallbackResponse->assertViewHas('bulan', 1);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_shows_belum_ada_target_and_em_dash_when_annual_targets_are_missing(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $pegawai = $this->createUserWithRole('pegawai');

        $response = $this->actingAs($pegawai)->get(route('pegawai.spm.dashboard', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));

        $response->assertOk();
        $response->assertViewIs('spm.dashboard');
        $response->assertSeeText('Belum Ada Target');
        $response->assertSeeText('—');
        $response->assertSeeText('Belum ada target sasaran tahun 2026 untuk Puskesmas Merdeka.');
    }

    public function test_dashboard_renders_kpi_klaster_groups_proportional_marker_summary_and_top_gaps(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);

        $kapus = $this->createUserWithRole('kapus');
        $pegawai = $this->createUserWithRole('pegawai');

        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();
        $spm02 = SpmIndikator::query()->where('kode', 'SPM-02')->firstOrFail();
        $spm06 = SpmIndikator::query()->where('kode', 'SPM-06')->firstOrFail();
        $spm11 = SpmIndikator::query()->where('kode', 'SPM-11')->firstOrFail();

        SpmTargetTahunan::factory()->create(['indikator_id' => $spm01->id, 'tahun' => 2026, 'jumlah_sasaran' => 200]);
        SpmTargetTahunan::factory()->create(['indikator_id' => $spm02->id, 'tahun' => 2026, 'jumlah_sasaran' => 100]);
        SpmTargetTahunan::factory()->create(['indikator_id' => $spm06->id, 'tahun' => 2026, 'jumlah_sasaran' => 1000]);
        SpmTargetTahunan::factory()->create(['indikator_id' => $spm11->id, 'tahun' => 2026, 'jumlah_sasaran' => 300]);

        // Jan + Jun = 120 (60% -> Tercapai); Jul = 50 must not leak into June YTD
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 1,
            'jumlah_dilayani' => 40,
            'diinput_oleh' => $kapus->id,
            'diubah_oleh' => $kapus->id,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 80,
            'diinput_oleh' => $kapus->id,
            'diubah_oleh' => $kapus->id,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 7,
            'jumlah_dilayani' => 50,
            'diinput_oleh' => $kapus->id,
            'diubah_oleh' => $kapus->id,
        ]);

        // > 100% achievement (115%)
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm02->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 115,
            'diinput_oleh' => $kapus->id,
            'diubah_oleh' => $kapus->id,
        ]);

        // 42% (Hampir Tercapai, gap = 580)
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm06->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 420,
            'kendala' => 'Jadwal posbindu desa bergeser akibat hujan',
            'rencana_tindak_lanjut' => 'Tambah jadwal posbindu sore bersama kader',
            'diinput_oleh' => $kapus->id,
            'diubah_oleh' => $kapus->id,
        ]);

        // 20% (Perlu Perhatian, gap = 240)
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm11->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 60,
            'kendala' => 'Stok pot dahak di poli paru sempat menipis',
            'rencana_tindak_lanjut' => 'Ajukan distribusi cepat pot dahak ke gudang farmasi',
            'diinput_oleh' => $kapus->id,
            'diubah_oleh' => $kapus->id,
        ]);

        SpmPeriode::factory()->create([
            'tahun' => 2026,
            'bulan' => 6,
            'status' => StatusPeriodeSpm::Terkunci,
            'dikunci_oleh' => $kapus->id,
            'dikunci_pada' => Carbon::create(2026, 7, 2, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        $kapusResponse = $this->actingAs($kapus)->get(route('kepala-puskesmas.spm.dashboard', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));

        $kapusResponse->assertOk();
        $kapusResponse->assertSeeText('Rata-rata Capaian YTD');
        $kapusResponse->assertSeeText('Indikator Tercapai');
        $kapusResponse->assertSeeText('Status Capaian');
        $kapusResponse->assertSeeText('Perlu Perhatian');
        $kapusResponse->assertSeeText('Periode Terkunci');
        $kapusResponse->assertSeeText('Klaster 2 - Ibu dan Anak');
        $kapusResponse->assertSeeText('Klaster 3 - Usia Dewasa dan Lansia');
        $kapusResponse->assertSeeText('Klaster 4 - Penanggulangan Penyakit Menular');
        $kapusResponse->assertSeeText('50,00%');
        $kapusResponse->assertSeeText('Perbandingan Performa per Klaster ILP');
        $kapusResponse->assertSeeText('Daftar & Prioritas Intervensi Indikator SPM');
        $kapusResponse->assertSee('Jadwal posbindu desa bergeser akibat hujan', false);
        $kapusResponse->assertSee('Tambah jadwal posbindu sore bersama kader', false);
        $kapusResponse->assertSee('Stok pot dahak di poli paru sempat menipis', false);
        $kapusResponse->assertSee('Ajukan distribusi cepat pot dahak ke gudang farmasi', false);
        $kapusResponse->assertSeeText('1 indikator melebihi target');
        $kapusResponse->assertViewHas('groupedIndikators', function ($grouped): bool {
            $spm02Row = collect($grouped)
                ->flatten(1)
                ->first(fn ($row): bool => data_get($row, 'indikator.kode') === 'SPM-02');

            return (float) data_get($spm02Row, 'persen_ytd') === 115.0;
        });
        $kapusResponse->assertSee(route('kepala-puskesmas.spm.capaian.index'), false);

        // Pegawai is read-only and must not see operational edit links to capaian.index
        $pegawaiResponse = $this->actingAs($pegawai)->get(route('pegawai.spm.dashboard', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));
        $pegawaiResponse->assertOk();
        $pegawaiResponse->assertDontSee(route('pegawai.spm.capaian.index'), false);
    }

    public function test_dashboard_and_rekap_display_indonesian_empty_state_when_no_active_indicators_exist(): void
    {
        $admin = $this->createUserWithRole('admin');
        SpmIndikator::factory()->create(['is_active' => false]);

        $dashboardResponse = $this->actingAs($admin)->get(route('admin.spm.dashboard', ['tahun' => 2026, 'bulan' => 6]));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSeeText('Belum ada indikator SPM aktif');

        $rekapResponse = $this->actingAs($admin)->get(route('admin.spm.rekap.index', ['tahun' => 2026]));
        $rekapResponse->assertOk();
        $rekapResponse->assertSeeText('Belum ada indikator SPM aktif');
    }

    public function test_rekap_matrix_displays_twelve_months_ytd_target_percent_and_kategori(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $pegawai = $this->createUserWithRole('pegawai');

        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 240,
        ]);

        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 1,
            'jumlah_dilayani' => 30,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 12,
            'jumlah_dilayani' => 90,
        ]);

        $response = $this->actingAs($pegawai)->get(route('pegawai.spm.rekap.index', ['tahun' => 2026]));

        $response->assertOk();
        $response->assertViewIs('spm.rekap.index');

        foreach (['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] as $monthAbbr) {
            $response->assertSeeText($monthAbbr);
        }

        foreach (['Triwulan I', 'Triwulan II', 'Triwulan III', 'Triwulan IV', 'TW I', 'TW II', 'TW III', 'TW IV'] as $quarterLabel) {
            $response->assertSeeText($quarterLabel);
        }

        $response->assertSee(route('pegawai.spm.rekap.export', ['tahun' => 2026]));
        foreach ([1, 2, 3, 4] as $quarterNumber) {
            $response->assertSee(route('pegawai.spm.rekap.export', ['tahun' => 2026, 'triwulan' => $quarterNumber]));
        }

        $response->assertSeeText('Total YTD');
        $response->assertSeeText('Target');
        $response->assertSeeText('% YTD');
        $response->assertSeeText('Kategori');
        $response->assertSeeText('Unduh CSV');
        $response->assertSeeText('Semua (Jan–Des)');
        $response->assertSeeText('SPM-01');
        $response->assertSeeText('SPM-12');
        $response->assertSeeText('120');
        $response->assertSeeText('240');
        $response->assertSeeText('50%');
        $response->assertSeeText('Belum Ada Target');
        $response->assertSeeText('—');
    }

    public function test_rekap_export_streams_utf8_bom_csv_with_twelve_indicators_and_neutralizes_formula_injection(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $pegawai = $this->createUserWithRole('pegawai');

        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();
        $spm02 = SpmIndikator::query()->where('kode', 'SPM-02')->firstOrFail();
        $spm03 = SpmIndikator::query()->where('kode', 'SPM-03')->firstOrFail();
        $spm04 = SpmIndikator::query()->where('kode', 'SPM-04')->firstOrFail();
        $spm05 = SpmIndikator::query()->where('kode', 'SPM-05')->firstOrFail();
        $spm06 = SpmIndikator::query()->where('kode', 'SPM-06')->firstOrFail();

        $spm01->update(['nama_indikator' => '=SUM(A1:A2)']);
        $spm02->update(['nama_indikator' => '+cmd|\' /C calc\'!A0']);
        $spm03->update(['satuan_sasaran' => '-2+3']);
        $spm04->update(['satuan_sasaran' => '@SUM(1+1)*cmd']);
        $spm05->update(['nama_indikator' => "\tHYPERLINK(\"http://evil.test\")"]);
        $spm06->update(['nama_indikator' => "\r=1+1"]);

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 200,
            'catatan' => '=IMPORTXML("http://evil.test")',
        ]);

        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 3,
            'jumlah_dilayani' => 50,
            'kendala' => '+1+1',
            'rencana_tindak_lanjut' => '@SUM(A1)',
        ]);

        $response = $this->actingAs($pegawai)->get(route('pegawai.spm.rekap.export', ['tahun' => 2026]));

        $response->assertOk();
        $contentType = (string) $response->headers->get('Content-Type');
        $this->assertStringContainsString('text/csv', $contentType);
        $this->assertStringContainsString('rekap-spm-2026.csv', (string) $response->headers->get('Content-Disposition'));

        $csvContent = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);

        $withoutBom = substr($csvContent, 3);
        $handle = fopen('php://temp', 'r+');
        $this->assertNotFalse($handle);
        fwrite($handle, $withoutBom);
        rewind($handle);

        $parsedRows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $parsedRows[] = $row;
        }
        fclose($handle);

        $this->assertCount(13, $parsedRows);
        $this->assertSame([
            'No',
            'Kode',
            'Nama Indikator',
            'Klaster ILP',
            'Satuan Sasaran',
            'Jan',
            'Feb',
            'Mar',
            'TW I',
            'Apr',
            'Mei',
            'Jun',
            'TW II',
            'Jul',
            'Agu',
            'Sep',
            'TW III',
            'Okt',
            'Nov',
            'Des',
            'TW IV',
            'Total YTD',
            'Target Tahunan',
            '% YTD',
            'Kategori',
        ], $parsedRows[0]);

        $this->assertSame('1', $parsedRows[1][0]);
        $this->assertSame('SPM-01', $parsedRows[1][1]);
        $this->assertSame("'=SUM(A1:A2)", $parsedRows[1][2]);
        $this->assertSame('50', $parsedRows[1][7]); // Mar
        $this->assertSame('50', $parsedRows[1][8]); // TW I
        $this->assertSame('50', $parsedRows[1][21]); // Total YTD
        $this->assertSame('200', $parsedRows[1][22]); // Target Tahunan
        $this->assertSame('25%', $parsedRows[1][23]); // % YTD
        $this->assertSame('Perlu Perhatian', $parsedRows[1][24]);

        $this->assertSame("'+cmd|' /C calc'!A0", $parsedRows[2][2]);
        $this->assertSame("'-2+3", $parsedRows[3][4]);
        $this->assertSame("'@SUM(1+1)*cmd", $parsedRows[4][4]);
        $this->assertSame("'\tHYPERLINK(\"http://evil.test\")", $parsedRows[5][2]);
        $this->assertSame("'\r=1+1", $parsedRows[6][2]);
        $this->assertSame('—', $parsedRows[2][23]);
        $this->assertSame('Belum Ada Target', $parsedRows[2][24]);
    }

    public function test_rekap_export_streams_per_triwulan_csv_with_quarter_totals_ytd_and_proportional_kategori(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $pegawai = $this->createUserWithRole('pegawai');

        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 200,
        ]);

        // TW I: Jan (20) + Mar (30) = 50 (25% -> Tercapai at Q1 proportional 25%)
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 1,
            'jumlah_dilayani' => 20,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 3,
            'jumlah_dilayani' => 30,
        ]);

        // TW II: Apr (25) + Jun (25) = 50; YTD s.d. Jun = 100 (50% -> Tercapai at Q2 proportional 50%)
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 4,
            'jumlah_dilayani' => 25,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 25,
        ]);

        // TW III: Jul (40) must NOT leak into TW I or TW II YTD
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 7,
            'jumlah_dilayani' => 40,
        ]);

        $parseCsv = function (string $csvContent): array {
            $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
            $handle = fopen('php://temp', 'r+');
            $this->assertNotFalse($handle);
            fwrite($handle, substr($csvContent, 3));
            rewind($handle);

            $rows = [];
            while (($row = fgetcsv($handle)) !== false) {
                $rows[] = $row;
            }
            fclose($handle);

            return $rows;
        };

        // Triwulan I
        $tw1Response = $this->actingAs($pegawai)->get(route('pegawai.spm.rekap.export', [
            'tahun' => 2026,
            'triwulan' => 1,
        ]));
        $tw1Response->assertOk();
        $this->assertStringContainsString('rekap-spm-2026-tw1.csv', (string) $tw1Response->headers->get('Content-Disposition'));

        $tw1Rows = $parseCsv($tw1Response->streamedContent());
        $this->assertCount(13, $tw1Rows);
        $this->assertSame([
            'No',
            'Kode',
            'Nama Indikator',
            'Klaster ILP',
            'Satuan Sasaran',
            'Jan',
            'Feb',
            'Mar',
            'Total TW I',
            '% TW I',
            'Total YTD',
            'Target Tahunan',
            '% YTD',
            'Kategori',
        ], $tw1Rows[0]);
        $this->assertSame('SPM-01', $tw1Rows[1][1]);
        $this->assertSame('20', $tw1Rows[1][5]); // Jan
        $this->assertSame('0', $tw1Rows[1][6]); // Feb
        $this->assertSame('30', $tw1Rows[1][7]); // Mar
        $this->assertSame('50', $tw1Rows[1][8]); // Total TW I
        $this->assertSame('25%', $tw1Rows[1][9]); // % TW I
        $this->assertSame('50', $tw1Rows[1][10]); // Total YTD
        $this->assertSame('200', $tw1Rows[1][11]); // Target Tahunan
        $this->assertSame('25%', $tw1Rows[1][12]); // % YTD
        $this->assertSame('Tercapai', $tw1Rows[1][13]);

        // Triwulan II
        $tw2Response = $this->actingAs($pegawai)->get(route('pegawai.spm.rekap.export', [
            'tahun' => 2026,
            'triwulan' => 2,
        ]));
        $tw2Response->assertOk();
        $this->assertStringContainsString('rekap-spm-2026-tw2.csv', (string) $tw2Response->headers->get('Content-Disposition'));

        $tw2Rows = $parseCsv($tw2Response->streamedContent());
        $this->assertSame([
            'No',
            'Kode',
            'Nama Indikator',
            'Klaster ILP',
            'Satuan Sasaran',
            'Apr',
            'Mei',
            'Jun',
            'Total TW II',
            '% TW II',
            'Total YTD',
            'Target Tahunan',
            '% YTD',
            'Kategori',
        ], $tw2Rows[0]);
        $this->assertSame('25', $tw2Rows[1][5]); // Apr
        $this->assertSame('0', $tw2Rows[1][6]); // Mei
        $this->assertSame('25', $tw2Rows[1][7]); // Jun
        $this->assertSame('50', $tw2Rows[1][8]); // Total TW II
        $this->assertSame('25%', $tw2Rows[1][9]); // % TW II
        $this->assertSame('100', $tw2Rows[1][10]); // Total YTD (Jan+Mar+Apr+Jun, Jul excluded)
        $this->assertSame('200', $tw2Rows[1][11]); // Target Tahunan
        $this->assertSame('50%', $tw2Rows[1][12]); // % YTD
        $this->assertSame('Tercapai', $tw2Rows[1][13]);

        // Invalid triwulan falls back safely to full-year export
        foreach ([9, 'abc'] as $invalidTriwulan) {
            $fallbackResponse = $this->actingAs($pegawai)->get(route('pegawai.spm.rekap.export', [
                'tahun' => 2026,
                'triwulan' => $invalidTriwulan,
            ]));
            $fallbackResponse->assertOk();
            $this->assertStringContainsString('rekap-spm-2026.csv', (string) $fallbackResponse->headers->get('Content-Disposition'));
            $fallbackRows = $parseCsv($fallbackResponse->streamedContent());
            $this->assertCount(25, $fallbackRows[0]);
        }
    }

    public function test_sanitize_csv_cell_neutralizes_all_dangerous_leading_characters_and_preserves_safe_values(): void
    {
        $exportService = app(SpmExportService::class);

        $this->assertSame("'=SUM(A1:A2)", $exportService->sanitizeCsvCell('=SUM(A1:A2)'));
        $this->assertSame("'+cmd", $exportService->sanitizeCsvCell('+cmd'));
        $this->assertSame("'-1+1", $exportService->sanitizeCsvCell('-1+1'));
        $this->assertSame("'@SUM(1,2)", $exportService->sanitizeCsvCell('@SUM(1,2)'));
        $this->assertSame("'\tpayload", $exportService->sanitizeCsvCell("\tpayload"));
        $this->assertSame("'\rpayload", $exportService->sanitizeCsvCell("\rpayload"));
        $this->assertSame("'\n=1+1", $exportService->sanitizeCsvCell("\n=1+1"));
        $this->assertSame("' =SUM(A1)", $exportService->sanitizeCsvCell(' =SUM(A1)'));
        $this->assertSame("'  +cmd", $exportService->sanitizeCsvCell('  +cmd'));

        $this->assertSame('', $exportService->sanitizeCsvCell(null));
        $this->assertSame('', $exportService->sanitizeCsvCell(''));
        $this->assertSame('Pelayanan Kesehatan Ibu Hamil', $exportService->sanitizeCsvCell('Pelayanan Kesehatan Ibu Hamil'));
        $this->assertSame('120', $exportService->sanitizeCsvCell(120));
        $this->assertSame('87.5', $exportService->sanitizeCsvCell(87.5));
        $this->assertSame('0', $exportService->sanitizeCsvCell(0));
    }
}
