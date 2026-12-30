<?php

namespace Tests\Feature;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\Audit\ActivityAuditLog;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class SystemBackupTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $slug, string $nama = 'Pengguna'): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['nama' => $nama, 'tugas' => "Tugas {$nama}"]
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function setupFakeStorage(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake('s3');

        config([
            'filesystems.default' => 's3',
            'backup.disk' => 'local',
            'backup.directory' => 'backups',
            'backup.retention_days' => 7,
            'backup.min_keep' => 1,
        ]);
    }

    public function test_non_admin_roles_cannot_access_backup_endpoints(): void
    {
        $this->setupFakeStorage();

        $this->get(route('admin.backup.index'))->assertRedirect(route('login'));

        foreach (['pegawai', 'kapus', 'kepala_tu', 'programmer'] as $roleSlug) {
            $user = $this->createUserWithRole($roleSlug, ucfirst($roleSlug));

            $this->actingAs($user)
                ->get(route('admin.backup.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('admin.backup.store'), ['type' => 'full'])
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('admin.backup.prune'))
                ->assertForbidden();
        }
    }

    public function test_admin_can_view_backup_page_and_sidebar_link(): void
    {
        $this->setupFakeStorage();
        $admin = $this->createUserWithRole('admin', 'Administrator');

        $response = $this->actingAs($admin)->get(route('admin.backup.index'));

        $response->assertOk();
        $response->assertSeeText('Backup Database SQL & Storage');
        $response->assertSeeText('Backup Sistem');
        $response->assertSeeText('Belum ada arsip backup tersimpan');
    }

    public function test_admin_can_create_full_backup_containing_sql_and_all_storage_sources(): void
    {
        $this->setupFakeStorage();
        $admin = $this->createUserWithRole('admin', 'Administrator');

        Storage::disk('s3')->put('absensi/selfie-01.jpg', 'fake-s3-selfie-bytes');
        Storage::disk('public')->put('apk/presensi.apk', 'fake-public-apk-bytes');
        Storage::disk('local')->put('dokumen/rahasia.txt', 'fake-private-doc');
        Storage::disk('local')->put('.gitignore', "*\n!.gitignore\n");
        Storage::disk('local')->put('backups/backup-full-20260101-010101-aaaa.zip', 'existing-backup');

        $response = $this->actingAs($admin)
            ->post(route('admin.backup.store'), ['type' => 'full']);

        $response->assertRedirect(route('admin.backup.index'));
        $response->assertSessionHas('success');

        $files = collect(Storage::disk('local')->files('backups'))
            ->filter(fn (string $path): bool => str_contains($path, 'backup-full-') && ! str_ends_with($path, 'aaaa.zip'))
            ->values();

        $this->assertCount(1, $files);

        $zipFullPath = Storage::disk('local')->path($files->first());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipFullPath) === true);

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entries[] = $zip->getNameIndex($i);
        }

        $this->assertContains('manifest.json', $entries);
        $this->assertContains('storage/s3/absensi/selfie-01.jpg', $entries);
        $this->assertContains('storage/public/apk/presensi.apk', $entries);
        $this->assertContains('storage/private/dokumen/rahasia.txt', $entries);
        $this->assertNotContains('storage/private/.gitignore', $entries);
        $this->assertNotContains('storage/private/backups/backup-full-20260101-010101-aaaa.zip', $entries);

        $sqlEntries = array_values(array_filter($entries, fn (string $name): bool => str_starts_with($name, 'database/') && str_ends_with($name, '.sql')));
        $this->assertCount(1, $sqlEntries);

        $sqlContent = (string) $zip->getFromName($sqlEntries[0]);
        $this->assertStringContainsString('CREATE TABLE', $sqlContent);
        $this->assertStringContainsString('users', $sqlContent);

        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        $this->assertIsArray($manifest);
        $this->assertSame('full', $manifest['type']);
        $this->assertTrue($manifest['database_included']);
        $this->assertTrue($manifest['storage_included']);
        $this->assertSame(3, $manifest['storage']['files_count']);

        $zip->close();

        $this->assertTrue(
            ActivityAuditLog::query()
                ->where('modul', ModulAuditAktivitas::Sistem->value)
                ->where('aksi', AksiAuditAktivitas::Create->value)
                ->where('actor_user_id', $admin->id)
                ->exists()
        );
    }

    public function test_admin_can_create_database_only_and_storage_only_backups_and_rejects_invalid_type(): void
    {
        $this->setupFakeStorage();
        $admin = $this->createUserWithRole('admin', 'Administrator');
        Storage::disk('public')->put('test.txt', 'hello');

        $this->actingAs($admin)
            ->post(route('admin.backup.store'), ['type' => 'invalid'])
            ->assertSessionHasErrors('type');

        $this->actingAs($admin)
            ->post(route('admin.backup.store'), ['type' => 'database'])
            ->assertRedirect(route('admin.backup.index'))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('admin.backup.store'), ['type' => 'storage'])
            ->assertRedirect(route('admin.backup.index'))
            ->assertSessionHas('success');

        $files = Storage::disk('local')->files('backups');
        $this->assertCount(2, $files);
    }

    public function test_admin_can_download_and_delete_backup_while_invalid_filenames_return_404(): void
    {
        $this->setupFakeStorage();
        $admin = $this->createUserWithRole('admin', 'Administrator');

        $this->actingAs($admin)
            ->post(route('admin.backup.store'), ['type' => 'database'])
            ->assertRedirect(route('admin.backup.index'));

        $filename = basename(Storage::disk('local')->files('backups')[0]);

        $download = $this->actingAs($admin)
            ->get(route('admin.backup.download', $filename));
        $download->assertOk();
        $download->assertDownload($filename);

        $this->actingAs($admin)
            ->get(route('admin.backup.download', 'not-a-valid-backup.zip'))
            ->assertNotFound();

        $this->actingAs($admin)
            ->delete(route('admin.backup.destroy', $filename))
            ->assertRedirect(route('admin.backup.index'))
            ->assertSessionHas('success');

        $this->assertSame([], Storage::disk('local')->files('backups'));
    }

    public function test_prune_deletes_expired_backups_and_keeps_minimum_latest(): void
    {
        $this->setupFakeStorage();
        $admin = $this->createUserWithRole('admin', 'Administrator');

        $this->createDummyZipBackup('backup-full-20261201-020000-old1.zip', CarbonImmutable::now('Asia/Jakarta')->subDays(15));
        $this->createDummyZipBackup('backup-full-20261205-020000-old2.zip', CarbonImmutable::now('Asia/Jakarta')->subDays(10));
        $this->createDummyZipBackup('backup-full-20261228-020000-new1.zip', CarbonImmutable::now('Asia/Jakarta')->subDays(1));

        $this->actingAs($admin)
            ->post(route('admin.backup.prune'))
            ->assertRedirect(route('admin.backup.index'))
            ->assertSessionHas('success');

        $remaining = array_map('basename', Storage::disk('local')->files('backups'));
        $this->assertSame(['backup-full-20261228-020000-new1.zip'], $remaining);
    }

    public function test_artisan_backup_run_command_creates_backup_and_prunes(): void
    {
        $this->setupFakeStorage();
        Storage::disk('public')->put('docs/sample.txt', 'sample');

        $this->createDummyZipBackup('backup-full-20261101-020000-old9.zip', CarbonImmutable::now('Asia/Jakarta')->subDays(30));

        $this->artisan('backup:run', ['--type' => 'full', '--prune' => true])
            ->assertSuccessful();

        $remaining = array_map('basename', Storage::disk('local')->files('backups'));
        $this->assertCount(1, $remaining);
        $this->assertNotContains('backup-full-20261101-020000-old9.zip', $remaining);

        $this->artisan('backup:run', ['--type' => 'salah'])
            ->assertFailed();
    }

    private function createDummyZipBackup(string $filename, CarbonImmutable $createdAt): void
    {
        $tempZip = tempnam(sys_get_temp_dir(), 'test-backup-');
        $zip = new ZipArchive;
        $zip->open($tempZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('manifest.json', (string) json_encode([
            'filename' => $filename,
            'type' => 'full',
            'created_at' => $createdAt->toIso8601String(),
            'created_by' => 'Scheduler / CLI',
            'database_included' => true,
            'storage_included' => true,
            'storage' => ['sources' => ['public'], 'files_count' => 1, 'bytes_total' => 10],
            'warnings' => [],
        ]));
        $zip->close();

        Storage::disk('local')->put('backups/'.$filename, (string) file_get_contents($tempZip));
        @unlink($tempZip);
    }
}
