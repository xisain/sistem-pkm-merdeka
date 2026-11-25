<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(array $attributes = []): User
    {
        $role = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['nama' => 'administrator', 'tugas' => 'Administrator sistem']
        );

        return User::factory()->create(array_merge([
            'role_id' => $role->id,
        ], $attributes));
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
        $response->assertSeeText('Absensi');
        $response->assertSeeText('Laboratorium');
        $response->assertSeeText('Inventaris');
        $response->assertSeeText('SPM');
        $response->assertSeeText('dr. Siti Rahma');
        $response->assertSeeText('siti.rahma@pkm-merdeka.test');
    }

    public function test_hides_module_section_when_corresponding_gate_denies_access(): void
    {
        $user = $this->createAdminUser();
        Gate::define('access-lab', fn (User $actor): bool => false);
        Gate::define('access-spm', fn (User $actor): bool => true);

        $response = $this->actingAs($user)->get(route('admin.pegawai.index'));

        $response->assertOk();
        $response->assertDontSeeText('Laboratorium');
        $response->assertDontSeeText('Hasil Pemeriksaan');
        $response->assertSeeText('SPM');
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
