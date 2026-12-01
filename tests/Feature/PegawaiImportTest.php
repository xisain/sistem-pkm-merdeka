<?php

namespace Tests\Feature;

use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\User;
use App\Services\Master\PegawaiImportService;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PegawaiImportTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $this->seed(RoleSeeders::class);
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        return User::factory()->create([
            'username' => 'admin.tester',
            'role_id' => $adminRole->id,
        ]);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function makeCsvUpload(array $rows, string $delimiter = ',', bool $withBom = false): UploadedFile
    {
        $handle = fopen('php://temp', 'r+');

        if ($withBom) {
            fwrite($handle, "\xEF\xBB\xBF");
        }

        foreach ($rows as $row) {
            fputcsv($handle, $row, $delimiter);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return UploadedFile::fake()->createWithContent('pegawai.csv', $content === false ? '' : $content);
    }

    public function test_admin_can_download_pegawai_csv_template_with_utf8_bom_and_expected_headers(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->get(route('admin.pegawai.import.template'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'template-import-pegawai.csv',
            (string) $response->headers->get('Content-Disposition')
        );

        $content = $response->getContent();
        $this->assertNotFalse($content);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $stripped = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split('/\r\n|\n|\r/', trim($stripped));
        $this->assertIsArray($lines);
        $this->assertGreaterThanOrEqual(2, count($lines));

        $header = str_getcsv($lines[0]);
        $this->assertSame(PegawaiImportService::HEADERS, $header);
    }

    public function test_admin_can_import_comma_delimited_csv_creating_pegawai_and_loginable_user_accounts(): void
    {
        $admin = $this->createAdminUser();

        $jabatan = Jabatan::create([
            'nama_jabatan' => 'Dokter Ahli Pertama',
            'jenis_jabatan' => 'Fungsional',
        ]);
        $unit = Unit::create([
            'nama_unit' => 'Klaster 2 - Ibu dan Anak',
            'is_active' => true,
        ]);

        $csvFile = $this->makeCsvUpload([
            PegawaiImportService::HEADERS,
            [
                'dr. Siti Rahmawati',
                'siti.rahma',
                'rahasia123',
                'kapus',
                'Dokter Ahli Pertama',
                'Klaster 2 - Ibu dan Anak',
                'P',
                '199205182019032011',
                '1671025805920003',
                'Palembang',
                '1992-05-18',
                'Kawin',
                'Islam',
                'PNS',
                'III/b',
                '2023-04-01',
                '5',
                '8',
                'Profesi Dokter',
                'Universitas Sriwijaya',
                '2017',
                'UNSRI/FK/2017/001',
                '1',
                '1621100123187420',
                '1',
                '2023-06-01',
                '',
                '503/SIPD/0201/2024',
                '2024-01-10',
                '2029-01-10',
                'siti.rahma@pkm-merdeka.go.id',
                '081271001003',
            ],
            [
                'Budi Santoso, S.Kep',
                '',
                '',
                '',
                'Dokter Ahli Pertama',
                'Klaster 2 - Ibu dan Anak',
                'L',
                '199301012020011005',
                '1671020101930005',
                'Bogor',
                '01/01/1993',
                'Belum Kawin',
                'Islam',
                'PPPK',
                'IX',
                '2024-01-01',
                '3',
                '2',
                'S1 Keperawatan',
                'Universitas Indonesia',
                '2016',
                'UI/FIK/2016/099',
                '0',
                '',
                '0',
                '',
                '',
                '',
                '',
                '',
                'budi.santoso@pkm-merdeka.go.id',
                '081271001004',
            ],
        ]);

        $response = $this->actingAs($admin)->post(route('admin.pegawai.import'), [
            'file' => $csvFile,
        ]);

        $response->assertRedirect(route('admin.pegawai.index'));
        $response->assertSessionHas('success', '2 data pegawai dan akun berhasil diimpor.');

        $sitiUser = User::query()->with('role')->where('username', 'siti.rahma')->firstOrFail();
        $this->assertSame('kapus', $sitiUser->role?->slug);
        $this->assertTrue(Hash::check('rahasia123', $sitiUser->password));

        $sitiPegawai = Pegawai::query()->where('user_id', $sitiUser->id)->firstOrFail();
        $this->assertSame($jabatan->id, $sitiPegawai->jabatan_id);
        $this->assertSame($unit->id, $sitiPegawai->unit_id);
        $this->assertFalse($sitiPegawai->jenis_kelamin);
        $this->assertSame('199205182019032011', $sitiPegawai->nip);
        $this->assertSame('1671025805920003', $sitiPegawai->nik);
        $this->assertSame('1992-05-18', $sitiPegawai->tanggal_lahir?->toDateString());
        $this->assertTrue($sitiPegawai->wajib_str);
        $this->assertTrue($sitiPegawai->str_seumur_hidup);
        $this->assertSame('503/SIPD/0201/2024', $sitiPegawai->sip_nomor);
        $this->assertSame('2024-01-10', $sitiPegawai->sip_periode?->toDateString());
        $this->assertSame('2029-01-10', $sitiPegawai->sip_kadaluarsa?->toDateString());
        $this->assertSame('siti.rahma@pkm-merdeka.go.id', $sitiPegawai->email);
        $this->assertSame('081271001003', $sitiPegawai->nomor_hp);

        $budiUser = User::query()->with('role')->where('username', '199301012020011005')->firstOrFail();
        $this->assertSame('pegawai', $budiUser->role?->slug);
        $this->assertTrue(Hash::check(PegawaiImportService::DEFAULT_PASSWORD, $budiUser->password));

        $budiPegawai = Pegawai::query()->where('user_id', $budiUser->id)->firstOrFail();
        $this->assertTrue($budiPegawai->jenis_kelamin);
        $this->assertSame('1993-01-01', $budiPegawai->tanggal_lahir?->toDateString());
        $this->assertFalse($budiPegawai->wajib_str);

        auth()->logout();
        $this->post(route('login'), [
            'username' => 'siti.rahma',
            'password' => 'rahasia123',
        ])->assertRedirect(route('kepala-puskesmas.pegawai.index'));

        $this->assertAuthenticatedAs($sitiUser);
    }

    public function test_admin_can_import_semicolon_delimited_csv_with_blank_email(): void
    {
        $admin = $this->createAdminUser();

        $csvFile = $this->makeCsvUpload([
            ['nama', 'username', 'nip', 'jenis_kelamin', 'email'],
            ['Andi Wijaya', '', '199402022021011002', 'L', ''],
        ], ';', true);

        $response = $this->actingAs($admin)->post(route('admin.pegawai.import'), [
            'file' => $csvFile,
        ]);

        $response->assertRedirect(route('admin.pegawai.index'));
        $response->assertSessionHas('success', '1 data pegawai dan akun berhasil diimpor.');

        $user = User::query()->where('username', '199402022021011002')->firstOrFail();
        $this->assertNull($user->email);
        $this->assertTrue(Hash::check(PegawaiImportService::DEFAULT_PASSWORD, $user->password));

        $pegawai = Pegawai::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Andi Wijaya', $pegawai->nama);
        $this->assertNull($pegawai->email);

        auth()->logout();
        $this->post(route('login'), [
            'username' => '199402022021011002',
            'password' => PegawaiImportService::DEFAULT_PASSWORD,
        ])->assertRedirect(route('pegawai.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_import_rolls_back_all_rows_and_returns_validation_errors_on_invalid_csv_rows(): void
    {
        $admin = $this->createAdminUser();

        $existingUser = User::factory()->create(['username' => 'dup.user']);
        Pegawai::create([
            'user_id' => $existingUser->id,
            'nama' => 'Existing Pegawai',
            'nip' => '198501012010011001',
        ]);

        $initialUserCount = User::query()->count();
        $initialPegawaiCount = Pegawai::query()->count();

        $csvFile = $this->makeCsvUpload([
            ['nama', 'username', 'role', 'jabatan', 'unit', 'nip', 'nik', 'tanggal_lahir'],
            ['Valid First Row', 'valid.first', 'pegawai', '', '', '199901012025011001', '1671010101990001', '1999-01-01'],
            ['', 'dup.user', 'role_tidak_ada', 'Jabatan Fiktif', 'Unit Fiktif', '198501012010011001', '12345', '31-99-2020'],
            ['Duplicate In File', 'valid.first', 'pegawai', '', '', '199901012025011001', '1671010101990002', '1998-05-10'],
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.pegawai.index'))
            ->post(route('admin.pegawai.import'), [
                'file' => $csvFile,
            ]);

        $response->assertRedirect(route('admin.pegawai.index'));
        $response->assertSessionHasErrors(['file']);

        $this->assertSame($initialUserCount, User::query()->count());
        $this->assertSame($initialPegawaiCount, Pegawai::query()->count());
        $this->assertDatabaseMissing('users', ['username' => 'valid.first']);
    }

    public function test_pegawai_role_cannot_download_template_or_import_csv(): void
    {
        $this->seed(RoleSeeders::class);
        $pegawaiRole = Role::query()->where('slug', 'pegawai')->firstOrFail();
        $pegawaiUser = User::factory()->create([
            'username' => 'pegawai.biasa',
            'role_id' => $pegawaiRole->id,
        ]);

        $this->actingAs($pegawaiUser)
            ->get(route('admin.pegawai.import.template'))
            ->assertForbidden();

        $csvFile = $this->makeCsvUpload([
            ['nama'],
            ['Test Pegawai'],
        ]);

        $this->actingAs($pegawaiUser)
            ->post(route('admin.pegawai.import'), ['file' => $csvFile])
            ->assertForbidden();
    }

    public function test_admin_can_import_excel_formatted_csv_with_new_jabatan_unit_indonesian_dates_and_durations(): void
    {
        $admin = $this->createAdminUser();

        $csvFile = $this->makeCsvUpload([
            [
                'nama',
                'username',
                'jabatan',
                'unit',
                'tanggal_lahir',
                'tmt_golongan',
                'masa_kerja_tahun',
                'masa_kerja_bulan',
                'str_seumur_hidup',
                'str_periode',
                'str_kadaluarsa',
                'sip_periode',
                'sip_kadaluarsa',
                'email',
            ],
            [
                'drg. Contoh Pertama',
                'okidyahyah. zulfikar114',
                'Dokter Gigi Ahli Utama',
                'Klaster 3 - Dewasa',
                '4/14/1964',
                '10/1/2014',
                '32 Tahun',
                '12 bulan',
                '-',
                '23/4/2026',
                '2027',
                '24 okt 2023',
                '-',
                'nandawidyaningsih10@gmail.com / nandawidyaningsih1097@gmail.com',
            ],
            [
                'Petugas Kedua',
                'petugas.kedua',
                'Dokter Gigi Ahli Utama',
                'Klaster 3 - Dewasa',
                '5/3/1973',
                '-',
                '5 tahun',
                '1 bulan',
                'Ya',
                '-',
                '-',
                '-',
                '-',
                'petugas.kedua@pkm-merdeka.go.id',
            ],
        ], ';', true);

        $response = $this->actingAs($admin)->post(route('admin.pegawai.import'), [
            'file' => $csvFile,
        ]);

        $response->assertRedirect(route('admin.pegawai.index'));
        $response->assertSessionHas('success', '2 data pegawai dan akun berhasil diimpor.');

        $this->assertDatabaseCount('master_jabatan', 1);
        $this->assertDatabaseCount('master_unit', 1);

        $jabatan = Jabatan::query()->where('nama_jabatan', 'Dokter Gigi Ahli Utama')->firstOrFail();
        $unit = Unit::query()->where('nama_unit', 'Klaster 3 - Dewasa')->firstOrFail();

        $firstUser = User::query()->where('username', 'okidyahyah.zulfikar114')->firstOrFail();
        $firstPegawai = Pegawai::query()->where('user_id', $firstUser->id)->firstOrFail();

        $this->assertSame($jabatan->id, $firstPegawai->jabatan_id);
        $this->assertSame($unit->id, $firstPegawai->unit_id);
        $this->assertSame('1964-04-14', $firstPegawai->tanggal_lahir?->toDateString());
        $this->assertSame('2014-10-01', $firstPegawai->tmt_golongan?->toDateString());
        $this->assertSame(33, $firstPegawai->masa_kerja_tahun);
        $this->assertSame(0, $firstPegawai->masa_kerja_bulan);
        $this->assertFalse($firstPegawai->str_seumur_hidup);
        $this->assertSame('2026-04-23', $firstPegawai->str_periode?->toDateString());
        $this->assertSame('2027-12-31', $firstPegawai->str_kadaluarsa?->toDateString());
        $this->assertSame('2023-10-24', $firstPegawai->sip_periode?->toDateString());
        $this->assertNull($firstPegawai->sip_kadaluarsa);
        $this->assertSame('nandawidyaningsih10@gmail.com', $firstPegawai->email);

        $secondUser = User::query()->where('username', 'petugas.kedua')->firstOrFail();
        $secondPegawai = Pegawai::query()->where('user_id', $secondUser->id)->firstOrFail();
        $this->assertSame($jabatan->id, $secondPegawai->jabatan_id);
        $this->assertSame($unit->id, $secondPegawai->unit_id);
        $this->assertSame('1973-05-03', $secondPegawai->tanggal_lahir?->toDateString());
        $this->assertNull($secondPegawai->tmt_golongan);
        $this->assertTrue($secondPegawai->str_seumur_hidup);
    }
}
