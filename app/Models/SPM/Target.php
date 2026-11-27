<?php

namespace App\Models\SPM;

use App\Enums\SPM\StatusDataBulanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'indikator_id',
    'tahun',
    'jumlah_sasaran',
    'target_persentase',
    'keterangan',
    'created_by',
])]
class Target extends Model
{
    use HasUuids;

    protected $table = 'spm_target';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'jumlah_sasaran' => 'integer',
            'target_persentase' => 'decimal:2',
        ];
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class, 'indikator_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function dataBulanan(): HasMany
    {
        return $this->hasMany(DataBulanan::class, 'target_id');
    }

    public function evaluasi(): HasMany
    {
        return $this->hasMany(Evaluasi::class, 'target_id');
    }

    public function totalTerlayani(bool $verifiedOnly = false): int
    {
        if ($this->relationLoaded('dataBulanan')) {
            $collection = $verifiedOnly
                ? $this->dataBulanan->where('status', StatusDataBulanan::Diverifikasi)
                : $this->dataBulanan;

            return (int) $collection->sum('jumlah_terlayani');
        }

        $query = $this->dataBulanan();

        if ($verifiedOnly) {
            $query->where('status', StatusDataBulanan::Diverifikasi->value);
        }

        return (int) $query->sum('jumlah_terlayani');
    }

    public function persentaseKumulatif(bool $verifiedOnly = false): float
    {
        if ($this->jumlah_sasaran <= 0) {
            return 0.0;
        }

        return round(($this->totalTerlayani($verifiedOnly) / $this->jumlah_sasaran) * 100, 2);
    }
}
