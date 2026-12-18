<?php

namespace App\Models\Master;

use App\Models\Absensi;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'jabatan_id',
    'unit_id',
    'shift_tim',
    'nama',
    'jenis_kelamin',
    'nip',
    'nik',
    'tempat',
    'tanggal_lahir',
    'status_perkawinan',
    'agama',
    'status_kepegawaian',
    'golongan_ruang',
    'tmt_golongan',
    'masa_kerja_tahun',
    'masa_kerja_bulan',
    'pendidikan',
    'nama_sekolah',
    'tahun_lulus',
    'nomor_ijazah',
    'wajib_str',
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
    use HasUuids;

    protected $table = 'master_pegawai';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_kelamin' => 'boolean',
            'tanggal_lahir' => 'date',
            'tmt_golongan' => 'date',
            'wajib_str' => 'boolean',
            'str_seumur_hidup' => 'boolean',
            'str_periode' => 'date',
            'str_kadaluarsa' => 'date',
            'sip_periode' => 'date',
            'sip_kadaluarsa' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function users(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'pegawai_id');
    }

    public function shiftSchedules(): HasMany
    {
        return $this->hasMany(ShiftSchedule::class, 'pegawai_id');
    }

    /**
     * Format employee shift team into a human-readable label.
     */
    public function shiftTimLabel(): string
    {
        return match ($this->shift_tim) {
            'A' => 'Tim A',
            'B' => 'Tim B',
            'KADER_PUSTU' => 'Kader Pustu',
            'SATPAM' => 'Satpam (Shift)',
            default => 'Non-Shift',
        };
    }
}
