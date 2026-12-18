<?php

namespace Database\Seeders;

use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class ShiftScheduleSeeder extends Seeder
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * Seed December 2026 rotating shift schedules for Satpam personnel (Pak Herdi & Pak Yadi).
     */
    public function run(): void
    {
        if (Shift::query()->doesntExist()) {
            $this->call(ShiftSeeder::class);
        }

        if (Role::query()->doesntExist()) {
            $this->call(RoleSeeders::class);
        }

        if (Jabatan::query()->doesntExist()) {
            $this->call(JabatanSeeders::class);
        }

        if (Unit::query()->doesntExist()) {
            $this->call(UnitSeeders::class);
        }

        $shiftsByKode = Shift::query()->pluck('id', 'kode');
        $pegawaiRoleId = Role::query()->where('slug', 'pegawai')->value('id');
        $jabatanSatpamId = Jabatan::query()->where('nama_jabatan', 'Petugas Keamanan')->value('id');
        $unitManajemenId = Unit::query()->where('nama_unit', 'Klaster 1 - Manajemen')->value('id');

        $personnelConfigs = [
            [
                'nama' => 'Pak Herdi',
                'username' => 'pak.herdi',
                'email' => 'herdi.satpam@pkm-merdeka.go.id',
                'rotation' => ['OFF', 'PAGI', '24JAM', 'MALAM'],
            ],
            [
                'nama' => 'Pak Yadi',
                'username' => 'pak.yadi',
                'email' => 'yadi.satpam@pkm-merdeka.go.id',
                'rotation' => ['24JAM', 'MALAM', 'OFF', 'PAGI'],
            ],
        ];

        /**
         * Optional manual overrides per employee and date:
         * ['Pak Herdi' => ['2026-12-15' => 'PAGI']]
         *
         * @var array<string, array<string, string>> $manualOverrides
         */
        $manualOverrides = [];

        $startDate = Carbon::create(2026, 12, 1, 0, 0, 0, self::TIMEZONE);
        $endDate = Carbon::create(2026, 12, 31, 0, 0, 0, self::TIMEZONE);
        $period = CarbonPeriod::create($startDate, $endDate);

        foreach ($personnelConfigs as $config) {
            $pegawai = $this->resolveOrCreateSatpamPegawai(
                nama: $config['nama'],
                username: $config['username'],
                email: $config['email'],
                roleId: $pegawaiRoleId,
                jabatanId: $jabatanSatpamId,
                unitId: $unitManajemenId,
            );

            $rotation = $config['rotation'];
            $cycleLength = count($rotation);

            foreach ($period as $index => $date) {
                $dateStr = $date->toDateString();
                $kodeShift = $manualOverrides[$config['nama']][$dateStr]
                    ?? $rotation[$index % $cycleLength];

                $shiftId = $shiftsByKode->get($kodeShift);

                if ($shiftId === null) {
                    continue;
                }

                $existingSchedule = ShiftSchedule::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->whereDate('shift_date', $dateStr)
                    ->first();

                if ($existingSchedule !== null) {
                    $existingSchedule->update(['shift_id' => $shiftId]);
                } else {
                    ShiftSchedule::query()->create([
                        'pegawai_id' => $pegawai->id,
                        'shift_date' => $dateStr,
                        'shift_id' => $shiftId,
                    ]);
                }
            }
        }
    }

    private function resolveOrCreateSatpamPegawai(
        string $nama,
        string $username,
        string $email,
        ?string $roleId,
        ?string $jabatanId,
        ?string $unitId,
    ): Pegawai {
        $existingPegawai = Pegawai::query()
            ->where('nama', $nama)
            ->orWhere('email', $email)
            ->first();

        if ($existingPegawai !== null) {
            if ($existingPegawai->shift_tim !== 'SATPAM') {
                $existingPegawai->update(['shift_tim' => 'SATPAM']);
            }

            return $existingPegawai;
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $nama,
                'username' => $username,
                'password' => Hash::make('password'),
                'role_id' => $roleId,
                'email_verified_at' => now(self::TIMEZONE),
            ],
        );

        return Pegawai::query()->create([
            'user_id' => $user->id,
            'jabatan_id' => $jabatanId,
            'unit_id' => $unitId,
            'shift_tim' => 'SATPAM',
            'nama' => $nama,
            'jenis_kelamin' => true,
            'status_kepegawaian' => 'BLUD',
            'email' => $email,
        ]);
    }
}
