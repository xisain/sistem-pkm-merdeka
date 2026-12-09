<?php

namespace App\Models\Audit;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'actor_user_id',
    'modul',
    'aksi',
    'subject_type',
    'subject_id',
    'subject_label',
    'deskripsi',
    'changes',
    'metadata',
    'ip_address',
    'user_agent',
])]
class ActivityAuditLog extends Model
{
    use HasUuids;

    protected $table = 'activity_audit_log';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'modul' => ModulAuditAktivitas::class,
            'aksi' => AksiAuditAktivitas::class,
            'changes' => 'array',
            'metadata' => 'array',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
