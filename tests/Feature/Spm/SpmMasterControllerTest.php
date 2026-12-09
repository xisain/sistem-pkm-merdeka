<?php

namespace Tests\Feature\Spm;

use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\Spm\SpmIndikator;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Database\Seeders\SpmSeeder;
use Database\Seeders\UnitSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpmMasterControllerTest extends TestCase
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

    #[TestWith(['admin', 'admin.spm'])]
    #[TestWith(['programmer', 'programmer.spm'])]
    #[TestWith(['kapus', 'kepala-puskesmas.spm'])]
    #[TestWith(['kepala_tu', 'kepala-tu.spm'])]
    public function test_admin_and_programmer_can_view_master_indikator_index_with_twelve_indicators_and_klaster_options(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $user = $this->createUserWithRole($roleSlug);

        $response = $this->actingAs($user)->get(route("{$routePrefix}.master.index"));

        $response->assertOk();
        $response->assertViewIs('spm.master.index');
        $response->assertViewHas('indikatorList', fn ($list): bool => $list->count() === 12);
        $response->assertViewHas('klasterOptions', fn ($units): bool => $units->count() === 5);

        $response->assertSeeText('Master 12 Indikator SPM');
        $response->assertSeeText('SPM-01');
        $response->assertSeeText('Pelayanan Kesehatan Ibu Hamil');
        $response->assertSeeText('SPM-12');
        $response->assertSeeText('Klaster 2 - Ibu dan Anak');
        $response->assertSeeText('Dashboard');
        $response->assertSeeText('Input Capaian');
        $response->assertSeeText('Target Tahunan');
        $response->assertSeeText('Rekap Matriks');
        $response->assertSeeText('Master Indikator');

        if ($roleSlug === 'programmer') {
            $response->assertViewHas('canEditMaster', false);
            $response->assertSeeText('Mode Baca Saja');
            $response->assertDontSeeText('Ubah Indikator');
        } else {
            $response->assertViewHas('canEditMaster', true);
            $response->assertSeeText('Ubah Indikator');
        }
    }

    public function test_master_indikator_index_displays_indonesian_empty_state_when_no_indicators_exist(): void
    {
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)->get(route('admin.spm.master.index'));

        $response->assertOk();
        $response->assertSeeText('Belum ada data indikator SPM');
    }

    #[TestWith(['admin', 'admin.spm'])]
    #[TestWith(['kapus', 'kepala-puskesmas.spm'])]
    #[TestWith(['kepala_tu', 'kepala-tu.spm'])]
    public function test_leadership_and_admin_can_update_indikator_metadata_without_changing_kode(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $user = $this->createUserWithRole($roleSlug);

        $indikator = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();
        $klasterLain = Unit::query()->where('nama_unit', 'Klaster 3 - Usia Dewasa dan Lansia')->firstOrFail();

        $response = $this->actingAs($user)
            ->from(route("{$routePrefix}.master.index"))
            ->put(route("{$routePrefix}.master.indikator.update", $indikator), [
                'kode' => 'SPM-99-UBAH',
                'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil Terpadu',
                'unit_id' => $klasterLain->id,
                'satuan_sasaran' => 'Ibu Hamil K4/K6',
                'definisi_operasional' => 'Cakupan antenatal terpadu sesuai standar Permenkes 6/2024.',
                'is_active' => false,
            ]);

        $response->assertRedirect(route("{$routePrefix}.master.index"));
        $response->assertSessionHas('success');

        $indikator->refresh();
        $this->assertSame('SPM-01', $indikator->kode);
        $this->assertSame('Pelayanan Kesehatan Ibu Hamil Terpadu', $indikator->nama_indikator);
        $this->assertSame($klasterLain->id, $indikator->unit_id);
        $this->assertSame('Ibu Hamil K4/K6', $indikator->satuan_sasaran);
        $this->assertSame('Cakupan antenatal terpadu sesuai standar Permenkes 6/2024.', $indikator->definisi_operasional);
        $this->assertFalse($indikator->is_active);
    }

    public function test_update_indikator_fails_validation_when_nama_indikator_empty_or_unit_id_missing(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $admin = $this->createUserWithRole('admin');
        $indikator = SpmIndikator::query()->where('kode', 'SPM-02')->firstOrFail();
        $originalName = $indikator->nama_indikator;

        $response = $this->actingAs($admin)
            ->from(route('admin.spm.master.index'))
            ->put(route('admin.spm.master.indikator.update', $indikator), [
                'nama_indikator' => '',
                'unit_id' => (string) Str::uuid(),
                'satuan_sasaran' => 'Ibu Bersalin',
                'definisi_operasional' => 'Definisi valid.',
                'is_active' => true,
            ]);

        $response->assertRedirect(route('admin.spm.master.index'));
        $response->assertSessionHasErrors(['nama_indikator', 'unit_id']);

        $indikator->refresh();
        $this->assertSame($originalName, $indikator->nama_indikator);
    }

    public function test_programmer_cannot_update_master_indikator_metadata(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $programmer = $this->createUserWithRole('programmer');
        $indikator = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();
        $originalName = $indikator->nama_indikator;

        foreach (['programmer.spm', 'spm'] as $prefix) {
            $this->actingAs($programmer)
                ->put(route("{$prefix}.master.indikator.update", $indikator), [
                    'nama_indikator' => 'Percobaan Ubah oleh Programmer',
                    'unit_id' => $indikator->unit_id,
                    'satuan_sasaran' => 'Ibu Hamil',
                    'definisi_operasional' => 'Tidak boleh tersimpan.',
                    'is_active' => true,
                ])
                ->assertForbidden();
        }

        $indikator->refresh();
        $this->assertSame($originalName, $indikator->nama_indikator);
    }

    #[TestWith(['pegawai', 'pegawai.spm'])]
    public function test_non_admin_roles_receive_403_on_master_get_and_put_routes(
        string $roleSlug,
        string $rolePrefix,
    ): void {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $user = $this->createUserWithRole($roleSlug);
        $indikator = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();

        foreach ([$rolePrefix, 'spm'] as $prefix) {
            $this->actingAs($user)
                ->get(route("{$prefix}.master.index"))
                ->assertForbidden();

            $this->actingAs($user)
                ->put(route("{$prefix}.master.indikator.update", $indikator), [
                    'nama_indikator' => 'Percobaan Ubah Tanpa Izin',
                    'unit_id' => $indikator->unit_id,
                    'satuan_sasaran' => 'Ibu Hamil',
                    'definisi_operasional' => 'Tidak boleh tersimpan.',
                    'is_active' => true,
                ])
                ->assertForbidden();
        }
    }
}
