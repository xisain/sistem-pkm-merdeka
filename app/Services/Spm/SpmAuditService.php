<?php

namespace App\Services\Spm;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Enums\Spm\TipeEventAuditSpm;
use App\Models\Spm\SpmAuditLog;
use App\Models\Spm\SpmIndikator;
use App\Models\User;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SpmAuditService
{
    public function __construct(private readonly ActivityAuditService $activityAuditService) {}

    /**
     * Catat satu event audit operasional SPM sekaligus sinkronkan ke audit aktivitas global.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        TipeEventAuditSpm $tipeEvent,
        ?User $actor,
        string $deskripsi,
        ?SpmIndikator $indikator = null,
        ?int $tahun = null,
        ?int $bulan = null,
        array $metadata = [],
        ?Request $request = null,
    ): SpmAuditLog {
        $activeRequest = $request ?? (app()->bound('request') ? request() : null);
        $ipAddress = $activeRequest instanceof Request ? $activeRequest->ip() : null;
        $userAgent = $activeRequest instanceof Request ? $activeRequest->userAgent() : null;

        $spmLog = SpmAuditLog::query()->create([
            'actor_user_id' => $actor?->id,
            'indikator_id' => $indikator?->id,
            'tipe_event' => $tipeEvent,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'deskripsi' => $deskripsi,
            'ip_address' => $ipAddress !== null ? Str::limit($ipAddress, 45, '') : null,
            'user_agent' => $userAgent !== null ? Str::limit($userAgent, 255, '') : null,
            'metadata' => $metadata !== [] ? $metadata : null,
        ]);

        $changes = is_array($metadata['changes'] ?? null) ? $metadata['changes'] : [];
        $globalMetadata = array_filter([
            'spm_audit_log_id' => $spmLog->id,
            'tipe_event_spm' => $tipeEvent->value,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'catatan_kunci' => $metadata['catatan_kunci'] ?? null,
            'nama_file' => $metadata['nama_file'] ?? null,
            'source_tahun' => $metadata['source_tahun'] ?? null,
            'target_tahun' => $metadata['target_tahun'] ?? null,
            'copied_count' => $metadata['copied_count'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        $subjectLabel = $indikator !== null
            ? "{$indikator->kode} — {$indikator->nama_indikator}"
            : ($tahun !== null ? ($bulan !== null ? "SPM Periode {$bulan}/{$tahun}" : "SPM Tahun {$tahun}") : 'Modul SPM');

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Spm,
            aksi: $this->mapSpmEventToGlobalAction($tipeEvent),
            actor: $actor,
            deskripsi: $deskripsi,
            subject: $indikator ?? $spmLog,
            subjectLabel: $subjectLabel,
            changes: $changes,
            metadata: $globalMetadata,
            request: $activeRequest,
        );

        return $spmLog;
    }

    private function mapSpmEventToGlobalAction(TipeEventAuditSpm $tipeEvent): AksiAuditAktivitas
    {
        return match ($tipeEvent) {
            TipeEventAuditSpm::PeriodeDikunci => AksiAuditAktivitas::Lock,
            TipeEventAuditSpm::PeriodeDibuka => AksiAuditAktivitas::Unlock,
            TipeEventAuditSpm::BuktiDiunggah => AksiAuditAktivitas::Upload,
            TipeEventAuditSpm::BuktiDihapus => AksiAuditAktivitas::Delete,
            default => AksiAuditAktivitas::Update,
        };
    }
}
