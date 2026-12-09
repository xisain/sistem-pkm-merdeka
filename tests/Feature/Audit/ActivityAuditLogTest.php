<?php

namespace Tests\Feature\Audit;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\Audit\ActivityAuditLog;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\Spm\SpmIndikator;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ActivityAuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleSlug, ?string $username = null): User
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'name' => "User {$roleSlug}",
            'username' => $username ?? "user_{$roleSlug}_".uniqid(),
            'password' => Hash::make('secret123'),
            'role_id' => $role->id,
        ]);
    }

    #[TestWith(['admin', 'admin.audit.index'])]
    #[TestWith(['kapus', 'kepala-puskesmas.audit.index'])]
    #[TestWith(['kepala_tu', 'kepala-tu.audit.index'])]
    public function test_oversight_roles_can_view_and_filter_global_activity_audit_log(
        string $roleSlug,
        string $routeName,
    ): void {
        $actor = $this->createUserWithRole($roleSlug);

        ActivityAuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'modul' => ModulAuditAktivitas::Master,
            'aksi' => AksiAuditAktivitas::Update,
            'subject_label' => 'Klaster 2',
            'deskripsi' => 'Memperbarui data unit Klaster 2.',
            'changes' => [
                ['field' => 'nama_unit', 'label' => 'Nama Unit', 'before' => 'Klaster Lama', 'after' => 'Klaster 2'],
            ],
        ]);

        ActivityAuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'modul' => ModulAuditAktivitas::Auth,
            'aksi' => AksiAuditAktivitas::Login,
            'subject_label' => $actor->username,
            'deskripsi' => 'Berhasil login ke sistem.',
        ]);

        $response = $this->actingAs($actor)->get(route($routeName));
        $response->assertOk();
        $response->assertViewIs('audit.index');
        $response->assertSeeText('Audit Log Aktivitas Sistem');
        $response->assertSeeText('Memperbarui data unit Klaster 2.');
        $response->assertSeeText('Berhasil login ke sistem.');
        $response->assertSeeText('Lihat Detail');

        $filtered = $this->actingAs($actor)->get(route($routeName, [
            'modul' => ModulAuditAktivitas::Master->value,
        ]));
        $filtered->assertOk();
        $filtered->assertSeeText('Memperbarui data unit Klaster 2.');
        $filtered->assertDontSeeText('Berhasil login ke sistem.');
    }

    #[TestWith(['programmer'])]
    #[TestWith(['pegawai'])]
    public function test_non_oversight_roles_receive_403_on_global_activity_audit_log(string $roleSlug): void
    {
        $user = $this->createUserWithRole($roleSlug);

        $this->actingAs($user)->get(route('audit.index'))->assertForbidden();
    }

    public function test_auth_login_failed_login_and_logout_are_recorded_in_activity_audit_log(): void
    {
        $user = $this->createUserWithRole('admin', 'admin_audit_test');

        $this->post('/login', [
            'username' => 'admin_audit_test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');

        $this->assertDatabaseHas('activity_audit_log', [
            'modul' => ModulAuditAktivitas::Auth->value,
            'aksi' => AksiAuditAktivitas::LoginGagal->value,
            'subject_label' => 'admin_audit_test',
        ]);

        $this->post('/login', [
            'username' => 'admin_audit_test',
            'password' => 'secret123',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_audit_log', [
            'actor_user_id' => $user->id,
            'modul' => ModulAuditAktivitas::Auth->value,
            'aksi' => AksiAuditAktivitas::Login->value,
        ]);

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));

        $this->assertDatabaseHas('activity_audit_log', [
            'actor_user_id' => $user->id,
            'modul' => ModulAuditAktivitas::Auth->value,
            'aksi' => AksiAuditAktivitas::Logout->value,
        ]);
    }

    public function test_master_unit_crud_and_spm_changes_are_recorded_with_before_after_diffs(): void
    {
        $admin = $this->createUserWithRole('admin');
        $unit = Unit::create(['nama_unit' => 'Klaster Lama', 'is_active' => true]);

        $this->actingAs($admin)
            ->put(route('admin.unit.update', $unit), [
                'nama_unit' => 'Klaster Baru',
                'is_active' => true,
            ])
            ->assertRedirect();

        $unitLog = ActivityAuditLog::query()
            ->where('modul', ModulAuditAktivitas::Master->value)
            ->where('aksi', AksiAuditAktivitas::Update->value)
            ->latest('created_at')
            ->firstOrFail();

        $this->assertSame('Klaster Baru', $unitLog->subject_label);
        $this->assertIsArray($unitLog->changes);
        $this->assertSame('Nama Unit', $unitLog->changes[0]['label']);
        $this->assertSame('Klaster Lama', $unitLog->changes[0]['before']);
        $this->assertSame('Klaster Baru', $unitLog->changes[0]['after']);

        $indikator = SpmIndikator::factory()->create([
            'kode' => 'SPM-01',
            'unit_id' => $unit->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.spm.capaian.upsert'), [
                'tahun' => 2026,
                'bulan' => 6,
                'items' => [
                    [
                        'indikator_id' => $indikator->id,
                        'jumlah_dilayani' => 42,
                        'kendala' => 'Cuaca hujan',
                    ],
                ],
            ])
            ->assertRedirect();

        $spmGlobalLog = ActivityAuditLog::query()
            ->where('modul', ModulAuditAktivitas::Spm->value)
            ->where('aksi', AksiAuditAktivitas::Update->value)
            ->latest('created_at')
            ->firstOrFail();

        $this->assertIsArray($spmGlobalLog->changes);
        $labels = array_column($spmGlobalLog->changes, 'label');
        $this->assertContains('SPM-01 · Jumlah Dilayani', $labels);
        $this->assertContains('SPM-01 · Kendala', $labels);
    }
}
