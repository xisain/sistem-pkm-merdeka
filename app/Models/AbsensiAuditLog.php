<?php

namespace App\Models;

use App\Enums\Absensi\TingkatAnomali;
use App\Enums\Absensi\TipeEventAudit;
use App\Models\Master\Pegawai;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'pegawai_id',
    'absensi_id',
    'actor_user_id',
    'tipe_event',
    'tingkat',
    'deskripsi',
    'ip_address',
    'user_agent',
    'device_hash',
    'latitude',
    'longitude',
    'akurasi_gps',
    'metadata',
    'sudah_ditinjau',
    'ditinjau_oleh',
    'ditinjau_pada',
])]
class AbsensiAuditLog extends Model
{
    use HasUuids;

    protected $table = 'absensi_audit_log';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sudah_ditinjau' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe_event' => TipeEventAudit::class,
            'tingkat' => TingkatAnomali::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'akurasi_gps' => 'float',
            'metadata' => 'array',
            'sudah_ditinjau' => 'boolean',
            'ditinjau_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function absensi(): BelongsTo
    {
        return $this->belongsTo(Absensi::class, 'absensi_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }
}
