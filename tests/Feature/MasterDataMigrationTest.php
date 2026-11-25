<?php

namespace Tests\Feature;

use App\Models\Master\Jabatan;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\User;
use Database\Seeders\JabatanSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_pegawai_with_master_relations_and_casts_attributes(): void
    {
        $user = User::factory()->create();
        $jabatan = Jabatan::create([
            'nama_jabatan' => 'Dokter Ahli Pertama',
            'jenis_jabatan' => 'Fungsional',
        ]);
        $unit = Unit::create([
            'nama_unit' => 'Poli Umum',
            'is_active' => true,
        ]);
        $lokasi = Lokasi::create([
            'nama_lokasi' => 'Puskesmas Induk Merdeka',
            'alamat' => 'Jl. Merdeka No. 1',
        ]);

        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'nama' => 'dr. Budi Santoso',
            'jenis_kelamin' => true,
            'nip' => '199001012020121001',
            'status_kepegawaian' => 'PNS',
            'pendidikan' => 'S1 Kedokteran',
            'agama' => 'Islam',
            'tempat' => 'Palembang',
            'tanggal_lahir' => '1990-01-01',
            'str_nomor' => 'STR-123456',
            'str_seumur_hidup' => true,
            'str_periode' => '2024-01-01',
            'str_kadaluarsa' => '2029-01-01',
            'sip_nomor' => 'SIP-654321',
            'sip_periode' => '2024-01-01',
            'sip_kadaluarsa' => '2029-01-01',
            'email' => 'budi@pkm-merdeka.test',
            'nomor_hp' => '081234567890',
        ])->fresh();

        $this->assertModelExists($lokasi);
        $this->assertModelExists($pegawai);

        $this->assertSame($user->id, $pegawai->user->id);
        $this->assertSame($jabatan->id, $pegawai->jabatan->id);
        $this->assertSame($unit->id, $pegawai->unit->id);
        $this->assertSame(1, $jabatan->pegawai()->count());
        $this->assertSame(1, $unit->pegawai()->count());

        $this->assertSame(true, $unit->fresh()->is_active);
        $this->assertSame(true, $pegawai->jenis_kelamin);
        $this->assertSame(true, $pegawai->str_seumur_hidup);
        $this->assertSame('1990-01-01', $pegawai->tanggal_lahir->toDateString());
        $this->assertSame('2029-01-01', $pegawai->sip_kadaluarsa->toDateString());
    }

    public function test_nullifies_foreign_keys_on_pegawai_when_parent_records_are_deleted(): void
    {
        $user = User::factory()->create();
        $jabatan = Jabatan::create([
            'nama_jabatan' => 'Bidan Terampil',
            'jenis_jabatan' => 'Fungsional',
        ]);
        $unit = Unit::create([
            'nama_unit' => 'Poli KIA',
            'is_active' => true,
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'nama' => 'Siti Aminah, A.Md.Keb',
        ]);

        $user->delete();
        $jabatan->delete();
        $unit->delete();

        $freshPegawai = $pegawai->fresh();
        $this->assertNull($freshPegawai->user_id);
        $this->assertNull($freshPegawai->jabatan_id);
        $this->assertNull($freshPegawai->unit_id);
    }

    public function test_jabatan_seeder_populates_master_jabatan_idempotently(): void
    {
        $this->seed(JabatanSeeders::class);
        $this->seed(JabatanSeeders::class);

        $this->assertDatabaseCount('master_jabatan', 30);
        $this->assertDatabaseHas('master_jabatan', [
            'nama_jabatan' => 'Kasubag Tata Usaha',
            'jenis_jabatan' => 'Struktural',
        ]);
    }
}
