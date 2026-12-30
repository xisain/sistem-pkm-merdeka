<?php

namespace App\Http\Controllers\Backup;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backup\StoreBackupRequest;
use App\Services\Backup\SystemBackupService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupController extends Controller
{
    public function __construct(
        private readonly SystemBackupService $backupService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()?->loadMissing('role');
        abort_unless($user !== null && $user->hasRole('admin'), 403);

        $backups = $this->backupService->listBackups();
        $summary = $this->backupService->getSummary($backups);

        return view('backup.index', compact('backups', 'summary'));
    }

    public function store(StoreBackupRequest $request): RedirectResponse
    {
        $type = (string) $request->validated('type');

        try {
            $result = $this->backupService->createBackup($type, $request->user());
        } catch (Throwable $exception) {
            return redirect()
                ->route('admin.backup.index')
                ->with('error', 'Gagal membuat backup: '.$exception->getMessage());
        }

        $message = sprintf(
            'Backup %s berhasil dibuat (%s — %s).',
            strtolower((string) $result['type_label']),
            (string) $result['filename'],
            (string) $result['size_formatted'],
        );

        if (! empty($result['warnings'])) {
            $message .= ' Catatan: '.implode(' | ', $result['warnings']);
        }

        return redirect()
            ->route('admin.backup.index')
            ->with('success', $message);
    }

    public function download(Request $request, string $filename): StreamedResponse
    {
        $user = $request->user()?->loadMissing('role');
        abort_unless($user !== null && $user->hasRole('admin'), 403);

        return $this->backupService->downloadBackup($filename, $user);
    }

    public function destroy(Request $request, string $filename): RedirectResponse
    {
        $user = $request->user()?->loadMissing('role');
        abort_unless($user !== null && $user->hasRole('admin'), 403);

        try {
            $this->backupService->deleteBackup($filename, $user);
        } catch (Throwable $exception) {
            return redirect()
                ->route('admin.backup.index')
                ->with('error', 'Gagal menghapus backup: '.$exception->getMessage());
        }

        return redirect()
            ->route('admin.backup.index')
            ->with('success', "Arsip backup {$filename} berhasil dihapus.");
    }

    public function prune(Request $request): RedirectResponse
    {
        $user = $request->user()?->loadMissing('role');
        abort_unless($user !== null && $user->hasRole('admin'), 403);

        $result = $this->backupService->pruneOldBackups(actor: $user);

        if ($result['deleted_count'] === 0) {
            return redirect()
                ->route('admin.backup.index')
                ->with('success', "Tidak ada arsip backup yang melebihi batas retensi {$result['retention_days']} hari.");
        }

        return redirect()
            ->route('admin.backup.index')
            ->with('success', sprintf(
                '%d arsip backup lama berhasil dibersihkan (%s dibebaskan).',
                $result['deleted_count'],
                $this->backupService->formatBytes($result['freed_bytes']),
            ));
    }
}
