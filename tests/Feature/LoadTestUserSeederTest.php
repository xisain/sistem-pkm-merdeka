<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\User;
use Database\Seeders\LoadTestUserSeeder;
use Database\Seeders\PegawaiSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoadTestUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_load_test_user_seeder_creates_50_concurrent_users_idempotently(): void
    {
        $this->seed(LoadTestUserSeeder::class);
        $this->seed(LoadTestUserSeeder::class);

        $this->assertDatabaseCount('role', 5);
        $this->assertDatabaseCount('master_jabatan', 30);
        $this->assertDatabaseCount('master_unit', 5);
        $this->assertDatabaseCount('master_lokasi', 4);
        $this->assertDatabaseCount('users', LoadTestUserSeeder::USER_COUNT);
        $this->assertDatabaseCount('master_pegawai', LoadTestUserSeeder::USER_COUNT);

        $firstUser = User::query()
            ->with(['role', 'pegawai'])
            ->where('email', 'loadtest01@pkm-merdeka.go.id')
            ->firstOrFail();

        $lastUser = User::query()
            ->with(['role', 'pegawai'])
            ->where('email', 'loadtest50@pkm-merdeka.go.id')
            ->firstOrFail();

        $this->assertSame('kapus', $firstUser->role?->slug);
        $this->assertTrue(Hash::check(LoadTestUserSeeder::DEFAULT_PASSWORD, $firstUser->password));
        $this->assertNotNull($firstUser->pegawai);
        $this->assertNotNull($firstUser->pegawai->jabatan_id);
        $this->assertNotNull($firstUser->pegawai->unit_id);

        $this->assertSame('pegawai', $lastUser->role?->slug);
        $this->assertTrue(Hash::check(LoadTestUserSeeder::DEFAULT_PASSWORD, $lastUser->password));
        $this->assertNotNull($lastUser->pegawai);
    }

    public function test_load_test_user_seeder_resets_todays_absensi_for_load_test_users_only(): void
    {
        $this->seed([PegawaiSeeders::class, LoadTestUserSeeder::class]);

        $today = now('Asia/Jakarta')->toDateString();
        $lokasi = Lokasi::query()->firstOrFail();

        $regularUser = User::query()->where('email', 'siti.rahmawati@pkm-merdeka.go.id')->firstOrFail();
        $regularPegawai = Pegawai::query()->where('user_id', $regularUser->id)->firstOrFail();

        $loadTestUser = User::query()->where('email', 'loadtest01@pkm-merdeka.go.id')->firstOrFail();
        $loadTestPegawai = Pegawai::query()->where('user_id', $loadTestUser->id)->firstOrFail();

        Absensi::create([
            'user_id' => $regularUser->id,
            'pegawai_id' => $regularPegawai->id,
            'lokasi_masuk_id' => $lokasi->id,
            'tanggal' => $today,
            'jam_masuk' => '07:30:00',
            'status' => 'Hadir',
        ]);

        Absensi::create([
            'user_id' => $loadTestUser->id,
            'pegawai_id' => $loadTestPegawai->id,
            'lokasi_masuk_id' => $lokasi->id,
            'tanggal' => $today,
            'jam_masuk' => '07:35:00',
            'status' => 'Hadir',
        ]);

        $this->seed(LoadTestUserSeeder::class);

        $this->assertTrue(
            Absensi::query()
                ->where('user_id', $regularUser->id)
                ->whereDate('tanggal', $today)
                ->exists()
        );

        $this->assertFalse(
            Absensi::query()
                ->where('user_id', $loadTestUser->id)
                ->whereDate('tanggal', $today)
                ->exists()
        );
    }

    public function test_jmeter_accounts_50_csv_matches_seeded_load_test_users(): void
    {
        $this->seed(LoadTestUserSeeder::class);

        $csvPath = base_path('tests/jmeter/accounts-50.csv');
        $this->assertFileExists($csvPath);

        $rows = array_values(array_filter(
            array_map('str_getcsv', file($csvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []),
            static fn (array $row): bool => $row !== [null]
        ));

        $header = array_shift($rows);
        $this->assertSame(['email', 'password', 'role', 'latitude', 'longitude', 'accuracy'], $header);
        $this->assertCount(LoadTestUserSeeder::USER_COUNT, $rows);

        $usersByEmail = User::query()
            ->with('role')
            ->get()
            ->keyBy('email');

        foreach ($rows as $row) {
            [$email, $password, $role] = $row;
            $user = $usersByEmail->get($email);

            $this->assertNotNull($user, "User {$email} from accounts-50.csv was not seeded.");
            $this->assertSame($role, $user->role?->slug);
            $this->assertSame(LoadTestUserSeeder::DEFAULT_PASSWORD, $password);
        }
    }
}
