<?php

namespace App\Models\Spm;

use App\Models\User;
use Database\Factories\Spm\SpmTargetTahunanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'indikator_id',
    'tahun',
    'jumlah_sasaran',
    'catatan',
    'created_by',
    'updated_by',
])]
class SpmTargetTahunan extends Model
{
    /** @use HasFactory<SpmTargetTahunanFactory> */
    use HasFactory, HasUuids;

    protected $table = 'spm_target_tahunan';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'jumlah_sasaran' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'jumlah_sasaran' => 'integer',
        ];
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(SpmIndikator::class, 'indikator_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
