<?php

namespace App\Services\Absensi;

use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Lokasi;
use App\Models\ShiftSchedule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AbsensiGeneratorService
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * Statuses that never carry check-in or check-out timestamps.
     *
     * @var list<string>
     */
    private const array NON_PRESENCE_STATUSES = ['Izin', 'Sakit', 'Cuti'];

    public function __construct(
        private readonly ShiftScheduleService $shiftScheduleService = new ShiftScheduleService,
    ) {}

    /**
     * Generate or update attendance records for the given target users across a date range.
     *
     * @param  Collection<int, User>  $targetUsers
     * @param  array{
     *     tanggal_mulai: string,
     *     tanggal_selesai: string,
     *     status: string,
     *     mode_waktu: string,
     *     jam_masuk: ?string,
     *     jam_keluar: ?string,
     *     include_keluar: bool,
     *     variasi_menit: int,
     *     lokasi: ?Lokasi,
     *     kegiatan_harian: ?string,
     *     keterangan: ?string,
     *     skip_hari_libur: bool,
     *     timpa_existing: bool
     * }  $options
     * @return array{
     *     created: int,
     *     updated: int,
     *     skipped_existing: int,
     *     skipped_off: int,
     *     total_users: int,
     *     total_days: int
     * }
     */
    public function generate(
        Collection $targetUsers,
        array $options,
        AbsensiPengaturan $pengaturan,
    ): array {
        $startDate = Carbon::createFromFormat('Y-m-d', $options['tanggal_mulai'], self::TIMEZONE)->startOfDay();
        $endDate = Carbon::createFromFormat('Y-m-d', $options['tanggal_selesai'], self::TIMEZONE)->startOfDay();

        /** @var list<Carbon> $dates */
        $dates = [];
        for ($cursor = $startDate->copy(); $cursor->lessThanOrEqualTo($endDate); $cursor->addDay()) {
            $dates[] = $cursor->copy();
        }

        if ($targetUsers->isEmpty() || $dates === []) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped_existing' => 0,
                'skipped_off' => 0,
                'total_users' => $targetUsers->count(),
                'total_days' => count($dates),
            ];
        }

        $targetUsers->loadMissing('pegawai:id,user_id,shift_tim,nama');

        $pegawaiIds = $targetUsers
            ->map(static fn (User $user): ?string => $user->pegawai?->id)
            ->filter()
            ->unique()
            ->values();

        /** @var array<string, ShiftSchedule> $schedulesByPegawaiDate */
        $schedulesByPegawaiDate = [];
        if ($pegawaiIds->isNotEmpty()) {
            $schedules = ShiftSchedule::query()
                ->with('shift')
                ->whereIn('pegawai_id', $pegawaiIds)
                ->whereDate('shift_date', '>=', $startDate->toDateString())
                ->whereDate('shift_date', '<=', $endDate->toDateString())
                ->get();

            foreach ($schedules as $schedule) {
                $dateKey = $schedule->shift_date instanceof Carbon
                    ? $schedule->shift_date->toDateString()
                    : Carbon::parse((string) $schedule->shift_date)->toDateString();
                $schedulesByPegawaiDate["{$schedule->pegawai_id}|{$dateKey}"] = $schedule;
            }
        }

        $userIds = $targetUsers->pluck('id')->values();
        $existingRecords = Absensi::query()
            ->whereIn('user_id', $userIds)
            ->whereDate('tanggal', '>=', $startDate->toDateString())
            ->whereDate('tanggal', '<=', $endDate->toDateString())
            ->get()
            ->keyBy(static function (Absensi $record): string {
                $dateKey = $record->tanggal instanceof Carbon
                    ? $record->tanggal->toDateString()
                    : Carbon::parse((string) $record->tanggal)->toDateString();

                return "{$record->user_id}|{$dateKey}";
            });

        $created = 0;
        $updated = 0;
        $skippedExisting = 0;
        $skippedOff = 0;

        DB::transaction(function () use (
            $targetUsers,
            $dates,
            $options,
            $pengaturan,
            $schedulesByPegawaiDate,
            $existingRecords,
            &$created,
            &$updated,
            &$skippedExisting,
            &$skippedOff,
        ): void {
            foreach ($targetUsers as $targetUser) {
                $pegawai = $targetUser->pegawai;

                foreach ($dates as $date) {
                    $dateStr = $date->toDateString();
                    $preloadedShift = $pegawai !== null
                        ? ($schedulesByPegawaiDate["{$pegawai->id}|{$dateStr}"] ?? null)
                        : null;

                    $schedule = $this->shiftScheduleService->resolveScheduleForDate(
                        pegawai: $pegawai,
                        date: $date,
                        pengaturan: $pengaturan,
                        preloadedSchedule: $preloadedShift,
                        usePreloadedOnly: true,
                    );

                    if ($options['skip_hari_libur'] && ! $schedule['is_working_day']) {
                        $skippedOff++;

                        continue;
                    }

                    $recordKey = "{$targetUser->id}|{$dateStr}";
                    /** @var ?Absensi $existing */
                    $existing = $existingRecords->get($recordKey);

                    if ($existing !== null && ! $options['timpa_existing']) {
                        $skippedExisting++;

                        continue;
                    }

                    $payload = $this->buildPayload(
                        targetUser: $targetUser,
                        date: $date,
                        schedule: $schedule,
                        options: $options,
                        pengaturan: $pengaturan,
                    );

                    if ($existing !== null) {
                        $existing->update($payload);
                        $updated++;
                    } else {
                        Absensi::create(array_merge([
                            'user_id' => $targetUser->id,
                            'tanggal' => $dateStr,
                        ], $payload));
                        $created++;
                    }
                }
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped_existing' => $skippedExisting,
            'skipped_off' => $skippedOff,
            'total_users' => $targetUsers->count(),
            'total_days' => count($dates),
        ];
    }

    /**
     * Build the attribute payload for a single generated attendance record.
     *
     * @param  array{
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
     * }  $schedule
     * @param  array{
     *     tanggal_mulai: string,
     *     tanggal_selesai: string,
     *     status: string,
     *     mode_waktu: string,
     *     jam_masuk: ?string,
     *     jam_keluar: ?string,
     *     include_keluar: bool,
     *     variasi_menit: int,
     *     lokasi: ?Lokasi,
     *     kegiatan_harian: ?string,
     *     keterangan: ?string,
     *     skip_hari_libur: bool,
     *     timpa_existing: bool
     * }  $options
     * @return array<string, mixed>
     */
    private function buildPayload(
        User $targetUser,
        Carbon $date,
        array $schedule,
        array $options,
        AbsensiPengaturan $pengaturan,
    ): array {
        $dateStr = $date->toDateString();
        $status = $options['status'];
        $lokasi = $options['lokasi'];
        $keterangan = filled($options['keterangan']) ? trim((string) $options['keterangan']) : null;
        $kegiatanHarian = filled($options['kegiatan_harian']) ? trim((string) $options['kegiatan_harian']) : null;

        if (in_array($status, self::NON_PRESENCE_STATUSES, true)) {
            return [
                'pegawai_id' => $targetUser->pegawai?->id,
                'shift_id' => $schedule['shift_id'],
                'shift_date' => $dateStr,
                'lokasi_masuk_id' => null,
                'lokasi_keluar_id' => null,
                'jam_masuk' => null,
                'checked_in_at' => null,
                'jam_keluar' => null,
                'checked_out_at' => null,
                'latitude_masuk' => null,
                'longitude_masuk' => null,
                'akurasi_masuk' => null,
                'jarak_masuk_meter' => null,
                'latitude_keluar' => null,
                'longitude_keluar' => null,
                'akurasi_keluar' => null,
                'jarak_keluar_meter' => null,
                'status' => $status,
                'keterangan' => $keterangan,
                'kegiatan_harian' => null,
                'is_anomali' => false,
                'catatan_anomali' => null,
            ];
        }

        [$checkedInWib, $checkedOutWib] = $this->resolveTimestamps(
            date: $date,
            schedule: $schedule,
            options: $options,
            pengaturan: $pengaturan,
        );

        $hasMasuk = $checkedInWib !== null;
        $hasKeluar = $checkedOutWib !== null;

        return [
            'pegawai_id' => $targetUser->pegawai?->id,
            'shift_id' => $schedule['shift_id'],
            'shift_date' => $dateStr,
            'lokasi_masuk_id' => $hasMasuk ? $lokasi?->id : null,
            'lokasi_keluar_id' => $hasKeluar ? $lokasi?->id : null,
            'jam_masuk' => $hasMasuk ? $checkedInWib->format('H:i:s') : null,
            'checked_in_at' => $hasMasuk ? $checkedInWib->copy()->timezone(config('app.timezone')) : null,
            'jam_keluar' => $hasKeluar ? $checkedOutWib->format('H:i:s') : null,
            'checked_out_at' => $hasKeluar ? $checkedOutWib->copy()->timezone(config('app.timezone')) : null,
            'latitude_masuk' => $hasMasuk && $lokasi !== null ? $lokasi->latitude : null,
            'longitude_masuk' => $hasMasuk && $lokasi !== null ? $lokasi->longitude : null,
            'akurasi_masuk' => $hasMasuk && $lokasi !== null ? 5.0 : null,
            'jarak_masuk_meter' => $hasMasuk && $lokasi !== null ? 0 : null,
            'latitude_keluar' => $hasKeluar && $lokasi !== null ? $lokasi->latitude : null,
            'longitude_keluar' => $hasKeluar && $lokasi !== null ? $lokasi->longitude : null,
            'akurasi_keluar' => $hasKeluar && $lokasi !== null ? 5.0 : null,
            'jarak_keluar_meter' => $hasKeluar && $lokasi !== null ? 0 : null,
            'status' => $status,
            'keterangan' => $keterangan,
            'kegiatan_harian' => $hasKeluar ? $kegiatanHarian : null,
            'is_anomali' => false,
            'catatan_anomali' => null,
        ];
    }

    /**
     * Resolve check-in and check-out Carbon timestamps in Asia/Jakarta based on manual or schedule mode.
     *
     * @param  array{
     *     is_working_day: bool,
     *     jam_masuk: ?string,
     *     jam_pulang: ?string,
     *     is_cross_day: bool,
     *     shift_start_at: ?Carbon,
     *     shift_end_at: ?Carbon
     * }  $schedule
     * @param  array{
     *     mode_waktu: string,
     *     jam_masuk: ?string,
     *     jam_keluar: ?string,
     *     include_keluar: bool,
     *     variasi_menit: int
     * }  $options
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function resolveTimestamps(
        Carbon $date,
        array $schedule,
        array $options,
        AbsensiPengaturan $pengaturan,
    ): array {
        $dateStr = $date->toDateString();

        if ($options['mode_waktu'] === 'sesuai_jadwal') {
            $startAt = $schedule['shift_start_at']?->copy()->timezone(self::TIMEZONE)
                ?? Carbon::parse("{$dateStr} ".substr((string) ($pengaturan->jam_masuk ?: '07:30:00'), 0, 8), self::TIMEZONE);

            $endAt = $schedule['shift_end_at']?->copy()->timezone(self::TIMEZONE)
                ?? Carbon::parse("{$dateStr} ".substr((string) ($pengaturan->jam_pulang_senin_kamis ?: '16:00:00'), 0, 8), self::TIMEZONE);

            $variasi = max(0, min(30, $options['variasi_menit']));
            if ($variasi > 0) {
                // Keep generated schedule timestamps on-time (never creating accidental minus time)
                $startAt->subMinutes(random_int(0, $variasi));
                $endAt->addMinutes(random_int(0, $variasi));
            }

            return [
                $startAt,
                $options['include_keluar'] ? $endAt : null,
            ];
        }

        $jamMasuk = filled($options['jam_masuk']) ? trim((string) $options['jam_masuk']) : null;
        $jamKeluar = filled($options['jam_keluar']) ? trim((string) $options['jam_keluar']) : null;

        if ($jamMasuk === null) {
            return [null, null];
        }

        $checkedIn = Carbon::parse("{$dateStr} {$jamMasuk}:00", self::TIMEZONE);

        if ($jamKeluar === null) {
            return [$checkedIn, null];
        }

        $outDate = $schedule['is_cross_day']
            ? $this->shiftScheduleService->resolveCrossDayCheckoutDate(
                schedule: $schedule,
                shiftDate: $date,
                jamMasukRaw: "{$jamMasuk}:00",
                jamKeluarRaw: "{$jamKeluar}:00",
            )
            : $date;
        $checkedOut = Carbon::parse("{$outDate->toDateString()} {$jamKeluar}:00", self::TIMEZONE);

        return [$checkedIn, $checkedOut];
    }
}
