<?php

namespace App\Models\SPM;

use App\Models\Master\Pegawai;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable('nama_indikator', 'penanggung_jawab_id')]
class Indikator extends Model
{
    public function penanggung_jawab(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }
}
