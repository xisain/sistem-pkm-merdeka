<?php

namespace App\Models\SPM;

use App\Enums\SPM\PeriodeEvaluasi;
use App\Enums\SPM\StatusRtl;
use App\Models\Master\Pegawai;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'target_id',
    'data_bulanan_id',
    'periode_tipe',
    'periode_nilai',
    'analisis_masalah',
    'akar_penyebab',
    'rencana_tindak_lanjut',
    'pic_pegawai_id',
    'tenggat_waktu',
    'status_rtl',
    'evaluated_by',
])]
class Evaluasi extends Model
{
    use HasUuids;

    protected $table = 'spm_evaluasi';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periode_tipe' => PeriodeEvaluasi::class,
            'periode_nilai' => 'integer',
            'tenggat_waktu' => 'date',
            'status_rtl' => StatusRtl::class,
        ];
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class, 'target_id');
    }

    public function dataBulanan(): BelongsTo
    {
        return $this->belongsTo(DataBulanan::class, 'data_bulanan_id');
    }

    public function picPegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pic_pegawai_id');
    }

    public function evaluatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }
}
