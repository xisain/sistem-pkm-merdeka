<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\LokasiSeeders;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AbsensiAdminRekapTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleSlug): User
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'username' => "{$roleSlug}.tester",
            'role_id' => $role->id,
        ]);
    }

    public function test_resolves_puskesmas_schedule_for_weekdays_fridays_and_odd_even_saturdays(): void
    {
        $pengaturan = AbsensiPengaturan::current();

        // December 2026:
        // Dec 3 (Thu), Dec 4 (Fri before 1st Sat Dec 5 - odd -> Tim A works),
        // Dec 5 (Sat 1st - odd -> Tim A), Dec 11 (Fri before 2nd Sat Dec 12 - even -> Tim B works),
        // Dec 12 (Sat 2nd - even -> Tim B), Dec 6 (Sun)
        $thu = Carbon::parse('2026-12-03', 'Asia/Jakarta');
        $friBeforeOddSat = Carbon::parse('2026-12-04', 'Asia/Jakarta');
        $oddSat = Carbon::parse('2026-12-05', 'Asia/Jakarta');
        $sun = Carbon::parse('2026-12-06', 'Asia/Jakarta');
        $friBeforeEvenSat = Carbon::parse('2026-12-11', 'Asia/Jakarta');
        $evenSat = Carbon::parse('2026-12-12', 'Asia/Jakarta');

        // Mon-Thu: 07:30 - 16:00 for both teams
        $thuSchedule = $pengaturan->resolveScheduleForDate($thu, 'A');
        $this->assertTrue($thuSchedule['is_working_day']);
        $this->assertSame('07:30:00', $thuSchedule['jam_masuk']);
        $this->assertSame('16:00:00', $thuSchedule['jam_pulang']);

        // Friday before odd Saturday (Dec 4): Tim A works Saturday -> 11:30; Tim B off Saturday -> 16:30
        $friATimA = $pengaturan->resolveScheduleForDate($friBeforeOddSat, 'A');
        $friBTimB = $pengaturan->resolveScheduleForDate($friBeforeOddSat, 'B');
        $this->assertSame('11:30:00', $friATimA['jam_pulang']);
        $this->assertSame('16:30:00', $friBTimB['jam_pulang']);

        // Odd Saturday (Dec 5): Tim A works 07:30 - 11:30; Tim B is off
        $oddSatTimA = $pengaturan->resolveScheduleForDate($oddSat, 'A');
        $oddSatTimB = $pengaturan->resolveScheduleForDate($oddSat, 'B');
        $this->assertTrue($oddSatTimA['is_working_day']);
        $this->assertSame('11:30:00', $oddSatTimA['jam_pulang']);
        $this->assertFalse($oddSatTimB['is_working_day']);

        // Friday before even Saturday (Dec 11): Tim B works Saturday -> 11:30; Tim A off Saturday -> 16:30
        $fri2TimA = $pengaturan->resolveScheduleForDate($friBeforeEvenSat, 'A');
        $fri2TimB = $pengaturan->resolveScheduleForDate($friBeforeEvenSat, 'B');
        $this->assertSame('16:30:00', $fri2TimA['jam_pulang']);
        $this->assertSame('11:30:00', $fri2TimB['jam_pulang']);

        // Even Saturday (Dec 12): Tim B works 07:30 - 11:30; Tim A is off
        $evenSatTimA = $pengaturan->resolveScheduleForDate($evenSat, 'A');
        $evenSatTimB = $pengaturan->resolveScheduleForDate($evenSat, 'B');
        $this->assertFalse($evenSatTimA['is_working_day']);
        $this->assertTrue($evenSatTimB['is_working_day']);
        $this->assertSame('11:30:00', $evenSatTimB['jam_pulang']);

        // Sunday is off
        $this->assertFalse($pengaturan->resolveScheduleForDate($sun, 'A')['is_working_day']);
    }

    #[TestWith(['admin', 'admin.absensi'])]
    #[TestWith(['kapus', 'kepala-puskesmas.absensi'])]
    #[TestWith(['kepala_tu', 'kepala-tu.absensi'])]
    public function test_privileged_roles_can_update_schedule_and_assign_shift_teams(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $actor = $this->createUserWithRole($roleSlug);
        $pegawai = Pegawai::create([
            'nama' => 'Pegawai Shift Uji',
            'nip' => '199001012020011099',
        ]);

        $this->actingAs($actor)
            ->get(route("{$routePrefix}.pengaturan"))
            ->assertOk()
            ->assertSeeText('Pengaturan Jam & Shift Absensi');

        $this->actingAs($actor)
            ->from(route("{$routePrefix}.pengaturan"))
            ->put(route("{$routePrefix}.pengaturan.update"), [
                'jam_masuk' => '07:45',
                'jam_pulang_senin_kamis' => '16:15',
                'jam_pulang_jumat_sabtu_masuk' => '11:45',
                'jam_pulang_jumat_sabtu_libur' => '16:45',
                'jam_pulang_sabtu' => '11:45',
                'toleransi_terlambat_menit' => 10,
                'batas_awal_masuk' => '06:30',
                'batas_akhir_pulang' => '20:00',
            ])
            ->assertRedirect(route("{$routePrefix}.pengaturan"))
            ->assertSessionHas('success');

        $pengaturan = AbsensiPengaturan::current();
        $this->assertSame('07:45:00', $pengaturan->jam_masuk);
        $this->assertSame('16:15:00', $pengaturan->jam_pulang_senin_kamis);
        $this->assertSame(10, $pengaturan->toleransi_terlambat_menit);

        $this->actingAs($actor)
            ->from(route("{$routePrefix}.pengaturan"))
            ->put(route("{$routePrefix}.pengaturan.shift"), [
                'shifts' => [
                    $pegawai->id => 'A',
                ],
            ])
            ->assertRedirect(route("{$routePrefix}.pengaturan"))
            ->assertSessionHas('success');

        $this->assertSame('A', $pegawai->fresh()->shift_tim);
    }

    public function test_pegawai_role_cannot_access_or_modify_schedule_settings(): void
    {
        $pegawaiUser = $this->createUserWithRole('pegawai');

        $this->actingAs($pegawaiUser)
            ->get(route('pegawai.absensi.pengaturan'))
            ->assertForbidden();

        $this->actingAs($pegawaiUser)
            ->put(route('pegawai.absensi.pengaturan.update'), [
                'jam_masuk' => '08:00',
                'jam_pulang_senin_kamis' => '16:00',
                'jam_pulang_jumat_sabtu_masuk' => '11:30',
                'jam_pulang_jumat_sabtu_libur' => '16:30',
                'jam_pulang_sabtu' => '11:30',
                'toleransi_terlambat_menit' => 15,
            ])
            ->assertForbidden();
    }

    public function test_check_in_flags_lateness_and_check_out_allows_early_departure(): void
    {
        $this->seed([RoleSeeders::class, LokasiSeeders::class]);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create(['role_id' => $pegawaiRole->id]);
        Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'dr. Uji Tepat & Pulang Cepat',
            'shift_tim' => 'A',
        ]);

        // 08:15 WIB on Thursday 2026-12-03 = 01:15 UTC (past 07:30 + 15m tolerance)
        $this->travelTo(Carbon::create(2026, 12, 3, 8, 15, 0, 'Asia/Jakarta')->utc());

        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 12.0,
            ])
            ->assertOk()
            ->assertJsonPath('data.terlambat', true)
            ->assertJsonPath('data.jam_masuk', '08:15');

        // 13:00 WIB on Thursday 2026-12-03 (before 16:00 scheduled checkout -> allowed!)
        $this->travelTo(Carbon::create(2026, 12, 3, 13, 0, 0, 'Asia/Jakarta')->utc());

        $keluarResponse = $this->actingAs($user)
            ->postJson(route('pegawai.absensi.keluar'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 12.0,
                'kegiatan_harian' => 'Pelayanan poli umum dan pencatatan rekam medis pasien hari ini.',
            ]);

        $keluarResponse->assertOk()
            ->assertJsonPath('data.jam_keluar', '13:00');
        $this->assertStringContainsString('Pulang Cepat', (string) $keluarResponse->json('message'));
    }

    public function test_rekap_renders_excel_style_matrix_and_exports_utf8_csv(): void
    {
        $admin = $this->createUserWithRole('admin');
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $jabatan = Jabatan::create(['nama_jabatan' => 'Perawat Terampil', 'jenis_jabatan' => 'Fungsional']);
        $unit = Unit::create(['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true]);

        $userA = User::factory()->create(['username' => 'tim.a.user', 'role_id' => $pegawaiRole->id]);
        Pegawai::create([
            'user_id' => $userA->id,
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'shift_tim' => 'A',
            'nama' => 'Siti Tim A',
            'nip' => '199101012020012001',
        ]);

        // Dec 4, 2026 (Fri before odd Sat Dec 5 -> Tim A scheduled 07:30-11:30):
        // Check-in 07:25 (on time), Check-out 11:35 (on time)
        Absensi::create([
            'user_id' => $userA->id,
            'tanggal' => '2026-12-04',
            'jam_masuk' => '07:25:00',
            'jam_keluar' => '11:35:00',
            'status' => 'Hadir',
        ]);

        // Dec 3, 2026 (Thu -> 07:30-16:00):
        // Check-in 08:10 (late), Check-out 14:00 (early)
        Absensi::create([
            'user_id' => $userA->id,
            'tanggal' => '2026-12-03',
            'jam_masuk' => '08:10:00',
            'jam_keluar' => '14:00:00',
            'status' => 'Hadir',
        ]);

        $rekapResponse = $this->actingAs($admin)->get(route('admin.absensi.rekap', [
            'bulan' => '2026-12',
        ]));

        $rekapResponse->assertOk()
            ->assertSeeText('Siti Tim A')
            ->assertSeeText('Tim A')
            ->assertSeeText('08:10')
            ->assertSeeText('14:00')
            ->assertSeeText('07:25')
            ->assertSeeText('11:35')
            ->assertSeeText('Unduh Excel (CSV)');

        $exportResponse = $this->actingAs($admin)->get(route('admin.absensi.rekap.export', [
            'bulan' => '2026-12',
        ]));

        $exportResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportResponse->headers->get('Content-Type'));

        $content = $exportResponse->getContent();
        $this->assertNotFalse($content);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $stripped = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split('/\r\n|\n|\r/', trim($stripped));
        $this->assertIsArray($lines);
        $this->assertGreaterThanOrEqual(2, count($lines));

        $header = str_getcsv($lines[0]);
        $this->assertContains('03 Masuk', $header);
        $this->assertContains('03 Keluar', $header);
        $this->assertContains('04 Masuk', $header);
        $this->assertContains('04 Keluar', $header);
        $this->assertContains('Pulang Cepat', $header);

        $row = array_combine($header, str_getcsv($lines[1]));
        $this->assertIsArray($row);
        $this->assertSame('Siti Tim A', $row['Nama Pegawai']);
        $this->assertSame('Tim A', $row['Tim Shift']);
        $this->assertSame('08:10', $row['03 Masuk']);
        $this->assertSame('14:00', $row['03 Keluar']);
        $this->assertSame('07:25', $row['04 Masuk']);
        $this->assertSame('11:35', $row['04 Keluar']);
        $this->assertSame('2', $row['Total Hadir']);
        $this->assertSame('1', $row['Terlambat']);
        $this->assertSame('1', $row['Pulang Cepat']);
        $this->assertSame('0', $row['Belum Pulang']);
    }

    public function test_programmer_cannot_access_absensi_pengaturan_or_audit(): void
    {
        $programmer = $this->createUserWithRole('programmer');

        $this->actingAs($programmer)
            ->get(route('programmer.absensi.pengaturan'))
            ->assertForbidden();

        $this->actingAs($programmer)
            ->get(route('programmer.absensi.audit.index'))
            ->assertForbidden();
    }
}
