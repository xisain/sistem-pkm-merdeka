<?php

namespace Tests\Feature\Spm;

use App\Enums\Spm\TipeEventAuditSpm;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\Spm\SpmAuditLog;
use App\Models\Spm\SpmCapaianBukti;
use App\Models\Spm\SpmIndikator;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpmAuditLogTest extends TestCase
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
    #[TestWith(['kapus', 'kepala-puskesmas.spm'])]
    #[TestWith(['kepala_tu', 'kepala-tu.spm'])]
    public function test_oversight_roles_can_view_spm_audit_log_and_filter_events(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $actor = $this->createUserWithRole($roleSlug);
        $indikator = SpmIndikator::factory()->create(['kode' => 'SPM-01']);

        SpmAuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'indikator_id' => $indikator->id,
            'tipe_event' => TipeEventAuditSpm::IndikatorDiubah,
            'deskripsi' => 'Memperbarui master indikator SPM-01.',
        ]);

        SpmAuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'tipe_event' => TipeEventAuditSpm::PeriodeDikunci,
            'tahun' => 2026,
            'bulan' => 6,
            'deskripsi' => 'Mengunci periode pelaporan SPM Juni 2026.',
        ]);

        $response = $this->actingAs($actor)->get(route("{$routePrefix}.audit.index"));
        $response->assertOk();
        $response->assertSeeText('Audit Log SPM');
        $response->assertSeeText('Memperbarui master indikator SPM-01.');
        $response->assertSeeText('Mengunci periode pelaporan SPM Juni 2026.');
        $response->assertSeeText('Lihat Detail');
        $response->assertSeeText('Detail Perubahan Audit SPM');

        $filtered = $this->actingAs($actor)->get(route("{$routePrefix}.audit.index", [
            'tipe_event' => TipeEventAuditSpm::PeriodeDikunci->value,
        ]));
        $filtered->assertOk();
        $filtered->assertSeeText('Mengunci periode pelaporan SPM Juni 2026.');
        $filtered->assertDontSeeText('Memperbarui master indikator SPM-01.');
    }

    #[TestWith(['programmer', 'programmer.spm'])]
    #[TestWith(['pegawai', 'pegawai.spm'])]
    public function test_non_oversight_roles_receive_403_on_spm_audit_log(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $user = $this->createUserWithRole($roleSlug);

        $this->actingAs($user)->get(route("{$routePrefix}.audit.index"))->assertForbidden();
        $this->actingAs($user)->get(route('spm.audit.index'))->assertForbidden();
    }

    public function test_spm_write_operations_record_audit_logs(): void
    {
        config()->set('filesystems.default', 's3');
        Storage::fake('s3');

        $kapus = $this->createUserWithRole('kapus');
        $unit = Unit::create(['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true]);
        $indikator = SpmIndikator::factory()->create([
            'kode' => 'SPM-01',
            'unit_id' => $unit->id,
        ]);

        // 1. Update master indikator by kapus
        $this->actingAs($kapus)->put(route('kepala-puskesmas.spm.master.indikator.update', $indikator), [
            'nama_indikator' => 'Pelayanan Ibu Hamil Updated',
            'unit_id' => $unit->id,
            'pj_user_id' => $kapus->id,
            'satuan_sasaran' => 'Ibu Hamil',
            'is_active' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('spm_audit_log', [
            'actor_user_id' => $kapus->id,
            'indikator_id' => $indikator->id,
            'tipe_event' => TipeEventAuditSpm::IndikatorDiubah->value,
        ]);

        // 2. Save target & copy target
        $this->actingAs($kapus)->put(route('kepala-puskesmas.spm.target.upsert'), [
            'tahun' => 2026,
            'targets' => [
                ['indikator_id' => $indikator->id, 'jumlah_sasaran' => 200],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('spm_audit_log', [
            'actor_user_id' => $kapus->id,
            'tipe_event' => TipeEventAuditSpm::TargetDisimpan->value,
            'tahun' => 2026,
        ]);

        $this->actingAs($kapus)->post(route('kepala-puskesmas.spm.target.copy'), [
            'source_tahun' => 2026,
            'target_tahun' => 2027,
            'overwrite_existing' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('spm_audit_log', [
            'actor_user_id' => $kapus->id,
            'tipe_event' => TipeEventAuditSpm::TargetDisalin->value,
            'tahun' => 2027,
        ]);

        // 3. Upsert capaian
        $this->actingAs($kapus)->put(route('kepala-puskesmas.spm.capaian.upsert'), [
            'tahun' => 2026,
            'bulan' => 6,
            'items' => [
                ['indikator_id' => $indikator->id, 'jumlah_dilayani' => 45],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('spm_audit_log', [
            'actor_user_id' => $kapus->id,
            'indikator_id' => $indikator->id,
            'tipe_event' => TipeEventAuditSpm::CapaianDisimpan->value,
            'tahun' => 2026,
            'bulan' => 6,
        ]);

        // 4. Upload & delete bukti
        $this->actingAs($kapus)->post(route('kepala-puskesmas.spm.capaian.bukti.store', $indikator), [
            'tahun' => 2026,
            'bulan' => 6,
            'files' => [UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf')],
        ])->assertRedirect();

        $this->assertDatabaseHas('spm_audit_log', [
            'actor_user_id' => $kapus->id,
            'indikator_id' => $indikator->id,
            'tipe_event' => TipeEventAuditSpm::BuktiDiunggah->value,
            'tahun' => 2026,
            'bulan' => 6,
        ]);

        $bukti = SpmCapaianBukti::query()->firstOrFail();

        $this->actingAs($kapus)->delete(route('kepala-puskesmas.spm.capaian.bukti.destroy', $bukti))
            ->assertRedirect();

        $this->assertDatabaseHas('spm_audit_log', [
            'actor_user_id' => $kapus->id,
            'indikator_id' => $indikator->id,
            'tipe_event' => TipeEventAuditSpm::BuktiDihapus->value,
            'tahun' => 2026,
            'bulan' => 6,
        ]);

        // 5. Lock & unlock period
        $this->actingAs($kapus)->post(route('kepala-puskesmas.spm.periode.lock'), [
            'tahun' => 2026,
            'bulan' => 6,
            'catatan_kunci' => 'Selesai verifikasi',
        ])->assertRedirect();

        $this->assertDatabaseHas('spm_audit_log', [
            'actor_user_id' => $kapus->id,
            'tipe_event' => TipeEventAuditSpm::PeriodeDikunci->value,
            'tahun' => 2026,
            'bulan' => 6,
        ]);

        $this->actingAs($kapus)->post(route('kepala-puskesmas.spm.periode.unlock'), [
            'tahun' => 2026,
            'bulan' => 6,
            'catatan_kunci' => 'Perlu revisi',
        ])->assertRedirect();

        $this->assertDatabaseHas('spm_audit_log', [
            'actor_user_id' => $kapus->id,
            'tipe_event' => TipeEventAuditSpm::PeriodeDibuka->value,
            'tahun' => 2026,
            'bulan' => 6,
        ]);
    }
}
