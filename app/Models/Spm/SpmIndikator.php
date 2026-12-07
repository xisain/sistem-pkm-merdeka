<?php

namespace App\Models\Spm;

use App\Models\Master\Unit;
use App\Models\User;
use Database\Factories\Spm\SpmIndikatorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'unit_id',
    'pj_user_id',
    'kode',
    'nama_indikator',
    'satuan_sasaran',
    'definisi_operasional',
    'urutan',
    'is_active',
])]
class SpmIndikator extends Model
{
    /** @use HasFactory<SpmIndikatorFactory> */
    use HasFactory, HasUuids;

    protected $table = 'spm_indikator';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'urutan' => 0,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function pjUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pj_user_id');
    }

    public function isHandledBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->hasRole('admin', 'programmer', 'kapus', 'kepala_tu')) {
            return true;
        }

        return $this->pj_user_id !== null && $this->pj_user_id === $user->id;
    }

    public function targets(): HasMany
    {
        return $this->hasMany(SpmTargetTahunan::class, 'indikator_id');
    }

    public function capaianBulanan(): HasMany
    {
        return $this->hasMany(SpmCapaianBulanan::class, 'indikator_id');
    }
}
