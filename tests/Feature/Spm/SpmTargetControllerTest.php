<?php

namespace Tests\Feature\Spm;

use App\Models\Role;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmTargetTahunan;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Database\Seeders\SpmSeeder;
use Database\Seeders\UnitSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpmTargetControllerTest extends TestCase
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
    public function test_authorized_roles_can_open_target_index_with_jakarta_default_year_and_year_filter(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $user = $this->createUserWithRole($roleSlug);

        Carbon::setTestNow(Carbon::create(2027, 1, 1, 1, 30, 0, 'Asia/Jakarta'));

        try {
            $defaultResponse = $this->actingAs($user)->get(route("{$routePrefix}.target.index"));
        } finally {
            Carbon::setTestNow();
        }

        $defaultResponse->assertOk();
        $defaultResponse->assertViewIs('spm.target.index');
        $defaultResponse->assertViewHas('tahun', 2027);
        $defaultResponse->assertViewHas('indikatorList', fn ($list): bool => $list->count() === 12);

        $filteredResponse = $this->actingAs($user)->get(route("{$routePrefix}.target.index", ['tahun' => 2026]));

        $filteredResponse->assertOk();
        $filteredResponse->assertViewIs('spm.target.index');
        $filteredResponse->assertViewHas('tahun', 2026);
        $filteredResponse->assertSeeText('Target Sasaran Tahunan SPM');
        $filteredResponse->assertSeeText('SPM-01');
        $filteredResponse->assertSeeText('SPM-12');

        if ($roleSlug === 'programmer') {
            $filteredResponse->assertViewHas('canEditTarget', false);
            $filteredResponse->assertSeeText('Mode Baca Saja');
            $filteredResponse->assertDontSeeText('Salin Target dari Tahun Sebelumnya');
            $filteredResponse->assertDontSeeText('Simpan Target Tahunan 2026');
        } else {
            $filteredResponse->assertViewHas('canEditTarget', true);
            $filteredResponse->assertSeeText('Salin Target dari Tahun Sebelumnya');
            $filteredResponse->assertSeeText('Simpan Target Tahunan 2026');
        }
    }

    public function test_target_index_displays_indonesian_empty_state_when_no_active_indicators_exist(): void
    {
        $admin = $this->createUserWithRole('admin');
        SpmIndikator::factory()->create(['is_active' => false]);

        $response = $this->actingAs($admin)->get(route('admin.spm.target.index', ['tahun' => 2026]));

        $response->assertOk();
        $response->assertSeeText('Belum ada indikator SPM aktif');
    }

    #[TestWith(['admin', 'admin.spm'])]
    #[TestWith(['kapus', 'kepala-puskesmas.spm'])]
    #[TestWith(['kepala_tu', 'kepala-tu.spm'])]
    public function test_authorized_roles_can_save_all_twelve_indicators_annual_targets_in_one_submit(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $user = $this->createUserWithRole($roleSlug);

        $indikatorList = SpmIndikator::query()
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();

        $this->assertCount(12, $indikatorList);

        $targetsPayload = $indikatorList->values()->map(function (SpmIndikator $indikator, int $index): array {
            return [
                'indikator_id' => $indikator->id,
                'jumlah_sasaran' => 100 + ($index * 25),
                'catatan' => "Proyeksi sasaran {$indikator->kode} tahun 2026",
            ];
        })->all();

        $response = $this->actingAs($user)
            ->from(route("{$routePrefix}.target.index", ['tahun' => 2026]))
            ->put(route("{$routePrefix}.target.upsert"), [
                'tahun' => 2026,
                'targets' => $targetsPayload,
            ]);

        $response->assertRedirect(route("{$routePrefix}.target.index", ['tahun' => 2026]));
        $response->assertSessionHas('success');

        $this->assertSame(12, SpmTargetTahunan::query()->where('tahun', 2026)->count());

        foreach ($indikatorList->values() as $index => $indikator) {
            $saved = SpmTargetTahunan::query()
                ->where('indikator_id', $indikator->id)
                ->where('tahun', 2026)
                ->firstOrFail();

            $this->assertSame(100 + ($index * 25), $saved->jumlah_sasaran);
            $this->assertSame("Proyeksi sasaran {$indikator->kode} tahun 2026", $saved->catatan);
            $this->assertSame($user->id, $saved->created_by);
            $this->assertSame($user->id, $saved->updated_by);
        }
    }

    public function test_programmer_cannot_upsert_or_copy_annual_targets(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $programmer = $this->createUserWithRole('programmer');
        $indikator = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();

        foreach (['programmer.spm', 'spm'] as $prefix) {
            $this->actingAs($programmer)
                ->put(route("{$prefix}.target.upsert"), [
                    'tahun' => 2026,
                    'targets' => [
                        [
                            'indikator_id' => $indikator->id,
                            'jumlah_sasaran' => 500,
                            'catatan' => 'Tidak diizinkan',
                        ],
                    ],
                ])
                ->assertForbidden();

            $this->actingAs($programmer)
                ->post(route("{$prefix}.target.copy"), [
                    'source_tahun' => 2025,
                    'target_tahun' => 2026,
                    'overwrite_existing' => false,
                ])
                ->assertForbidden();
        }

        $this->assertSame(0, SpmTargetTahunan::query()->where('tahun', 2026)->count());
    }

    public function test_authorized_role_can_copy_targets_from_previous_year_respecting_overwrite_existing(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $kepalaTu = $this->createUserWithRole('kepala_tu');

        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();
        $spm02 = SpmIndikator::query()->where('kode', 'SPM-02')->firstOrFail();

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2025,
            'jumlah_sasaran' => 420,
            'catatan' => 'Sasaran 2025 SPM-01',
            'created_by' => $kepalaTu->id,
            'updated_by' => $kepalaTu->id,
        ]);

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $spm02->id,
            'tahun' => 2025,
            'jumlah_sasaran' => 310,
            'catatan' => 'Sasaran 2025 SPM-02',
            'created_by' => $kepalaTu->id,
            'updated_by' => $kepalaTu->id,
        ]);

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 500,
            'catatan' => 'Target 2026 eksisting',
            'created_by' => $kepalaTu->id,
            'updated_by' => $kepalaTu->id,
        ]);

        // Salin tanpa menimpa target yang sudah ada
        $responseKeepExisting = $this->actingAs($kepalaTu)
            ->from(route('kepala-tu.spm.target.index', ['tahun' => 2026]))
            ->post(route('kepala-tu.spm.target.copy'), [
                'source_tahun' => 2025,
                'target_tahun' => 2026,
                'overwrite_existing' => false,
            ]);

        $responseKeepExisting->assertRedirect(route('kepala-tu.spm.target.index', ['tahun' => 2026]));
        $responseKeepExisting->assertSessionHas('success');

        $target2026Spm01 = SpmTargetTahunan::query()
            ->where('indikator_id', $spm01->id)
            ->where('tahun', 2026)
            ->firstOrFail();
        $target2026Spm02 = SpmTargetTahunan::query()
            ->where('indikator_id', $spm02->id)
            ->where('tahun', 2026)
            ->firstOrFail();

        $this->assertSame(500, $target2026Spm01->jumlah_sasaran);
        $this->assertSame('Target 2026 eksisting', $target2026Spm01->catatan);
        $this->assertSame(310, $target2026Spm02->jumlah_sasaran);
        $this->assertSame('Sasaran 2025 SPM-02', $target2026Spm02->catatan);

        // Salin dengan overwrite_existing = true
        $responseOverwrite = $this->actingAs($kepalaTu)
            ->from(route('kepala-tu.spm.target.index', ['tahun' => 2026]))
            ->post(route('kepala-tu.spm.target.copy'), [
                'source_tahun' => 2025,
                'target_tahun' => 2026,
                'overwrite_existing' => true,
            ]);

        $responseOverwrite->assertRedirect(route('kepala-tu.spm.target.index', ['tahun' => 2026]));
        $responseOverwrite->assertSessionHas('success');

        $target2026Spm01->refresh();
        $this->assertSame(420, $target2026Spm01->jumlah_sasaran);
        $this->assertSame('Sasaran 2025 SPM-01', $target2026Spm01->catatan);
    }

    public function test_validation_fails_when_jumlah_sasaran_is_negative_or_source_and_target_years_match(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $admin = $this->createUserWithRole('admin');
        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();

        $negativeResponse = $this->actingAs($admin)
            ->from(route('admin.spm.target.index', ['tahun' => 2026]))
            ->put(route('admin.spm.target.upsert'), [
                'tahun' => 2026,
                'targets' => [
                    [
                        'indikator_id' => $spm01->id,
                        'jumlah_sasaran' => -1,
                        'catatan' => 'Tidak valid',
                    ],
                ],
            ]);

        $negativeResponse->assertRedirect(route('admin.spm.target.index', ['tahun' => 2026]));
        $negativeResponse->assertSessionHasErrors(['targets.0.jumlah_sasaran']);
        $this->assertSame(0, SpmTargetTahunan::query()->count());

        $sameYearResponse = $this->actingAs($admin)
            ->from(route('admin.spm.target.index', ['tahun' => 2026]))
            ->post(route('admin.spm.target.copy'), [
                'source_tahun' => 2026,
                'target_tahun' => 2026,
                'overwrite_existing' => false,
            ]);

        $sameYearResponse->assertRedirect(route('admin.spm.target.index', ['tahun' => 2026]));
        $sameYearResponse->assertSessionHasErrors(['target_tahun']);
    }

    public function test_pegawai_receives_403_on_get_put_and_post_target_routes(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $pegawai = $this->createUserWithRole('pegawai');
        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();

        foreach (['pegawai.spm', 'spm'] as $prefix) {
            $this->actingAs($pegawai)
                ->get(route("{$prefix}.target.index"))
                ->assertForbidden();

            $this->actingAs($pegawai)
                ->put(route("{$prefix}.target.upsert"), [
                    'tahun' => 2026,
                    'targets' => [
                        [
                            'indikator_id' => $spm01->id,
                            'jumlah_sasaran' => 150,
                            'catatan' => 'Tidak diizinkan',
                        ],
                    ],
                ])
                ->assertForbidden();

            $this->actingAs($pegawai)
                ->post(route("{$prefix}.target.copy"), [
                    'source_tahun' => 2025,
                    'target_tahun' => 2026,
                    'overwrite_existing' => false,
                ])
                ->assertForbidden();
        }
    }
}
