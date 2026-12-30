<?php

namespace App\Console\Commands;

use App\Services\Backup\SystemBackupService;
use Illuminate\Console\Command;
use Throwable;

class RunSystemBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:run
        {--type=full : Tipe backup (full, database, atau storage)}
        {--prune : Hapus arsip backup lama sesuai retensi setelah selesai}
        {--prune-only : Hanya bersihkan arsip backup lama tanpa membuat backup baru}
        {--days= : Override jumlah hari retensi saat membersihkan backup lama}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Membuat arsip backup database SQL dan storage sistem, serta membersihkan backup lama sesuai retensi';

    /**
     * Execute the console command.
     */
    public function handle(SystemBackupService $backupService): int
    {
        $pruneOnly = (bool) $this->option('prune-only');
        $shouldPrune = $pruneOnly || (bool) $this->option('prune');
        $daysOption = $this->option('days');
        $retentionDays = is_numeric($daysOption) ? max(1, (int) $daysOption) : null;

        if (! $pruneOnly) {
            $type = strtolower(trim((string) $this->option('type')));

            if (! in_array($type, [
                SystemBackupService::TYPE_FULL,
                SystemBackupService::TYPE_DATABASE,
                SystemBackupService::TYPE_STORAGE,
            ], true)) {
                $this->error("Tipe backup '{$type}' tidak valid. Gunakan full, database, atau storage.");

                return self::FAILURE;
            }

            $this->info("Memulai proses backup ({$type})...");

            try {
                $result = $backupService->createBackup($type);
            } catch (Throwable $exception) {
                $this->error('Backup gagal: '.$exception->getMessage());

                return self::FAILURE;
            }

            $this->info(sprintf(
                'Backup berhasil dibuat: %s (%s)',
                $result['filename'],
                $result['size_formatted'],
            ));

            if (! empty($result['warnings'])) {
                foreach ($result['warnings'] as $warning) {
                    $this->warn('Peringatan: '.$warning);
                }
            }
        }

        if ($shouldPrune) {
            $pruneResult = $backupService->pruneOldBackups($retentionDays);
            $this->info(sprintf(
                'Pembersihan backup lama selesai (retensi %d hari): %d file dihapus (%s dibebaskan).',
                $pruneResult['retention_days'],
                $pruneResult['deleted_count'],
                $backupService->formatBytes($pruneResult['freed_bytes']),
            ));
        }

        return self::SUCCESS;
    }
}
