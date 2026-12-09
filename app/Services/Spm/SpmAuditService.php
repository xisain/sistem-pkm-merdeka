<?php

namespace App\Services\Spm;

use App\Enums\Spm\TipeEventAuditSpm;
use App\Models\Spm\SpmAuditLog;
use App\Models\Spm\SpmIndikator;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SpmAuditService
{
    /**
     * Catat satu event audit operasional SPM.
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

        return SpmAuditLog::query()->create([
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
    }
}
