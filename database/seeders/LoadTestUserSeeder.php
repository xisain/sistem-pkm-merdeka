<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Master\Jabatan;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LoadTestUserSeeder extends Seeder
{
    public const int USER_COUNT = 50;

    public const string EMAIL_PREFIX = 'loadtest';

    public const string EMAIL_DOMAIN = 'pkm-merdeka.go.id';

    public const string DEFAULT_PASSWORD = 'password';

    /**
     * Seed 50 concurrent load-test users and their linked pegawai profiles.
     */
    public function run(): void
    {
        if (Role::query()->doesntExist()) {
            $this->call(RoleSeeders::class);
        }

        if (Jabatan::query()->doesntExist()) {
            $this->call(JabatanSeeders::class);
        }

        if (Unit::query()->doesntExist()) {
            $this->call(UnitSeeders::class);
        }

        if (Lokasi::query()->doesntExist()) {
            $this->call(LokasiSeeders::class);
        }

        $rolesBySlug = Role::query()->pluck('id', 'slug');
        $jabatanIds = Jabatan::query()->orderBy('nama_jabatan')->pluck('id')->values();
        $unitIds = Unit::query()->orderBy('nama_unit')->pluck('id')->values();
        $defaultPassword = Hash::make(self::DEFAULT_PASSWORD);
        $loadTestUserIds = [];

        for ($index = 1; $index <= self::USER_COUNT; $index++) {
            $padded = str_pad((string) $index, 2, '0', STR_PAD_LEFT);
            $email = sprintf('%s%s@%s', self::EMAIL_PREFIX, $padded, self::EMAIL_DOMAIN);
            $roleSlug = $this->resolveRoleSlug($index);
            $nama = sprintf('Pegawai Load Test %s', $padded);
            $nip = sprintf('19950101202501%04d', $index);
            $nik = sprintf('167199010195%04d', $index);
            $nomorHp = sprintf('08127199%04d', $index);

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $nama,
                    'username' => sprintf('%s%s', self::EMAIL_PREFIX, $padded),
                    'password' => $defaultPassword,
                    'role_id' => $rolesBySlug[$roleSlug] ?? null,
                    'email_verified_at' => now(),
                ]
            );

            $loadTestUserIds[] = $user->id;

            Pegawai::updateOrCreate(
                ['nip' => $nip],
                [
                    'user_id' => $user->id,
                    'jabatan_id' => $jabatanIds->isNotEmpty() ? $jabatanIds[($index - 1) % $jabatanIds->count()] : null,
                    'unit_id' => $unitIds->isNotEmpty() ? $unitIds[($index - 1) % $unitIds->count()] : null,
                    'nama' => $nama,
                    'jenis_kelamin' => $index % 2 === 1,
                    'nik' => $nik,
                    'tempat' => 'Bogor',
                    'tanggal_lahir' => sprintf('199%d-%02d-%02d', $index % 10, (($index - 1) % 12) + 1, (($index - 1) % 28) + 1),
                    'status_perkawinan' => $index % 3 === 0 ? 'Belum Kawin' : 'Kawin',
                    'agama' => 'Islam',
                    'status_kepegawaian' => $index % 2 === 0 ? 'PPPK' : 'PNS',
                    'golongan_ruang' => $index % 2 === 0 ? 'IX' : 'III/a',
                    'tmt_golongan' => '2024-01-01',
                    'masa_kerja_tahun' => ($index % 10) + 1,
                    'masa_kerja_bulan' => $index % 12,
                    'pendidikan' => 'S1 Kesehatan Masyarakat',
                    'nama_sekolah' => 'Universitas Indonesia',
                    'tahun_lulus' => 2018 + ($index % 5),
                    'nomor_ijazah' => sprintf('LOADTEST/IJZ/2025/%04d', $index),
                    'wajib_str' => false,
                    'str_nomor' => null,
                    'str_seumur_hidup' => false,
                    'str_periode' => null,
                    'str_kadaluarsa' => null,
                    'sip_nomor' => null,
                    'sip_periode' => null,
                    'sip_kadaluarsa' => null,
                    'email' => $email,
                    'nomor_hp' => $nomorHp,
                ]
            );
        }

        // Reset today's attendance for load-test accounts so JMeter can be re-run on the same day.
        Absensi::query()
            ->whereIn('user_id', $loadTestUserIds)
            ->whereDate('tanggal', now('Asia/Jakarta')->toDateString())
            ->delete();
    }

    /**
     * Map user sequence number to a role slug matching tests/jmeter/accounts-50.csv.
     */
    private function resolveRoleSlug(int $index): string
    {
        return match ($index) {
            1 => 'kapus',
            2 => 'kepala_tu',
            3 => 'admin',
            4 => 'programmer',
            default => 'pegawai',
        };
    }
}
