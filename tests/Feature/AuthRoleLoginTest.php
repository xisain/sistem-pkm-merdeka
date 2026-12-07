<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AuthRoleLoginTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['admin', 'admin.dashboard'])]
    #[TestWith(['programmer', 'programmer.dashboard'])]
    #[TestWith(['kapus', 'kepala-puskesmas.dashboard'])]
    #[TestWith(['kepala_tu', 'kepala-tu.dashboard'])]
    #[TestWith(['pegawai', 'pegawai.dashboard'])]
    public function test_redirects_authenticated_user_to_role_specific_landing_route_on_login(
        string $roleSlug,
        string $expectedRouteName,
    ): void {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create([
            'username' => "{$roleSlug}.user",
            'email' => "{$roleSlug}@pkm-merdeka.go.id",
            'password' => 'secret-password',
            'role_id' => $role->id,
        ]);

        $response = $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route($expectedRouteName));
        $this->assertAuthenticatedAs($user);
    }

    public function test_rejects_login_with_invalid_password_and_returns_validation_error(): void
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', 'admin')->firstOrFail();
        $user = User::factory()->create([
            'username' => 'admin.user',
            'email' => 'admin@pkm-merdeka.go.id',
            'password' => 'correct-password',
            'role_id' => $role->id,
        ]);

        $response = $this->from(route('login'))->post(route('login'), [
            'username' => $user->username,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'username' => __('auth.failed'),
        ]);
        $this->assertGuest();
    }

    public function test_forbids_user_from_accessing_route_restricted_to_different_role(): void
    {
        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $kapusRole = Role::query()->where('slug', 'kapus')->firstOrFail();

        $pegawaiUser = User::factory()->create(['role_id' => $pegawaiRole->id]);
        $kapusUser = User::factory()->create(['role_id' => $kapusRole->id]);

        $this->actingAs($pegawaiUser)
            ->get(route('admin.pegawai.index'))
            ->assertForbidden();

        $this->actingAs($kapusUser)
            ->get(route('admin.unit.index'))
            ->assertForbidden();

        $this->actingAs($kapusUser)
            ->get(route('kepala-puskesmas.pegawai.index'))
            ->assertOk();

        $programmerRole = Role::query()->where('slug', 'programmer')->firstOrFail();
        $programmerUser = User::factory()->create(['role_id' => $programmerRole->id]);

        $this->actingAs($programmerUser)
            ->get(route('admin.pegawai.index'))
            ->assertForbidden();

        $this->actingAs($programmerUser)
            ->get(route('admin.unit.index'))
            ->assertForbidden();

        $this->actingAs($programmerUser)
            ->get(route('programmer.dashboard'))
            ->assertOk();

        $this->actingAs($programmerUser)
            ->get(route('programmer.spm.dashboard'))
            ->assertOk();
    }

    public function test_redirects_unauthenticated_visitor_to_login_on_protected_routes(): void
    {
        $this->get(route('home'))
            ->assertRedirect(route('login'));

        $this->get(route('admin.pegawai.index'))
            ->assertRedirect(route('login'));

        $this->get(route('pegawai.dashboard'))
            ->assertRedirect(route('login'));
    }

    #[TestWith(['admin', 'admin.dashboard'])]
    #[TestWith(['programmer', 'programmer.dashboard'])]
    #[TestWith(['kapus', 'kepala-puskesmas.dashboard'])]
    #[TestWith(['kepala_tu', 'kepala-tu.dashboard'])]
    #[TestWith(['pegawai', 'pegawai.dashboard'])]
    public function test_redirects_authenticated_user_from_home_to_role_specific_landing_route(
        string $roleSlug,
        string $expectedRouteName,
    ): void {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertRedirect(route($expectedRouteName));
    }

    public function test_redirects_authenticated_user_without_role_from_home_to_dashboard(): void
    {
        $user = User::factory()->create(['role_id' => null]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_logs_out_authenticated_user_and_redirects_to_login(): void
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
