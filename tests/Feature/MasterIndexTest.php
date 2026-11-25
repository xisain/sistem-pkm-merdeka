<?php

namespace Tests\Feature;

use App\Models\Master\Jabatan;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterIndexTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $role = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['nama' => 'administrator', 'tugas' => 'Administrator sistem']
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function resolveRouteName(string $base): string
    {
        return "admin.{$base}";
    }

    public function test_renders_pegawai_index_and_filters_by_search_and_status_kepegawaian(): void
    {
        $user = $this->createAdminUser();
        $jabatan = Jabatan::create([
            'nama_jabatan' => 'Dokter Ahli Pertama',
            'jenis_jabatan' => 'Fungsional',
        ]);
        $unit = Unit::create([
            'nama_unit' => 'Klaster 3 - Usia Dewasa dan Lansia',
            'is_active' => true,
        ]);

        Pegawai::create([
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'nama' => 'dr. Siti Rahmawati',
            'nip' => '199205182019032011',
            'status_kepegawaian' => 'PNS',
            'wajib_str' => true,
            'str_nomor' => '1621100123187420',
            'str_seumur_hidup' => true,
        ]);

        Pegawai::create([
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'nama' => 'M. Ilham Saputra, S.Kom',
            'nip' => '199806142024011001',
            'status_kepegawaian' => 'BLUD',
            'wajib_str' => false,
        ]);

        $response = $this->actingAs($user)->get(route($this->resolveRouteName('pegawai.index'), [
            'search' => 'Siti',
            'status_kepegawaian' => 'PNS',
        ]));

        $response->assertOk();
        $response->assertSeeText('dr. Siti Rahmawati');
        $response->assertSeeText('Dokter Ahli Pertama');
        $response->assertSeeText('Klaster 3 - Usia Dewasa dan Lansia');
        $response->assertSeeText('STR Seumur Hidup');
        $response->assertDontSeeText('M. Ilham Saputra, S.Kom');
    }

    public function test_renders_unit_index_with_pegawai_count_and_filters_by_status(): void
    {
        $user = $this->createAdminUser();
        $activeUnit = Unit::create([
            'nama_unit' => 'Klaster 5 - Lintas Bidang',
            'is_active' => true,
        ]);
        Unit::create([
            'nama_unit' => 'Unit Nonaktif Lama',
            'is_active' => false,
        ]);
        Pegawai::create([
            'unit_id' => $activeUnit->id,
            'nama' => 'Dian Novitasari, A.Md.AK',
        ]);

        $response = $this->actingAs($user)->get(route($this->resolveRouteName('unit.index'), ['status' => '1']));

        $response->assertOk();
        $response->assertSeeText('Klaster 5 - Lintas Bidang');
        $response->assertSeeText('1 Pegawai');
        $response->assertDontSeeText('Unit Nonaktif Lama');
    }

    public function test_renders_jabatan_index_and_filters_by_jenis_jabatan(): void
    {
        $user = $this->createAdminUser();
        Jabatan::create([
            'nama_jabatan' => 'Kasubag Tata Usaha',
            'jenis_jabatan' => 'Struktural',
        ]);
        Jabatan::create([
            'nama_jabatan' => 'Bidan Penyelia',
            'jenis_jabatan' => 'Fungsional',
        ]);

        $response = $this->actingAs($user)->get(route($this->resolveRouteName('jabatan.index'), ['jenis_jabatan' => 'Struktural']));

        $response->assertOk();
        $response->assertSeeText('Kasubag Tata Usaha');
        $response->assertDontSeeText('Bidan Penyelia');
    }

    public function test_renders_lokasi_index_and_filters_by_search(): void
    {
        $user = $this->createAdminUser();
        Lokasi::create([
            'nama_lokasi' => 'Merdeka Bogor',
            'alamat' => 'Jl. Merdeka, Kec. Bogor Tengah, Kota Bogor',
        ]);
        Lokasi::create([
            'nama_lokasi' => 'Panaragan',
            'alamat' => 'Kel. Panaragan, Kec. Bogor Tengah, Kota Bogor',
        ]);

        $response = $this->actingAs($user)->get(route($this->resolveRouteName('lokasi.index'), ['search' => 'Merdeka']));

        $response->assertOk();
        $response->assertSeeText('Merdeka Bogor');
        $response->assertDontSeeText('Panaragan');
    }

    public function test_deletes_lokasi_record_and_redirects_with_flash_message(): void
    {
        $user = $this->createAdminUser();
        $lokasi = Lokasi::create([
            'nama_lokasi' => 'Cimanggu Kecil',
            'alamat' => 'Cimanggu Kecil, Kec. Bogor Tengah, Kota Bogor',
        ]);

        $response = $this->actingAs($user)->delete(route($this->resolveRouteName('lokasi.destroy'), $lokasi));

        $response->assertRedirect(route($this->resolveRouteName('lokasi.index')));
        $response->assertSessionHas('success', 'Data lokasi berhasil dihapus.');
        $this->assertDatabaseMissing('master_lokasi', ['id' => $lokasi->id]);
    }
}
