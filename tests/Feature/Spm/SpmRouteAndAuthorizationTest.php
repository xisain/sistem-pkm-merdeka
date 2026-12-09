<?php

namespace Tests\Feature\Spm;

use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\Spm\SpmIndikator;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpmRouteAndAuthorizationTest extends TestCase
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

    public function test_unauthenticated_guests_are_redirected_to_login_on_all_spm_routes(): void
    {
        $indikator = SpmIndikator::factory()->create();

        $getPaths = [
            '/spm',
            '/spm/rekap',
            '/spm/rekap/export',
            '/spm/capaian',
            '/spm/target',
            '/spm/master',
            '/admin/spm',
            '/kepala-puskesmas/spm',
            '/kepala-tu/spm',
            '/pegawai/spm',
        ];

        foreach ($getPaths as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }

        $this->put('/spm/capaian', [])->assertRedirect(route('login'));
        $this->post('/spm/periode/kunci', [])->assertRedirect(route('login'));
        $this->post('/spm/periode/buka', [])->assertRedirect(route('login'));
        $this->put('/spm/target', [])->assertRedirect(route('login'));
        $this->post('/spm/target/salin', [])->assertRedirect(route('login'));
        $this->put("/spm/master/indikator/{$indikator->id}", [])->assertRedirect(route('login'));
    }

    public function test_pegawai_can_access_read_only_spm_routes_but_receives_403_on_write_and_master_routes(): void
    {
        $pegawai = $this->createUserWithRole('pegawai');
        $indikator = SpmIndikator::factory()->create();

        foreach (['pegawai.spm', 'spm'] as $prefix) {
            $this->actingAs($pegawai)->get(route("{$prefix}.dashboard"))->assertOk();
            $this->actingAs($pegawai)->get(route("{$prefix}.rekap.index"))->assertOk();
            $this->actingAs($pegawai)->get(route("{$prefix}.rekap.export"))->assertOk();

            $this->actingAs($pegawai)->get(route("{$prefix}.capaian.index"))->assertForbidden();
            $this->actingAs($pegawai)->put(route("{$prefix}.capaian.upsert"), [
                'tahun' => 2026,
                'bulan' => 6,
                'items' => [
                    ['indikator_id' => $indikator->id, 'jumlah_dilayani' => 10],
                ],
            ])->assertForbidden();
            $this->actingAs($pegawai)->post(route("{$prefix}.periode.lock"), [
                'tahun' => 2026,
                'bulan' => 6,
            ])->assertForbidden();
            $this->actingAs($pegawai)->post(route("{$prefix}.periode.unlock"), [
                'tahun' => 2026,
                'bulan' => 6,
            ])->assertForbidden();

            $this->actingAs($pegawai)->get(route("{$prefix}.target.index"))->assertForbidden();
            $this->actingAs($pegawai)->put(route("{$prefix}.target.upsert"), [
                'tahun' => 2026,
                'targets' => [
                    ['indikator_id' => $indikator->id, 'jumlah_sasaran' => 100],
                ],
            ])->assertForbidden();
            $this->actingAs($pegawai)->post(route("{$prefix}.target.copy"), [
                'source_tahun' => 2025,
                'target_tahun' => 2026,
            ])->assertForbidden();

            $this->actingAs($pegawai)->get(route("{$prefix}.master.index"))->assertForbidden();
            $this->actingAs($pegawai)->put(route("{$prefix}.master.indikator.update", $indikator), [
                'nama_indikator' => 'Indikator Diubah',
                'unit_id' => null,
                'satuan_sasaran' => 'Ibu Hamil',
                'is_active' => true,
            ])->assertForbidden();
        }
    }

    #[TestWith(['kapus', 'kepala-puskesmas.spm'])]
    #[TestWith(['kepala_tu', 'kepala-tu.spm'])]
    public function test_kapus_and_kepala_tu_can_access_operational_spm_routes_but_receive_403_on_master_routes(
        string $roleSlug,
        string $rolePrefix,
    ): void {
        $user = $this->createUserWithRole($roleSlug);
        $indikator = SpmIndikator::factory()->create();

        foreach ([$rolePrefix, 'spm'] as $prefix) {
            $this->actingAs($user)->get(route("{$prefix}.dashboard"))->assertOk();
            $this->actingAs($user)->get(route("{$prefix}.rekap.index"))->assertOk();
            $this->actingAs($user)->get(route("{$prefix}.rekap.export"))->assertOk();

            $this->actingAs($user)->get(route("{$prefix}.capaian.index"))->assertOk();
            $this->actingAs($user)->put(route("{$prefix}.capaian.upsert"), [
                'tahun' => 2026,
                'bulan' => 6,
                'items' => [
                    [
                        'indikator_id' => $indikator->id,
                        'jumlah_dilayani' => 25,
                        'kendala' => 'Jadwal posyandu bergeser',
                        'rencana_tindak_lanjut' => 'Koordinasi ulang dengan kader',
                    ],
                ],
            ])->assertRedirect()->assertSessionHas('success');

            $this->actingAs($user)->post(route("{$prefix}.periode.lock"), [
                'tahun' => 2026,
                'bulan' => 6,
                'catatan_kunci' => 'Verifikasi selesai',
            ])->assertRedirect()->assertSessionHas('success');

            $this->actingAs($user)->post(route("{$prefix}.periode.unlock"), [
                'tahun' => 2026,
                'bulan' => 6,
                'catatan_kunci' => 'Revisi data triwulan',
            ])->assertRedirect()->assertSessionHas('success');

            $this->actingAs($user)->get(route("{$prefix}.target.index"))->assertOk();
            $this->actingAs($user)->put(route("{$prefix}.target.upsert"), [
                'tahun' => 2026,
                'targets' => [
                    [
                        'indikator_id' => $indikator->id,
                        'jumlah_sasaran' => 300,
                        'catatan' => 'Estimasi sasaran tahun 2026',
                    ],
                ],
            ])->assertRedirect()->assertSessionHas('success');

            $this->actingAs($user)->post(route("{$prefix}.target.copy"), [
                'source_tahun' => 2025,
                'target_tahun' => 2026,
                'overwrite_existing' => true,
            ])->assertRedirect()->assertSessionHas('success');

            $this->actingAs($user)->get(route("{$prefix}.master.index"))->assertOk();
            $this->actingAs($user)->put(route("{$prefix}.master.indikator.update", $indikator), [
                'nama_indikator' => 'Diubah Oleh Pimpinan',
                'unit_id' => null,
                'satuan_sasaran' => 'Ibu Hamil',
                'is_active' => true,
            ])->assertRedirect()->assertSessionHas('success');
        }
    }

    #[TestWith(['admin', 'admin.spm'])]
    public function test_admin_can_access_all_spm_routes_including_master(
        string $roleSlug,
        string $rolePrefix,
    ): void {
        $user = $this->createUserWithRole($roleSlug);
        $unit = Unit::create(['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true]);
        $indikator = SpmIndikator::factory()->create([
            'unit_id' => $unit->id,
            'pj_user_id' => null,
        ]);

        foreach ([$rolePrefix, 'spm'] as $prefix) {
            $this->actingAs($user)->get(route("{$prefix}.dashboard"))->assertOk();
            $this->actingAs($user)->get(route("{$prefix}.rekap.index"))->assertOk();
            $this->actingAs($user)->get(route("{$prefix}.rekap.export"))->assertOk();
            $this->actingAs($user)->get(route("{$prefix}.capaian.index"))->assertOk();
            $this->actingAs($user)->put(route("{$prefix}.capaian.upsert"), [
                'tahun' => 2026,
                'bulan' => 6,
                'items' => [
                    ['indikator_id' => $indikator->id, 'jumlah_dilayani' => 30],
                ],
            ])->assertRedirect()->assertSessionHas('success');
            $this->actingAs($user)->post(route("{$prefix}.periode.lock"), [
                'tahun' => 2026,
                'bulan' => 6,
            ])->assertRedirect()->assertSessionHas('success');
            $this->actingAs($user)->post(route("{$prefix}.periode.unlock"), [
                'tahun' => 2026,
                'bulan' => 6,
            ])->assertRedirect()->assertSessionHas('success');
            $this->actingAs($user)->get(route("{$prefix}.target.index"))->assertOk();
            $this->actingAs($user)->put(route("{$prefix}.target.upsert"), [
                'tahun' => 2026,
                'targets' => [
                    ['indikator_id' => $indikator->id, 'jumlah_sasaran' => 250],
                ],
            ])->assertRedirect()->assertSessionHas('success');
            $this->actingAs($user)->post(route("{$prefix}.target.copy"), [
                'source_tahun' => 2025,
                'target_tahun' => 2026,
                'overwrite_existing' => false,
            ])->assertRedirect()->assertSessionHas('success');
            $this->actingAs($user)->get(route("{$prefix}.master.index"))->assertOk();
            $this->actingAs($user)->put(route("{$prefix}.master.indikator.update", $indikator), [
                'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil',
                'unit_id' => $unit->id,
                'pj_user_id' => null,
                'satuan_sasaran' => 'Ibu Hamil',
                'definisi_operasional' => 'Antenatal terpadu sesuai standar.',
                'is_active' => true,
            ])->assertRedirect()->assertSessionHas('success');
        }
    }

    public function test_programmer_has_scoped_capaian_write_and_read_only_target_master_without_periode_locking(): void
    {
        $programmer = $this->createUserWithRole('programmer');
        $unit = Unit::create(['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true]);
        $indikator = SpmIndikator::factory()->create([
            'unit_id' => $unit->id,
            'pj_user_id' => $programmer->id,
        ]);

        foreach (['programmer.spm', 'spm'] as $prefix) {
            $this->actingAs($programmer)->get(route("{$prefix}.dashboard"))->assertOk();
            $this->actingAs($programmer)->get(route("{$prefix}.rekap.index"))->assertOk();
            $this->actingAs($programmer)->get(route("{$prefix}.rekap.export"))->assertOk();

            $capaianResponse = $this->actingAs($programmer)->get(route("{$prefix}.capaian.index"));
            $capaianResponse->assertOk();
            $capaianResponse->assertDontSeeText('Kunci Periode');
            $capaianResponse->assertDontSeeText('Buka Kunci Periode');

            $this->actingAs($programmer)->put(route("{$prefix}.capaian.upsert"), [
                'tahun' => 2026,
                'bulan' => 6,
                'items' => [
                    ['indikator_id' => $indikator->id, 'jumlah_dilayani' => 30],
                ],
            ])->assertRedirect()->assertSessionHas('success');

            $this->actingAs($programmer)->post(route("{$prefix}.periode.lock"), [
                'tahun' => 2026,
                'bulan' => 6,
            ])->assertForbidden();
            $this->actingAs($programmer)->post(route("{$prefix}.periode.unlock"), [
                'tahun' => 2026,
                'bulan' => 6,
            ])->assertForbidden();

            $this->actingAs($programmer)->get(route("{$prefix}.target.index"))->assertOk();
            $this->actingAs($programmer)->put(route("{$prefix}.target.upsert"), [
                'tahun' => 2026,
                'targets' => [
                    ['indikator_id' => $indikator->id, 'jumlah_sasaran' => 250],
                ],
            ])->assertForbidden();
            $this->actingAs($programmer)->post(route("{$prefix}.target.copy"), [
                'source_tahun' => 2025,
                'target_tahun' => 2026,
                'overwrite_existing' => false,
            ])->assertForbidden();

            $this->actingAs($programmer)->get(route("{$prefix}.master.index"))->assertOk();
            $this->actingAs($programmer)->put(route("{$prefix}.master.indikator.update", $indikator), [
                'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil',
                'unit_id' => $unit->id,
                'pj_user_id' => $programmer->id,
                'satuan_sasaran' => 'Ibu Hamil',
                'definisi_operasional' => 'Antenatal terpadu sesuai standar.',
                'is_active' => true,
            ])->assertForbidden();
        }
    }

    public function test_spm_write_rate_limiter_allows_30_requests_per_minute_and_throttles_31st(): void
    {
        $admin = $this->createUserWithRole('admin');

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->actingAs($admin)
                ->post(route('admin.spm.periode.lock'), [
                    'tahun' => 2026,
                    'bulan' => 6,
                ])
                ->assertRedirect();
        }

        $this->actingAs($admin)
            ->post(route('admin.spm.periode.lock'), [
                'tahun' => 2026,
                'bulan' => 6,
            ])
            ->assertTooManyRequests();
    }

    public function test_store_spm_target_request_validates_tahun_and_target_items(): void
    {
        $admin = $this->createUserWithRole('admin');
        $missingUuid = (string) Str::uuid();

        $this->actingAs($admin)
            ->from(route('admin.spm.target.index'))
            ->put(route('admin.spm.target.upsert'), [
                'tahun' => 2019,
                'targets' => [
                    [
                        'indikator_id' => $missingUuid,
                        'jumlah_sasaran' => -1,
                        'catatan' => str_repeat('a', 1001),
                    ],
                ],
            ])
            ->assertRedirect(route('admin.spm.target.index'))
            ->assertSessionHasErrors([
                'tahun',
                'targets.0.indikator_id',
                'targets.0.jumlah_sasaran',
                'targets.0.catatan',
            ]);

        $this->actingAs($admin)
            ->from(route('admin.spm.target.index'))
            ->put(route('admin.spm.target.upsert'), [])
            ->assertRedirect(route('admin.spm.target.index'))
            ->assertSessionHasErrors(['tahun', 'targets']);
    }

    public function test_copy_spm_target_request_validates_distinct_years_and_boolean_flag(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->from(route('admin.spm.target.index'))
            ->post(route('admin.spm.target.copy'), [
                'source_tahun' => 2026,
                'target_tahun' => 2026,
                'overwrite_existing' => 'invalid-boolean',
            ])
            ->assertRedirect(route('admin.spm.target.index'))
            ->assertSessionHasErrors(['target_tahun', 'overwrite_existing']);

        $this->actingAs($admin)
            ->from(route('admin.spm.target.index'))
            ->post(route('admin.spm.target.copy'), [
                'source_tahun' => 2010,
                'target_tahun' => 2105,
            ])
            ->assertRedirect(route('admin.spm.target.index'))
            ->assertSessionHasErrors(['source_tahun', 'target_tahun']);
    }

    public function test_upsert_spm_capaian_request_validates_bulan_and_negative_jumlah_dilayani(): void
    {
        $kepalaTu = $this->createUserWithRole('kepala_tu');
        $missingUuid = (string) Str::uuid();

        $this->actingAs($kepalaTu)
            ->from(route('kepala-tu.spm.capaian.index'))
            ->put(route('kepala-tu.spm.capaian.upsert'), [
                'tahun' => 2026,
                'bulan' => 13,
                'items' => [
                    [
                        'indikator_id' => $missingUuid,
                        'jumlah_dilayani' => -5,
                        'kendala' => str_repeat('k', 2001),
                        'rencana_tindak_lanjut' => str_repeat('r', 2001),
                    ],
                ],
            ])
            ->assertRedirect(route('kepala-tu.spm.capaian.index'))
            ->assertSessionHasErrors([
                'bulan',
                'items.0.indikator_id',
                'items.0.jumlah_dilayani',
                'items.0.kendala',
                'items.0.rencana_tindak_lanjut',
            ]);
    }

    public function test_toggle_spm_periode_request_validates_tahun_bulan_and_catatan(): void
    {
        $kapus = $this->createUserWithRole('kapus');

        $this->actingAs($kapus)
            ->from(route('kepala-puskesmas.spm.capaian.index'))
            ->post(route('kepala-puskesmas.spm.periode.lock'), [
                'tahun' => 2101,
                'bulan' => 0,
                'catatan_kunci' => str_repeat('c', 1001),
            ])
            ->assertRedirect(route('kepala-puskesmas.spm.capaian.index'))
            ->assertSessionHasErrors(['tahun', 'bulan', 'catatan_kunci']);
    }

    public function test_update_spm_indikator_request_validates_metadata_and_unit_existence(): void
    {
        $kapus = $this->createUserWithRole('kapus');
        $indikator = SpmIndikator::factory()->create();
        $missingUnitId = (string) Str::uuid();

        $this->actingAs($kapus)
            ->from(route('kepala-puskesmas.spm.master.index'))
            ->put(route('kepala-puskesmas.spm.master.indikator.update', $indikator), [
                'nama_indikator' => '',
                'unit_id' => $missingUnitId,
                'satuan_sasaran' => '',
                'definisi_operasional' => str_repeat('d', 2001),
                'is_active' => 'not-a-bool',
            ])
            ->assertRedirect(route('kepala-puskesmas.spm.master.index'))
            ->assertSessionHasErrors([
                'nama_indikator',
                'unit_id',
                'satuan_sasaran',
                'definisi_operasional',
                'is_active',
            ]);

        $this->actingAs($kapus)
            ->put(route('kepala-puskesmas.spm.master.indikator.update', $indikator), [
                'nama_indikator' => 'Indikator Valid Tanpa Klaster',
                'unit_id' => null,
                'satuan_sasaran' => 'Ibu Hamil',
                'definisi_operasional' => null,
                'is_active' => false,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
    }
}
