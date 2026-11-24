<?php

namespace App\Models\Master;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

#[Fillable([
    'user_id',
    'jabatan_id',
    'unit_id',
    'nama',
    'jenis_kelamin',
    'nip',
    'status_kepegawaian',
    'pendidikan',
    'agama',
    'tempat',
    'tanggal_lahir',
    'str_nomor',
    'str_seumur_hidup',
    'str_periode',
    'str_kadaluarsa',
    'sip_nomor',
    'sip_periode',
    'sip_kadaluarsa',
    'email',
    'nomor_hp',
])]
class Pegawai extends Model
{
    Use HasUuids;
    protected $table = 'data_master_pegawai';

    protected function casts(): array {
        return [
            'jenis_kelamin' => 'boolean',
            'tanggal_lahir' => 'datetime',
            'str_seumur_hidup' => 'boolean',
            'str_periode' => 'date',
            'str_kadaluarsa' => 'date',
            'sip_periode' => 'date',
            'sip_kadaluarsa' => 'date',
        ];
    }
    public function users() : BelongsTo {
            return $this->belongsTo(User::class);
    }
}
