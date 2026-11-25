<?php

namespace Tests\Feature;

use App\Models\Master\Pegawai;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterSeeders;
use Database\Seeders\PegawaiSeeders;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_seeders_populate_all_master_tables_idempotently(): void
    {
        $this->seed([RoleSeeders::class, MasterSeeders::class]);
        $this->seed([RoleSeeders::class, MasterSeeders::class]);

        $this->assertDatabaseCount('role', 5);
        $this->assertDatabaseCount('master_jabatan', 30);
        $this->assertDatabaseCount('master_unit', 5);
        $this->assertDatabaseCount('master_lokasi', 4);
        $this->assertDatabaseCount('master_pegawai', 11);

        $expectedLokasis = [
            'Merdeka Bogor',
            'Cimanggu Kecil',
            'Sindang Sari',
            'Panaragan',
        ];

        foreach ($expectedLokasis as $lokasi) {
            $this->assertDatabaseHas('master_lokasi', [
                'nama_lokasi' => $lokasi,
            ]);
        }

        $expectedKlasters = [
            'Klaster 1 - Manajemen',
            'Klaster 2 - Ibu dan Anak',
            'Klaster 3 - Usia Dewasa dan Lansia',
            'Klaster 4 - Penanggulangan Penyakit Menular',
            'Klaster 5 - Lintas Bidang',
        ];

        foreach ($expectedKlasters as $klaster) {
            $this->assertDatabaseHas('master_unit', [
                'nama_unit' => $klaster,
                'is_active' => true,
            ]);
        }

        $kepalaPuskesmas = Pegawai::query()
            ->where('nip', '197804122005011004')
            ->firstOrFail();

        $this->assertSame('dr. H. Ahmad Fauzi, M.Kes', $kepalaPuskesmas->nama);
        $this->assertSame('Dokter Ahli Madya', $kepalaPuskesmas->jabatan?->nama_jabatan);
        $this->assertSame('Klaster 1 - Manajemen', $kepalaPuskesmas->unit?->nama_unit);
        $this->assertSame('kapus', $kepalaPuskesmas->user?->role?->slug);
        $this->assertSame(true, $kepalaPuskesmas->wajib_str);
        $this->assertSame(true, $kepalaPuskesmas->str_seumur_hidup);
    }

    public function test_pegawai_seeder_runs_standalone_and_populates_dependencies(): void
    {
        $this->seed(PegawaiSeeders::class);

        $this->assertDatabaseCount('master_unit', 5);
        $this->assertDatabaseCount('master_pegawai', 11);
        $this->assertDatabaseHas('master_pegawai', [
            'email' => 'dian.novitasari@pkm-merdeka.go.id',
            'wajib_str' => true,
        ]);
        $this->assertDatabaseHas('master_pegawai', [
            'email' => 'rina.marlina@pkm-merdeka.go.id',
            'wajib_str' => false,
            'str_nomor' => null,
        ]);
    }

    public function test_database_seeder_runs_repeatedly_without_duplicate_records(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 12);
        $this->assertDatabaseCount('master_unit', 5);
        $this->assertDatabaseCount('master_pegawai', 11);
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);
    }
}
