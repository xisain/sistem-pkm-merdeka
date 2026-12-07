<?php

namespace App\Models\Spm;

use App\Models\User;
use Database\Factories\Spm\SpmCapaianBulananFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'indikator_id',
    'tahun',
    'bulan',
    'jumlah_dilayani',
    'kendala',
    'rencana_tindak_lanjut',
    'diinput_oleh',
    'diubah_oleh',
])]
class SpmCapaianBulanan extends Model
{
    /** @use HasFactory<SpmCapaianBulananFactory> */
    use HasFactory, HasUuids;

    protected $table = 'spm_capaian_bulanan';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'jumlah_dilayani' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'jumlah_dilayani' => 'integer',
        ];
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(SpmIndikator::class, 'indikator_id');
    }

    public function penginput(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diinput_oleh');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }

    public function bukti(): HasMany
    {
        return $this->hasMany(SpmCapaianBukti::class, 'capaian_id')->orderBy('created_at');
    }
}
