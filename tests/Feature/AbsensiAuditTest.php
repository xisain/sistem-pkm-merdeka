<?php

namespace Tests\Feature;

use App\Enums\Absensi\TingkatAnomali;
use App\Enums\Absensi\TipeEventAudit;
use App\Models\AbsensiAuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsensiAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_privileged_roles_can_view_and_filter_audit_logs_while_pegawai_is_forbidden(): void
    {
        $this->seed(RoleSeeders::class);
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $pegawai = User::factory()->create(['name' => 'Pegawai Audit', 'role_id' => $pegawaiRole->id]);

        AbsensiAuditLog::create([
            'user_id' => $pegawai->id,
            'tipe_event' => TipeEventAudit::GagalRadius,
            'tingkat' => TingkatAnomali::Peringatan,
            'deskripsi' => 'Berada 400m di luar radius Puskesmas.',
            'ip_address' => '192.168.1.50',
        ]);

        AbsensiAuditLog::create([
            'user_id' => $pegawai->id,
            'tipe_event' => TipeEventAudit::MultiAkunPerangkat,
            'tingkat' => TingkatAnomali::Kritis,
            'deskripsi' => 'Perangkat diblokir karena dipakai akun lain.',
            'ip_address' => '192.168.1.51',
        ]);

        $this->actingAs($pegawai)
            ->get(route('pegawai.absensi.audit.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.absensi.audit.index', ['tingkat' => TingkatAnomali::Kritis->value]))
            ->assertOk()
            ->assertSeeText('Audit & Anomali Absensi')
            ->assertSeeText('Perangkat diblokir karena dipakai akun lain.')
            ->assertDontSeeText('Berada 400m di luar radius Puskesmas.');
    }

    public function test_privileged_roles_can_mark_single_and_all_audit_logs_as_reviewed(): void
    {
        $this->seed(RoleSeeders::class);
        $kapusRole = Role::query()->where('slug', 'kapus')->firstOrFail();
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $kapus = User::factory()->create(['role_id' => $kapusRole->id]);
        $pegawai = User::factory()->create(['role_id' => $pegawaiRole->id]);

        $log1 = AbsensiAuditLog::create([
            'user_id' => $pegawai->id,
            'tipe_event' => TipeEventAudit::GagalIpKantor,
            'tingkat' => TingkatAnomali::Peringatan,
            'deskripsi' => 'Log pertama belum ditinjau.',
        ]);

        $log2 = AbsensiAuditLog::create([
            'user_id' => $pegawai->id,
            'tipe_event' => TipeEventAudit::GagalSelfie,
            'tingkat' => TingkatAnomali::Peringatan,
            'deskripsi' => 'Log kedua belum ditinjau.',
        ]);

        $this->actingAs($kapus)
            ->from(route('kepala-puskesmas.absensi.audit.index'))
            ->post(route('kepala-puskesmas.absensi.audit.review', $log1))
            ->assertRedirect(route('kepala-puskesmas.absensi.audit.index'));

        $log1->refresh();
        $this->assertTrue($log1->sudah_ditinjau);
        $this->assertSame($kapus->id, $log1->ditinjau_oleh);
        $this->assertNotNull($log1->ditinjau_pada);
        $this->assertFalse($log2->fresh()->sudah_ditinjau);

        $this->actingAs($kapus)
            ->from(route('kepala-puskesmas.absensi.audit.index'))
            ->post(route('kepala-puskesmas.absensi.audit.review-all'))
            ->assertRedirect(route('kepala-puskesmas.absensi.audit.index'));

        $this->assertTrue($log2->fresh()->sudah_ditinjau);
        $this->assertSame($kapus->id, $log2->fresh()->ditinjau_oleh);
    }
}
