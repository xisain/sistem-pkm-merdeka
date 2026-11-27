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
    'target_id',
    'bulan',
    'jumlah_terlayani',
    'capaian_persentase',
    'status',
    'catatan',
    'bukti_dukung_path',
    'input_by',
    'verified_by',
    'verified_at',
    'catatan_verifikasi',
])]
class DataBulanan extends Model
{
    use HasUuids;

    protected $table = 'spm_data_bulanan';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'jumlah_terlayani' => 'integer',
            'capaian_persentase' => 'decimal:2',
            'status' => StatusDataBulanan::class,
            'verified_at' => 'datetime',
        ];
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class, 'target_id');
    }

    public function inputBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatData::class, 'data_bulanan_id');
    }

    public function evaluasi(): HasMany
    {
        return $this->hasMany(Evaluasi::class, 'data_bulanan_id');
    }

    public function hitungCapaianPersentase(): float
    {
        $sasaran = $this->target?->jumlah_sasaran ?? 0;

        if ($sasaran <= 0) {
            return 0.0;
        }

        return round(($this->jumlah_terlayani / $sasaran) * 100, 2);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [
            StatusDataBulanan::Draft,
            StatusDataBulanan::Ditolak,
        ], true);
    }
}
