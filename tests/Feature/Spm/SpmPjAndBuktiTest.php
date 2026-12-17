<?php

namespace Tests\Feature\Spm;

use App\Enums\Spm\StatusPeriodeSpm;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\Spm\SpmCapaianBukti;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmTargetTahunan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpmPjAndBuktiTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $slug, string $name = 'Pengguna'): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['nama' => $slug, 'tugas' => "Role {$slug}"]
        );

        return User::factory()->create([
            'name' => $name,
            'username' => $slug.'.'.fake()->unique()->numerify('###'),
            'role_id' => $role->id,
        ]);
    }

    public function test_admin_can_assign_pj_user_to_indicator_via_master(): void
    {
        $admin = $this->createUserWithRole('admin', 'Admin Sistem');
        $pj = $this->createUserWithRole('pegawai', 'Bidan Rina');
        Pegawai::create([
            'user_id' => $pj->id,
            'nama' => 'Bidan Rina, A.Md.Keb',
            'nip' => '199105052019032001',
        ]);
        $unit = Unit::create(['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true]);
        $indikator = SpmIndikator::factory()->create([
            'kode' => 'SPM-01',
            'unit_id' => $unit->id,
            'pj_user_id' => null,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.spm.master.indikator.update', $indikator), [
            'nama_indikator' => $indikator->nama_indikator,
            'unit_id' => $unit->id,
            'pj_user_id' => $pj->id,
            'satuan_sasaran' => $indikator->satuan_sasaran,
            'definisi_operasional' => $indikator->definisi_operasional,
            'is_active' => true,
        ]);

        $response->assertRedirect()->assertSessionHas('success');
        $indikator->refresh();
        $this->assertSame($pj->id, $indikator->pj_user_id);

        $page = $this->actingAs($admin)->get(route('admin.spm.master.index'));
        $page->assertOk()
            ->assertSeeText('Bidan Rina')
            ->assertSeeText('Bidan Rina, A.Md.Keb');
    }

    public function test_pj_pegawai_can_input_capaian_and_upload_multiple_bukti_only_for_assigned_indicator(): void
    {
        config()->set('filesystems.default', 's3');
        Storage::fake('s3');

        $pj = $this->createUserWithRole('pegawai', 'Bidan Rina');
        $otherPj = $this->createUserWithRole('pegawai', 'Perawat Budi');
        $ownIndicator = SpmIndikator::factory()->create([
            'kode' => 'SPM-01',
            'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil',
            'pj_user_id' => $pj->id,
            'urutan' => 1,
        ]);
        $otherIndicator = SpmIndikator::factory()->create([
            'kode' => 'SPM-08',
            'nama_indikator' => 'Pelayanan Kesehatan Hipertensi',
            'pj_user_id' => $otherPj->id,
            'urutan' => 8,
        ]);

        $indexResponse = $this->actingAs($pj)->get(route('pegawai.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]));
        $indexResponse->assertOk();
        $indexResponse->assertSeeText('SPM-01');
        $indexResponse->assertDontSeeText('SPM-08');
        $indexResponse->assertDontSeeText('Kunci Periode');

        $upsertOwn = $this->actingAs($pj)->put(route('pegawai.spm.capaian.upsert'), [
            'tahun' => 2026,
            'bulan' => 6,
            'items' => [
                [
                    'indikator_id' => $ownIndicator->id,
                    'jumlah_dilayani' => 38,
                    'kendala' => 'Cuaca hujan',
                    'rencana_tindak_lanjut' => 'Kunjungan rumah',
                ],
            ],
        ]);
        $upsertOwn->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('spm_capaian_bulanan', [
            'indikator_id' => $ownIndicator->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 38,
        ]);

        // PJ cannot upsert another indicator's achievement
        $this->actingAs($pj)->put(route('pegawai.spm.capaian.upsert'), [
            'tahun' => 2026,
            'bulan' => 6,
            'items' => [
                ['indikator_id' => $otherIndicator->id, 'jumlah_dilayani' => 99],
            ],
        ])->assertForbidden();

        // PJ cannot lock or unlock period
        $this->actingAs($pj)->post(route('pegawai.spm.periode.lock'), [
            'tahun' => 2026,
            'bulan' => 6,
        ])->assertForbidden();

        // PJ can upload multiple optional files for own indicator
        $uploadResponse = $this->actingAs($pj)->post(route('pegawai.spm.capaian.bukti.store', $ownIndicator), [
            'tahun' => 2026,
            'bulan' => 6,
            'keterangan' => 'Kohort & dokumentasi Juni',
            'files' => [
                UploadedFile::fake()->create('kohort-ibu-hamil.pdf', 200, 'application/pdf'),
                UploadedFile::fake()->createWithContent(
                    'kegiatan-posyandu.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='),
                ),
            ],
        ]);

        $uploadResponse->assertRedirect()->assertSessionHas('success');

        $buktiRecords = SpmCapaianBukti::query()->get();
        $this->assertCount(2, $buktiRecords);

        foreach ($buktiRecords as $bukti) {
            Storage::disk('s3')->assertExists($bukti->file_path);
            $this->assertStringStartsWith('spm-bukti/2026/6/SPM-01/', $bukti->file_path);
            $this->assertSame($pj->id, $bukti->diunggah_oleh);
        }

        // PJ cannot upload bukti for another indicator
        $this->actingAs($pj)->post(route('pegawai.spm.capaian.bukti.store', $otherIndicator), [
            'tahun' => 2026,
            'bulan' => 6,
            'files' => [UploadedFile::fake()->create('ilegal.pdf', 100, 'application/pdf')],
        ])->assertForbidden();

        // PJ can delete own bukti while period is open, removing both DB row and storage file
        $firstBukti = $buktiRecords->first();
        $deletedPath = $firstBukti->file_path;

        $this->actingAs($pj)->delete(route('pegawai.spm.capaian.bukti.destroy', $firstBukti))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('spm_capaian_bukti', ['id' => $firstBukti->id]);
        Storage::disk('s3')->assertMissing($deletedPath);

        // PJ cannot delete bukti owned by another indicator
        $otherCapaian = SpmCapaianBulanan::factory()->create([
            'indikator_id' => $otherIndicator->id,
            'tahun' => 2026,
            'bulan' => 6,
        ]);
        $otherBukti = SpmCapaianBukti::factory()->create(['capaian_id' => $otherCapaian->id]);

        $this->actingAs($pj)->delete(route('pegawai.spm.capaian.bukti.destroy', $otherBukti))
            ->assertForbidden();
    }

    public function test_programmer_can_only_fill_capaian_and_manage_bukti_for_assigned_pj_indicators(): void
    {
        config()->set('filesystems.default', 's3');
        Storage::fake('s3');

        $programmer = $this->createUserWithRole('programmer', 'Programmer SPM');
        $otherUser = $this->createUserWithRole('pegawai', 'PJ Lain');

        $assignedIndicator = SpmIndikator::factory()->create([
            'kode' => 'SPM-01',
            'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil',
            'pj_user_id' => $programmer->id,
            'urutan' => 1,
        ]);
        $unassignedIndicator = SpmIndikator::factory()->create([
            'kode' => 'SPM-02',
            'nama_indikator' => 'Pelayanan Kesehatan Ibu Bersalin',
            'pj_user_id' => null,
            'urutan' => 2,
        ]);
        $otherPjIndicator = SpmIndikator::factory()->create([
            'kode' => 'SPM-03',
            'nama_indikator' => 'Pelayanan Kesehatan Bayi Baru Lahir',
            'pj_user_id' => $otherUser->id,
            'urutan' => 3,
        ]);

        // Only assigned indicator appears on programmer's capaian input page
        $indexResponse = $this->actingAs($programmer)->get(route('programmer.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]));
        $indexResponse->assertOk();
        $indexResponse->assertSeeText('SPM-01');
        $indexResponse->assertDontSeeText('SPM-02');
        $indexResponse->assertDontSeeText('SPM-03');

        // Programmer can upsert capaian for own assigned indicator
        $this->actingAs($programmer)->put(route('programmer.spm.capaian.upsert'), [
            'tahun' => 2026,
            'bulan' => 6,
            'items' => [
                [
                    'indikator_id' => $assignedIndicator->id,
                    'jumlah_dilayani' => 42,
                    'kendala' => 'Cuaca hujan',
                    'rencana_tindak_lanjut' => 'Kunjungan rumah',
                ],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('spm_capaian_bulanan', [
            'indikator_id' => $assignedIndicator->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 42,
        ]);

        // Programmer cannot upsert unassigned or another PJ's indicator (including mixed payloads)
        $this->actingAs($programmer)->put(route('programmer.spm.capaian.upsert'), [
            'tahun' => 2026,
            'bulan' => 6,
            'items' => [
                ['indikator_id' => $unassignedIndicator->id, 'jumlah_dilayani' => 10],
            ],
        ])->assertForbidden();

        $this->actingAs($programmer)->put(route('programmer.spm.capaian.upsert'), [
            'tahun' => 2026,
            'bulan' => 6,
            'items' => [
                ['indikator_id' => $assignedIndicator->id, 'jumlah_dilayani' => 50],
                ['indikator_id' => $otherPjIndicator->id, 'jumlah_dilayani' => 20],
            ],
        ])->assertForbidden();

        // Programmer can upload and delete bukti only for own assigned indicator
        $this->actingAs($programmer)->post(route('programmer.spm.capaian.bukti.store', $assignedIndicator), [
            'tahun' => 2026,
            'bulan' => 6,
            'files' => [UploadedFile::fake()->create('bukti-own.pdf', 120, 'application/pdf')],
        ])->assertRedirect()->assertSessionHas('success');

        $ownBukti = SpmCapaianBukti::query()->firstOrFail();

        $this->actingAs($programmer)->post(route('programmer.spm.capaian.bukti.store', $unassignedIndicator), [
            'tahun' => 2026,
            'bulan' => 6,
            'files' => [UploadedFile::fake()->create('bukti-ilegal.pdf', 120, 'application/pdf')],
        ])->assertForbidden();

        $otherCapaian = SpmCapaianBulanan::factory()->create([
            'indikator_id' => $otherPjIndicator->id,
            'tahun' => 2026,
            'bulan' => 6,
        ]);
        $otherBukti = SpmCapaianBukti::factory()->create(['capaian_id' => $otherCapaian->id]);

        $this->actingAs($programmer)->delete(route('programmer.spm.capaian.bukti.destroy', $otherBukti))
            ->assertForbidden();

        $this->actingAs($programmer)->delete(route('programmer.spm.capaian.bukti.destroy', $ownBukti))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_programmer_without_assigned_indicators_sees_empty_state_and_cannot_upsert(): void
    {
        $programmer = $this->createUserWithRole('programmer', 'Programmer Tanpa PJ');
        $indikator = SpmIndikator::factory()->create([
            'kode' => 'SPM-01',
            'pj_user_id' => null,
        ]);

        $response = $this->actingAs($programmer)->get(route('programmer.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]));
        $response->assertOk();
        $response->assertSeeText('Belum ada indikator SPM yang ditugaskan kepada Anda');
        $response->assertDontSeeText('SPM-01');

        $this->actingAs($programmer)->put(route('programmer.spm.capaian.upsert'), [
            'tahun' => 2026,
            'bulan' => 6,
            'items' => [
                ['indikator_id' => $indikator->id, 'jumlah_dilayani' => 5],
            ],
        ])->assertForbidden();
    }

    public function test_non_pj_pegawai_still_receives_403_on_capaian_and_bukti_endpoints(): void
    {
        config()->set('filesystems.default', 's3');
        Storage::fake('s3');
        $nonPj = $this->createUserWithRole('pegawai', 'Pegawai Biasa');
        $indikator = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'pj_user_id' => null]);
        $capaian = SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'bulan' => 6,
        ]);
        $bukti = SpmCapaianBukti::factory()->create(['capaian_id' => $capaian->id]);

        $this->actingAs($nonPj)->get(route('pegawai.spm.capaian.index'))->assertForbidden();
        $this->actingAs($nonPj)->put(route('pegawai.spm.capaian.upsert'), [
            'tahun' => 2026,
            'bulan' => 6,
            'items' => [['indikator_id' => $indikator->id, 'jumlah_dilayani' => 10]],
        ])->assertForbidden();
        $this->actingAs($nonPj)->post(route('pegawai.spm.capaian.bukti.store', $indikator), [
            'tahun' => 2026,
            'bulan' => 6,
            'files' => [UploadedFile::fake()->create('test.pdf', 100, 'application/pdf')],
        ])->assertForbidden();
        $this->actingAs($nonPj)->delete(route('pegawai.spm.capaian.bukti.destroy', $bukti))->assertForbidden();
    }

    #[TestWith(['admin', 'admin.spm'])]
    #[TestWith(['programmer', 'programmer.spm'])]
    #[TestWith(['kapus', 'kepala-puskesmas.spm'])]
    #[TestWith(['kepala_tu', 'kepala-tu.spm'])]
    public function test_privileged_roles_can_download_and_preview_bukti_while_pegawai_and_pj_get_403(string $roleSlug, string $prefix): void
    {
        config()->set('filesystems.default', 's3');
        Storage::fake('s3');

        $actor = $this->createUserWithRole($roleSlug, "Actor {$roleSlug}");
        $pj = $this->createUserWithRole('pegawai', 'PJ Ibu Hamil');
        $indikator = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'pj_user_id' => $pj->id]);
        $capaian = SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'bulan' => 6,
        ]);

        $pdfFile = UploadedFile::fake()->create('laporan-resmi.pdf', 150, 'application/pdf');
        $storedPath = Storage::disk('s3')->putFileAs('spm-bukti/2026/6/SPM-01', $pdfFile, 'sample.pdf');

        $bukti = SpmCapaianBukti::factory()->create([
            'capaian_id' => $capaian->id,
            'file_path' => $storedPath,
            'nama_file_asli' => 'laporan-resmi.pdf',
            'mime_type' => 'application/pdf',
            'diunggah_oleh' => $pj->id,
        ]);

        $download = $this->actingAs($actor)->get(route("{$prefix}.capaian.bukti.download", $bukti));
        $download->assertOk();
        $this->assertStringContainsString('attachment', (string) $download->headers->get('content-disposition'));

        $preview = $this->actingAs($actor)->get(route("{$prefix}.capaian.bukti.preview", $bukti));
        $preview->assertOk();
        $this->assertStringContainsString('inline', (string) $preview->headers->get('content-disposition'));

        // Even the PJ who uploaded the file gets 403 on download/preview
        $this->actingAs($pj)->get(route('pegawai.spm.capaian.bukti.download', $bukti))->assertForbidden();
        $this->actingAs($pj)->get(route('pegawai.spm.capaian.bukti.preview', $bukti))->assertForbidden();
        $this->actingAs($pj)->get(route('spm.capaian.bukti.download', $bukti))->assertForbidden();
        $this->actingAs($pj)->get(route('spm.capaian.bukti.preview', $bukti))->assertForbidden();
    }

    public function test_locked_period_blocks_bukti_upload_and_delete_and_allows_locking_without_bukti(): void
    {
        config()->set('filesystems.default', 's3');
        Storage::fake('s3');

        $admin = $this->createUserWithRole('admin', 'Admin');
        $pj = $this->createUserWithRole('pegawai', 'PJ');
        $indikator = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'pj_user_id' => $pj->id]);

        $capaian = SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikator->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 20,
        ]);
        $existingPath = Storage::disk('s3')->putFileAs(
            'spm-bukti/2026/6/SPM-01',
            UploadedFile::fake()->create('existing.pdf', 100, 'application/pdf'),
            'existing.pdf'
        );
        $existingBukti = SpmCapaianBukti::factory()->create([
            'capaian_id' => $capaian->id,
            'file_path' => $existingPath,
        ]);

        // Lock period even when other indicators have 0 bukti (optional evidence)
        SpmIndikator::factory()->create(['kode' => 'SPM-02', 'urutan' => 2]);
        $this->actingAs($admin)->post(route('admin.spm.periode.lock'), [
            'tahun' => 2026,
            'bulan' => 6,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('spm_periode', [
            'tahun' => 2026,
            'bulan' => 6,
            'status' => StatusPeriodeSpm::Terkunci->value,
        ]);

        // Locked period rejects new uploads and cleans up file
        $this->actingAs($pj)
            ->from(route('pegawai.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]))
            ->post(route('pegawai.spm.capaian.bukti.store', $indikator), [
                'tahun' => 2026,
                'bulan' => 6,
                'files' => [UploadedFile::fake()->create('new.pdf', 100, 'application/pdf')],
            ])
            ->assertSessionHasErrors('periode');

        $this->assertCount(1, SpmCapaianBukti::query()->get());

        // Locked period rejects delete
        $this->actingAs($pj)
            ->from(route('pegawai.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]))
            ->delete(route('pegawai.spm.capaian.bukti.destroy', $existingBukti))
            ->assertSessionHasErrors('periode');

        $this->assertDatabaseHas('spm_capaian_bukti', ['id' => $existingBukti->id]);
        Storage::disk('s3')->assertExists($existingPath);
    }

    public function test_laporan_index_and_show_display_all_and_single_indicator_reports_respecting_bukti_rbac(): void
    {
        $kapus = $this->createUserWithRole('kapus', 'dr. Kepala Puskesmas');
        $pegawai = $this->createUserWithRole('pegawai', 'Staf Biasa');
        $pj = $this->createUserWithRole('pegawai', 'Bidan Rina');
        $klaster2 = Unit::create(['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true]);
        $klaster4 = Unit::create(['nama_unit' => 'Klaster 4 - P2M', 'is_active' => true]);

        $indikator1 = SpmIndikator::factory()->create([
            'kode' => 'SPM-01',
            'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil',
            'unit_id' => $klaster2->id,
            'pj_user_id' => $pj->id,
            'urutan' => 1,
        ]);
        $indikator2 = SpmIndikator::factory()->create([
            'kode' => 'SPM-11',
            'nama_indikator' => 'Pelayanan Kesehatan Orang Terduga TB',
            'unit_id' => $klaster4->id,
            'urutan' => 11,
        ]);

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikator1->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 200,
        ]);

        $capaian = SpmCapaianBulanan::factory()->create([
            'indikator_id' => $indikator1->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 110,
            'kendala' => 'Cuaca ekstrem',
            'rencana_tindak_lanjut' => 'Posyandu keliling',
        ]);

        $bukti = SpmCapaianBukti::factory()->create([
            'capaian_id' => $capaian->id,
            'nama_file_asli' => 'rekap-ibu-hamil-juni.pdf',
            'diunggah_oleh' => $pj->id,
        ]);

        // Kapus sees table rows + Klaster + PJ + Bukti badge only when evidence exists (no Kendala, RTL, or file links)
        $allReport = $this->actingAs($kapus)->get(route('kepala-puskesmas.spm.laporan.index', ['tahun' => 2026, 'bulan' => 6]));
        $allReport->assertOk();
        $allReport->assertSeeText('SPM-01');
        $allReport->assertSeeText('SPM-11');
        $allReport->assertSeeText('Bidan Rina');
        $allReport->assertSeeText('1 Berkas');
        $allReport->assertSee(route('kepala-puskesmas.spm.laporan.show', [
            'indikator' => $indikator1,
            'tahun' => 2026,
            'bulan' => 6,
        ]));
        $allReport->assertDontSeeText('0 Berkas');
        $allReport->assertDontSeeText('Cuaca ekstrem');
        $allReport->assertDontSeeText('Posyandu keliling');
        $allReport->assertDontSeeText('rekap-ibu-hamil-juni.pdf');
        $allReport->assertDontSee(route('kepala-puskesmas.spm.capaian.bukti.download', $bukti), false);

        // Filter by Klaster 2 hides Klaster 4 indicator
        $filtered = $this->actingAs($kapus)->get(route('kepala-puskesmas.spm.laporan.index', [
            'tahun' => 2026,
            'bulan' => 6,
            'unit_id' => $klaster2->id,
        ]));
        $filtered->assertOk();
        $filtered->assertSeeText('SPM-01');
        $filtered->assertDontSeeText('SPM-11');

        // Single indicator monthly detail show page
        $detail = $this->actingAs($kapus)->get(route('kepala-puskesmas.spm.laporan.show', [
            'indikator' => $indikator1,
            'tahun' => 2026,
            'bulan' => 6,
        ]));
        $detail->assertOk();
        $detail->assertSeeText('Pelayanan Kesehatan Ibu Hamil');
        $detail->assertSeeText('Bidan Rina');
        $detail->assertSeeText('Posyandu keliling');
        $detail->assertSeeText('rekap-ibu-hamil-juni.pdf');
        $detail->assertSee(route('kepala-puskesmas.spm.capaian.bukti.preview', $bukti), false);

        // Pegawai can view laporan.index and laporan.show, but does NOT see download/preview URLs
        $pegawaiReport = $this->actingAs($pegawai)->get(route('pegawai.spm.laporan.show', [
            'indikator' => $indikator1,
            'tahun' => 2026,
            'bulan' => 6,
        ]));
        $pegawaiReport->assertOk();
        $pegawaiReport->assertSeeText('Pelayanan Kesehatan Ibu Hamil');
        $pegawaiReport->assertDontSeeText('rekap-ibu-hamil-juni.pdf');
        $pegawaiReport->assertDontSee('capaian/bukti/'.$bukti->id.'/download');
    }
}
