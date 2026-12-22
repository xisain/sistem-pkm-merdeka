<?php

namespace App\Models;

use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use Database\Factories\AbsensiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable([
    'user_id',
    'pegawai_id',
    'shift_id',
    'lokasi_masuk_id',
    'lokasi_keluar_id',
    'tanggal',
    'shift_date',
    'jam_masuk',
    'checked_in_at',
    'jam_keluar',
    'checked_out_at',
    'latitude_masuk',
    'longitude_masuk',
    'akurasi_masuk',
    'jarak_masuk_meter',
    'latitude_keluar',
    'longitude_keluar',
    'akurasi_keluar',
    'jarak_keluar_meter',
    'status',
    'keterangan',
    'kegiatan_harian',
    'foto_masuk_path',
    'foto_keluar_path',
    'ip_masuk',
    'ip_keluar',
    'user_agent_masuk',
    'user_agent_keluar',
    'device_hash_masuk',
    'device_hash_keluar',
    'is_anomali',
    'catatan_anomali',
])]
class Absensi extends Model
{
    /** @use HasFactory<AbsensiFactory> */
    use HasFactory, HasUuids;

    protected $table = 'absensi';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'Hadir',
        'is_anomali' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'shift_date' => 'date',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'latitude_masuk' => 'float',
            'longitude_masuk' => 'float',
            'akurasi_masuk' => 'float',
            'jarak_masuk_meter' => 'integer',
            'latitude_keluar' => 'float',
            'longitude_keluar' => 'float',
            'akurasi_keluar' => 'float',
            'jarak_keluar_meter' => 'integer',
            'is_anomali' => 'boolean',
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

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function lokasiMasuk(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_masuk_id');
    }

    public function lokasiKeluar(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_keluar_id');
    }

    /**
     * Compute total work duration in minutes between check-in and check-out times, supporting cross-day shifts.
     */
    public function durasiKerjaMenit(): ?int
    {
        if ($this->checked_in_at !== null && $this->checked_out_at !== null) {
            $checkedInWib = $this->checked_in_at->copy()->timezone('Asia/Jakarta');
            $checkedOutWib = $this->checked_out_at->copy()->timezone('Asia/Jakarta');
            $inMatches = $this->jam_masuk === null || $checkedInWib->format('H:i') === substr((string) $this->jam_masuk, 0, 5);
            $outMatches = $this->jam_keluar === null || $checkedOutWib->format('H:i') === substr((string) $this->jam_keluar, 0, 5);

            if ($inMatches && $outMatches) {
                if ($this->checked_out_at->lessThan($this->checked_in_at)) {
                    return null;
                }

                return (int) $this->checked_in_at->diffInMinutes($this->checked_out_at);
            }
        }

        if ($this->jam_masuk === null || $this->jam_keluar === null) {
            return null;
        }

        $dateStr = $this->tanggal instanceof Carbon
            ? $this->tanggal->toDateString()
            : (string) $this->tanggal;

        $start = Carbon::parse("{$dateStr} {$this->jam_masuk}");
        $end = Carbon::parse("{$dateStr} {$this->jam_keluar}");

        if ($end->lessThanOrEqualTo($start) && $this->relationLoaded('shift') && $this->shift?->is_cross_day) {
            $end->addDay();
        }

        if ($end->lessThan($start)) {
            return null;
        }

        return (int) $start->diffInMinutes($end);
    }

    /**
     * Format work duration between check-in and check-out times, supporting cross-day shifts.
     */
    public function durasiKerja(): ?string
    {
        $totalMinutes = $this->durasiKerjaMenit();

        if ($totalMinutes === null) {
            return null;
        }

        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        return "{$hours}j {$minutes}m";
    }
}
