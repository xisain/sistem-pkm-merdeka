<?php

namespace App\Services\Absensi;

use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Pegawai;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ShiftScheduleService
{
    public const string TIMEZONE = 'Asia/Jakarta';

    /**
     * Resolve effective working schedule for a pegawai on a specific date.
     * Prioritizes per-date ShiftSchedule over global AbsensiPengaturan rules.
     *
     * @return array{
     *     is_working_day: bool,
     *     jam_masuk: ?string,
     *     jam_pulang: ?string,
     *     batas_terlambat: ?string,
     *     keterangan: string,
     *     shift_id: ?string,
     *     shift_kode: ?string,
     *     is_cross_day: bool,
     *     is_off: bool,
     *     shift_start_at: ?Carbon,
     *     shift_end_at: ?Carbon
     * }
     */
    public function resolveScheduleForDate(
        ?Pegawai $pegawai,
        Carbon $date,
        AbsensiPengaturan $pengaturan,
        ?ShiftSchedule $preloadedSchedule = null,
        bool $usePreloadedOnly = false,
    ): array {
        $shiftSchedule = $preloadedSchedule;

        if (! $usePreloadedOnly && $shiftSchedule === null && $pegawai !== null) {
            $shiftSchedule = ShiftSchedule::query()
                ->with('shift')
                ->where('pegawai_id', $pegawai->id)
                ->whereDate('shift_date', $date->toDateString())
                ->first();
        }

        if ($shiftSchedule?->shift !== null) {
            return $this->buildScheduleFromShift($shiftSchedule->shift, $date);
        }

        $base = $pengaturan->resolveScheduleForDate($date, $pegawai?->shift_tim);
        $dateStr = $date->copy()->timezone(self::TIMEZONE)->toDateString();

        return [
            'is_working_day' => $base['is_working_day'],
            'jam_masuk' => $base['jam_masuk'],
            'jam_pulang' => $base['jam_pulang'],
            'batas_terlambat' => $base['batas_terlambat'],
            'keterangan' => $base['keterangan'],
            'shift_id' => null,
            'shift_kode' => null,
            'is_cross_day' => false,
            'is_off' => ! $base['is_working_day'],
            'shift_start_at' => $base['jam_masuk'] !== null
                ? Carbon::parse("{$dateStr} {$base['jam_masuk']}", self::TIMEZONE)
                : null,
            'shift_end_at' => $base['jam_pulang'] !== null
                ? Carbon::parse("{$dateStr} {$base['jam_pulang']}", self::TIMEZONE)
                : null,
        ];
    }

    /**
     * Build a standardized schedule array from a Shift model for a given shift_date.
     *
     * @return array{
     *     is_working_day: bool,
     *     jam_masuk: ?string,
     *     jam_pulang: ?string,
     *     batas_terlambat: ?string,
     *     keterangan: string,
     *     shift_id: string,
     *     shift_kode: string,
     *     is_cross_day: bool,
     *     is_off: bool,
     *     shift_start_at: ?Carbon,
     *     shift_end_at: ?Carbon
     * }
     */
    public function buildScheduleFromShift(Shift $shift, Carbon $shiftDate): array
    {
        if ($shift->is_off) {
            return [
                'is_working_day' => false,
                'jam_masuk' => null,
                'jam_pulang' => null,
                'batas_terlambat' => null,
                'keterangan' => "Shift {$shift->kode} (Libur)",
                'shift_id' => $shift->id,
                'shift_kode' => $shift->kode,
                'is_cross_day' => false,
                'is_off' => true,
                'shift_start_at' => null,
                'shift_end_at' => null,
            ];
        }

        return [
            'is_working_day' => true,
            'jam_masuk' => $shift->jam_mulai !== null ? substr((string) $shift->jam_mulai, 0, 8) : null,
            'jam_pulang' => $shift->jam_selesai !== null ? substr((string) $shift->jam_selesai, 0, 8) : null,
            'batas_terlambat' => $shift->batasTerlambat(),
            'keterangan' => $shift->is_cross_day
                ? "{$shift->nama} ({$shift->kode}, Lintas Hari)"
                : "{$shift->nama} ({$shift->kode})",
            'shift_id' => $shift->id,
            'shift_kode' => $shift->kode,
            'is_cross_day' => $shift->is_cross_day,
            'is_off' => false,
            'shift_start_at' => $shift->startAtForDate($shiftDate),
            'shift_end_at' => $shift->endAtForDate($shiftDate),
        ];
    }

    /**
     * Find an open cross-day attendance record from yesterday that can still be checked out
     * before today's cutoff time (default 12:00 Asia/Jakarta).
     */
    public function resolveOpenCrossDayAttendance(User $user, Carbon $now): ?Absensi
    {
        $nowWib = $now->copy()->timezone(self::TIMEZONE);
        $yesterdayDate = $nowWib->copy()->subDay();
        $yesterdayStr = $yesterdayDate->toDateString();

        $record = Absensi::query()
            ->with('shift')
            ->where('user_id', $user->id)
            ->where(function ($query) use ($yesterdayStr): void {
                $query->whereDate('shift_date', $yesterdayStr)
                    ->orWhere(function ($fallback) use ($yesterdayStr): void {
                        $fallback->whereNull('shift_date')
                            ->whereDate('tanggal', $yesterdayStr);
                    });
            })
            ->whereNotNull('jam_masuk')
            ->whereNull('jam_keluar')
            ->first();

        if ($record === null) {
            return null;
        }

        $shift = $record->shift;

        if ($shift === null && $record->pegawai_id !== null) {
            $shift = ShiftSchedule::query()
                ->with('shift')
                ->where('pegawai_id', $record->pegawai_id)
                ->whereDate('shift_date', $yesterdayStr)
                ->first()
                ?->shift;
        }

        if ($shift === null || ! $shift->is_cross_day) {
            return null;
        }

        $cutoffAt = $shift->crossDayCutoffAtForDate($yesterdayDate);

        if ($cutoffAt !== null && $nowWib->greaterThan($cutoffAt)) {
            return null;
        }

        $record->setRelation('shift', $shift);

        return $record;
    }

    /**
     * Batch-load monthly shift schedules for a collection of employees to avoid N+1 queries.
     *
     * @param  Collection<int, Pegawai>  $pegawais
     * @return array<string, array<int, ShiftSchedule>>
     */
    public function loadMonthlySchedulesForPegawais(
        Collection $pegawais,
        Carbon $periodeStart,
        Carbon $periodeEnd,
    ): array {
        $pegawaiIds = $pegawais->pluck('id')->filter()->unique()->values();

        if ($pegawaiIds->isEmpty()) {
            return [];
        }

        $schedules = ShiftSchedule::query()
            ->with('shift')
            ->whereIn('pegawai_id', $pegawaiIds)
            ->whereBetween('shift_date', [$periodeStart->toDateString(), $periodeEnd->toDateString()])
            ->get();

        /** @var array<string, array<int, ShiftSchedule>> $indexed */
        $indexed = [];

        foreach ($schedules as $schedule) {
            $dayNum = $schedule->shift_date instanceof Carbon
                ? $schedule->shift_date->day
                : Carbon::parse((string) $schedule->shift_date)->day;
            $indexed[$schedule->pegawai_id][$dayNum] = $schedule;
        }

        return $indexed;
    }

    /**
     * Determine whether an attendance record represents an early check-out, accounting for cross-day shifts.
     *
     * @param  array{
     *     jam_pulang: ?string,
     *     is_cross_day: bool,
     *     shift_end_at: ?Carbon
     * }  $schedule
     */
    public function isPulangCepat(array $schedule, ?Absensi $record, ?string $jamKeluarRaw): bool
    {
        if ($record === null || $jamKeluarRaw === null || $schedule['jam_pulang'] === null) {
            return false;
        }

        if ($schedule['is_cross_day'] && $schedule['shift_end_at'] !== null) {
            if ($record->checked_out_at !== null) {
                return $record->checked_out_at
                    ->copy()
                    ->timezone(self::TIMEZONE)
                    ->lessThan($schedule['shift_end_at']);
            }
        }

        return $jamKeluarRaw < $schedule['jam_pulang'];
    }
}
