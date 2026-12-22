<?php

namespace Tests\Feature;

use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\Absensi;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Database\Seeders\LokasiSeeders;
use Database\Seeders\RoleSeeders;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AbsensiGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleSlug, ?string $name = null): User
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'name' => $name ?? ucfirst($roleSlug).' Tester',
            'username' => "{$roleSlug}.gen.".fake()->unique()->numberBetween(100, 999),
            'role_id' => $role->id,
        ]);
    }

    public function test_admin_can_view_generator_page_and_input_attendance_for_self(): void
    {
        $this->seed(LokasiSeeders::class);
        $admin = $this->createUserWithRole('admin', 'Admin PKM Merdeka');
        $lokasi = Lokasi::query()->firstOrFail();

        $pegawaiAdmin = Pegawai::create([
            'user_id' => $admin->id,
            'nama' => 'Admin PKM Merdeka',
            'shift_tim' => 'A',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.absensi.generator.index'))
            ->assertOk()
            ->assertSeeText('Generator Presensi')
            ->assertSeeText('Diri Sendiri')
            ->assertSeeText('Admin PKM Merdeka');

        $this->actingAs($admin)
            ->from(route('admin.absensi.generator.index'))
            ->post(route('admin.absensi.generator.store'), [
                'target_mode' => 'diri_sendiri',
                'tanggal_mulai' => '2026-12-03',
                'tanggal_selesai' => '2026-12-03',
                'status' => 'Hadir',
                'mode_waktu' => 'manual',
                'jam_masuk' => '07:25',
                'jam_keluar' => '16:05',
                'lokasi_id' => $lokasi->id,
                'kegiatan_harian' => 'Koordinasi administrasi dan rekap data harian Puskesmas.',
                'keterangan' => 'Input manual admin',
                'skip_hari_libur' => '1',
                'timpa_existing' => '0',
            ])
            ->assertRedirect(route('admin.absensi.generator.index'))
            ->assertSessionHas('success');

        $record = Absensi::query()
            ->where('user_id', $admin->id)
            ->whereDate('tanggal', '2026-12-03')
            ->firstOrFail();

        $this->assertSame($pegawaiAdmin->id, $record->pegawai_id);
        $this->assertSame('07:25:00', $record->jam_masuk);
        $this->assertSame('16:05:00', $record->jam_keluar);
        $this->assertSame('8j 40m', $record->durasiKerja());
        $this->assertSame($lokasi->id, $record->lokasi_masuk_id);
        $this->assertSame($lokasi->id, $record->lokasi_keluar_id);
        $this->assertSame('Hadir', $record->status);
        $this->assertSame('Input manual admin', $record->keterangan);
        $this->assertSame('Koordinasi administrasi dan rekap data harian Puskesmas.', $record->kegiatan_harian);

        $this->assertDatabaseHas('activity_audit_log', [
            'actor_user_id' => $admin->id,
            'modul' => ModulAuditAktivitas::Absensi->value,
            'subject_label' => 'Generator Presensi',
        ]);
    }

    #[TestWith(['pegawai'])]
    #[TestWith(['programmer'])]
    #[TestWith(['kapus'])]
    #[TestWith(['kepala_tu'])]
    public function test_non_admin_roles_cannot_access_or_submit_generator(string $roleSlug): void
    {
        $actor = $this->createUserWithRole($roleSlug);

        $this->actingAs($actor)
            ->get(route('absensi.generator.index'))
            ->assertForbidden();

        $this->actingAs($actor)
            ->post(route('absensi.generator.store'), [
                'target_mode' => 'diri_sendiri',
                'tanggal_mulai' => '2026-12-03',
                'tanggal_selesai' => '2026-12-03',
                'status' => 'Hadir',
                'mode_waktu' => 'manual',
                'jam_masuk' => '07:30',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_generate_schedule_based_attendance_for_other_employees_and_skip_holidays(): void
    {
        $admin = $this->createUserWithRole('admin', 'Admin PKM');
        $staffUser = $this->createUserWithRole('pegawai', 'Perawat Siti');
        Pegawai::create([
            'user_id' => $staffUser->id,
            'nama' => 'Perawat Siti',
            'shift_tim' => 'A',
        ]);

        // Dec 3 (Thu 07:30-16:00), Dec 4 (Fri before odd Sat -> 07:30-11:30),
        // Dec 5 (Odd Sat -> Tim A works 07:30-11:30), Dec 6 (Sun -> OFF/skipped)
        $this->actingAs($admin)
            ->post(route('admin.absensi.generator.store'), [
                'target_mode' => 'terpilih',
                'user_ids' => [$staffUser->id],
                'tanggal_mulai' => '2026-12-03',
                'tanggal_selesai' => '2026-12-06',
                'status' => 'Hadir',
                'mode_waktu' => 'sesuai_jadwal',
                'variasi_menit' => 0,
                'include_keluar' => '1',
                'skip_hari_libur' => '1',
                'timpa_existing' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $records = Absensi::query()
            ->where('user_id', $staffUser->id)
            ->orderBy('tanggal')
            ->get()
            ->keyBy(fn (Absensi $item): string => $item->tanggal->toDateString());

        $this->assertCount(3, $records);
        $this->assertSame('07:30:00', $records['2026-12-03']->jam_masuk);
        $this->assertSame('16:00:00', $records['2026-12-03']->jam_keluar);
        $this->assertSame('07:30:00', $records['2026-12-04']->jam_masuk);
        $this->assertSame('11:30:00', $records['2026-12-04']->jam_keluar);
        $this->assertSame('07:30:00', $records['2026-12-05']->jam_masuk);
        $this->assertSame('11:30:00', $records['2026-12-05']->jam_keluar);
        $this->assertArrayNotHasKey('2026-12-06', $records->all());
    }

    public function test_generator_respects_overwrite_flag_and_unit_target_and_non_presence_status(): void
    {
        $admin = $this->createUserWithRole('admin', 'Admin PKM');
        $unitA = Unit::create(['nama_unit' => 'Klaster 2 - KIA', 'is_active' => true]);
        $unitB = Unit::create(['nama_unit' => 'Klaster 3 - Dewasa', 'is_active' => true]);

        $userInUnitA = $this->createUserWithRole('pegawai', 'Bidan Unit A');
        Pegawai::create(['user_id' => $userInUnitA->id, 'unit_id' => $unitA->id, 'nama' => 'Bidan Unit A']);

        $userInUnitB = $this->createUserWithRole('pegawai', 'Perawat Unit B');
        Pegawai::create(['user_id' => $userInUnitB->id, 'unit_id' => $unitB->id, 'nama' => 'Perawat Unit B']);

        // Existing record for Unit A user on 2026-12-03
        Absensi::create([
            'user_id' => $userInUnitA->id,
            'tanggal' => '2026-12-03',
            'jam_masuk' => '07:20:00',
            'jam_keluar' => '16:10:00',
            'status' => 'Hadir',
        ]);

        // Without overwrite -> existing record must stay untouched
        $this->actingAs($admin)
            ->post(route('admin.absensi.generator.store'), [
                'target_mode' => 'unit',
                'unit_id' => $unitA->id,
                'tanggal_mulai' => '2026-12-03',
                'tanggal_selesai' => '2026-12-03',
                'status' => 'Izin',
                'mode_waktu' => 'manual',
                'keterangan' => 'Izin tidak menimpa',
                'skip_hari_libur' => '1',
                'timpa_existing' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(
            'Hadir',
            Absensi::query()->where('user_id', $userInUnitA->id)->whereDate('tanggal', '2026-12-03')->value('status'),
        );
        $this->assertDatabaseMissing('absensi', ['user_id' => $userInUnitB->id]);

        // With overwrite -> updates existing record to Izin and clears timestamps
        $this->actingAs($admin)
            ->post(route('admin.absensi.generator.store'), [
                'target_mode' => 'unit',
                'unit_id' => $unitA->id,
                'tanggal_mulai' => '2026-12-03',
                'tanggal_selesai' => '2026-12-03',
                'status' => 'Izin',
                'mode_waktu' => 'manual',
                'keterangan' => 'Izin keluarga disetujui',
                'skip_hari_libur' => '1',
                'timpa_existing' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $updated = Absensi::query()
            ->where('user_id', $userInUnitA->id)
            ->whereDate('tanggal', '2026-12-03')
            ->firstOrFail();

        $this->assertSame('Izin', $updated->status);
        $this->assertNull($updated->jam_masuk);
        $this->assertNull($updated->jam_keluar);
        $this->assertSame('Izin keluarga disetujui', $updated->keterangan);
        $this->assertDatabaseMissing('absensi', ['user_id' => $userInUnitB->id]);
    }

    public function test_generator_supports_cross_day_satpam_shift_schedules(): void
    {
        $this->seed(ShiftSeeder::class);
        $admin = $this->createUserWithRole('admin', 'Admin PKM');
        $satpamUser = $this->createUserWithRole('pegawai', 'Pak Satpam');
        $satpamPegawai = Pegawai::create([
            'user_id' => $satpamUser->id,
            'nama' => 'Pak Satpam',
            'shift_tim' => 'SATPAM',
        ]);

        $malamShift = Shift::query()->where('kode', 'MALAM')->firstOrFail();
        ShiftSchedule::create([
            'pegawai_id' => $satpamPegawai->id,
            'shift_id' => $malamShift->id,
            'shift_date' => '2026-12-02',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.absensi.generator.store'), [
                'target_mode' => 'terpilih',
                'user_ids' => [$satpamUser->id],
                'tanggal_mulai' => '2026-12-02',
                'tanggal_selesai' => '2026-12-02',
                'status' => 'Hadir',
                'mode_waktu' => 'sesuai_jadwal',
                'variasi_menit' => 0,
                'include_keluar' => '1',
                'skip_hari_libur' => '1',
                'timpa_existing' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $record = Absensi::query()
            ->where('user_id', $satpamUser->id)
            ->whereDate('tanggal', '2026-12-02')
            ->firstOrFail();

        $this->assertSame($malamShift->id, $record->shift_id);
        $this->assertSame('19:00:00', $record->jam_masuk);
        $this->assertSame('07:00:00', $record->jam_keluar);
        $this->assertSame('12j 0m', $record->durasiKerja());
    }

    public function test_generator_validates_manual_check_in_and_max_date_range(): void
    {
        $admin = $this->createUserWithRole('admin', 'Admin PKM');

        // Missing jam_masuk on manual Hadir
        $this->actingAs($admin)
            ->post(route('admin.absensi.generator.store'), [
                'target_mode' => 'diri_sendiri',
                'tanggal_mulai' => '2026-12-03',
                'tanggal_selesai' => '2026-12-03',
                'status' => 'Hadir',
                'mode_waktu' => 'manual',
            ])
            ->assertSessionHasErrors(['jam_masuk']);

        // Exceeds 62-day range
        $this->actingAs($admin)
            ->post(route('admin.absensi.generator.store'), [
                'target_mode' => 'diri_sendiri',
                'tanggal_mulai' => '2026-01-01',
                'tanggal_selesai' => '2026-04-01',
                'status' => 'Hadir',
                'mode_waktu' => 'sesuai_jadwal',
            ])
            ->assertSessionHasErrors(['tanggal_selesai']);

        // Missing user_ids when target_mode is terpilih
        $this->actingAs($admin)
            ->post(route('admin.absensi.generator.store'), [
                'target_mode' => 'terpilih',
                'tanggal_mulai' => '2026-12-03',
                'tanggal_selesai' => '2026-12-03',
                'status' => 'Hadir',
                'mode_waktu' => 'sesuai_jadwal',
            ])
            ->assertSessionHasErrors(['user_ids']);
    }
}
