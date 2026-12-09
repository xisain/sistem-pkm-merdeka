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

class AbsensiKinerjaAndKaderPustuTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleSlug): User
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'username' => "{$roleSlug}.kader.tester",
            'role_id' => $role->id,
        ]);
    }

    public function test_kader_pustu_schedule_resolves_0730_to_1200_monday_to_saturday_and_sunday_off(): void
    {
        $pengaturan = AbsensiPengaturan::current();

        $dates = [
            Carbon::parse('2026-12-07', 'Asia/Jakarta'), // Senin
            Carbon::parse('2026-12-03', 'Asia/Jakarta'), // Kamis
            Carbon::parse('2026-12-04', 'Asia/Jakarta'), // Jumat
            Carbon::parse('2026-12-05', 'Asia/Jakarta'), // Sabtu Ganjil
            Carbon::parse('2026-12-12', 'Asia/Jakarta'), // Sabtu Genap
        ];

        foreach ($dates as $date) {
            $schedule = $pengaturan->resolveScheduleForDate($date, 'KADER_PUSTU');
            $this->assertTrue($schedule['is_working_day']);
            $this->assertSame('07:30:00', $schedule['jam_masuk']);
            $this->assertSame('12:00:00', $schedule['jam_pulang']);
            $this->assertSame('07:45:00', $schedule['batas_terlambat']);
            $this->assertSame('Shift Kader Pustu (Senin – Sabtu)', $schedule['keterangan']);
        }

        $sunday = Carbon::parse('2026-12-06', 'Asia/Jakarta');
        $sundaySchedule = $pengaturan->resolveScheduleForDate($sunday, 'KADER_PUSTU');
        $this->assertFalse($sundaySchedule['is_working_day']);
        $this->assertNull($sundaySchedule['jam_masuk']);
        $this->assertNull($sundaySchedule['jam_pulang']);
    }

    #[TestWith(['admin', 'admin.absensi'])]
    #[TestWith(['kapus', 'kepala-puskesmas.absensi'])]
    #[TestWith(['kepala_tu', 'kepala-tu.absensi'])]
    public function test_privileged_roles_can_configure_kader_pustu_hours_and_assign_shift(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $actor = $this->createUserWithRole($roleSlug);
        $pegawai = Pegawai::create([
            'nama' => 'Siti Kader Pustu',
            'nip' => '199502022021012005',
        ]);

        $this->actingAs($actor)
            ->from(route("{$routePrefix}.pengaturan"))
            ->put(route("{$routePrefix}.pengaturan.update"), [
                'jam_masuk' => '07:30',
                'jam_pulang_senin_kamis' => '16:00',
                'jam_pulang_jumat_sabtu_masuk' => '11:30',
                'jam_pulang_jumat_sabtu_libur' => '16:30',
                'jam_pulang_sabtu' => '11:30',
                'jam_masuk_kader_pustu' => '07:30',
                'jam_pulang_kader_pustu' => '12:00',
                'toleransi_terlambat_menit' => 15,
            ])
            ->assertRedirect(route("{$routePrefix}.pengaturan"))
            ->assertSessionHas('success');

        $pengaturan = AbsensiPengaturan::current();
        $this->assertSame('07:30:00', $pengaturan->jam_masuk_kader_pustu);
        $this->assertSame('12:00:00', $pengaturan->jam_pulang_kader_pustu);

        $this->actingAs($actor)
            ->from(route("{$routePrefix}.pengaturan"))
            ->put(route("{$routePrefix}.pengaturan.shift"), [
                'shifts' => [
                    $pegawai->id => 'KADER_PUSTU',
                ],
            ])
            ->assertRedirect(route("{$routePrefix}.pengaturan"))
            ->assertSessionHas('success');

        $freshPegawai = $pegawai->fresh();
        $this->assertSame('KADER_PUSTU', $freshPegawai->shift_tim);
        $this->assertSame('Kader Pustu', $freshPegawai->shiftTimLabel());
    }

    public function test_rekap_and_csv_display_kader_pustu_and_evaluate_schedule_against_1200(): void
    {
        $admin = $this->createUserWithRole('admin');
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $jabatan = Jabatan::create(['nama_jabatan' => 'Kader Kesehatan', 'jenis_jabatan' => 'Pelaksana']);
        $unit = Unit::create(['nama_unit' => 'Pustu Merdeka', 'is_active' => true]);

        $kaderUser = User::factory()->create(['username' => 'kader.pustu.user', 'role_id' => $pegawaiRole->id]);
        Pegawai::create([
            'user_id' => $kaderUser->id,
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'shift_tim' => 'KADER_PUSTU',
            'nama' => 'Rina Kader Pustu',
            'nip' => '199304042022012009',
        ]);

        // Dec 5, 2026 (Saturday): scheduled 07:30 - 12:00
        // Checked in 07:25 (on time), checked out 12:05 (on time)
        Absensi::create([
            'user_id' => $kaderUser->id,
            'tanggal' => '2026-12-05',
            'jam_masuk' => '07:25:00',
            'jam_keluar' => '12:05:00',
            'status' => 'Hadir',
        ]);

        // Dec 7, 2026 (Monday): scheduled 07:30 - 12:00
        // Checked in 07:50 (late), checked out 11:45 (pulang cepat)
        Absensi::create([
            'user_id' => $kaderUser->id,
            'tanggal' => '2026-12-07',
            'jam_masuk' => '07:50:00',
            'jam_keluar' => '11:45:00',
            'status' => 'Hadir',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.absensi.rekap', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSeeText('Rina Kader Pustu')
            ->assertSeeText('Kader Pustu');

        $exportResponse = $this->actingAs($admin)
            ->get(route('admin.absensi.rekap.export', ['bulan' => '2026-12']));

        $exportResponse->assertOk();
        $content = preg_replace('/^\xEF\xBB\xBF/', '', (string) $exportResponse->getContent()) ?? '';
        $lines = preg_split('/\r\n|\n|\r/', trim($content));
        $this->assertIsArray($lines);
        $header = str_getcsv($lines[0]);
        $row = array_combine($header, str_getcsv($lines[1]));
        $this->assertIsArray($row);

        $this->assertSame('Rina Kader Pustu', $row['Nama Pegawai']);
        $this->assertSame('Kader Pustu', $row['Tim Shift']);
        $this->assertSame('2', $row['Total Hadir']);
        $this->assertSame('1', $row['Terlambat']);
        $this->assertSame('1', $row['Pulang Cepat']);
    }

    public function test_check_out_requires_kegiatan_harian_with_minimum_10_chars_and_persists_it(): void
    {
        $this->seed([RoleSeeders::class, LokasiSeeders::class]);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create(['name' => 'Kader Harian', 'role_id' => $pegawaiRole->id]);
        Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Kader Harian',
            'shift_tim' => 'KADER_PUSTU',
        ]);

        $this->travelTo(Carbon::create(2026, 12, 7, 7, 25, 0, 'Asia/Jakarta')->utc());
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
            ])
            ->assertOk();

        $this->travelTo(Carbon::create(2026, 12, 7, 12, 5, 0, 'Asia/Jakarta')->utc());

        // Missing kegiatan_harian
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.keluar'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kegiatan_harian']);

        // Too short (< 10 chars)
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.keluar'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
                'kegiatan_harian' => 'Rapat',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kegiatan_harian']);

        // Valid kegiatan_harian
        $kegiatan = 'Pelayanan posyandu balita, penimbangan, dan entry data e-PPGBM.';
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.keluar'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
                'kegiatan_harian' => $kegiatan,
            ])
            ->assertOk()
            ->assertJsonPath('data.kegiatan_harian', $kegiatan);

        $this->assertDatabaseHas('absensi', [
            'user_id' => $user->id,
            'kegiatan_harian' => $kegiatan,
        ]);

        $this->actingAs($user)
            ->get(route('pegawai.absensi.index'))
            ->assertOk()
            ->assertSeeText('Kinerja Harian')
            ->assertSeeText('Pelayanan posyandu balita');
    }

    public function test_dashboard_renders_wizard_steps_for_masuk_keluar_and_completed_states(): void
    {
        $this->seed([RoleSeeders::class, LokasiSeeders::class]);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $user = User::factory()->create(['name' => 'Pegawai Wizard', 'role_id' => $pegawaiRole->id]);
        Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Pegawai Wizard',
            'shift_tim' => 'KADER_PUSTU',
        ]);

        $this->travelTo(Carbon::create(2026, 12, 7, 7, 25, 0, 'Asia/Jakarta')->utc());

        // 1. Before check-in -> 3-step Masuk wizard
        $this->actingAs($user)
            ->get(route('pegawai.absensi.dashboard'))
            ->assertOk()
            ->assertSeeText('Langkah 1 dari 3')
            ->assertSeeText('1. Ambil Foto Wajah')
            ->assertSeeText('2. Cek Lokasi Anda')
            ->assertSeeText('Shift Kader Pustu (Senin – Sabtu)')
            ->assertDontSee('id="input-kegiatan-harian"', false);

        // 2. After check-in -> 4-step Keluar wizard with Kegiatan Hari Ini
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
            ])
            ->assertOk();

        $this->actingAs($user)
            ->get(route('pegawai.absensi.dashboard'))
            ->assertOk()
            ->assertSeeText('Langkah 1 dari 4')
            ->assertSee('input-kegiatan-harian')
            ->assertSeeText('3. Tulis Kegiatan Hari Ini');

        // 3. After check-out -> completed state showing recorded kegiatan
        $this->travelTo(Carbon::create(2026, 12, 7, 12, 5, 0, 'Asia/Jakarta')->utc());
        $kegiatan = 'Kunjungan rumah ibu hamil risiko tinggi dan penyuluhan gizi.';
        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.keluar'), [
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'accuracy' => 10.0,
                'kegiatan_harian' => $kegiatan,
            ])
            ->assertOk();

        $this->actingAs($user)
            ->get(route('pegawai.absensi.dashboard'))
            ->assertOk()
            ->assertSeeText('Presensi Hari Ini Lengkap')
            ->assertSeeText($kegiatan)
            ->assertDontSee('id="presensi-wizard"', false);
    }

    public function test_non_privileged_users_see_personal_daily_attendance_and_kinerja_recap_and_can_export_csv(): void
    {
        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $programmerRole = Role::query()->where('slug', 'programmer')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $user = User::factory()->create(['name' => 'Bidan Melati', 'role_id' => $pegawaiRole->id]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Bidan Melati',
            'nip' => '199306062020012008',
            'shift_tim' => 'A',
        ]);

        $otherUser = User::factory()->create(['name' => 'Pegawai Lain', 'role_id' => $pegawaiRole->id]);
        $programmer = User::factory()->create(['name' => 'Dev PKM', 'role_id' => $programmerRole->id]);
        $admin = User::factory()->create(['name' => 'Admin PKM', 'role_id' => $adminRole->id]);

        $this->travelTo(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Jakarta')->utc());

        // Normal workday with kegiatan_harian
        Absensi::create([
            'user_id' => $user->id,
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-12-03',
            'jam_masuk' => '07:25:00',
            'jam_keluar' => '16:05:00',
            'status' => 'Hadir',
            'kegiatan_harian' => 'Pemeriksaan ANC 18 ibu hamil dan rekap kohort KIA.',
        ]);

        // Dinas Luar with morning check-in proof and keterangan
        Absensi::create([
            'user_id' => $user->id,
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-12-04',
            'jam_masuk' => '07:20:00',
            'status' => 'Dinas Luar',
            'keterangan' => '=Posyandu RW 04',
        ]);

        // Another user's record must NOT leak
        Absensi::create([
            'user_id' => $otherUser->id,
            'tanggal' => '2026-12-03',
            'jam_masuk' => '07:30:00',
            'jam_keluar' => '16:00:00',
            'status' => 'Hadir',
            'kegiatan_harian' => 'Kegiatan rahasia pegawai lain.',
        ]);

        // Pegawai gets personal daily recap view
        $this->actingAs($user)
            ->get(route('pegawai.absensi.rekap', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertViewIs('absensi.rekap-harian')
            ->assertSeeText('Rekap Absensi & Kinerja Harian')
            ->assertSeeText('Bidan Melati')
            ->assertSeeText('Pemeriksaan ANC 18 ibu hamil dan rekap kohort KIA.')
            ->assertSeeText('=Posyandu RW 04')
            ->assertSeeText('Dinas Luar')
            ->assertDontSeeText('Kegiatan rahasia pegawai lain.');

        // Programmer (outside admin/kapus/kepala_tu) without Pegawai record also gets personal daily recap
        $this->actingAs($programmer)
            ->get(route('programmer.absensi.rekap', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertViewIs('absensi.rekap-harian')
            ->assertSeeText('Dev PKM');

        // Admin still gets multi-employee matrix view
        $this->actingAs($admin)
            ->get(route('admin.absensi.rekap', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertViewIs('absensi.rekap');

        // Personal CSV export contains per-day attendance + kegiatan_harian + neutralized formula
        $csvResponse = $this->actingAs($user)
            ->get(route('pegawai.absensi.rekap.export', ['bulan' => '2026-12']))
            ->assertOk();

        $this->assertStringContainsString(
            'rekap-absensi-kinerja-2026-12.csv',
            (string) $csvResponse->headers->get('Content-Disposition'),
        );

        $stripped = preg_replace('/^\xEF\xBB\xBF/', '', (string) $csvResponse->getContent()) ?? '';
        $lines = preg_split('/\r\n|\n|\r/', trim($stripped));
        $this->assertIsArray($lines);
        $header = str_getcsv($lines[0]);

        $day3 = array_combine($header, str_getcsv($lines[3]));
        $day4 = array_combine($header, str_getcsv($lines[4]));

        $this->assertSame('2026-12-03', $day3['Tanggal']);
        $this->assertSame('Hadir', $day3['Status']);
        $this->assertSame('07:25', $day3['Jam Masuk']);
        $this->assertSame('16:05', $day3['Jam Keluar']);
        $this->assertSame('Pemeriksaan ANC 18 ibu hamil dan rekap kohort KIA.', $day3['Kegiatan / Kinerja Harian']);

        $this->assertSame('2026-12-04', $day4['Tanggal']);
        $this->assertSame('Dinas Luar', $day4['Status']);
        $this->assertSame('07:20', $day4['Jam Masuk']);
        $this->assertSame('DL', $day4['Jam Keluar']);
        $this->assertSame("'=Posyandu RW 04", $day4['Keterangan']);
    }
}
