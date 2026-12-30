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
     *     batas_cutoff_pulang: ?string,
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
            'is_holiday' => (bool) ($base['is_holiday'] ?? false),
            'blokir_presensi' => (bool) ($base['blokir_presensi'] ?? false),
            'jam_masuk' => $base['jam_masuk'],
            'jam_pulang' => $base['jam_pulang'],
            'batas_terlambat' => $base['batas_terlambat'],
            'batas_cutoff_pulang' => null,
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
     *     batas_cutoff_pulang: ?string,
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
                'is_holiday' => false,
                'blokir_presensi' => false,
                'jam_masuk' => null,
                'jam_pulang' => null,
                'batas_terlambat' => null,
                'batas_cutoff_pulang' => null,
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
            'is_holiday' => false,
            'blokir_presensi' => false,
            'jam_masuk' => $shift->jam_mulai !== null ? substr((string) $shift->jam_mulai, 0, 8) : null,
            'jam_pulang' => $shift->jam_selesai !== null ? substr((string) $shift->jam_selesai, 0, 8) : null,
            'batas_terlambat' => $shift->batasTerlambat(),
            'batas_cutoff_pulang' => $shift->is_cross_day
                ? ($shift->batas_cutoff_pulang ? substr((string) $shift->batas_cutoff_pulang, 0, 8) : '12:00:00')
                : null,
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
                    ->orWhereDate('tanggal', $yesterdayStr);
            })
            ->whereNotNull('jam_masuk')
            ->whereNull('jam_keluar')
            ->first();

        if ($record === null) {
            return null;
        }

        $shift = $record->shift;

        if ($shift === null) {
            $pegawaiId = $record->pegawai_id ?? Pegawai::query()->where('user_id', $user->id)->value('id');

            if ($pegawaiId !== null) {
                $shift = ShiftSchedule::query()
                    ->with('shift')
                    ->where('pegawai_id', $pegawaiId)
                    ->whereDate('shift_date', $yesterdayStr)
                    ->first()
                    ?->shift;
            }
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
     * Resolve an active cross-day shift from yesterday when a guard checks in after midnight
     * while still inside yesterday's cross-day shift window and without an existing record for yesterday.
     *
     * @return array{
     *     shift_date: Carbon,
     *     schedule: array{
     *         is_working_day: bool,
     *         jam_masuk: ?string,
     *         jam_pulang: ?string,
     *         batas_terlambat: ?string,
     *         batas_cutoff_pulang: ?string,
     *         keterangan: string,
     *         shift_id: string,
     *         shift_kode: string,
     *         is_cross_day: bool,
     *         is_off: bool,
     *         shift_start_at: ?Carbon,
     *         shift_end_at: ?Carbon
     *     }
     * }|null
     */
    public function resolveActiveYesterdayCrossDayShiftForCheckIn(User $user, ?Pegawai $pegawai, Carbon $now): ?array
    {
        if ($pegawai === null) {
            return null;
        }

        $nowWib = $now->copy()->timezone(self::TIMEZONE);
        $yesterdayDate = $nowWib->copy()->subDay()->startOfDay();
        $yesterdayStr = $yesterdayDate->toDateString();

        $yesterdayShift = ShiftSchedule::query()
            ->with('shift')
            ->where('pegawai_id', $pegawai->id)
            ->whereDate('shift_date', $yesterdayStr)
            ->first()
            ?->shift;

        if ($yesterdayShift === null || ! $yesterdayShift->is_cross_day || $yesterdayShift->is_off) {
            return null;
        }

        $shiftEndAt = $yesterdayShift->endAtForDate($yesterdayDate);

        if ($shiftEndAt === null || $nowWib->greaterThanOrEqualTo($shiftEndAt)) {
            return null;
        }

        $alreadyHasYesterdayRecord = Absensi::query()
            ->where('user_id', $user->id)
            ->where(function ($query) use ($yesterdayStr): void {
                $query->whereDate('shift_date', $yesterdayStr)
                    ->orWhereDate('tanggal', $yesterdayStr);
            })
            ->exists();

        if ($alreadyHasYesterdayRecord) {
            return null;
        }

        return [
            'shift_date' => $yesterdayDate,
            'schedule' => $this->buildScheduleFromShift($yesterdayShift, $yesterdayDate),
        ];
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
     * Resolve the calendar date for a check-out time on a shift, accounting for cross-day shifts
     * including 24-hour shifts where jam_selesai >= jam_mulai (e.g., 07:00 -> 07:00 +1 day).
     *
     * @param  array{
     *     is_cross_day: bool,
     *     jam_masuk?: ?string,
     *     jam_pulang?: ?string,
     *     batas_cutoff_pulang?: ?string
     * }  $schedule
     */
    public function resolveCrossDayCheckoutDate(
        array $schedule,
        Carbon $shiftDate,
        ?string $jamMasukRaw,
        string $jamKeluarRaw,
    ): Carbon {
        $baseDate = $shiftDate->copy()->timezone(self::TIMEZONE)->startOfDay();

        if (! ($schedule['is_cross_day'] ?? false)) {
            return $baseDate;
        }

        $keluarTime = substr($jamKeluarRaw, 0, 8);
        $masukTime = $jamMasukRaw !== null ? substr($jamMasukRaw, 0, 8) : null;

        if ($masukTime !== null && $keluarTime <= $masukTime) {
            return $baseDate->addDay();
        }

        $schedStart = isset($schedule['jam_masuk']) && $schedule['jam_masuk'] !== null
            ? substr((string) $schedule['jam_masuk'], 0, 8)
            : null;
        $schedEnd = isset($schedule['jam_pulang']) && $schedule['jam_pulang'] !== null
            ? substr((string) $schedule['jam_pulang'], 0, 8)
            : null;
        $cutoff = isset($schedule['batas_cutoff_pulang']) && $schedule['batas_cutoff_pulang'] !== null
            ? substr((string) $schedule['batas_cutoff_pulang'], 0, 8)
            : '12:00:00';

        // For 24-hour style cross-day shifts (e.g. 07:00 -> 07:00 +1 day), morning check-out up to cutoff belongs to H+1.
        if ($schedStart !== null && $schedEnd !== null && $schedEnd >= $schedStart && $keluarTime <= $cutoff) {
            return $baseDate->addDay();
        }

        return $baseDate;
    }

    /**
     * Determine whether a check-in time is late at minute precision (ignoring seconds).
     *
     * @param  array{
     *     batas_terlambat: ?string,
     *     jam_masuk?: ?string,
     *     shift_start_at?: ?Carbon
     * }  $schedule
     */
    public function isTerlambat(array $schedule, ?string $jamMasukRaw, ?Carbon $checkedInAt = null): bool
    {
        if ($jamMasukRaw === null || $schedule['batas_terlambat'] === null) {
            return false;
        }

        $batasShort = substr($schedule['batas_terlambat'], 0, 5);
        $masukShort = substr($jamMasukRaw, 0, 5);

        if (isset($schedule['shift_start_at']) && $schedule['shift_start_at'] instanceof Carbon) {
            $shiftStart = $schedule['shift_start_at']->copy()->timezone(self::TIMEZONE)->startOfMinute();
            $jamMulaiShort = isset($schedule['jam_masuk']) && $schedule['jam_masuk'] !== null
                ? substr((string) $schedule['jam_masuk'], 0, 5)
                : $shiftStart->format('H:i');

            $deadlineDate = $batasShort < $jamMulaiShort
                ? $shiftStart->copy()->addDay()->toDateString()
                : $shiftStart->toDateString();
            $deadlineAt = Carbon::parse("{$deadlineDate} {$batasShort}:00", self::TIMEZONE);

            if ($checkedInAt !== null) {
                $checkedInWib = $checkedInAt->copy()->timezone(self::TIMEZONE);

                if ($checkedInWib->format('H:i') === $masukShort) {
                    return $checkedInWib->startOfMinute()->greaterThan($deadlineAt);
                }
            }

            if ($batasShort < $jamMulaiShort) {
                $actualDate = $masukShort < $jamMulaiShort
                    ? $shiftStart->copy()->addDay()->toDateString()
                    : $shiftStart->toDateString();
                $actualIn = Carbon::parse("{$actualDate} {$masukShort}:00", self::TIMEZONE);

                return $actualIn->greaterThan($deadlineAt);
            }
        }

        return $masukShort > $batasShort;
    }

    /**
     * Determine whether an attendance record represents an early check-out, accounting for cross-day shifts.
     *
     * @param  array{
     *     jam_masuk?: ?string,
     *     jam_pulang: ?string,
     *     batas_cutoff_pulang?: ?string,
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

            $shiftDate = $record->shift_date instanceof Carbon
                ? $record->shift_date->copy()->timezone(self::TIMEZONE)
                : ($record->tanggal instanceof Carbon
                    ? $record->tanggal->copy()->timezone(self::TIMEZONE)
                    : $schedule['shift_end_at']->copy()->timezone(self::TIMEZONE)->subDay());

            $outDate = $this->resolveCrossDayCheckoutDate(
                schedule: $schedule,
                shiftDate: $shiftDate,
                jamMasukRaw: $record->jam_masuk ? substr((string) $record->jam_masuk, 0, 8) : null,
                jamKeluarRaw: substr($jamKeluarRaw, 0, 8),
            );

            $actualOut = Carbon::parse("{$outDate->toDateString()} ".substr($jamKeluarRaw, 0, 8), self::TIMEZONE);

            return $actualOut->lessThan($schedule['shift_end_at']);
        }

        return $jamKeluarRaw < $schedule['jam_pulang'];
    }
}
