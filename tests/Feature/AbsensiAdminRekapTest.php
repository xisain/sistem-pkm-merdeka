<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\User;
use App\Services\Absensi\AbsensiRekapService;
use Database\Seeders\LokasiSeeders;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\ParsesXlsxWorkbook;
use Tests\TestCase;

class AbsensiAdminRekapTest extends TestCase
{
    use ParsesXlsxWorkbook, RefreshDatabase;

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

    public function test_rekap_renders_excel_style_matrix_and_exports_colored_xlsx(): void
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
            ->assertSeeText('Unduh Excel (.xlsx)');

        $exportResponse = $this->actingAs($admin)->get(route('admin.absensi.rekap.export', [
            'bulan' => '2026-12',
        ]));

        $exportResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('Content-Type'),
        );
        $this->assertStringContainsString(
            'rekap-absensi-2026-12.xlsx',
            (string) $exportResponse->headers->get('Content-Disposition'),
        );

        $parsed = $this->parseXlsx((string) $exportResponse->getContent());
        $this->assertSame('Rekap Absensi', $parsed['sheet_name']);

        $row = $this->mapMatrixXlsxRow($parsed['rows'], 7);
        $this->assertSame('Siti Tim A', $row['Nama Pegawai']['value']);
        $this->assertSame('199101012020012001', $row['NIP']['value']);
        $this->assertSame('Tim A', $row['Tim Shift']['value']);
        $this->assertSame('08:10', $row['03 Masuk']['value']);
        $this->assertSame('FFFEE2E2', $row['03 Masuk']['fill']); // Red fill for late check-in
        $this->assertSame('14:00', $row['03 Keluar']['value']);
        $this->assertSame('FFFEF3C7', $row['03 Keluar']['fill']); // Amber fill for early check-out
        $this->assertSame('07:25', $row['04 Masuk']['value']);
        $this->assertSame('FFDCFCE7', $row['04 Masuk']['fill']); // Green fill for on-time
        $this->assertSame('11:35', $row['04 Keluar']['value']);
        $this->assertSame('FFDCFCE7', $row['04 Keluar']['fill']);
        $this->assertSame('2', $row['Total Hadir']['value']);
        $this->assertSame('1', $row['Terlambat']['value']);
        $this->assertSame('1', $row['Pulang Cepat']['value']);
        $this->assertSame('0', $row['Belum Pulang']['value']);
        $this->assertSame('10j 0m', $row['Total Jam Kerja']['value']);
        $this->assertSame('12j 30m', $row['Target Jam Kerja']['value']);
        $this->assertSame('40m', $row['Total Telat']['value']);
        $this->assertSame('2j 0m', $row['Total Pulang Cepat']['value']);
        $this->assertSame('-2j 40m', $row['Total Minus Waktu']['value']);
        $this->assertSame('FFFECACA', $row['Total Minus Waktu']['fill']); // Strong red alert for minus > 0
        $this->assertSame('160', $row['Total Minus (Menit)']['value']);
        $this->assertSame('FFFECACA', $row['Total Minus (Menit)']['fill']);

        // Grand total row (row 8) uses live SUM formula with cached value
        $totalRow = $this->mapMatrixXlsxRow($parsed['rows'], 8);
        $this->assertNotNull($totalRow['Total Minus (Menit)']['formula']);
        $this->assertStringStartsWith('SUM(', (string) $totalRow['Total Minus (Menit)']['formula']);
        $this->assertSame('160', $totalRow['Total Minus (Menit)']['value']);
    }

    public function test_rekap_calculates_work_hours_and_minus_time_without_tolerance_and_separates_alpha(): void
    {
        $admin = $this->createUserWithRole('admin');
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $user = User::factory()->create(['username' => 'minus.tester', 'role_id' => $pegawaiRole->id]);
        Pegawai::create([
            'user_id' => $user->id,
            'shift_tim' => 'A',
            'nama' => 'Budi Rekap Minus',
            'nip' => '199202022020011002',
        ]);

        // Travel to Dec 10, 2026 so Dec 1-10 working days without records are Alpha
        $this->travelTo(Carbon::create(2026, 12, 10, 17, 0, 0, 'Asia/Jakarta')->utc());

        // Dec 3 (Thu, 07:30-16:00, target 510m): late 40m + early out 120m = 160m minus; work 350m (5j 50m)
        Absensi::create([
            'user_id' => $user->id,
            'tanggal' => '2026-12-03',
            'jam_masuk' => '08:10:00',
            'jam_keluar' => '14:00:00',
            'status' => 'Hadir',
        ]);

        // Dec 4 (Fri before odd Sat Dec 5, Tim A 07:30-11:30, target 240m):
        // Check-in 07:35 (within 15m tolerance, but minus counts 5m without tolerance and highlights red!),
        // Check-out 12:00 (30m overtime must NOT offset the 5m lateness!). Work = 265m (4j 25m), minus = 5m.
        Absensi::create([
            'user_id' => $user->id,
            'tanggal' => '2026-12-04',
            'jam_masuk' => '07:35:00',
            'jam_keluar' => '12:00:00',
            'status' => 'Hadir',
        ]);

        // Dec 7 (Mon, 07:30-16:00, target 510m): Belum Pulang -> only late check-in 20m counted in minus
        Absensi::create([
            'user_id' => $user->id,
            'tanggal' => '2026-12-07',
            'jam_masuk' => '07:50:00',
            'jam_keluar' => null,
            'status' => 'Hadir',
        ]);

        // Dec 8 (Tue, 07:30-16:00): Approved Izin -> 0 minus, not added to target hadir
        Absensi::create([
            'user_id' => $user->id,
            'tanggal' => '2026-12-08',
            'status' => 'Izin',
            'keterangan' => 'Keperluan keluarga',
        ]);

        // Admin matrix view displays total work hours (615m = 10j 15m) and total minus (185m = -3j 5m)
        $this->actingAs($admin)
            ->get(route('admin.absensi.rekap', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSeeText('Jam Kerja')
            ->assertSeeText('Minus Waktu')
            ->assertSeeText('10j 15m')
            ->assertSeeText('-3j 5m');

        // Admin Excel export includes color-coded late/minus cells; Alpha days do NOT add to minus minutes
        $adminXlsxResponse = $this->actingAs($admin)
            ->get(route('admin.absensi.rekap.export', ['bulan' => '2026-12']))
            ->assertOk();

        $adminParsed = $this->parseXlsx((string) $adminXlsxResponse->getContent());
        $adminRow = $this->mapMatrixXlsxRow($adminParsed['rows'], 7);

        $this->assertSame('3', $adminRow['Total Hadir']['value']);
        $this->assertSame('2', $adminRow['Terlambat']['value']); // Dec 3 & Dec 7 passed 07:45 tolerance; Dec 4 within tolerance
        $this->assertSame('1', $adminRow['Belum Pulang']['value']);
        $this->assertSame('1', $adminRow['Izin']['value']);
        $this->assertSame('07:35', $adminRow['04 Masuk']['value']);
        $this->assertSame('FFFEE2E2', $adminRow['04 Masuk']['fill']); // Highlighted red even for 5m late!
        $this->assertSame('I', $adminRow['08 Masuk']['value']);
        $this->assertSame('FFDBEAFE', $adminRow['08 Masuk']['fill']); // Blue fill for Izin
        $this->assertSame('10j 15m', $adminRow['Total Jam Kerja']['value']);
        $this->assertSame('21j 0m', $adminRow['Target Jam Kerja']['value']);
        $this->assertSame('1j 5m', $adminRow['Total Telat']['value']);
        $this->assertSame('2j 0m', $adminRow['Total Pulang Cepat']['value']);
        $this->assertSame('-3j 5m', $adminRow['Total Minus Waktu']['value']);
        $this->assertSame('FFFECACA', $adminRow['Total Minus Waktu']['fill']);
        $this->assertSame('185', $adminRow['Total Minus (Menit)']['value']);

        // Personal daily recap view & Excel export show matching work hours and minus breakdown
        $this->actingAs($user)
            ->get(route('pegawai.absensi.rekap', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSeeText('Total Jam Kerja')
            ->assertSeeText('Total Minus Waktu (Harus Diganti)')
            ->assertSeeText('10j 15m')
            ->assertSeeText('-3j 5m')
            ->assertSeeText('Minus -2j 40m')
            ->assertSeeText('Minus -5m')
            ->assertSeeText('Minus -20m');

        $personalXlsxResponse = $this->actingAs($user)
            ->get(route('pegawai.absensi.rekap.export', ['bulan' => '2026-12']))
            ->assertOk();

        $this->assertStringContainsString(
            'rekap-absensi-kinerja-2026-12.xlsx',
            (string) $personalXlsxResponse->headers->get('Content-Disposition'),
        );

        $personalParsed = $this->parseXlsx((string) $personalXlsxResponse->getContent());
        $this->assertSame('Rekap Harian', $personalParsed['sheet_name']);

        // Data starts at row 6 (day 1 = row 6, day 3 = row 8, day 4 = row 9, day 7 = row 12, day 8 = row 13, day 9 = row 14)
        $day3 = $this->mapPersonalXlsxRow($personalParsed['rows'], 8);
        $day4 = $this->mapPersonalXlsxRow($personalParsed['rows'], 9);
        $day7 = $this->mapPersonalXlsxRow($personalParsed['rows'], 12);
        $day8 = $this->mapPersonalXlsxRow($personalParsed['rows'], 13);
        $day9 = $this->mapPersonalXlsxRow($personalParsed['rows'], 14); // Alpha

        $this->assertSame('8j 30m', $day3['Target Jam Kerja']['value']);
        $this->assertSame('40m', $day3['Terlambat']['value']);
        $this->assertSame('FFFEE2E2', $day3['Terlambat']['fill']);
        $this->assertSame('2j 0m', $day3['Pulang Cepat']['value']);
        $this->assertSame('FFFEF3C7', $day3['Pulang Cepat']['fill']);
        $this->assertSame('-2j 40m', $day3['Minus Waktu']['value']);
        $this->assertSame('FFFECACA', $day3['Minus Waktu']['fill']);
        $this->assertSame('160', $day3['Minus (Menit)']['value']);

        $this->assertSame('4j 0m', $day4['Target Jam Kerja']['value']);
        $this->assertSame('5m', $day4['Terlambat']['value']);
        $this->assertSame('-', $day4['Pulang Cepat']['value']);
        $this->assertSame('-5m', $day4['Minus Waktu']['value']);
        $this->assertSame('5', $day4['Minus (Menit)']['value']);

        $this->assertSame('20m', $day7['Terlambat']['value']);
        $this->assertSame('-', $day7['Pulang Cepat']['value']);
        $this->assertSame('-20m', $day7['Minus Waktu']['value']);
        $this->assertSame('20', $day7['Minus (Menit)']['value']);

        $this->assertSame('0m', $day8['Minus Waktu']['value']);
        $this->assertSame('0', $day8['Minus (Menit)']['value']);

        $this->assertSame('Tidak Hadir', $day9['Status']['value']);
        $this->assertSame('0m', $day9['Minus Waktu']['value']);
        $this->assertSame('0', $day9['Minus (Menit)']['value']);

        // Row 37 = bottom total row (5 header rows + 31 days + 1 total row)
        $personalTotalRow = $this->mapPersonalXlsxRow($personalParsed['rows'], 37);
        $this->assertSame('SUM(M6:M36)', $personalTotalRow['Minus (Menit)']['formula']);
        $this->assertSame('185', $personalTotalRow['Minus (Menit)']['value']);
    }

    public function test_check_in_lateness_ignores_seconds(): void
    {
        $this->seed([RoleSeeders::class, LokasiSeeders::class]);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create(['role_id' => $pegawaiRole->id]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'dr. Uji Telat Tanpa Detik',
            'shift_tim' => 'A',
        ]);

        $pengaturan = AbsensiPengaturan::current();
        $pengaturan->update([
            'jam_masuk' => '07:30:00',
            'jam_pulang_senin_kamis' => '16:00:00',
            'toleransi_terlambat_menit' => 0,
        ]);

        // 07:30:01 WIB on Thursday 2026-12-03 with 0 tolerance -> on time (seconds ignored)
        $this->travelTo(Carbon::create(2026, 12, 3, 7, 30, 1, 'Asia/Jakarta')->utc());

        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
            ])
            ->assertOk()
            ->assertJsonPath('data.terlambat', false)
            ->assertJsonPath('data.jam_masuk', '07:30');

        // 07:30:59 WIB on Monday 2026-12-07 -> still on time; 07:31:00 on Tuesday 2026-12-08 -> late
        Absensi::create([
            'user_id' => $user->id,
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-12-07',
            'jam_masuk' => '07:30:59',
            'checked_in_at' => Carbon::create(2026, 12, 7, 7, 30, 59, 'Asia/Jakarta')->utc(),
            'status' => 'Hadir',
        ]);

        Absensi::create([
            'user_id' => $user->id,
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-12-08',
            'jam_masuk' => '07:31:00',
            'checked_in_at' => Carbon::create(2026, 12, 8, 7, 31, 0, 'Asia/Jakarta')->utc(),
            'status' => 'Hadir',
        ]);

        $rekapService = app(AbsensiRekapService::class);
        $periodeStart = Carbon::create(2026, 12, 1, 0, 0, 0, 'Asia/Jakarta');
        $matrix = $rekapService->buildMonthlyMatrix(collect([$pegawai]), $periodeStart, $pengaturan);
        $personal = $rekapService->buildPersonalDailyRecap($user, $pegawai, $periodeStart, $pengaturan);

        $this->assertFalse($matrix['rows'][0]['cells'][3]['terlambat']);
        $this->assertFalse($personal['days'][2]['terlambat']);

        $this->assertFalse($matrix['rows'][0]['cells'][7]['terlambat']);
        $this->assertFalse($personal['days'][6]['terlambat']);

        $this->assertTrue($matrix['rows'][0]['cells'][8]['terlambat']);
        $this->assertSame(1, $matrix['rows'][0]['cells'][8]['menit_terlambat']);
        $this->assertTrue($personal['days'][7]['terlambat']);
    }

    public function test_rekap_uses_jam_masuk_and_jam_keluar_when_timestamps_are_out_of_sync(): void
    {
        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create(['role_id' => $pegawaiRole->id]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Perawat Sinkronisasi',
            'shift_tim' => 'A',
        ]);

        $pengaturan = AbsensiPengaturan::current();
        $pengaturan->update([
            'jam_masuk' => '07:30:00',
            'jam_pulang_senin_kamis' => '16:00:00',
            'toleransi_terlambat_menit' => 0,
        ]);

        // jam_masuk = 07:31:00 while stale checked_in_at is still 07:30:00
        Absensi::create([
            'user_id' => $user->id,
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-12-03',
            'jam_masuk' => '07:31:00',
            'checked_in_at' => Carbon::create(2026, 12, 3, 7, 30, 0, 'Asia/Jakarta')->utc(),
            'jam_keluar' => '16:00:00',
            'checked_out_at' => Carbon::create(2026, 12, 3, 16, 0, 0, 'Asia/Jakarta')->utc(),
            'status' => 'Hadir',
        ]);

        $rekapService = app(AbsensiRekapService::class);
        $periodeStart = Carbon::create(2026, 12, 1, 0, 0, 0, 'Asia/Jakarta');
        $matrix = $rekapService->buildMonthlyMatrix(collect([$pegawai]), $periodeStart, $pengaturan);
        $row = $matrix['rows'][0];

        $this->assertTrue($row['cells'][3]['terlambat']);
        $this->assertSame(1, $row['cells'][3]['menit_terlambat']);
        $this->assertSame(1, $row['cells'][3]['minus_menit']);
        $this->assertSame(509, $row['cells'][3]['durasi_menit']);
        $this->assertSame('8j 29m', $row['summary']['total_kerja_label']);
        $this->assertSame('1m', $row['summary']['total_terlambat_label']);
        $this->assertSame('-1m', $row['summary']['total_minus_label']);
        $this->assertSame(1, $row['summary']['total_minus_menit']);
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
