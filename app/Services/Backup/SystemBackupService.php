<?php

namespace App\Services\Backup;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\User;
use App\Services\Audit\ActivityAuditService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class SystemBackupService
{
    public const string TYPE_FULL = 'full';

    public const string TYPE_DATABASE = 'database';

    public const string TYPE_STORAGE = 'storage';

    public const string FILENAME_PATTERN = '/^backup-(full|database|storage)-\d{8}-\d{6}(?:-[a-z0-9]{4})?\.zip$/';

    private const string TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly DatabaseDumpService $databaseDumpService,
        private readonly ActivityAuditService $auditService,
    ) {}

    /**
     * Buat arsip backup baru (.zip) untuk database, storage, atau keduanya.
     *
     * @return array<string, mixed>
     */
    public function createBackup(string $type = self::TYPE_FULL, ?User $actor = null): array
    {
        if (! in_array($type, [self::TYPE_FULL, self::TYPE_DATABASE, self::TYPE_STORAGE], true)) {
            throw new RuntimeException("Tipe backup '{$type}' tidak valid.");
        }

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia di server.');
        }

        $lock = Cache::lock('system-backup:create', 600);

        if (! $lock->get()) {
            throw new RuntimeException('Proses backup lain sedang berjalan. Silakan tunggu beberapa saat lalu coba lagi.');
        }

        $tempDir = sys_get_temp_dir().'/pkm-backup-'.Str::lower(Str::random(10));

        if (! @mkdir($tempDir, 0750, true) && ! is_dir($tempDir)) {
            $lock->release();

            throw new RuntimeException('Gagal membuat direktori sementara untuk proses backup.');
        }

        try {
            $now = CarbonImmutable::now(self::TIMEZONE);
            $filename = sprintf(
                'backup-%s-%s-%s.zip',
                $type,
                $now->format('Ymd-His'),
                Str::lower(Str::random(4)),
            );

            $zipLocalPath = $tempDir.'/'.$filename;
            $zip = new ZipArchive;
            $openResult = $zip->open($zipLocalPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

            if ($openResult !== true) {
                throw new RuntimeException('Gagal membuat file arsip ZIP backup.');
            }

            $databaseMeta = null;
            $storageMeta = [
                'sources' => [],
                'files_count' => 0,
                'bytes_total' => 0,
            ];
            $warnings = [];

            if (in_array($type, [self::TYPE_FULL, self::TYPE_DATABASE], true)) {
                $sqlTempPath = $tempDir.'/database.sql';
                $databaseMeta = $this->databaseDumpService->dumpToFile($sqlTempPath);
                $sqlEntryName = 'database/'.Str::slug($databaseMeta['database'], '_').'.sql';
                $zip->addFile($sqlTempPath, $sqlEntryName);
            }

            if (in_array($type, [self::TYPE_FULL, self::TYPE_STORAGE], true)) {
                $storageResult = $this->appendStorageSources($zip, $tempDir);
                $storageMeta = [
                    'sources' => $storageResult['sources'],
                    'files_count' => $storageResult['files_count'],
                    'bytes_total' => $storageResult['bytes_total'],
                ];
                $warnings = $storageResult['warnings'];

                if ($type === self::TYPE_STORAGE && $storageResult['sources'] === [] && $warnings !== []) {
                    $zip->close();

                    throw new RuntimeException('Seluruh sumber storage gagal diakses: '.implode('; ', $warnings));
                }
            }

            $manifest = [
                'filename' => $filename,
                'type' => $type,
                'type_label' => $this->typeLabel($type),
                'created_at' => $now->toIso8601String(),
                'created_at_formatted' => $now->translatedFormat('d M Y, H:i').' WIB',
                'created_by' => $actor !== null ? $actor->name : 'Scheduler / CLI',
                'database_included' => $databaseMeta !== null,
                'database' => $databaseMeta,
                'storage_included' => in_array($type, [self::TYPE_FULL, self::TYPE_STORAGE], true),
                'storage' => $storageMeta,
                'warnings' => $warnings,
            ];

            $zip->addFromString(
                'manifest.json',
                (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            );

            if (! $zip->close()) {
                throw new RuntimeException('Gagal menyelesaikan penulisan arsip ZIP backup.');
            }

            $relativePath = $this->backupDirectory().'/'.$filename;
            $stream = fopen($zipLocalPath, 'rb');

            if ($stream === false) {
                throw new RuntimeException('Gagal membaca arsip ZIP hasil backup.');
            }

            try {
                $stored = $this->backupDisk()->put($relativePath, $stream);
            } finally {
                fclose($stream);
            }

            if (! $stored) {
                throw new RuntimeException('Gagal menyimpan arsip backup ke storage.');
            }

            $sizeBytes = (int) filesize($zipLocalPath);

            $this->auditService->record(
                modul: ModulAuditAktivitas::Sistem,
                aksi: AksiAuditAktivitas::Create,
                actor: $actor,
                deskripsi: sprintf('Membuat backup %s (%s).', strtolower($this->typeLabel($type)), $filename),
                subjectLabel: $filename,
                metadata: [
                    'type' => $type,
                    'size_bytes' => $sizeBytes,
                    'database_included' => $databaseMeta !== null,
                    'storage_files_count' => $storageMeta['files_count'],
                    'warnings' => $warnings,
                ],
            );

            return [
                'filename' => $filename,
                'type' => $type,
                'type_label' => $this->typeLabel($type),
                'size_bytes' => $sizeBytes,
                'size_formatted' => $this->formatBytes($sizeBytes),
                'created_at' => $now,
                'created_at_formatted' => $manifest['created_at_formatted'],
                'created_by' => $manifest['created_by'],
                'database_included' => $manifest['database_included'],
                'database' => $databaseMeta,
                'storage_included' => $manifest['storage_included'],
                'storage' => $storageMeta,
                'warnings' => $warnings,
            ];
        } finally {
            $this->cleanupDirectory($tempDir);
            $lock->release();
        }
    }

    /**
     * Daftar seluruh file backup yang tersimpan, diurutkan dari yang terbaru.
     *
     * @return list<array<string, mixed>>
     */
    public function listBackups(): array
    {
        $disk = $this->backupDisk();
        $directory = $this->backupDirectory();

        if (! $disk->exists($directory)) {
            return [];
        }

        $files = $disk->files($directory);
        $items = [];

        foreach ($files as $filePath) {
            $filename = basename($filePath);

            if (! $this->isValidFilename($filename)) {
                continue;
            }

            $sizeBytes = (int) $disk->size($filePath);
            $lastModified = (int) $disk->lastModified($filePath);
            $manifest = $this->readManifest($filePath);

            $type = is_array($manifest) && isset($manifest['type'])
                ? (string) $manifest['type']
                : $this->extractTypeFromFilename($filename);

            $createdAt = is_array($manifest) && ! empty($manifest['created_at'])
                ? CarbonImmutable::parse((string) $manifest['created_at'])->setTimezone(self::TIMEZONE)
                : CarbonImmutable::createFromTimestamp($lastModified, self::TIMEZONE);

            $items[] = [
                'filename' => $filename,
                'type' => $type,
                'type_label' => $this->typeLabel($type),
                'size_bytes' => $sizeBytes,
                'size_formatted' => $this->formatBytes($sizeBytes),
                'created_at' => $createdAt,
                'created_at_timestamp' => $createdAt->getTimestamp(),
                'created_at_formatted' => $createdAt->translatedFormat('d M Y, H:i').' WIB',
                'created_by' => is_array($manifest) && isset($manifest['created_by'])
                    ? (string) $manifest['created_by']
                    : 'Tidak diketahui',
                'database_included' => is_array($manifest)
                    ? (bool) ($manifest['database_included'] ?? in_array($type, [self::TYPE_FULL, self::TYPE_DATABASE], true))
                    : in_array($type, [self::TYPE_FULL, self::TYPE_DATABASE], true),
                'database' => is_array($manifest) ? ($manifest['database'] ?? null) : null,
                'storage_included' => is_array($manifest)
                    ? (bool) ($manifest['storage_included'] ?? in_array($type, [self::TYPE_FULL, self::TYPE_STORAGE], true))
                    : in_array($type, [self::TYPE_FULL, self::TYPE_STORAGE], true),
                'storage' => is_array($manifest) && is_array($manifest['storage'] ?? null)
                    ? $manifest['storage']
                    : ['sources' => [], 'files_count' => 0, 'bytes_total' => 0],
                'warnings' => is_array($manifest) && is_array($manifest['warnings'] ?? null)
                    ? $manifest['warnings']
                    : [],
            ];
        }

        usort($items, static fn (array $a, array $b): int => $b['created_at_timestamp'] <=> $a['created_at_timestamp']);

        return $items;
    }

    /**
     * Unduh file backup secara aman.
     */
    public function downloadBackup(string $filename, ?User $actor = null): StreamedResponse
    {
        $relativePath = $this->resolveExistingBackupPath($filename);

        $this->auditService->record(
            modul: ModulAuditAktivitas::Sistem,
            aksi: AksiAuditAktivitas::Export,
            actor: $actor,
            deskripsi: "Mengunduh arsip backup {$filename}.",
            subjectLabel: $filename,
        );

        return $this->backupDisk()->download($relativePath, $filename, [
            'Content-Type' => 'application/zip',
        ]);
    }

    /**
     * Hapus satu file backup.
     */
    public function deleteBackup(string $filename, ?User $actor = null): void
    {
        $relativePath = $this->resolveExistingBackupPath($filename);

        if (! $this->backupDisk()->delete($relativePath)) {
            throw new RuntimeException("Gagal menghapus file backup {$filename}.");
        }

        $this->auditService->record(
            modul: ModulAuditAktivitas::Sistem,
            aksi: AksiAuditAktivitas::Delete,
            actor: $actor,
            deskripsi: "Menghapus arsip backup {$filename}.",
            subjectLabel: $filename,
        );
    }

    /**
     * Bersihkan backup lama melebihi batas retensi hari, tetap menyimpan minimal min_keep arsip terbaru.
     *
     * @return array{deleted_count: int, deleted_files: list<string>, freed_bytes: int, retention_days: int}
     */
    public function pruneOldBackups(?int $retentionDays = null, ?User $actor = null): array
    {
        $days = max(1, $retentionDays ?? (int) config('backup.retention_days', 7));
        $minKeep = max(1, (int) config('backup.min_keep', 1));
        $cutoff = CarbonImmutable::now(self::TIMEZONE)->subDays($days);

        $backups = $this->listBackups();
        $deletedFiles = [];
        $freedBytes = 0;

        foreach ($backups as $index => $backup) {
            if ($index < $minKeep) {
                continue;
            }

            /** @var CarbonImmutable $createdAt */
            $createdAt = $backup['created_at'];

            if ($createdAt->greaterThanOrEqualTo($cutoff)) {
                continue;
            }

            $relativePath = $this->backupDirectory().'/'.$backup['filename'];

            if ($this->backupDisk()->delete($relativePath)) {
                $deletedFiles[] = (string) $backup['filename'];
                $freedBytes += (int) $backup['size_bytes'];
            }
        }

        if ($deletedFiles !== []) {
            $this->auditService->record(
                modul: ModulAuditAktivitas::Sistem,
                aksi: AksiAuditAktivitas::Delete,
                actor: $actor,
                deskripsi: sprintf(
                    'Membersihkan %d arsip backup lama (retensi %d hari, menghemat %s).',
                    count($deletedFiles),
                    $days,
                    $this->formatBytes($freedBytes),
                ),
                subjectLabel: 'Retensi Backup',
                metadata: [
                    'retention_days' => $days,
                    'deleted_count' => count($deletedFiles),
                    'deleted_files' => $deletedFiles,
                    'freed_bytes' => $freedBytes,
                ],
            );
        }

        return [
            'deleted_count' => count($deletedFiles),
            'deleted_files' => $deletedFiles,
            'freed_bytes' => $freedBytes,
            'retention_days' => $days,
        ];
    }

    /**
     * Ringkasan informasi backup dan konfigurasi sistem untuk tampilan UI.
     *
     * @param  list<array<string, mixed>>  $backups
     * @return array<string, mixed>
     */
    public function getSummary(array $backups): array
    {
        $totalBytes = array_sum(array_column($backups, 'size_bytes'));
        $latest = $backups[0] ?? null;

        $defaultConnection = (string) config('database.default');
        $dbDriver = (string) config("database.connections.{$defaultConnection}.driver", $defaultConnection);
        $defaultDisk = (string) config('filesystems.default', 'local');

        $storageSources = [];

        if (! in_array($defaultDisk, ['local', 'public'], true)) {
            $storageSources[] = strtoupper($defaultDisk).' (Default Disk)';
        }

        $storageSources[] = 'Lokal Public';
        $storageSources[] = 'Lokal Private';

        return [
            'total_backups' => count($backups),
            'total_size_bytes' => $totalBytes,
            'total_size_formatted' => $this->formatBytes($totalBytes),
            'latest_backup_at' => $latest !== null ? $latest['created_at_formatted'] : 'Belum ada backup',
            'latest_backup_type' => $latest !== null ? $latest['type_label'] : null,
            'retention_days' => (int) config('backup.retention_days', 7),
            'min_keep' => (int) config('backup.min_keep', 1),
            'schedule_enabled' => (bool) config('backup.schedule_enabled', true),
            'schedule_time' => (string) config('backup.schedule_time', '02:00'),
            'database_driver' => strtoupper($dbDriver),
            'database_connection' => $defaultConnection,
            'storage_sources' => $storageSources,
            'backup_location' => 'storage/app/private/'.$this->backupDirectory(),
        ];
    }

    public function isValidFilename(string $filename): bool
    {
        return preg_match(self::FILENAME_PATTERN, $filename) === 1;
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return ($power === 0 ? (string) $bytes : number_format($value, 2, ',', '.')).' '.$units[$power];
    }

    public function typeLabel(string $type): string
    {
        return match ($type) {
            self::TYPE_FULL => 'Lengkap (SQL + Storage)',
            self::TYPE_DATABASE => 'Database SQL',
            self::TYPE_STORAGE => 'Storage Saja',
            default => 'Backup',
        };
    }

    /**
     * @return array{sources: list<string>, files_count: int, bytes_total: int, warnings: list<string>}
     */
    private function appendStorageSources(ZipArchive $zip, string $tempDir): array
    {
        $sourcesToScan = [];
        $defaultDisk = (string) config('filesystems.default', 'local');

        if (! in_array($defaultDisk, ['local', 'public'], true) && config("filesystems.disks.{$defaultDisk}") !== null) {
            $sourcesToScan[] = [
                'disk' => $defaultDisk,
                'prefix' => 'storage/'.$defaultDisk,
                'label' => strtoupper($defaultDisk),
            ];
        }

        $sourcesToScan[] = [
            'disk' => 'public',
            'prefix' => 'storage/public',
            'label' => 'public',
        ];

        $sourcesToScan[] = [
            'disk' => 'local',
            'prefix' => 'storage/private',
            'label' => 'private',
        ];

        $completedSources = [];
        $filesCount = 0;
        $bytesTotal = 0;
        $warnings = [];
        $tempFileIndex = 0;

        foreach ($sourcesToScan as $source) {
            $diskName = $source['disk'];
            $prefix = $source['prefix'];
            $driver = (string) config("filesystems.disks.{$diskName}.driver", 'local');

            try {
                $disk = Storage::disk($diskName);
                $files = $disk->allFiles();

                foreach ($files as $filePath) {
                    if ($this->shouldExcludeStorageFile($diskName, $filePath)) {
                        continue;
                    }

                    $entryPath = $prefix.'/'.ltrim($filePath, '/');

                    if ($driver === 'local') {
                        $realPath = $disk->path($filePath);

                        if (! is_file($realPath) || ! is_readable($realPath)) {
                            continue;
                        }

                        $zip->addFile($realPath, $entryPath);
                        $bytesTotal += (int) filesize($realPath);
                        $filesCount++;

                        continue;
                    }

                    $readStream = $disk->readStream($filePath);

                    if ($readStream === false) {
                        continue;
                    }

                    $tempCopy = $tempDir.'/remote_'.(++$tempFileIndex).'.bin';
                    $writeStream = fopen($tempCopy, 'wb');

                    if ($writeStream === false) {
                        fclose($readStream);

                        continue;
                    }

                    try {
                        stream_copy_to_stream($readStream, $writeStream);
                    } finally {
                        fclose($readStream);
                        fclose($writeStream);
                    }

                    $zip->addFile($tempCopy, $entryPath);
                    $bytesTotal += (int) filesize($tempCopy);
                    $filesCount++;
                }

                $completedSources[] = $source['label'];
            } catch (Throwable $exception) {
                $message = sprintf('Disk %s dilewati karena gagal diakses: %s', $source['label'], $exception->getMessage());
                $warnings[] = Str::limit($message, 220);
                Log::warning('SystemBackupService: gagal membaca sumber storage', [
                    'disk' => $diskName,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return [
            'sources' => $completedSources,
            'files_count' => $filesCount,
            'bytes_total' => $bytesTotal,
            'warnings' => $warnings,
        ];
    }

    private function shouldExcludeStorageFile(string $diskName, string $filePath): bool
    {
        $normalized = ltrim(str_replace('\\', '/', $filePath), '/');

        if ($diskName === $this->backupDiskName()) {
            $backupDir = $this->backupDirectory();

            if ($normalized === $backupDir || str_starts_with($normalized, $backupDir.'/')) {
                return true;
            }
        }

        $excludes = (array) config('backup.exclude_paths', []);

        foreach ($excludes as $exclude) {
            $excludeNormalized = trim((string) $exclude, '/');

            if ($excludeNormalized === '') {
                continue;
            }

            if (
                $normalized === $excludeNormalized
                || basename($normalized) === $excludeNormalized
                || str_starts_with($normalized, $excludeNormalized.'/')
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readManifest(string $relativePath): ?array
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $disk = $this->backupDisk();
        $driver = (string) config('filesystems.disks.'.$this->backupDiskName().'.driver', 'local');
        $tempFile = null;

        try {
            if ($driver === 'local') {
                $zipPath = $disk->path($relativePath);
            } else {
                $tempFile = tempnam(sys_get_temp_dir(), 'pkm-manifest-');

                if ($tempFile === false) {
                    return null;
                }

                file_put_contents($tempFile, (string) $disk->get($relativePath));
                $zipPath = $tempFile;
            }

            if (! is_file($zipPath)) {
                return null;
            }

            $zip = new ZipArchive;

            if ($zip->open($zipPath) !== true) {
                return null;
            }

            $raw = $zip->getFromName('manifest.json');
            $zip->close();

            if (! is_string($raw) || $raw === '') {
                return null;
            }

            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        } finally {
            if ($tempFile !== null && is_file($tempFile)) {
                @unlink($tempFile);
            }
        }
    }

    private function resolveExistingBackupPath(string $filename): string
    {
        if (! $this->isValidFilename($filename)) {
            abort(404);
        }

        $relativePath = $this->backupDirectory().'/'.$filename;

        if (! $this->backupDisk()->exists($relativePath)) {
            abort(404);
        }

        return $relativePath;
    }

    private function extractTypeFromFilename(string $filename): string
    {
        if (preg_match('/^backup-(full|database|storage)-/', $filename, $matches) === 1) {
            return $matches[1];
        }

        return self::TYPE_FULL;
    }

    private function backupDiskName(): string
    {
        return (string) config('backup.disk', 'local');
    }

    private function backupDisk(): Filesystem
    {
        return Storage::disk($this->backupDiskName());
    }

    private function backupDirectory(): string
    {
        return trim((string) config('backup.directory', 'backups'), '/');
    }

    private function cleanupDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $entries = scandir($directory);

        if ($entries === false) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $fullPath = $directory.'/'.$entry;

            if (is_dir($fullPath)) {
                $this->cleanupDirectory($fullPath);
            } else {
                @unlink($fullPath);
            }
        }

        @rmdir($directory);
    }
}
