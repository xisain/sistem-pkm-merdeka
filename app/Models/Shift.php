<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'kode',
    'nama',
    'jam_mulai',
    'jam_selesai',
    'durasi_jam',
    'is_cross_day',
    'is_off',
    'toleransi_terlambat_menit',
    'batas_cutoff_pulang',
])]
class Shift extends Model
{
    use HasUuids;

    public const string TIMEZONE = 'Asia/Jakarta';

    protected $table = 'shifts';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'durasi_jam' => 0,
        'is_cross_day' => false,
        'is_off' => false,
        'toleransi_terlambat_menit' => 15,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'durasi_jam' => 'integer',
            'is_cross_day' => 'boolean',
            'is_off' => 'boolean',
            'toleransi_terlambat_menit' => 'integer',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ShiftSchedule::class, 'shift_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'shift_id');
    }

    /**
     * Compute the shift start timestamp in Asia/Jakarta for a given shift_date.
     */
    public function startAtForDate(Carbon $shiftDate): ?Carbon
    {
        if ($this->is_off || $this->jam_mulai === null) {
            return null;
        }

        $dateStr = $shiftDate->copy()->timezone(self::TIMEZONE)->toDateString();

        return Carbon::parse("{$dateStr} {$this->jam_mulai}", self::TIMEZONE);
    }

    /**
     * Compute the shift end timestamp in Asia/Jakarta for a given shift_date.
     * Cross-day shifts end on the following calendar day (+1 day).
     */
    public function endAtForDate(Carbon $shiftDate): ?Carbon
    {
        if ($this->is_off || $this->jam_selesai === null) {
            return null;
        }

        $endDate = $shiftDate->copy()->timezone(self::TIMEZONE);

        if ($this->is_cross_day) {
            $endDate->addDay();
        }

        return Carbon::parse("{$endDate->toDateString()} {$this->jam_selesai}", self::TIMEZONE);
    }

    /**
     * Compute the latest allowed check-out cutoff timestamp on the next day for cross-day shifts.
     */
    public function crossDayCutoffAtForDate(Carbon $shiftDate): ?Carbon
    {
        if (! $this->is_cross_day) {
            return null;
        }

        $nextDay = $shiftDate->copy()->timezone(self::TIMEZONE)->addDay()->toDateString();
        $cutoffTime = $this->batas_cutoff_pulang ?? '12:00:00';

        return Carbon::parse("{$nextDay} {$cutoffTime}", self::TIMEZONE);
    }

    /**
     * Compute the lateness deadline (jam_mulai + toleransi_terlambat_menit) in H:i:s format.
     */
    public function batasTerlambat(): ?string
    {
        if ($this->is_off || $this->jam_mulai === null) {
            return null;
        }

        $toleransi = max(0, (int) $this->toleransi_terlambat_menit);

        return Carbon::createFromFormat('H:i:s', substr((string) $this->jam_mulai, 0, 8), self::TIMEZONE)
            ->addMinutes($toleransi)
            ->format('H:i:s');
    }
}
