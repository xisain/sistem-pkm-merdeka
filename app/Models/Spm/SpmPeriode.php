<?php

namespace App\Models\Spm;

use App\Enums\Spm\StatusPeriodeSpm;
use App\Models\User;
use Database\Factories\Spm\SpmPeriodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahun',
    'bulan',
    'status',
    'dikunci_oleh',
    'dikunci_pada',
    'catatan_kunci',
])]
class SpmPeriode extends Model
{
    /** @use HasFactory<SpmPeriodeFactory> */
    use HasFactory, HasUuids;

    protected $table = 'spm_periode';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'terbuka',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'status' => StatusPeriodeSpm::class,
            'dikunci_pada' => 'datetime',
        ];
    }

    public function pengunci(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikunci_oleh');
    }

    public function isLocked(): bool
    {
        return $this->status?->isLocked() ?? false;
    }
}
