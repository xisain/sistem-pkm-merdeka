<?php

namespace Tests\Feature;

use App\Models\OrganizationChart;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationChartTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $slug, string $nama): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['nama' => $nama, 'tugas' => "Tugas {$nama}"]
        );

        return User::factory()->create([
            'role_id' => $role->id,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.org-chart.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_unauthorized_roles_cannot_access_org_chart_generator(): void
    {
        $roles = [
            ['programmer', 'Programmer'],
            ['pegawai', 'Pegawai'],
        ];

        foreach ($roles as [$slug, $nama]) {
            $user = $this->createUserWithRole($slug, $nama);

            $this->actingAs($user)
                ->get(route('org-chart.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->postJson(route('org-chart.store'), ['template_key' => 'kosong'])
                ->assertForbidden();
        }
    }

    public function test_kapus_and_kepala_tu_can_view_and_edit_org_charts(): void
    {
        $cases = [
            ['kapus', 'Kepala Puskesmas', 'kepala-puskesmas'],
            ['kepala_tu', 'Kepala Tata Usaha', 'kepala-tu'],
        ];

        foreach ($cases as [$slug, $nama, $prefix]) {
            $actor = $this->createUserWithRole($slug, $nama);
            $chart = OrganizationChart::factory()->create([
                'title' => "Bagan Awal {$slug}",
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->actingAs($actor)
                ->get(route("{$prefix}.org-chart.index"))
                ->assertOk()
                ->assertSeeText('Generator Bagan Organisasi')
                ->assertSeeText('Bagan Organisasi')
                ->assertSee(route("{$prefix}.org-chart.store"), false);

            $this->actingAs($actor)
                ->postJson(route("{$prefix}.org-chart.store"), [
                    'template_key' => 'kosong',
                ])
                ->assertCreated();

            $this->actingAs($actor)
                ->putJson(route("{$prefix}.org-chart.update", $chart), [
                    'title' => "Bagan Diedit {$slug}",
                    'subtitle' => 'Updated by '.$nama,
                    'orientation' => 'hybrid-a4',
                    'theme' => 'ttdk-teal',
                    'nodes' => [
                        [
                            'id' => 'root-1',
                            'parent_id' => null,
                            'title' => 'Kepala Puskesmas',
                            'name' => '[Nama Kepala]',
                            'subtitle' => '',
                            'badge' => 'Pimpinan',
                            'accent' => 'brand',
                            'collapsed' => false,
                            'order' => 0,
                        ],
                    ],
                ])
                ->assertOk()
                ->assertJsonPath('chart.title', "Bagan Diedit {$slug}");

            $this->actingAs($actor)
                ->postJson(route("{$prefix}.org-chart.duplicate", $chart))
                ->assertCreated();

            $this->actingAs($actor)
                ->deleteJson(route("{$prefix}.org-chart.destroy", $chart))
                ->assertOk();
        }
    }

    public function test_admin_can_view_org_chart_generator_and_sidebar_link(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');
        $chart = OrganizationChart::factory()->create([
            'title' => 'Struktur Puskesmas Merdeka 2026',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.org-chart.index'));

        $response->assertOk();
        $response->assertSeeText('Generator Bagan Organisasi');
        $response->assertSeeText('Bagan Organisasi');
        $response->assertSee($chart->title, false);
    }

    public function test_non_admin_sidebar_hides_org_chart_link(): void
    {
        $pegawai = $this->createUserWithRole('pegawai', 'Pegawai');

        $response = $this->actingAs($pegawai)->get(route('pegawai.dashboard'));

        $response->assertOk();
        $response->assertDontSeeText('Bagan Organisasi');
    }

    public function test_admin_can_create_chart_from_template(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        $response = $this->actingAs($admin)->postJson(route('admin.org-chart.store'), [
            'template_key' => 'klaster-ilp',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('chart.title', 'Struktur Organisasi Klaster ILP');
        $response->assertJsonPath('chart.orientation', 'hybrid-a4');
        $response->assertJsonCount(6, 'chart.nodes');

        $this->assertDatabaseHas('organization_charts', [
            'title' => 'Struktur Organisasi Klaster ILP',
            'created_by' => $admin->id,
        ]);
    }

    public function test_admin_can_create_full_ilp_merdeka_2026_a4_template(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        $response = $this->actingAs($admin)->postJson(route('admin.org-chart.store'), [
            'template_key' => 'ilp-merdeka-2026',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('chart.title', 'STRUKTUR ORGANISASI ILP PUSKESMAS MERDEKA TAHUN 2026');
        $response->assertJsonPath('chart.orientation', 'hybrid-a4');
        $this->assertGreaterThan(50, count($response->json('chart.nodes')));
    }

    public function test_accepts_all_exhibition_and_print_themes(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');
        $chart = OrganizationChart::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        foreach (['kemenkes-hijau', 'pameran-klasik', 'poster-modern'] as $theme) {
            $this->actingAs($admin)
                ->putJson(route('admin.org-chart.update', $chart), [
                    'title' => 'Struktur Pameran',
                    'subtitle' => 'UPTD Puskesmas Merdeka',
                    'orientation' => 'hybrid-a4',
                    'theme' => $theme,
                    'nodes' => [
                        [
                            'id' => 'root-1',
                            'parent_id' => null,
                            'title' => 'Kepala Puskesmas',
                            'name' => '[Nama Kepala]',
                            'subtitle' => '',
                            'badge' => 'Pimpinan',
                            'accent' => 'brand',
                            'collapsed' => false,
                            'order' => 0,
                        ],
                    ],
                ])
                ->assertOk()
                ->assertJsonPath('chart.theme', $theme);
        }
    }

    public function test_admin_can_create_chart_from_custom_imported_nodes(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        $response = $this->actingAs($admin)->postJson(route('admin.org-chart.store'), [
            'title' => 'Struktur Tim Tanggap Darurat',
            'subtitle' => 'Puskesmas Merdeka',
            'orientation' => 'horizontal',
            'theme' => 'instansi-blue',
            'nodes' => [
                [
                    'id' => 'cmd-1',
                    'parent_id' => null,
                    'title' => 'Komandan Insiden',
                    'name' => '[Nama Komandan]',
                    'subtitle' => 'Koordinasi Utama',
                    'badge' => 'Pimpinan',
                    'accent' => 'brand',
                    'collapsed' => false,
                    'order' => 0,
                ],
                [
                    'id' => 'ops-1',
                    'parent_id' => 'cmd-1',
                    'title' => 'Koordinator Operasional',
                    'name' => '[Nama Koordinator]',
                    'subtitle' => 'Lapangan',
                    'badge' => 'Ops',
                    'accent' => 'orange',
                    'collapsed' => false,
                    'order' => 1,
                ],
            ],
        ]);

        $response->assertCreated();
        $response->assertJsonPath('chart.title', 'Struktur Tim Tanggap Darurat');
        $response->assertJsonPath('chart.orientation', 'horizontal');
        $response->assertJsonPath('chart.theme', 'instansi-blue');
        $response->assertJsonCount(2, 'chart.nodes');
    }

    public function test_admin_can_update_existing_chart(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');
        $chart = OrganizationChart::factory()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->putJson(route('admin.org-chart.update', $chart), [
            'title' => 'Struktur Baru Revisi 2',
            'subtitle' => 'Revisi Semester 2',
            'orientation' => 'horizontal',
            'theme' => 'monochrome',
            'nodes' => [
                [
                    'id' => 'root-a',
                    'parent_id' => null,
                    'title' => 'Kepala UPTD',
                    'name' => '[Nama Kepala]',
                    'subtitle' => 'Pimpinan',
                    'badge' => 'Utama',
                    'accent' => 'brand',
                    'collapsed' => false,
                    'order' => 0,
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('chart.title', 'Struktur Baru Revisi 2');
        $response->assertJsonPath('chart.orientation', 'horizontal');
        $response->assertJsonPath('chart.theme', 'monochrome');
        $response->assertJsonCount(1, 'chart.nodes');

        $this->assertDatabaseHas('organization_charts', [
            'id' => $chart->id,
            'title' => 'Struktur Baru Revisi 2',
            'orientation' => 'horizontal',
            'theme' => 'monochrome',
        ]);
    }

    public function test_rejects_cyclic_nodes_and_invalid_template(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        $this->actingAs($admin)
            ->postJson(route('admin.org-chart.store'), [
                'template_key' => 'template-tidak-ada',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['template_key']);

        $this->actingAs($admin)
            ->postJson(route('admin.org-chart.store'), [
                'title' => 'Bagan Siklus',
                'orientation' => 'vertical',
                'theme' => 'ttdk-teal',
                'nodes' => [
                    ['id' => 'a', 'parent_id' => 'b', 'title' => 'Node A'],
                    ['id' => 'b', 'parent_id' => 'a', 'title' => 'Node B'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nodes']);
    }

    public function test_admin_can_duplicate_and_delete_chart(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');
        $chart = OrganizationChart::factory()->create([
            'title' => 'Struktur Utama',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $dupResponse = $this->actingAs($admin)->postJson(route('admin.org-chart.duplicate', $chart));

        $dupResponse->assertCreated();
        $dupResponse->assertJsonPath('chart.title', 'Struktur Utama (Salinan)');
        $copyId = $dupResponse->json('chart.id');

        $this->assertDatabaseHas('organization_charts', ['id' => $copyId]);

        $this->actingAs($admin)
            ->deleteJson(route('admin.org-chart.destroy', $chart))
            ->assertOk();

        $this->assertDatabaseMissing('organization_charts', ['id' => $chart->id]);
        $this->assertDatabaseHas('organization_charts', ['id' => $copyId]);
    }
}
