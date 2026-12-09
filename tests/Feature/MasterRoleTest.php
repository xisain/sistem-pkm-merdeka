<?php

namespace Tests\Feature;

use App\Models\Master\Pegawai;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MasterRoleTest extends TestCase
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

    public function test_admin_can_crud_custom_roles_while_system_roles_are_protected(): void
    {
        $actor = $this->createUserWithRole('admin');

        $this->actingAs($actor)->get(route('admin.role.index'))
            ->assertOk()
            ->assertSeeText('administrator')
            ->assertSeeText('Pegawai');

        $this->actingAs($actor)->get(route('admin.role.create'))->assertOk();

        $this->actingAs($actor)->post(route('admin.role.store'), [
            'nama' => 'Koordinator Klaster',
            'slug' => 'koordinator_klaster',
            'tugas' => 'Mengkoordinasikan capaian klaster layanan.',
        ])->assertRedirect(route('admin.role.index'))->assertSessionHas('success');

        $customRole = Role::query()->where('slug', 'koordinator_klaster')->firstOrFail();

        $this->actingAs($actor)->get(route('admin.role.edit', $customRole))->assertOk();

        $this->actingAs($actor)->put(route('admin.role.update', $customRole), [
            'nama' => 'Koordinator Klaster ILP',
            'slug' => 'koordinator_ilp',
            'tugas' => 'Mengkoordinasikan capaian Klaster ILP PKM Merdeka.',
        ])->assertRedirect(route('admin.role.index'))->assertSessionHas('success');

        $customRole->refresh();
        $this->assertSame('Koordinator Klaster ILP', $customRole->nama);
        $this->assertSame('koordinator_ilp', $customRole->slug);

        // Cannot delete custom role while still assigned to a user
        User::factory()->create(['role_id' => $customRole->id]);
        $this->actingAs($actor)->delete(route('admin.role.destroy', $customRole))
            ->assertRedirect(route('admin.role.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('role', ['id' => $customRole->id]);

        // Deleting unused custom role succeeds
        User::query()->where('role_id', $customRole->id)->delete();
        $this->actingAs($actor)->delete(route('admin.role.destroy', $customRole))
            ->assertRedirect(route('admin.role.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('role', ['id' => $customRole->id]);

        // System role slug stays immutable and cannot be deleted
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $this->actingAs($actor)->put(route('admin.role.update', $pegawaiRole), [
            'nama' => 'Pegawai Puskesmas',
            'slug' => 'custom_pegawai',
            'tugas' => 'Melayani pasien dan laporan unit.',
        ])->assertRedirect(route('admin.role.index'))->assertSessionHas('success');

        $pegawaiRole->refresh();
        $this->assertSame('pegawai', $pegawaiRole->slug);
        $this->assertSame('Pegawai Puskesmas', $pegawaiRole->nama);

        $this->actingAs($actor)->delete(route('admin.role.destroy', $pegawaiRole))
            ->assertRedirect(route('admin.role.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('role', ['id' => $pegawaiRole->id]);
    }

    #[TestWith(['programmer'])]
    #[TestWith(['kapus'])]
    #[TestWith(['kepala_tu'])]
    #[TestWith(['pegawai'])]
    public function test_non_admin_roles_receive_403_on_master_role_routes(string $roleSlug): void
    {
        $actor = $this->createUserWithRole($roleSlug);
        $targetRole = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $this->actingAs($actor)->get(route('admin.role.index'))->assertForbidden();
        $this->actingAs($actor)->get(route('admin.role.create'))->assertForbidden();
        $this->actingAs($actor)->post(route('admin.role.store'), [
            'nama' => 'Baru',
            'slug' => 'baru',
            'tugas' => 'Tugas baru',
        ])->assertForbidden();
        $this->actingAs($actor)->get(route('admin.role.edit', $targetRole))->assertForbidden();
        $this->actingAs($actor)->put(route('admin.role.update', $targetRole), [
            'nama' => 'Ubah',
            'slug' => 'ubah',
            'tugas' => 'Tugas ubah',
        ])->assertForbidden();
        $this->actingAs($actor)->delete(route('admin.role.destroy', $targetRole))->assertForbidden();
    }

    public function test_admin_can_assign_and_update_role_on_master_pegawai(): void
    {
        $admin = $this->createUserWithRole('admin');
        $kepalaTuRole = Role::query()->where('slug', 'kepala_tu')->firstOrFail();
        $kapusRole = Role::query()->where('slug', 'kapus')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.pegawai.store'), [
            'nama' => 'Siti Aminah',
            'email' => 'siti.aminah@pkm-merdeka.test',
            'username' => 'siti.aminah',
            'role_id' => $kepalaTuRole->id,
        ])->assertRedirect(route('admin.pegawai.index'))->assertSessionHas('success');

        $user = User::query()->where('username', 'siti.aminah')->firstOrFail();
        $this->assertSame($kepalaTuRole->id, $user->role_id);

        $pegawai = Pegawai::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($admin)->get(route('admin.pegawai.index'))
            ->assertOk()
            ->assertSeeText('Kepala TU');

        $this->actingAs($admin)->put(route('admin.pegawai.update', $pegawai), [
            'nama' => 'Siti Aminah',
            'email' => 'siti.aminah@pkm-merdeka.test',
            'username' => 'siti.aminah',
            'role_id' => $kapusRole->id,
        ])->assertRedirect(route('admin.pegawai.index'))->assertSessionHas('success');

        $user->refresh();
        $this->assertSame($kapusRole->id, $user->role_id);
    }

    public function test_kapus_and_kepala_tu_cannot_escalate_pegawai_role_via_form_submission(): void
    {
        $kapus = $this->createUserWithRole('kapus');
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $this->actingAs($kapus)->post(route('kepala-puskesmas.pegawai.store'), [
            'nama' => 'Budi Santoso',
            'email' => 'budi.santoso@pkm-merdeka.test',
            'username' => 'budi.santoso',
            'role_id' => $adminRole->id,
        ])->assertRedirect(route('kepala-puskesmas.pegawai.index'))->assertSessionHas('success');

        $user = User::query()->where('username', 'budi.santoso')->firstOrFail();
        $this->assertSame($pegawaiRole->id, $user->role_id);

        $pegawai = Pegawai::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($kapus)->put(route('kepala-puskesmas.pegawai.update', $pegawai), [
            'nama' => 'Budi Santoso',
            'email' => 'budi.santoso@pkm-merdeka.test',
            'username' => 'budi.santoso',
            'role_id' => $adminRole->id,
        ])->assertRedirect(route('kepala-puskesmas.pegawai.index'))->assertSessionHas('success');

        $user->refresh();
        $this->assertSame($pegawaiRole->id, $user->role_id);
    }

    public function test_kepala_tu_can_assign_non_admin_role_to_pegawai_without_escalating_to_admin(): void
    {
        $kepalaTu = $this->createUserWithRole('kepala_tu');
        $programmerRole = Role::query()->where('slug', 'programmer')->firstOrFail();

        $this->actingAs($kepalaTu)->post(route('kepala-tu.pegawai.store'), [
            'nama' => 'Dina Marlina',
            'email' => 'dina.marlina@pkm-merdeka.test',
            'username' => 'dina.marlina',
            'role_id' => $programmerRole->id,
        ])->assertRedirect(route('kepala-tu.pegawai.index'))->assertSessionHas('success');

        $user = User::query()->where('username', 'dina.marlina')->firstOrFail();
        $this->assertSame($programmerRole->id, $user->role_id);
    }
}
