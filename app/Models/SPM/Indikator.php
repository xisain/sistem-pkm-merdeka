<?php

namespace App\Models\SPM;

use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'kode_indikator',
    'nama_indikator',
    'definisi_operasional',
    'satuan',
    'unit_id',
    'penanggung_jawab_id',
    'is_active',
    'urutan',
])]
class Indikator extends Model
{
    use HasUuids;

    protected $table = 'spm_indikator';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'penanggung_jawab_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(Target::class, 'indikator_id');
    }

    public function dataBulanan(): HasManyThrough
    {
        return $this->hasManyThrough(
            DataBulanan::class,
            Target::class,
            'indikator_id',
            'target_id'
        );
    }

    public function evaluasi(): HasManyThrough
    {
        return $this->hasManyThrough(
            Evaluasi::class,
            Target::class,
            'indikator_id',
            'target_id'
        );
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeAktif(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function targetForYear(int $tahun): ?Target
    {
        if ($this->relationLoaded('targets')) {
            return $this->targets->firstWhere('tahun', $tahun);
        }

        return $this->targets()->where('tahun', $tahun)->first();
    }
}
