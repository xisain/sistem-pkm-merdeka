<?php

namespace App\Models\SPM;

use App\Enums\SPM\AksiRiwayatData;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'data_bulanan_id',
    'aksi',
    'nilai_sebelum',
    'nilai_sesudah',
    'alasan_perubahan',
    'changed_by',
    'created_at',
])]
class RiwayatData extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'spm_riwayat_data';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aksi' => AksiRiwayatData::class,
            'nilai_sebelum' => 'array',
            'nilai_sesudah' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function dataBulanan(): BelongsTo
    {
        return $this->belongsTo(DataBulanan::class, 'data_bulanan_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
