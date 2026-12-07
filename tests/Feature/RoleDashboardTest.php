<?php

namespace Tests\Feature;

use App\Models\Master\Pegawai;
use App\Models\Role;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmTargetTahunan;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RoleDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleSlug): User
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_admin_dashboard_renders_with_admin_task_links(): void
    {
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee(route('admin.pegawai.index'), false);
        $response->assertSee(route('admin.role.index'), false);
        $response->assertSee(route('admin.absensi.pengaturan'), false);
        $response->assertSee(route('admin.spm.master.index'), false);
    }

    public function test_kapus_dashboard_renders_with_top_gaps_and_without_admin_only_links(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, 'Asia/Jakarta'));

        $kapus = $this->createUserWithRole('kapus');
        $indikator = SpmIndikator::factory()->create([
            'kode' => 'SPM-GAP-01',
            'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil',
            'is_active' => true,
        ]);
        SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 100,
        ]);

        $response = $this->actingAs($kapus)->get(route('kepala-puskesmas.dashboard'));

        $response->assertOk();
        $response->assertSee(route('kepala-puskesmas.pegawai.index'), false);
        $response->assertSee(route('kepala-puskesmas.absensi.pengajuan.index'), false);
        $response->assertSee(route('kepala-puskesmas.spm.laporan.index'), false);
        $response->assertSeeText('Top-3 Gap Indikator SPM');
        $response->assertSeeText('SPM-GAP-01');
        $response->assertSeeText('Pelayanan Kesehatan Ibu Hamil');
        $response->assertSee(
            route('kepala-puskesmas.spm.laporan.show', [
                'indikator' => $indikator->id,
                'tahun' => 2026,
                'bulan' => 6,
            ])
        );
        $response->assertDontSee(route('admin.role.index'), false);
        $response->assertDontSee(route('admin.spm.master.index'), false);
        $response->assertDontSee(route('programmer.spm.master.index'), false);
        $response->assertDontSeeText('Data Role');
        $response->assertDontSeeText('Master Indikator');
    }

    public function test_kepala_tu_dashboard_renders_str_kpi_and_task_links_without_role_management(): void
    {
        $kepalaTu = $this->createUserWithRole('kepala_tu');
        Pegawai::create([
            'nama' => 'Budi Santoso',
            'wajib_str' => true,
            'str_nomor' => null,
        ]);

        $response = $this->actingAs($kepalaTu)->get(route('kepala-tu.dashboard'));

        $response->assertOk();
        $response->assertSee(route('kepala-tu.pegawai.create'), false);
        $response->assertSee(route('kepala-tu.absensi.pengaturan'), false);
        $response->assertSee(route('kepala-tu.spm.capaian.index'), false);
        $response->assertSeeText('STR Belum Lengkap');
        $response->assertDontSee(route('admin.role.index'), false);
        $response->assertDontSeeText('Data Role');
    }

    public function test_programmer_dashboard_renders_all_spm_workflows_and_self_service_absensi_only(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, 'Asia/Jakarta'));

        $programmer = $this->createUserWithRole('programmer');

        $response = $this->actingAs($programmer)->get(route('programmer.dashboard'));

        $response->assertOk();
        $response->assertSee(route('programmer.spm.dashboard'), false);
        $response->assertSee(route('programmer.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]));
        $response->assertSee(route('programmer.spm.target.index', ['tahun' => 2026]), false);
        $response->assertSee(route('programmer.spm.laporan.index', ['tahun' => 2026, 'bulan' => 6]));
        $response->assertSee(route('programmer.spm.rekap.index', ['tahun' => 2026]), false);
        $response->assertSee(route('programmer.spm.master.index'), false);
        $response->assertSee(route('programmer.absensi.dashboard'), false);
        $response->assertDontSeeText('Data Pegawai');
        $response->assertDontSeeText('Data Role');
        $response->assertDontSeeText('Pengaturan Jam');
        $response->assertDontSeeText('Audit & Anomali');
    }

    public function test_pegawai_dashboard_hides_input_capaian_when_not_assigned_as_pj(): void
    {
        $pegawai = $this->createUserWithRole('pegawai');

        $response = $this->actingAs($pegawai)->get(route('pegawai.dashboard'));

        $response->assertOk();
        $response->assertSee(route('pegawai.absensi.dashboard'), false);
        $response->assertSee(route('pegawai.absensi.pengajuan.create'), false);
        $response->assertSee(route('pegawai.spm.dashboard'), false);
        $response->assertSee(route('pegawai.spm.laporan.index'), false);
        $response->assertDontSeeText('Input Capaian');
        $response->assertDontSeeText('Tugas PJ Indikator SPM');
        $response->assertDontSee(route('pegawai.spm.capaian.index'), false);
    }

    public function test_pegawai_dashboard_renders_pj_indikator_panel_when_assigned_as_pj(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, 'Asia/Jakarta'));

        $pegawai = $this->createUserWithRole('pegawai');
        $indikator = SpmIndikator::factory()->create([
            'kode' => 'SPM-PJ-01',
            'nama_indikator' => 'Pelayanan Kesehatan Bayi Baru Lahir',
            'pj_user_id' => $pegawai->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($pegawai)->get(route('pegawai.dashboard'));

        $response->assertOk();
        $response->assertSeeText('Tugas PJ Indikator SPM');
        $response->assertSeeText('SPM-PJ-01');
        $response->assertSeeText('Pelayanan Kesehatan Bayi Baru Lahir');
        $response->assertSee(route('pegawai.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]));
        $response->assertSee(
            route('pegawai.spm.laporan.show', [
                'indikator' => $indikator->id,
                'tahun' => 2026,
                'bulan' => 6,
            ])
        );
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function crossRoleDashboardCases(): array
    {
        $dashboards = [
            'admin' => 'admin.dashboard',
            'kapus' => 'kepala-puskesmas.dashboard',
            'kepala_tu' => 'kepala-tu.dashboard',
            'programmer' => 'programmer.dashboard',
            'pegawai' => 'pegawai.dashboard',
        ];

        $cases = [];

        foreach ($dashboards as $actorRole => $ownRoute) {
            foreach ($dashboards as $targetRole => $targetRoute) {
                if ($actorRole === $targetRole) {
                    continue;
                }

                $cases["{$actorRole} cannot access {$targetRoute}"] = [$actorRole, $targetRoute];
            }
        }

        return $cases;
    }

    #[DataProvider('crossRoleDashboardCases')]
    public function test_forbids_role_from_accessing_other_role_dashboard(
        string $actorRoleSlug,
        string $forbiddenRouteName,
    ): void {
        $actor = $this->createUserWithRole($actorRoleSlug);

        $this->actingAs($actor)
            ->get(route($forbiddenRouteName))
            ->assertForbidden();
    }

    #[TestWith(['admin.dashboard'])]
    #[TestWith(['kepala-puskesmas.dashboard'])]
    #[TestWith(['kepala-tu.dashboard'])]
    #[TestWith(['programmer.dashboard'])]
    #[TestWith(['pegawai.dashboard'])]
    public function test_redirects_guest_to_login_when_accessing_any_role_dashboard(string $dashboardRouteName): void
    {
        $this->get(route($dashboardRouteName))
            ->assertRedirect(route('login'));
    }

    #[TestWith(['admin', 'admin.dashboard'])]
    #[TestWith(['kapus', 'kepala-puskesmas.dashboard'])]
    #[TestWith(['kepala_tu', 'kepala-tu.dashboard'])]
    #[TestWith(['programmer', 'programmer.dashboard'])]
    #[TestWith(['pegawai', 'pegawai.dashboard'])]
    public function test_marks_sidebar_dashboard_link_as_active_on_each_role_dashboard(
        string $roleSlug,
        string $dashboardRouteName,
    ): void {
        $user = $this->createUserWithRole($roleSlug);

        $response = $this->actingAs($user)->get(route($dashboardRouteName));

        $response->assertOk();

        $matched = preg_match(
            '/<a\b[^>]*\btitle="Dashboard"[^>]*\b(?<!:)class="([^"]*)"/s',
            $response->getContent(),
            $matches
        );

        $this->assertSame(1, $matched, 'Expected sidebar Dashboard link to be present.');
        $this->assertStringContainsString('bg-ttdk-brand-700 text-white font-semibold', $matches[1]);
    }
}
