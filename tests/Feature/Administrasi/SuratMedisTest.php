<?php

namespace Tests\Feature\Administrasi;

use App\Enums\Administrasi\JenisSuratMedis;
use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\Administrasi\SuratMedis;
use App\Models\Audit\ActivityAuditLog;
use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuratMedisTest extends TestCase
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
        $this->get(route('admin.administrasi.surat-medis.index'))
            ->assertRedirect(route('login'));
    }

    public function test_unauthorized_roles_cannot_access_surat_medis_and_do_not_see_sidebar_link(): void
    {
        $surat = SuratMedis::factory()->sehat()->create();

        foreach ([
            ['pegawai', 'Pegawai', 'pegawai.dashboard'],
            ['programmer', 'Programmer', 'programmer.dashboard'],
        ] as [$slug, $nama, $dashboardRoute]) {
            $user = $this->createUserWithRole($slug, $nama);

            $this->actingAs($user)
                ->get(route($dashboardRoute))
                ->assertOk()
                ->assertDontSeeText('Surat Sehat & Sakit');

            $this->actingAs($user)
                ->get(route('administrasi.surat-medis.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('administrasi.surat-medis.create'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('administrasi.surat-medis.store'), [])
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('administrasi.surat-medis.print', $surat))
                ->assertForbidden();

            $this->actingAs($user)
                ->delete(route('administrasi.surat-medis.destroy', $surat))
                ->assertForbidden();
        }
    }

    public function test_admin_kapus_and_kepala_tu_can_access_index_and_see_sidebar_link(): void
    {
        foreach ([
            ['admin', 'Administrator', 'admin.'],
            ['kapus', 'Kepala Puskesmas', 'kepala-puskesmas.'],
            ['kepala_tu', 'Kepala TU', 'kepala-tu.'],
        ] as [$slug, $nama, $prefix]) {
            $actor = $this->createUserWithRole($slug, $nama);

            $this->actingAs($actor)
                ->get(route("{$prefix}administrasi.surat-medis.index"))
                ->assertOk()
                ->assertSeeText('Generator Surat Sehat & Surat Sakit')
                ->assertSeeText('Surat Sehat & Sakit');
        }
    }

    public function test_admin_can_create_surat_sehat_with_auto_number_dokter_autofill_and_audit_log(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');
        $jabatan = Jabatan::query()->create(['nama_jabatan' => 'Dokter Umum', 'jenis_jabatan' => 'Fungsional']);
        $unit = Unit::query()->create(['nama_unit' => 'Poli Umum', 'is_active' => true]);
        $dokter = Pegawai::query()->create([
            'jabatan_id' => $jabatan->id,
            'unit_id' => $unit->id,
            'nama' => 'dr. Anisa Putri',
            'jenis_kelamin' => false,
            'nip' => '199001012019032001',
            'sip_nomor' => '446/009/SIP-DU/2026',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.administrasi.surat-medis.store'), [
            'jenis' => 'sehat',
            'tanggal_surat' => '2026-12-30',
            'nama_pasien' => 'Budi Santoso',
            'nik' => '3271011234567890',
            'tempat_lahir' => 'Bogor',
            'tanggal_lahir' => '1996-06-15',
            'jenis_kelamin' => 'L',
            'pekerjaan' => 'Karyawan Swasta',
            'alamat' => 'Jl. Merdeka No. 12, Kota Bogor',
            'tinggi_badan' => 172,
            'berat_badan' => 68.5,
            'tekanan_darah' => '120/80 mmHg',
            'nadi' => 78,
            'suhu_tubuh' => 36.6,
            'golongan_darah' => 'O',
            'buta_warna' => 'Tidak Buta Warna',
            'keperluan' => 'Melamar Pekerjaan',
            'hasil_pemeriksaan' => 'SEHAT',
            'dokter_pegawai_id' => $dokter->id,
            'action' => 'save_and_print',
        ]);

        $surat = SuratMedis::query()->where('nama_pasien', 'Budi Santoso')->firstOrFail();

        $response->assertRedirect(route('admin.administrasi.surat-medis.print', $surat));
        $this->assertSame(JenisSuratMedis::Sehat, $surat->jenis);
        $this->assertSame('440/001/SKS/PKM-MDK/XII/2026', $surat->nomor_surat);
        $this->assertSame(30, $surat->umur);
        $this->assertSame('dr. Anisa Putri', $surat->nama_dokter);
        $this->assertSame('199001012019032001', $surat->nip_dokter);
        $this->assertSame('446/009/SIP-DU/2026', $surat->sip_dokter);
        $this->assertSame('Dokter Umum', $surat->jabatan_dokter);

        $this->assertDatabaseHas('activity_audit_log', [
            'actor_user_id' => $admin->id,
            'modul' => ModulAuditAktivitas::Administrasi->value,
            'aksi' => AksiAuditAktivitas::Create->value,
            'subject_id' => $surat->id,
            'subject_label' => '440/001/SKS/PKM-MDK/XII/2026',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.administrasi.surat-medis.print', $surat))
            ->assertOk()
            ->assertSeeText('SURAT KETERANGAN SEHAT')
            ->assertSeeText('440/001/SKS/PKM-MDK/XII/2026')
            ->assertSeeText('Budi Santoso')
            ->assertSeeText('Melamar Pekerjaan')
            ->assertSeeText('dr. Anisa Putri');
    }

    public function test_admin_can_create_surat_sakit_with_auto_calculated_end_date_and_terbilang(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        $response = $this->actingAs($admin)->post(route('admin.administrasi.surat-medis.store'), [
            'jenis' => 'sakit',
            'tanggal_surat' => '2026-12-30',
            'nama_pasien' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
            'umur' => 27,
            'alamat' => 'Jl. Pajajaran No. 88, Bogor',
            'lama_istirahat_hari' => 3,
            'tanggal_mulai_istirahat' => '2026-12-30',
            'diagnosis' => 'Demam / ISPA',
            'nama_dokter' => 'dr. Hendra Wijaya',
            'sip_dokter' => '446/210/SIP-DU/2026',
            'action' => 'save',
        ]);

        $response->assertRedirect(route('admin.administrasi.surat-medis.index'));

        $surat = SuratMedis::query()->where('nama_pasien', 'Siti Aminah')->firstOrFail();

        $this->assertSame(JenisSuratMedis::Sakit, $surat->jenis);
        $this->assertSame('440/001/SKT/PKM-MDK/XII/2026', $surat->nomor_surat);
        $this->assertSame('2027-01-01', $surat->tanggal_selesai_istirahat?->toDateString());
        $this->assertSame('3 (tiga) hari', $surat->lamaIstirahatTerbilang());

        $this->actingAs($admin)
            ->get(route('admin.administrasi.surat-medis.print', ['suratMedis' => $surat, 'paper' => 'f4']))
            ->assertOk()
            ->assertSeeText('SURAT KETERANGAN SAKIT')
            ->assertSeeText('3 (tiga) hari')
            ->assertSeeText('Demam / ISPA')
            ->assertSeeText('dr. Hendra Wijaya');
    }

    public function test_sequential_numbering_increments_per_jenis_and_year(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        SuratMedis::factory()->sehat()->create([
            'nomor_surat' => '440/001/SKS/PKM-MDK/XII/2026',
            'nomor_urut' => 1,
            'tahun' => 2026,
            'bulan' => 12,
        ]);

        $this->actingAs($admin)->post(route('admin.administrasi.surat-medis.store'), [
            'jenis' => 'sehat',
            'tanggal_surat' => '2026-12-30',
            'nama_pasien' => 'Pasien Kedua',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bogor',
            'keperluan' => 'Pendaftaran Kuliah',
            'nama_dokter' => 'dr. Rina',
        ])->assertRedirect();

        $this->assertDatabaseHas('surat_medis', [
            'nama_pasien' => 'Pasien Kedua',
            'nomor_surat' => '440/002/SKS/PKM-MDK/XII/2026',
            'nomor_urut' => 2,
        ]);
    }

    public function test_validation_enforces_required_fields_per_jenis(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');

        // Surat sehat requires keperluan
        $this->actingAs($admin)
            ->post(route('admin.administrasi.surat-medis.store'), [
                'jenis' => 'sehat',
                'tanggal_surat' => '2026-12-30',
                'nama_pasien' => 'Pasien Uji',
                'jenis_kelamin' => 'L',
                'alamat' => 'Bogor',
                'nama_dokter' => 'dr. Uji',
            ])
            ->assertSessionHasErrors(['keperluan']);

        // Surat sakit requires lama_istirahat_hari and tanggal_mulai_istirahat
        $this->actingAs($admin)
            ->post(route('admin.administrasi.surat-medis.store'), [
                'jenis' => 'sakit',
                'tanggal_surat' => '2026-12-30',
                'nama_pasien' => 'Pasien Sakit',
                'jenis_kelamin' => 'P',
                'alamat' => 'Bogor',
                'nama_dokter' => 'dr. Uji',
            ])
            ->assertSessionHasErrors(['lama_istirahat_hari', 'tanggal_mulai_istirahat']);
    }

    public function test_admin_can_filter_update_and_delete_surat_medis(): void
    {
        $admin = $this->createUserWithRole('admin', 'Administrator');
        $sehat = SuratMedis::factory()->sehat()->create([
            'nama_pasien' => 'Andi Pratama',
            'keperluan' => 'Melamar Kerja',
        ]);
        $sakit = SuratMedis::factory()->sakit()->create([
            'nama_pasien' => 'Dewi Lestari',
        ]);

        // Filter by jenis=sehat & q
        $this->actingAs($admin)
            ->get(route('admin.administrasi.surat-medis.index', ['jenis' => 'sehat', 'q' => 'Andi']))
            ->assertOk()
            ->assertSeeText('Andi Pratama')
            ->assertDontSeeText('Dewi Lestari');

        // Update
        $this->actingAs($admin)
            ->put(route('admin.administrasi.surat-medis.update', $sehat), [
                'jenis' => 'sehat',
                'nomor_surat' => $sehat->nomor_surat,
                'tanggal_surat' => $sehat->tanggal_surat->toDateString(),
                'nama_pasien' => 'Andi Pratama Putra',
                'jenis_kelamin' => 'L',
                'alamat' => $sehat->alamat,
                'keperluan' => 'Pembuatan SIM A',
                'hasil_pemeriksaan' => 'SEHAT',
                'nama_dokter' => $sehat->nama_dokter,
            ])
            ->assertRedirect(route('admin.administrasi.surat-medis.index'));

        $this->assertDatabaseHas('surat_medis', [
            'id' => $sehat->id,
            'nama_pasien' => 'Andi Pratama Putra',
            'keperluan' => 'Pembuatan SIM A',
        ]);

        $this->assertSame(
            1,
            ActivityAuditLog::query()
                ->where('modul', ModulAuditAktivitas::Administrasi->value)
                ->where('aksi', AksiAuditAktivitas::Update->value)
                ->where('subject_id', $sehat->id)
                ->count()
        );

        // Delete
        $this->actingAs($admin)
            ->delete(route('admin.administrasi.surat-medis.destroy', $sakit))
            ->assertRedirect(route('admin.administrasi.surat-medis.index'));

        $this->assertDatabaseMissing('surat_medis', ['id' => $sakit->id]);
        $this->assertDatabaseHas('activity_audit_log', [
            'modul' => ModulAuditAktivitas::Administrasi->value,
            'aksi' => AksiAuditAktivitas::Delete->value,
            'subject_id' => $sakit->id,
        ]);
    }
}
