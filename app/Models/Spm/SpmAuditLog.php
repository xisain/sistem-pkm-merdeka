<?php

namespace App\Models\Spm;

use App\Enums\Spm\TipeEventAuditSpm;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'actor_user_id',
    'indikator_id',
    'tipe_event',
    'tahun',
    'bulan',
    'deskripsi',
    'ip_address',
    'user_agent',
    'metadata',
])]
class SpmAuditLog extends Model
{
    use HasUuids;

    protected $table = 'spm_audit_log';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe_event' => TipeEventAuditSpm::class,
            'tahun' => 'integer',
            'bulan' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(SpmIndikator::class, 'indikator_id');
    }
}
