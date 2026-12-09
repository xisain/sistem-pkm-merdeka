<?php

namespace App\Services\Audit;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\Audit\ActivityAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ActivityAuditService
{
    /**
     * Sensitive attribute keys that must never be stored in audit diffs.
     *
     * @var list<string>
     */
    private const array REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'remember_token',
        '_token',
    ];

    /**
     * Catat satu event aktivitas sistem ke tabel activity_audit_log.
     *
     * @param  array<int, array<string, mixed>>|array<string, mixed>  $changes
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        ModulAuditAktivitas $modul,
        AksiAuditAktivitas $aksi,
        ?User $actor,
        string $deskripsi,
        ?Model $subject = null,
        ?string $subjectLabel = null,
        array $changes = [],
        array $metadata = [],
        ?Request $request = null,
    ): ActivityAuditLog {
        $activeRequest = $request ?? (app()->bound('request') ? request() : null);
        $ipAddress = $activeRequest instanceof Request ? $activeRequest->ip() : null;
        $userAgent = $activeRequest instanceof Request ? $activeRequest->userAgent() : null;

        return ActivityAuditLog::query()->create([
            'actor_user_id' => $actor?->id,
            'modul' => $modul,
            'aksi' => $aksi,
            'subject_type' => $subject !== null ? class_basename($subject) : null,
            'subject_id' => $subject !== null ? (string) $subject->getKey() : null,
            'subject_label' => $subjectLabel !== null ? Str::limit($subjectLabel, 200, '') : null,
            'deskripsi' => $deskripsi,
            'changes' => $changes !== [] ? $changes : null,
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_address' => $ipAddress !== null ? Str::limit($ipAddress, 45, '') : null,
            'user_agent' => $userAgent !== null ? Str::limit($userAgent, 255, '') : null,
        ]);
    }

    /**
     * Bangun daftar perubahan field (sebelum -> sesudah) yang aman dan ramah dibaca.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  array<string, string>  $labels
     * @return list<array{field: string, label: string, before: mixed, after: mixed}>
     */
    public function buildDiff(array $before, array $after, array $labels = []): array
    {
        $allKeys = array_values(array_unique(array_merge(array_keys($before), array_keys($after))));
        $diff = [];

        foreach ($allKeys as $key) {
            if (in_array(strtolower($key), self::REDACTED_KEYS, true)) {
                continue;
            }

            $oldVal = $before[$key] ?? null;
            $newVal = $after[$key] ?? null;

            if ($oldVal === $newVal) {
                continue;
            }

            $diff[] = [
                'field' => $key,
                'label' => $labels[$key] ?? Str::headline($key),
                'before' => $this->normalizeValue($oldVal),
                'after' => $this->normalizeValue($newVal),
            ];
        }

        return $diff;
    }

    private function normalizeValue(mixed $value): mixed
    {
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if ($value === '') {
            return null;
        }

        return $value;
    }
}
