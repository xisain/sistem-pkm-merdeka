<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\Role;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Services\Absensi\AbsensiRekapService;
use Database\Seeders\LokasiSeeders;
use Database\Seeders\RoleSeeders;
use Database\Seeders\ShiftScheduleSeeder;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SatpamShiftScheduleTest extends TestCase
{
    use RefreshDatabase;

    private const string TIMEZONE = 'Asia/Jakarta';

    public function test_shift_seeder_populates_master_shifts_idempotently(): void
    {
        $this->seed(ShiftSeeder::class);
        $this->seed(ShiftSeeder::class);

        $this->assertDatabaseCount('shifts', 4);

        $this->assertDatabaseHas('shifts', [
            'kode' => 'PAGI',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '19:00:00',
            'durasi_jam' => 12,
            'is_cross_day' => false,
            'is_off' => false,
            'toleransi_terlambat_menit' => 15,
        ]);

        $this->assertDatabaseHas('shifts', [
            'kode' => 'MALAM',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '07:00:00',
            'durasi_jam' => 12,
            'is_cross_day' => true,
            'is_off' => false,
            'toleransi_terlambat_menit' => 15,
            'batas_cutoff_pulang' => '12:00:00',
        ]);

        $this->assertDatabaseHas('shifts', [
            'kode' => '24JAM',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '07:00:00',
            'durasi_jam' => 24,
            'is_cross_day' => true,
            'is_off' => false,
            'toleransi_terlambat_menit' => 15,
            'batas_cutoff_pulang' => '12:00:00',
        ]);

        $this->assertDatabaseHas('shifts', [
            'kode' => 'OFF',
            'jam_mulai' => null,
            'jam_selesai' => null,
            'durasi_jam' => 0,
            'is_cross_day' => false,
            'is_off' => true,
        ]);
    }

    public function test_shift_schedule_seeder_populates_december_rotation_for_herdi_and_yadi(): void
    {
        $this->seed(ShiftScheduleSeeder::class);
        $this->seed(ShiftScheduleSeeder::class);

        $herdi = Pegawai::query()->where('nama', 'Pak Herdi')->firstOrFail();
        $yadi = Pegawai::query()->where('nama', 'Pak Yadi')->firstOrFail();

        $this->assertSame('SATPAM', $herdi->shift_tim);
        $this->assertSame('SATPAM', $yadi->shift_tim);
        $this->assertDatabaseCount('shift_schedules', 62);

        $herdiSchedules = ShiftSchedule::query()
            ->with('shift')
            ->where('pegawai_id', $herdi->id)
            ->orderBy('shift_date')
            ->get()
            ->mapWithKeys(fn (ShiftSchedule $item): array => [
                $item->shift_date->toDateString() => $item->shift->kode,
            ])
            ->all();

        $yadiSchedules = ShiftSchedule::query()
            ->with('shift')
            ->where('pegawai_id', $yadi->id)
            ->orderBy('shift_date')
            ->get()
            ->mapWithKeys(fn (ShiftSchedule $item): array => [
                $item->shift_date->toDateString() => $item->shift->kode,
            ])
            ->all();

        $expectedHerdiFirstWeek = [
            '2026-12-01' => 'OFF',
            '2026-12-02' => 'PAGI',
            '2026-12-03' => '24JAM',
            '2026-12-04' => 'MALAM',
            '2026-12-05' => 'OFF',
            '2026-12-06' => 'PAGI',
            '2026-12-07' => '24JAM',
            '2026-12-31' => '24JAM',
        ];

        $expectedYadiFirstWeek = [
            '2026-12-01' => '24JAM',
            '2026-12-02' => 'MALAM',
            '2026-12-03' => 'OFF',
            '2026-12-04' => 'PAGI',
            '2026-12-05' => '24JAM',
            '2026-12-06' => 'MALAM',
            '2026-12-07' => 'OFF',
            '2026-12-31' => 'OFF',
        ];

        foreach ($expectedHerdiFirstWeek as $date => $kode) {
            $this->assertSame($kode, $herdiSchedules[$date] ?? null, "Pak Herdi {$date}");
        }

        foreach ($expectedYadiFirstWeek as $date => $kode) {
            $this->assertSame($kode, $yadiSchedules[$date] ?? null, "Pak Yadi {$date}");
        }
    }

    public function test_cross_day_malam_and_24jam_checkout_binds_to_shift_date_before_noon_cutoff(): void
    {
        $this->seed([LokasiSeeders::class, ShiftScheduleSeeder::class]);

        $pengaturan = AbsensiPengaturan::current();
        $pengaturan->update([
            'wajib_selfie' => false,
            'wajib_wifi_kantor' => false,
            'blokir_multi_akun_perangkat' => false,
        ]);

        $lokasi = Lokasi::query()->firstOrFail();
        $yadi = Pegawai::query()->with('user')->where('nama', 'Pak Yadi')->firstOrFail();
        $malamShift = Shift::query()->where('kode', 'MALAM')->firstOrFail();

        // Pak Yadi has MALAM on 2026-12-02 (19:00 -> 07:00 +1 day)
        Carbon::setTestNow(Carbon::parse('2026-12-02 19:10:00', self::TIMEZONE));

        $checkInResponse = $this->actingAs($yadi->user)->postJson(route('absensi.masuk'), [
            'latitude' => (float) $lokasi->latitude,
            'longitude' => (float) $lokasi->longitude,
            'accuracy' => 10,
        ]);

        $checkInResponse->assertOk()
            ->assertJsonPath('data.terlambat', false)
            ->assertJsonPath('data.jam_masuk', '19:10');

        // Next morning 2026-12-03 07:10 WIB (before 12:00 cutoff) -> binds to shift_date 2026-12-02
        Carbon::setTestNow(Carbon::parse('2026-12-03 07:10:00', self::TIMEZONE));

        $checkOutResponse = $this->actingAs($yadi->user)->postJson(route('absensi.keluar'), [
            'latitude' => (float) $lokasi->latitude,
            'longitude' => (float) $lokasi->longitude,
            'accuracy' => 10,
            'kegiatan_harian' => 'Jaga malam area Puskesmas Merdeka dan patroli rutin.',
        ]);

        $checkOutResponse->assertOk()
            ->assertJsonPath('data.shift_date', '2026-12-02')
            ->assertJsonPath('data.jam_keluar', '07:10')
            ->assertJsonPath('data.durasi', '12j 0m');

        $record = Absensi::query()
            ->where('user_id', $yadi->user_id)
            ->whereDate('shift_date', '2026-12-02')
            ->firstOrFail();

        $this->assertSame($malamShift->id, $record->shift_id);
        $this->assertSame('2026-12-02', $record->shift_date->toDateString());
        $this->assertSame('2026-12-02 19:10:00', $record->checked_in_at->copy()->timezone(self::TIMEZONE)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-03 07:10:00', $record->checked_out_at->copy()->timezone(self::TIMEZONE)->format('Y-m-d H:i:s'));
        $this->assertSame('12j 0m', $record->durasiKerja());

        Carbon::setTestNow();
    }

    public function test_cross_day_checkout_after_noon_cutoff_is_rejected(): void
    {
        $this->seed([LokasiSeeders::class, ShiftScheduleSeeder::class]);

        $pengaturan = AbsensiPengaturan::current();
        $pengaturan->update([
            'wajib_selfie' => false,
            'wajib_wifi_kantor' => false,
            'blokir_multi_akun_perangkat' => false,
        ]);

        $lokasi = Lokasi::query()->firstOrFail();
        $yadi = Pegawai::query()->with('user')->where('nama', 'Pak Yadi')->firstOrFail();

        // Pak Yadi has 24JAM on 2026-12-01 (07:00 -> 07:00 +1 day)
        Carbon::setTestNow(Carbon::parse('2026-12-01 07:00:00', self::TIMEZONE));

        $this->actingAs($yadi->user)->postJson(route('absensi.masuk'), [
            'latitude' => (float) $lokasi->latitude,
            'longitude' => (float) $lokasi->longitude,
            'accuracy' => 10,
        ])->assertOk();

        // Next day 12:05 WIB (past 12:00 cutoff) -> no longer eligible for automatic cross-day check-out
        Carbon::setTestNow(Carbon::parse('2026-12-02 12:05:00', self::TIMEZONE));

        $this->actingAs($yadi->user)->postJson(route('absensi.keluar'), [
            'latitude' => (float) $lokasi->latitude,
            'longitude' => (float) $lokasi->longitude,
            'accuracy' => 10,
            'kegiatan_harian' => 'Patroli 24 jam.',
        ])->assertStatus(422);

        Carbon::setTestNow();
    }

    public function test_off_shift_does_not_require_attendance_and_is_not_counted_as_alpha(): void
    {
        $this->seed([LokasiSeeders::class, ShiftScheduleSeeder::class]);

        $pengaturan = AbsensiPengaturan::current();
        $pengaturan->update([
            'wajib_selfie' => false,
            'wajib_wifi_kantor' => false,
            'blokir_multi_akun_perangkat' => false,
        ]);

        $lokasi = Lokasi::query()->firstOrFail();
        $herdi = Pegawai::query()->with('user')->where('nama', 'Pak Herdi')->firstOrFail();

        // 2026-12-01 is OFF for Pak Herdi
        Carbon::setTestNow(Carbon::parse('2026-12-01 07:30:00', self::TIMEZONE));

        $this->actingAs($herdi->user)->postJson(route('absensi.masuk'), [
            'latitude' => (float) $lokasi->latitude,
            'longitude' => (float) $lokasi->longitude,
            'accuracy' => 10,
        ])->assertStatus(422);

        // Evaluate recap on 2026-12-01: day 1 is OFF -> tidak_hadir must be 0
        $rekapService = app(AbsensiRekapService::class);
        $periodeStart = Carbon::create(2026, 12, 1, 0, 0, 0, self::TIMEZONE);

        $matrix = $rekapService->buildMonthlyMatrix(collect([$herdi]), $periodeStart, $pengaturan);
        $this->assertFalse($matrix['rows'][0]['cells'][1]['is_working_day']);
        $this->assertSame(0, $matrix['rows'][0]['summary']['tidak_hadir']);

        $personal = $rekapService->buildPersonalDailyRecap($herdi->user, $herdi, $periodeStart, $pengaturan);
        $this->assertSame('Libur (OFF)', $personal['days'][0]['status_label']);
        $this->assertSame(0, $personal['summary']['tidak_hadir']);

        Carbon::setTestNow();
    }

    public function test_lateness_tolerance_and_cross_day_early_checkout_detection(): void
    {
        $this->seed([LokasiSeeders::class, ShiftScheduleSeeder::class]);

        $pengaturan = AbsensiPengaturan::current();
        $pengaturan->update([
            'wajib_selfie' => false,
            'wajib_wifi_kantor' => false,
            'blokir_multi_akun_perangkat' => false,
        ]);

        $lokasi = Lokasi::query()->firstOrFail();
        $yadi = Pegawai::query()->with('user')->where('nama', 'Pak Yadi')->firstOrFail();

        // Pak Yadi has MALAM on 2026-12-02 (start 19:00, tolerance 15m -> deadline 19:15)
        Carbon::setTestNow(Carbon::parse('2026-12-02 19:20:00', self::TIMEZONE));

        $this->actingAs($yadi->user)->postJson(route('absensi.masuk'), [
            'latitude' => (float) $lokasi->latitude,
            'longitude' => (float) $lokasi->longitude,
            'accuracy' => 10,
        ])->assertOk()
            ->assertJsonPath('data.terlambat', true);

        // Early check-out at 23:30 on same night (before 07:00 next morning)
        Carbon::setTestNow(Carbon::parse('2026-12-02 23:30:00', self::TIMEZONE));

        $this->actingAs($yadi->user)->postJson(route('absensi.keluar'), [
            'latitude' => (float) $lokasi->latitude,
            'longitude' => (float) $lokasi->longitude,
            'accuracy' => 10,
            'kegiatan_harian' => 'Jaga malam parsial.',
        ])->assertOk();

        $rekapService = app(AbsensiRekapService::class);
        $periodeStart = Carbon::create(2026, 12, 1, 0, 0, 0, self::TIMEZONE);
        $matrix = $rekapService->buildMonthlyMatrix(collect([$yadi]), $periodeStart, $pengaturan);

        $this->assertTrue($matrix['rows'][0]['cells'][2]['terlambat']);
        $this->assertTrue($matrix['rows'][0]['cells'][2]['pulang_cepat']);
        $this->assertSame(250, $matrix['rows'][0]['cells'][2]['durasi_menit']);
        $this->assertSame(20, $matrix['rows'][0]['cells'][2]['menit_terlambat']);
        $this->assertSame(450, $matrix['rows'][0]['cells'][2]['menit_pulang_cepat']);
        $this->assertSame(470, $matrix['rows'][0]['cells'][2]['minus_menit']);
        $this->assertSame('-7j 50m', $matrix['rows'][0]['summary']['total_minus_label']);
        $this->assertSame('4j 10m', $matrix['rows'][0]['summary']['total_kerja_label']);

        Carbon::setTestNow();
    }

    #[TestWith(['admin', 'admin.absensi'])]
    #[TestWith(['kapus', 'kepala-puskesmas.absensi'])]
    #[TestWith(['kepala_tu', 'kepala-tu.absensi'])]
    public function test_privileged_roles_can_assign_satpam_in_pengaturan_and_manage_shift_page(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $this->seed([RoleSeeders::class, ShiftSeeder::class]);

        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $actor = User::factory()->create([
            'username' => "{$roleSlug}.satpam.tester",
            'role_id' => $role->id,
        ]);

        $pegawai = Pegawai::query()->create([
            'nama' => 'Budi Satpam',
            'nip' => '199001012020011009',
        ]);

        // Pengaturan page shows Satpam option and link to Kelola Shift
        $this->actingAs($actor)
            ->get(route("{$routePrefix}.pengaturan"))
            ->assertOk()
            ->assertSee('Satpam (Shift Harian)')
            ->assertSee('Kelola Shift &amp; Jadwal Satpam', false);

        // Assign SATPAM shift_tim from Pengaturan page
        $this->actingAs($actor)
            ->from(route("{$routePrefix}.pengaturan"))
            ->put(route("{$routePrefix}.pengaturan.shift"), [
                'shifts' => [
                    $pegawai->id => 'SATPAM',
                ],
            ])
            ->assertRedirect(route("{$routePrefix}.pengaturan"));

        $this->assertDatabaseHas('master_pegawai', [
            'id' => $pegawai->id,
            'shift_tim' => 'SATPAM',
        ]);

        // Open Kelola Shift & Jadwal Satpam page
        $this->actingAs($actor)
            ->get(route("{$routePrefix}.pengaturan.shift-satpam.index", ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Kelola Shift &amp; Jadwal Satpam', false)
            ->assertSee('Budi Satpam');

        // Generate rotation for December 2026
        $this->actingAs($actor)
            ->from(route("{$routePrefix}.pengaturan.shift-satpam.index", ['bulan' => '2026-12']))
            ->post(route("{$routePrefix}.pengaturan.shift-satpam.generate"), [
                'bulan' => '2026-12',
                'pegawai_id' => $pegawai->id,
                'starting_kode' => 'OFF',
            ])
            ->assertRedirect(route("{$routePrefix}.pengaturan.shift-satpam.index", ['bulan' => '2026-12']));

        $this->assertSame(31, ShiftSchedule::query()->where('pegawai_id', $pegawai->id)->count());

        // Swap shift on 2026-12-01 manually from OFF to PAGI
        $pagiShift = Shift::query()->where('kode', 'PAGI')->firstOrFail();

        $this->actingAs($actor)
            ->put(route("{$routePrefix}.pengaturan.shift-satpam.jadwal.update"), [
                'bulan' => '2026-12',
                'schedules' => [
                    $pegawai->id => [
                        '2026-12-01' => $pagiShift->id,
                    ],
                ],
            ])
            ->assertRedirect();

        $updatedSchedule = ShiftSchedule::query()
            ->where('pegawai_id', $pegawai->id)
            ->whereDate('shift_date', '2026-12-01')
            ->firstOrFail();
        $this->assertSame($pagiShift->id, $updatedSchedule->shift_id);

        // Update Master Shift tolerance
        $this->actingAs($actor)
            ->put(route("{$routePrefix}.pengaturan.shift-satpam.master.update"), [
                'shifts' => [
                    $pagiShift->id => [
                        'nama' => 'Shift Pagi Satpam',
                        'jam_mulai' => '07:00',
                        'jam_selesai' => '19:00',
                        'durasi_jam' => 12,
                        'toleransi_terlambat_menit' => 10,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('shifts', [
            'id' => $pagiShift->id,
            'nama' => 'Shift Pagi Satpam',
            'toleransi_terlambat_menit' => 10,
        ]);
    }

    public function test_pegawai_role_cannot_access_satpam_shift_management_page(): void
    {
        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create([
            'username' => 'pegawai.shift.blocked',
            'role_id' => $pegawaiRole->id,
        ]);

        $this->actingAs($user)
            ->get(route('absensi.pengaturan.shift-satpam.index'))
            ->assertForbidden();
    }
}
