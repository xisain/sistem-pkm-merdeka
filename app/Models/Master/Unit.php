<?php

namespace App\Models\Master;

use App\Models\SPM\Indikator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nama_unit',
    'is_active',
])]
class Unit extends Model
{
    use HasUuids;

    protected $table = 'master_unit';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'unit_id');
    }

    public function indikatorSpm(): HasMany
    {
        return $this->hasMany(Indikator::class, 'unit_id');
    }
}
