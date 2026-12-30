<?php

namespace Tests\Feature;

use App\Enums\Absensi\KategoriHariLibur;
use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\AbsensiHariLibur;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Services\Absensi\AbsensiRekapService;
use App\Services\Absensi\ShiftScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AbsensiHariLiburTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $slug, string $nama): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['nama' => $nama, 'tugas' => "Tugas {$nama}"]
        );

        return User::factory()->create([
            'role_id' => $role->id,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.absensi.pengaturan.hari-libur.index'))
            ->assertRedirect(route('login'));
    }

    public function test_unauthorized_roles_cannot_access_hari_libur_management(): void
    {
        $hariLibur = AbsensiHariLibur::factory()->create();

        foreach ([
            ['pegawai', 'Pegawai'],
            ['programmer', 'Programmer'],
        ] as [$slug, $nama]) {
            $user = $this->createUserWithRole($slug, $nama);

            $this->actingAs($user)
                ->get(route('absensi.pengaturan.hari-libur.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('absensi.pengaturan.hari-libur.store'), [])
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('absensi.pengaturan.hari-libur.sync-skb'), ['tahun' => 2026])
                ->assertForbidden();

            $this->actingAs($user)
                ->delete(route('absensi.pengaturan.hari-libur.destroy', $hariLibur))
                ->assertForbidden();
        }
    }

    public function test_admin_kapus_and_kepala_tu_can_view_hari_libur_page(): void
    {
        foreach ([
            ['admin', 'Administrator', 'admin.absensi'],
            ['kapus', 'Kepala Puskesmas', 'kepala-puskesmas.absensi'],
            ['kepala_tu', 'Kepala TU', 'kepala-tu.absensi'],
        ] as [$slug, $nama, $prefix]) {
            $actor = $this->createUserWithRole($slug, $nama);

            $this->actingAs($actor)
                ->get(route("{$prefix}.pengaturan.hari-libur.index", ['tahun' => 2026]))
                ->assertOk()
                ->assertSeeText('Penetapan Hari Libur Presensi 2026')
                ->assertSeeText('Sync SKB 3 Menteri');
        }
    }

    public function test_admin_can_create_single_and_range_holidays_update_and_delete(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        // Create 3-day Cuti Bersama range
        $this->actingAs($admin)
            ->post(route('admin.absensi.pengaturan.hari-libur.store'), [
                'tanggal' => '2026-03-23',
                'tanggal_selesai' => '2026-03-25',
                'nama' => 'Cuti Bersama Idul Fitri',
                'kategori' => KategoriHariLibur::CutiBersama->value,
                'keterangan' => 'Sesuai SKB 3 Menteri',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.absensi.pengaturan.hari-libur.index', ['tahun' => 2026]));

        $this->assertSame(3, AbsensiHariLibur::query()->count());
        $this->assertDatabaseHas('activity_audit_log', [
            'actor_user_id' => $admin->id,
            'modul' => ModulAuditAktivitas::Absensi->value,
            'aksi' => AksiAuditAktivitas::Create->value,
        ]);

        // Duplicate range skips existing dates
        $this->actingAs($admin)
            ->post(route('admin.absensi.pengaturan.hari-libur.store'), [
                'tanggal' => '2026-03-25',
                'tanggal_selesai' => '2026-03-26',
                'nama' => 'Tambahan Cuti',
                'kategori' => KategoriHariLibur::LiburInstansi->value,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertSame(4, AbsensiHariLibur::query()->count());

        // Update and toggle inactive
        $target = AbsensiHariLibur::query()->whereDate('tanggal', '2026-03-26')->firstOrFail();
        $this->actingAs($admin)
            ->put(route('admin.absensi.pengaturan.hari-libur.update', $target), [
                'tanggal' => '2026-03-26',
                'nama' => 'Libur Instansi Dibatalkan',
                'kategori' => KategoriHariLibur::LiburInstansi->value,
                'keterangan' => 'Tetap masuk',
            ])
            ->assertRedirect();

        $target->refresh();
        $this->assertFalse($target->is_active);
        $this->assertSame('Libur Instansi Dibatalkan', $target->nama);

        // Delete
        $this->actingAs($admin)
            ->delete(route('admin.absensi.pengaturan.hari-libur.destroy', $target))
            ->assertRedirect();

        $this->assertDatabaseMissing('absensi_hari_libur', ['id' => $target->id]);
        $this->assertDatabaseHas('activity_audit_log', [
            'modul' => ModulAuditAktivitas::Absensi->value,
            'aksi' => AksiAuditAktivitas::Delete->value,
            'subject_id' => $target->id,
        ]);
    }

    public function test_sync_skb_menteri_imports_from_api_and_classifies_cuti_bersama(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        Http::fake([
            'https://app.opica.id/api-libur/api*' => Http::response([
                'status' => 'success',
                'count' => 2,
                'data' => [
                    [
                        'holiday_date' => '2026-01-01',
                        'description' => 'Tahun Baru 2026 Masehi',
                        'holiday_type' => 'libur_nasional',
                    ],
                    [
                        'holiday_date' => '2026-03-20',
                        'description' => 'Cuti Bersama Idul Fitri 1447 H',
                        'holiday_type' => 'cuti_bersama',
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.absensi.pengaturan.hari-libur.sync-skb'), [
                'tahun' => 2026,
            ])
            ->assertRedirect(route('admin.absensi.pengaturan.hari-libur.index', ['tahun' => 2026]))
            ->assertSessionHas('success');

        $this->assertSame(2, AbsensiHariLibur::query()->count());
        $this->assertDatabaseHas('absensi_hari_libur', [
            'nama' => 'Tahun Baru 2026 Masehi',
            'kategori' => KategoriHariLibur::LiburNasional->value,
            'sumber' => 'skb_api',
        ]);
        $this->assertDatabaseHas('absensi_hari_libur', [
            'nama' => 'Cuti Bersama Idul Fitri 1447 H',
            'kategori' => KategoriHariLibur::CutiBersama->value,
            'sumber' => 'skb_api',
        ]);
    }

    public function test_sync_skb_menteri_falls_back_to_builtin_dataset_when_api_fails(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        Http::fake([
            '*' => Http::response(null, 503),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.absensi.pengaturan.hari-libur.sync-skb'), [
                'tahun' => 2026,
            ])
            ->assertRedirect(route('admin.absensi.pengaturan.hari-libur.index', ['tahun' => 2026]))
            ->assertSessionHas('success');

        $this->assertGreaterThanOrEqual(20, AbsensiHariLibur::query()->forYear(2026)->count());
        $this->assertDatabaseHas('absensi_hari_libur', [
            'nama' => 'Hari Kemerdekaan Republik Indonesia',
            'sumber' => 'skb_preset',
        ]);
    }

    public function test_active_holiday_marks_non_shift_and_kader_off_without_alpha_while_satpam_keeps_shift(): void
    {
        $pengaturan = AbsensiPengaturan::current();
        $holidayDate = Carbon::parse('2026-08-17', 'Asia/Jakarta'); // Monday

        // Before setting holiday: Monday is a working day
        $this->assertTrue($pengaturan->resolveScheduleForDate($holidayDate, 'A')['is_working_day']);

        // Set 2026-08-17 as active holiday
        AbsensiHariLibur::factory()->create([
            'tanggal' => '2026-08-17',
            'nama' => 'Hari Kemerdekaan Republik Indonesia',
            'kategori' => KategoriHariLibur::LiburNasional,
            'is_active' => true,
        ]);

        // Non-shift, Tim A, and Kader Pustu become non-working day
        $scheduleTimA = $pengaturan->resolveScheduleForDate($holidayDate, 'A');
        $scheduleKader = $pengaturan->resolveScheduleForDate($holidayDate, 'KADER_PUSTU');

        $this->assertFalse($scheduleTimA['is_working_day']);
        $this->assertStringContainsString('Hari Kemerdekaan Republik Indonesia', $scheduleTimA['keterangan']);
        $this->assertFalse($scheduleKader['is_working_day']);

        // Satpam with an assigned ShiftSchedule STILL works on the holiday
        $jabatan = Jabatan::query()->create(['nama_jabatan' => 'Satpam', 'jenis_jabatan' => 'Non-Fungsional']);
        $unit = Unit::query()->create(['nama_unit' => 'Keamanan', 'is_active' => true]);
        $satpamUser = $this->createUserWithRole('pegawai', 'Pegawai');
        $satpam = Pegawai::query()->create([
            'user_id' => $satpamUser->id,
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'shift_tim' => 'SATPAM',
            'nama' => 'Satpam Jaga',
            'jenis_kelamin' => true,
        ]);

        $shiftPagi = Shift::query()->create([
            'kode' => 'P',
            'nama' => 'Pagi',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '15:00:00',
            'is_cross_day' => false,
            'is_off' => false,
        ]);

        ShiftSchedule::query()->create([
            'pegawai_id' => $satpam->id,
            'shift_id' => $shiftPagi->id,
            'shift_date' => '2026-08-17',
        ]);

        $shiftService = new ShiftScheduleService;
        $satpamSchedule = $shiftService->resolveScheduleForDate($satpam, $holidayDate, $pengaturan);
        $this->assertTrue($satpamSchedule['is_working_day']);

        // Rekap monthly matrix marks 17 Aug as holiday & does NOT count regular employee as alpha
        $regUser = $this->createUserWithRole('pegawai', 'Pegawai');
        $regPegawai = Pegawai::query()->create([
            'user_id' => $regUser->id,
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'shift_tim' => 'A',
            'nama' => 'Pegawai Reguler',
            'jenis_kelamin' => true,
        ]);

        $rekapService = new AbsensiRekapService($shiftService);
        $matrix = $rekapService->buildMonthlyMatrix(
            collect([$regPegawai]),
            Carbon::parse('2026-08-01', 'Asia/Jakarta'),
            $pengaturan,
        );

        $day17 = $matrix['days'][16];
        $cell17 = $matrix['rows'][0]['cells'][17];

        $this->assertTrue($day17['is_holiday']);
        $this->assertSame('Hari Kemerdekaan Republik Indonesia', $day17['holiday_name']);
        $this->assertFalse($cell17['is_working_day']);
        $this->assertSame(0, $cell17['target_menit']);
    }

    public function test_blokir_presensi_toggle_blocks_or_allows_checkin_on_holiday(): void
    {
        $today = now('Asia/Jakarta')->toDateString();
        $jabatan = Jabatan::query()->create(['nama_jabatan' => 'Perawat', 'jenis_jabatan' => 'Fungsional']);
        $unit = Unit::query()->create(['nama_unit' => 'Poli Umum', 'is_active' => true]);
        $user = $this->createUserWithRole('pegawai', 'Pegawai');
        Pegawai::query()->create([
            'user_id' => $user->id,
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'shift_tim' => 'A',
            'nama' => 'Pegawai Libur',
            'jenis_kelamin' => true,
        ]);

        // Holiday with blokir_presensi = true -> dashboard shows holiday notice & POST /absensi/masuk returns 422
        $holiday = AbsensiHariLibur::factory()->create([
            'tanggal' => $today,
            'nama' => 'Cuti Bersama Uji',
            'kategori' => KategoriHariLibur::CutiBersama,
            'is_active' => true,
            'blokir_presensi' => true,
        ]);

        $this->actingAs($user)
            ->get(route('pegawai.absensi.dashboard'))
            ->assertOk()
            ->assertSeeText('Hari Ini Ditetapkan Sebagai Hari Libur')
            ->assertSeeText('Cuti Bersama Uji');

        $this->actingAs($user)
            ->postJson(route('pegawai.absensi.masuk'), [
                'latitude' => -6.597147,
                'longitude' => 106.806039,
                'accuracy' => 10,
            ])
            ->assertStatus(422)
            ->assertJsonFragment([
                'message' => 'Presensi masuk tidak tersedia karena hari ini adalah Cuti Bersama: Cuti Bersama Uji.',
            ]);

        // Toggle blokir_presensi = false (Piket Diizinkan) -> dashboard shows check-in wizard & not blocked by holiday
        $holiday->update(['blokir_presensi' => false]);

        $this->actingAs($user)
            ->get(route('pegawai.absensi.dashboard'))
            ->assertOk()
            ->assertDontSeeText('Hari Ini Ditetapkan Sebagai Hari Libur')
            ->assertSee('id="presensi-wizard"', false);
    }
}
