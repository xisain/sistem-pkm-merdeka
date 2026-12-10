<?php

namespace Tests\Feature\Spm;

use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmTargetTahunan;
use App\Models\User;
use App\Services\Spm\SpmKalkulasiService;
use Database\Seeders\RoleSeeders;
use Database\Seeders\SpmSeeder;
use Database\Seeders\UnitSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpmVisualisasiControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $slug): User
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $slug)->firstOrFail();

        return User::factory()->create([
            'username' => "{$slug}.".fake()->unique()->numerify('###'),
            'role_id' => $role->id,
        ]);
    }

    #[TestWith(['admin', 'admin.spm'])]
    #[TestWith(['programmer', 'programmer.spm'])]
    #[TestWith(['kapus', 'kepala-puskesmas.spm'])]
    #[TestWith(['kepala_tu', 'kepala-tu.spm'])]
    #[TestWith(['pegawai', 'pegawai.spm'])]
    public function test_all_authenticated_roles_can_open_visualisasi_data_with_png_export_and_presentation_mode(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $this->seed([UnitSeeders::class, SpmSeeder::class]);
        $user = $this->createUserWithRole($roleSlug);

        $indikator = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();
        SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 200,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 120,
        ]);

        $response = $this->actingAs($user)->get(route("{$routePrefix}.visualisasi.index", [
            'tahun' => 2026,
            'bulan' => 6,
        ]));

        $response->assertOk();
        $response->assertViewIs('spm.visualisasi.index');
        $response->assertSeeText('Visualisasi Data SPM');
        $response->assertSeeText('Mode Presentasi');
        $response->assertSeeText('Angka (Jumlah)');
        $response->assertSeeText('Unduh PNG');
        $response->assertSeeText('SPM-01 - Pelayanan Kesehatan Ibu Hamil');
    }

    public function test_guest_is_redirected_to_login_on_visualisasi_route(): void
    {
        $this->get(route('spm.visualisasi.index'))
            ->assertRedirect(route('login'));
    }

    public function test_kalkulasi_visualisasi_data_handles_zero_target_and_over_hundred_percent(): void
    {
        $klaster = Unit::create(['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true]);

        $withTarget = SpmIndikator::factory()->create([
            'kode' => 'SPM-01',
            'unit_id' => $klaster->id,
            'urutan' => 1,
        ]);
        $withoutTarget = SpmIndikator::factory()->create([
            'kode' => 'SPM-02',
            'unit_id' => $klaster->id,
            'urutan' => 2,
        ]);

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $withTarget->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 100,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $withTarget->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 112,
        ]);
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $withoutTarget->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 10,
        ]);

        $data = app(SpmKalkulasiService::class)->getVisualisasiData(2026, 6);

        $this->assertSame(['SPM-01', 'SPM-02'], $data['indikator_chart']['labels']);
        $this->assertSame([112.0, 0.0], $data['indikator_chart']['values']);
        $this->assertSame([112.0, null], $data['indikator_chart']['raw_persen_ytd']);
        $this->assertSame([112, 10], $data['indikator_chart']['capaian_ytd']);
        $this->assertSame([112, 10], $data['indikator_chart']['capaian_bulan']);
        $this->assertSame([100, 0], $data['indikator_chart']['target_tahunan']);
        $this->assertSame(['#16b3ac', '#cacccf'], $data['indikator_chart']['colors']);
        $this->assertSame([1, 0, 0, 1], $data['status_donut']['values']);
        $this->assertSame([], $data['gap_chart']['labels']);
        $this->assertSame(112.0, $data['trend_chart']['per_indikator'][$withTarget->id][5]);
        $this->assertNull($data['trend_chart']['per_indikator'][$withoutTarget->id][5]);
        $this->assertSame(112, $data['trend_chart']['per_indikator_angka'][$withTarget->id][5]);
        $this->assertSame(10, $data['trend_chart']['per_indikator_angka'][$withoutTarget->id][5]);
        $this->assertSame(122, $data['trend_chart']['puskesmas_total_ytd'][5]);
        $this->assertSame(122, $data['trend_chart']['puskesmas_total_bulanan'][5]);
        $this->assertSame(50, $data['trend_chart']['ideal_line_angka'][5]);
        $this->assertSame(50, $data['trend_chart']['per_indikator_ideal_angka'][$withTarget->id][5]);
        $this->assertNull($data['trend_chart']['per_indikator_ideal_angka'][$withoutTarget->id][5]);
        $this->assertSame([122], $data['klaster_chart']['capaian_ytd']);
        $this->assertSame([100], $data['klaster_chart']['target_sasaran']);
    }
}
