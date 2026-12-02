<?php

namespace App\Models;

use App\Enums\Absensi\JenisPengajuanAbsensi;
use App\Enums\Absensi\StatusPengajuanAbsensi;
use App\Models\Master\Pegawai;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'pegawai_id',
    'jenis',
    'tanggal_mulai',
    'tanggal_selesai',
    'jam_koreksi',
    'alasan',
    'lampiran_path',
    'status',
    'diproses_oleh',
    'diproses_pada',
    'catatan_penyetuju',
])]
class AbsensiPengajuan extends Model
{
    use HasUuids;

    protected $table = 'absensi_pengajuan';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'Menunggu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisPengajuanAbsensi::class,
            'status' => StatusPengajuanAbsensi::class,
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diproses_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
