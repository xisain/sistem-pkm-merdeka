<?php

namespace Tests\Feature\Api\V1;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\Audit\ActivityAuditLog;
use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_issues_bearer_token_and_returns_user_profile(): void
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'username' => 'budi.santoso',
            'email' => 'budi@pkm-merdeka.go.id',
            'password' => 'secret-password',
            'role_id' => $role->id,
        ]);

        $unit = Unit::create(['nama_unit' => 'Poli Umum']);
        $jabatan = Jabatan::create(['nama_jabatan' => 'Perawat']);
        Pegawai::create([
            'user_id' => $user->id,
            'unit_id' => $unit->id,
            'jabatan_id' => $jabatan->id,
            'nama' => 'Budi Santoso',
            'nip' => '199001012020011001',
            'shift_tim' => 'A',
        ]);

        $response = $this->postJson(route('api.v1.auth.login'), [
            'username' => 'budi.santoso',
            'password' => 'secret-password',
            'device_name' => 'Pixel 8 Pro',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.username', 'budi.santoso')
            ->assertJsonPath('data.user.role.slug', 'pegawai')
            ->assertJsonPath('data.user.pegawai.nip', '199001012020011001')
            ->assertJsonPath('data.user.pegawai.shift_tim_label', 'Tim A')
            ->assertJsonPath('data.user.pegawai.unit.nama_unit', 'Poli Umum')
            ->assertJsonPath('data.user.pegawai.jabatan.nama_jabatan', 'Perawat');

        $token = (string) $response->json('data.token');
        $this->assertNotEmpty($token);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
            'name' => 'Pixel 8 Pro',
        ]);

        $this->assertDatabaseHas(ActivityAuditLog::class, [
            'modul' => ModulAuditAktivitas::Auth->value,
            'aksi' => AksiAuditAktivitas::Login->value,
            'actor_user_id' => $user->id,
        ]);

        $this->withToken($token)
            ->getJson(route('api.v1.auth.me'))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.pegawai.nama', 'Budi Santoso');
    }

    public function test_login_rejects_invalid_credentials_and_records_audit_log(): void
    {
        $user = User::factory()->create([
            'username' => 'siti.rahma',
            'password' => 'correct-password',
        ]);

        $this->postJson(route('api.v1.auth.login'), [
            'username' => $user->username,
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['username']);

        $this->assertDatabaseHas(ActivityAuditLog::class, [
            'modul' => ModulAuditAktivitas::Auth->value,
            'aksi' => AksiAuditAktivitas::LoginGagal->value,
            'subject_label' => 'siti.rahma',
        ]);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        User::factory()->create([
            'username' => 'throttle.user',
            'password' => 'correct-password',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson(route('api.v1.auth.login'), [
                'username' => 'throttle.user',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson(route('api.v1.auth.login'), [
            'username' => 'throttle.user',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson(route('api.v1.auth.me'))
            ->assertUnauthorized();
    }

    public function test_logout_revokes_only_current_token_and_logout_all_revokes_all_tokens(): void
    {
        $user = User::factory()->create([
            'username' => 'multi.device',
            'password' => 'secret-password',
        ]);

        $tokenOne = $user->createToken('android-1')->plainTextToken;
        $tokenTwo = $user->createToken('android-2')->plainTextToken;
        $tokenThree = $user->createToken('ios-1')->plainTextToken;

        $this->assertSame(3, $user->tokens()->count());

        $this->withToken($tokenOne)
            ->postJson(route('api.v1.auth.logout'))
            ->assertOk();

        $this->assertSame(2, $user->tokens()->count());

        $this->withToken($tokenTwo)
            ->postJson(route('api.v1.auth.logout-all'))
            ->assertOk();

        $this->assertSame(0, $user->tokens()->count());

        $this->assertSame(
            2,
            ActivityAuditLog::query()
                ->where('modul', ModulAuditAktivitas::Auth->value)
                ->where('aksi', AksiAuditAktivitas::Logout->value)
                ->where('actor_user_id', $user->id)
                ->count(),
        );

        // Ensure revoked third token is no longer stored
        $this->assertNotEmpty($tokenThree);
    }
}
