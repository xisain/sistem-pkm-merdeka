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

class MasterFormTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $slug, string $nama): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['nama' => $nama, 'tugas' => "Role {$nama}"]
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function createAdminUser(): User
    {
        return $this->createUserWithRole('admin', 'administrator');
    }

    public function test_jabatan_create_store_edit_and_update_flow(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)
            ->get(route('admin.jabatan.create'))
            ->assertOk()
            ->assertSeeText('Tambah Jabatan Baru')
            ->assertSee('name="nama_jabatan"', false)
            ->assertSee('name="jenis_jabatan"', false);

        $this->actingAs($user)
            ->post(route('admin.jabatan.store'), [
                'nama_jabatan' => 'Perawat Mahir',
                'jenis_jabatan' => 'Fungsional',
            ])
            ->assertRedirect(route('admin.jabatan.index'))
            ->assertSessionHas('success', 'Data jabatan berhasil ditambahkan.');

        $jabatan = Jabatan::query()->where('nama_jabatan', 'Perawat Mahir')->firstOrFail();
        $this->assertSame('Fungsional', $jabatan->jenis_jabatan);

        $this->actingAs($user)
            ->get(route('admin.jabatan.edit', $jabatan))
            ->assertOk()
            ->assertSeeText('Ubah Jabatan')
            ->assertSee('Perawat Mahir');

        $this->actingAs($user)
            ->put(route('admin.jabatan.update', $jabatan), [
                'nama_jabatan' => 'Perawat Penyelia',
                'jenis_jabatan' => 'Struktural',
            ])
            ->assertRedirect(route('admin.jabatan.index'))
            ->assertSessionHas('success', 'Data jabatan berhasil diperbarui.');

        $this->assertDatabaseHas('master_jabatan', [
            'id' => $jabatan->id,
            'nama_jabatan' => 'Perawat Penyelia',
            'jenis_jabatan' => 'Struktural',
        ]);
    }

    public function test_jabatan_validation_rejects_missing_name_and_invalid_jenis(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)
            ->post(route('admin.jabatan.store'), [
                'nama_jabatan' => '',
                'jenis_jabatan' => 'TidakValid',
            ])
            ->assertSessionHasErrors(['nama_jabatan', 'jenis_jabatan']);
    }

    public function test_unit_create_store_edit_and_update_flow(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)
            ->get(route('admin.unit.create'))
            ->assertOk()
            ->assertSeeText('Tambah Unit Baru')
            ->assertSee('name="nama_unit"', false)
            ->assertSee('name="is_active"', false);

        $this->actingAs($user)
            ->post(route('admin.unit.store'), [
                'nama_unit' => 'Klaster 1 - Manajemen',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.unit.index'))
            ->assertSessionHas('success', 'Data unit berhasil ditambahkan.');

        $unit = Unit::query()->where('nama_unit', 'Klaster 1 - Manajemen')->firstOrFail();
        $this->assertTrue($unit->is_active);

        $this->actingAs($user)
            ->get(route('admin.unit.edit', $unit))
            ->assertOk()
            ->assertSeeText('Ubah Unit')
            ->assertSee('Klaster 1 - Manajemen');

        $this->actingAs($user)
            ->put(route('admin.unit.update', $unit), [
                'nama_unit' => 'Klaster 1 - Manajemen Utama',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.unit.index'))
            ->assertSessionHas('success', 'Data unit berhasil diperbarui.');

        $this->assertDatabaseHas('master_unit', [
            'id' => $unit->id,
            'nama_unit' => 'Klaster 1 - Manajemen Utama',
            'is_active' => false,
        ]);
    }

    public function test_unit_validation_rejects_missing_required_fields(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)
            ->post(route('admin.unit.store'), [
                'nama_unit' => '',
            ])
            ->assertSessionHasErrors(['nama_unit', 'is_active']);
    }

    public function test_lokasi_create_store_edit_and_update_flow(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)
            ->get(route('admin.lokasi.create'))
            ->assertOk()
            ->assertSeeText('Tambah Lokasi Baru')
            ->assertSee('name="nama_lokasi"', false)
            ->assertSee('name="alamat"', false)
            ->assertSee('name="latitude"', false)
            ->assertSee('name="longitude"', false)
            ->assertSee('name="radius_meter"', false);

        $this->actingAs($user)
            ->post(route('admin.lokasi.store'), [
                'nama_lokasi' => 'Puskesmas Merdeka Bogor',
                'alamat' => 'Jl. Merdeka No. 114, Kota Bogor',
                'latitude' => '-6.5971469',
                'longitude' => '106.7949125',
                'radius_meter' => 150,
            ])
            ->assertRedirect(route('admin.lokasi.index'))
            ->assertSessionHas('success', 'Data lokasi berhasil ditambahkan.');

        $lokasi = Lokasi::query()->where('nama_lokasi', 'Puskesmas Merdeka Bogor')->firstOrFail();
        $this->assertSame(150, $lokasi->radius_meter);

        $this->actingAs($user)
            ->get(route('admin.lokasi.edit', $lokasi))
            ->assertOk()
            ->assertSeeText('Ubah Lokasi')
            ->assertSee('Puskesmas Merdeka Bogor');

        $this->actingAs($user)
            ->put(route('admin.lokasi.update', $lokasi), [
                'nama_lokasi' => 'Pustu Panaragan',
                'alamat' => 'Kel. Panaragan, Kota Bogor',
                'latitude' => '-6.5900000',
                'longitude' => '106.7850000',
                'radius_meter' => 100,
            ])
            ->assertRedirect(route('admin.lokasi.index'))
            ->assertSessionHas('success', 'Data lokasi berhasil diperbarui.');

        $this->assertDatabaseHas('master_lokasi', [
            'id' => $lokasi->id,
            'nama_lokasi' => 'Pustu Panaragan',
            'alamat' => 'Kel. Panaragan, Kota Bogor',
            'radius_meter' => 100,
        ]);
    }

    public function test_lokasi_validation_rejects_invalid_coordinates_and_radius(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)
            ->post(route('admin.lokasi.store'), [
                'nama_lokasi' => '',
                'latitude' => 95,
                'longitude' => 200,
                'radius_meter' => 0,
            ])
            ->assertSessionHasErrors(['nama_lokasi', 'latitude', 'longitude', 'radius_meter']);
    }

    public function test_pegawai_store_edit_and_update_flow_with_unique_ignore_and_user_sync(): void
    {
        $admin = $this->createAdminUser();
        Role::firstOrCreate(
            ['slug' => 'pegawai'],
            ['nama' => 'Pegawai', 'tugas' => 'Pegawai puskesmas']
        );

        $jabatan = Jabatan::create([
            'nama_jabatan' => 'Dokter Ahli Pertama',
            'jenis_jabatan' => 'Fungsional',
        ]);
        $unit = Unit::create([
            'nama_unit' => 'Klaster 2 - Ibu dan Anak',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pegawai.store'), [
                'nama' => 'dr. Budi Santoso',
                'nip' => '199001012020011001',
                'nik' => '3271010101900001',
                'jenis_kelamin' => '1',
                'tanggal_lahir' => '1990-01-01',
                'jabatan_id' => $jabatan->id,
                'unit_id' => $unit->id,
                'wajib_str' => '1',
                'str_nomor' => 'STR-001',
                'str_seumur_hidup' => '1',
                'email' => 'budi.santoso@pkm-merdeka.go.id',
                'nomor_hp' => '081234567890',
            ])
            ->assertRedirect(route('admin.pegawai.index'))
            ->assertSessionHas('success', 'Data pegawai dan akun berhasil ditambahkan.');

        $pegawai = Pegawai::query()->where('email', 'budi.santoso@pkm-merdeka.go.id')->firstOrFail();
        $this->assertNotNull($pegawai->user_id);

        $this->actingAs($admin)
            ->get(route('admin.pegawai.edit', $pegawai))
            ->assertOk()
            ->assertSeeText('Ubah Data Pegawai')
            ->assertSee('dr. Budi Santoso')
            ->assertSee('1990-01-01')
            ->assertSee('Dokter Ahli Pertama')
            ->assertSee('Klaster 2 - Ibu dan Anak');

        $this->actingAs($admin)
            ->put(route('admin.pegawai.update', $pegawai), [
                'nama' => 'dr. Budi Santoso, M.Kes',
                'nip' => '199001012020011001',
                'nik' => '3271010101900001',
                'jenis_kelamin' => '1',
                'tanggal_lahir' => '1990-01-01',
                'jabatan_id' => $jabatan->id,
                'unit_id' => $unit->id,
                'wajib_str' => '1',
                'str_nomor' => 'STR-002',
                'str_seumur_hidup' => '0',
                'email' => 'budi.updated@pkm-merdeka.go.id',
                'nomor_hp' => '081299998888',
            ])
            ->assertRedirect(route('admin.pegawai.index'))
            ->assertSessionHas('success', 'Data pegawai berhasil diperbarui.');

        $this->assertDatabaseHas('master_pegawai', [
            'id' => $pegawai->id,
            'nama' => 'dr. Budi Santoso, M.Kes',
            'str_nomor' => 'STR-002',
            'str_seumur_hidup' => false,
            'email' => 'budi.updated@pkm-merdeka.go.id',
            'nomor_hp' => '081299998888',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $pegawai->user_id,
            'name' => 'dr. Budi Santoso, M.Kes',
            'email' => 'budi.updated@pkm-merdeka.go.id',
        ]);
    }

    public function test_pegawai_validation_rejects_missing_required_fields_and_invalid_nik(): void
    {
        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->post(route('admin.pegawai.store'), [
                'nama' => '',
                'email' => '',
                'nik' => '12345',
            ])
            ->assertSessionHasErrors(['nama', 'email', 'nik']);
    }

    public function test_non_admin_user_cannot_access_master_forms(): void
    {
        $pegawai = $this->createUserWithRole('pegawai', 'Pegawai');

        $this->actingAs($pegawai)->get(route('admin.jabatan.create'))->assertForbidden();
        $this->actingAs($pegawai)->get(route('admin.unit.create'))->assertForbidden();
        $this->actingAs($pegawai)->get(route('admin.lokasi.create'))->assertForbidden();
    }

    public function test_pegawai_show_page_renders_employee_details(): void
    {
        $admin = $this->createAdminUser();
        $jabatan = Jabatan::query()->create(['nama_jabatan' => 'Perawat Mahir']);
        $unit = Unit::query()->create(['nama_unit' => 'Klaster 3 - Dewasa dan Lansia', 'is_active' => true]);
        $pegawai = Pegawai::query()->create([
            'nama' => 'Ns. Siti Rahmawati',
            'nip' => '199205122020012002',
            'nik' => '3271015205920002',
            'jenis_kelamin' => false,
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'email' => 'siti.rahmawati@pkm-merdeka.go.id',
            'wajib_str' => true,
            'str_nomor' => 'STR-9988',
            'str_seumur_hidup' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pegawai.show', $pegawai))
            ->assertOk()
            ->assertSeeText('Ns. Siti Rahmawati')
            ->assertSeeText('199205122020012002')
            ->assertSeeText('Perawat Mahir')
            ->assertSeeText('Klaster 3 - Dewasa dan Lansia')
            ->assertSeeText('Seumur Hidup')
            ->assertSee(route('admin.pegawai.edit', $pegawai));
    }

    public function test_kepala_tu_and_kapus_pegawai_create_form_uses_dynamic_role_route_prefix(): void
    {
        $kepalaTu = $this->createUserWithRole('kepala_tu', 'Kepala TU');
        $kapus = $this->createUserWithRole('kapus', 'Kepala Puskesmas');

        $this->actingAs($kepalaTu)
            ->get(route('kepala-tu.pegawai.create'))
            ->assertOk()
            ->assertSee(route('kepala-tu.pegawai.store'))
            ->assertSee(route('kepala-tu.pegawai.index'))
            ->assertDontSee(route('admin.pegawai.store'));

        $this->actingAs($kapus)
            ->get(route('kepala-puskesmas.pegawai.create'))
            ->assertOk()
            ->assertSee(route('kepala-puskesmas.pegawai.store'))
            ->assertSee(route('kepala-puskesmas.pegawai.index'))
            ->assertDontSee(route('admin.pegawai.store'));
    }
}
