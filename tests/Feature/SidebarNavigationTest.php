<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Spm\SpmIndikator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $slug, string $nama = 'Pengguna', array $attributes = []): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['nama' => $nama, 'tugas' => "Tugas {$nama}"]
        );

        return User::factory()->create(array_merge([
            'role_id' => $role->id,
        ], $attributes));
    }

    private function createAdminUser(array $attributes = []): User
    {
        return $this->createUserWithRole('admin', 'administrator', $attributes);
    }

    public function test_renders_sidebar_with_all_module_sections_for_authenticated_user(): void
    {
        $user = $this->createAdminUser([
            'name' => 'dr. Siti Rahma',
            'email' => 'siti.rahma@pkm-merdeka.test',
        ]);

        $response = $this->actingAs($user)->get(route('admin.pegawai.index'));

        $response->assertOk();
        $response->assertSeeText('PKM Merdeka');
        $response->assertSeeText('Master Data');
        $response->assertSeeText('Data Pegawai');
        $response->assertSeeText('Data Role');
        $response->assertSeeText('Absensi');
        $response->assertSeeText('SPM Kesehatan');
        $response->assertSeeText('Dashboard');
        $response->assertSeeText('Input Capaian');
        $response->assertSeeText('Target Tahunan');
        $response->assertSeeText('Laporan Bulanan');
        $response->assertSeeText('Visualisasi Data');
        $response->assertSeeText('Rekap Matriks');
        $response->assertSeeText('Master Indikator');
        $response->assertSeeText('Pengadministrasian');
        $response->assertSeeText('Surat Sehat & Sakit');
        $response->assertSeeText('Bagan Organisasi');
        $response->assertSeeText('Administrator');
        $response->assertSeeText('Audit Log Aktivitas');
        $response->assertSeeText('Backup Sistem');
        $response->assertSeeText('dr. Siti Rahma');
        $response->assertSeeText('siti.rahma@pkm-merdeka.test');
    }

    public function test_pegawai_sees_read_only_spm_menu_items_only(): void
    {
        $pegawai = $this->createUserWithRole('pegawai', 'Pegawai');

        $response = $this->actingAs($pegawai)->get(route('pegawai.dashboard'));

        $response->assertOk();
        $response->assertSeeText('SPM Kesehatan');
        $response->assertSeeText('Dashboard');
        $response->assertSeeText('Laporan Bulanan');
        $response->assertSeeText('Visualisasi Data');
        $response->assertSeeText('Rekap Matriks');
        $response->assertSee(route('pegawai.spm.dashboard'), false);
        $response->assertDontSeeText('Input Capaian');
        $response->assertDontSeeText('Target Tahunan');
        $response->assertDontSeeText('Master Indikator');
        $response->assertDontSeeText('Pengadministrasian');
        $response->assertDontSeeText('Surat Sehat & Sakit');
        $response->assertDontSeeText('Bagan Organisasi');
        $response->assertDontSeeText('Administrator');
        $response->assertDontSeeText('Audit Log Aktivitas');
        $response->assertDontSeeText('Backup Sistem');
    }

    public function test_pj_pegawai_sees_input_capaian_in_sidebar(): void
    {
        $pj = $this->createUserWithRole('pegawai', 'PJ Indikator');
        SpmIndikator::factory()->create([
            'kode' => 'SPM-01',
            'pj_user_id' => $pj->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($pj)->get(route('pegawai.dashboard'));

        $response->assertOk();
        $response->assertSeeText('Input Capaian');
        $response->assertSee(route('pegawai.spm.capaian.index'), false);
        $response->assertDontSeeText('Target Tahunan');
        $response->assertDontSeeText('Master Indikator');
    }

    public function test_kapus_and_kepala_tu_see_operational_spm_menu_items_without_master_indikator(): void
    {
        $kapus = $this->createUserWithRole('kapus', 'Kepala Puskesmas');
        $kepalaTu = $this->createUserWithRole('kepala_tu', 'Kepala Tata Usaha');

        foreach ([
            [$kapus, route('kepala-puskesmas.pegawai.index'), route('kepala-puskesmas.spm.dashboard')],
            [$kepalaTu, route('kepala-tu.pegawai.index'), route('kepala-tu.spm.dashboard')],
        ] as [$actor, $pageUrl, $expectedSpmDashboardUrl]) {
            $response = $this->actingAs($actor)->get($pageUrl);

            $response->assertOk();
            $response->assertSeeText('SPM Kesehatan');
            $response->assertSeeText('Dashboard');
            $response->assertSeeText('Input Capaian');
            $response->assertSeeText('Target Tahunan');
            $response->assertSeeText('Rekap Matriks');
            $response->assertSee($expectedSpmDashboardUrl, false);
            $response->assertSeeText('Master Indikator');
            $response->assertSeeText('Audit Log');
            $response->assertSeeText('Pengadministrasian');
            $response->assertSeeText('Surat Sehat & Sakit');
            $response->assertSeeText('Bagan Organisasi');
            $response->assertSeeText('Administrator');
            $response->assertSeeText('Audit Log Aktivitas');
            $response->assertDontSeeText('Backup Sistem');
            $response->assertDontSeeText('Data Role');
        }
    }

    public function test_programmer_sees_spm_and_self_service_absensi_only_without_master_data(): void
    {
        $programmer = $this->createUserWithRole('programmer', 'Programmer');

        $response = $this->actingAs($programmer)->get(route('programmer.spm.dashboard'));

        $response->assertOk();
        $response->assertSeeText('SPM Kesehatan');
        $response->assertSeeText('Dashboard');
        $response->assertSeeText('Input Capaian');
        $response->assertSeeText('Target Tahunan');
        $response->assertSeeText('Laporan Bulanan');
        $response->assertSeeText('Visualisasi Data');
        $response->assertSeeText('Rekap Matriks');
        $response->assertSeeText('Master Indikator');
        $response->assertSee(route('programmer.spm.master.index'), false);
        $response->assertSeeText('Absensi');
        $response->assertDontSeeText('Master Data');
        $response->assertDontSeeText('Data Pegawai');
        $response->assertDontSeeText('Data Role');
        $response->assertDontSeeText('Pengaturan Jam');
        $response->assertDontSeeText('Audit & Anomali');
        $response->assertDontSeeText('Pengadministrasian');
        $response->assertDontSeeText('Surat Sehat & Sakit');
        $response->assertDontSeeText('Bagan Organisasi');
        $response->assertDontSeeText('Administrator');
        $response->assertDontSeeText('Audit Log Aktivitas');
        $response->assertDontSeeText('Backup Sistem');
    }

    public function test_hides_module_section_when_corresponding_gate_denies_access(): void
    {
        $user = $this->createAdminUser();
        Gate::define('access-lab', fn (User $actor): bool => false);

        $response = $this->actingAs($user)->get(route('admin.pegawai.index'));

        $response->assertOk();
        $response->assertDontSeeText('Laboratorium');
        $response->assertDontSeeText('Hasil Pemeriksaan');
    }

    public function test_hides_spm_section_when_access_spm_gate_denies_access(): void
    {
        $user = $this->createAdminUser();
        Gate::define('access-spm', fn (User $actor): bool => false);

        $response = $this->actingAs($user)->get(route('admin.pegawai.index'));

        $response->assertOk();
        $response->assertDontSeeText('SPM Kesehatan');
        $response->assertDontSeeText('Target Tahunan');
        $response->assertDontSeeText('Master Indikator');
    }

    public function test_persists_sidebar_open_state_in_session_when_toggled(): void
    {
        $response = $this->postJson(route('sidebar.toggle'), [
            'open' => false,
        ]);

        $response->assertOk();
        $response->assertExactJson(['success' => true]);
        $response->assertSessionHas('sidebar_open', false);
    }
}
