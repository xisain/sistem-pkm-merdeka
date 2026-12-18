<?php

namespace App\Services\Absensi;

use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Pegawai;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AbsensiRekapService
{
    private const string TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly ShiftScheduleService $shiftScheduleService = new ShiftScheduleService,
    ) {}

    /**
     * Status-to-code mapping for approved non-present attendance statuses.
     *
     * @var array<string, string>
     */
    private const array NON_HADIR_CODES = [
        'Izin' => 'I',
        'Sakit' => 'S',
        'Cuti' => 'C',
        'Dinas Luar' => 'DL',
    ];

    /**
     * Build a monthly Excel-style attendance matrix for the given employees.
     *
     * @param  Collection<int, Pegawai>  $pegawais
     * @return array{
     *     days: list<array{
     *         day: int,
     *         day_padded: string,
     *         date: string,
     *         day_short: string,
     *         is_sunday: bool,
     *         is_saturday: bool,
     *         saturday_shift: ?string
     *     }>,
     *     rows: list<array{
     *         pegawai: Pegawai,
     *         cells: array<int, array{
     *             masuk: ?string,
     *             keluar: ?string,
     *             terlambat: bool,
     *             pulang_cepat: bool,
     *             is_working_day: bool,
     *             status: ?string,
     *             kode_status: ?string
     *         }>,
     *         summary: array{
     *             hadir: int,
     *             lengkap: int,
     *             terlambat: int,
     *             pulang_cepat: int,
     *             belum_pulang: int,
     *             tidak_hadir: int,
     *             izin: int,
     *             sakit: int,
     *             cuti: int,
     *             dinas_luar: int
     *         }
     *     }>
     * }
     */
    public function buildMonthlyMatrix(
        Collection $pegawais,
        Carbon $periodeStart,
        AbsensiPengaturan $pengaturan
    ): array {
        $periodeEnd = $periodeStart->copy()->endOfMonth();
        $daysInMonth = $periodeStart->daysInMonth;
        $todayDate = now(self::TIMEZONE)->toDateString();

        $dayShortMap = [
            0 => 'Min',
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
        ];

        $days = [];
        $carbonDays = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = $periodeStart->copy()->day($day);
            $days[] = [
                'day' => $day,
                'day_padded' => str_pad((string) $day, 2, '0', STR_PAD_LEFT),
                'date' => $date->toDateString(),
                'day_short' => $dayShortMap[$date->dayOfWeek],
                'is_sunday' => $date->isSunday(),
                'is_saturday' => $date->isSaturday(),
                'saturday_shift' => AbsensiPengaturan::saturdayShiftTeam($date),
            ];
            $carbonDays[$day] = $date;
        }

        $userIds = $pegawais
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();

        /** @var array<string, array<int, Absensi>> $recordsByUserAndDay */
        $recordsByUserAndDay = [];

        $schedulesByPegawaiAndDay = $this->shiftScheduleService->loadMonthlySchedulesForPegawais(
            $pegawais,
            $periodeStart,
            $periodeEnd,
        );

        if ($userIds->isNotEmpty()) {
            $records = Absensi::query()
                ->whereIn('user_id', $userIds)
                ->whereBetween('tanggal', [$periodeStart->toDateString(), $periodeEnd->toDateString()])
                ->get([
                    'id',
                    'user_id',
                    'shift_id',
                    'tanggal',
                    'shift_date',
                    'jam_masuk',
                    'checked_in_at',
                    'jam_keluar',
                    'checked_out_at',
                    'status',
                ]);

            foreach ($records as $record) {
                $dayNum = $record->tanggal instanceof Carbon
                    ? $record->tanggal->day
                    : Carbon::parse((string) $record->tanggal)->day;
                $recordsByUserAndDay[$record->user_id][$dayNum] = $record;
            }
        }

        $rows = [];

        foreach ($pegawais as $pegawai) {
            $userRecords = $pegawai->user_id !== null
                ? ($recordsByUserAndDay[$pegawai->user_id] ?? [])
                : [];

            $cells = [];
            $hadir = 0;
            $lengkap = 0;
            $terlambatCount = 0;
            $pulangCepatCount = 0;
            $belumPulang = 0;
            $tidakHadir = 0;
            $izinCount = 0;
            $sakitCount = 0;
            $cutiCount = 0;
            $dinasLuarCount = 0;

            foreach ($days as $dayInfo) {
                $day = $dayInfo['day'];
                $date = $carbonDays[$day];
                $preloadedShift = $schedulesByPegawaiAndDay[$pegawai->id][$day] ?? null;
                $schedule = $this->shiftScheduleService->resolveScheduleForDate(
                    pegawai: $pegawai,
                    date: $date,
                    pengaturan: $pengaturan,
                    preloadedSchedule: $preloadedShift,
                    usePreloadedOnly: true,
                );
                $record = $userRecords[$day] ?? null;

                $jamMasukRaw = $record?->jam_masuk ? substr((string) $record->jam_masuk, 0, 8) : null;
                $jamKeluarRaw = $record?->jam_keluar ? substr((string) $record->jam_keluar, 0, 8) : null;

                $masukShort = $jamMasukRaw !== null ? substr($jamMasukRaw, 0, 5) : null;
                $keluarShort = $jamKeluarRaw !== null ? substr($jamKeluarRaw, 0, 5) : null;

                $kodeStatus = $record?->status !== null
                    ? (self::NON_HADIR_CODES[$record->status] ?? null)
                    : null;

                $isTerlambat = $kodeStatus === null && $record !== null && (
                    $record->status === 'Terlambat'
                    || (
                        $jamMasukRaw !== null
                        && $schedule['batas_terlambat'] !== null
                        && $jamMasukRaw > $schedule['batas_terlambat']
                    )
                );

                $isPulangCepat = $kodeStatus === null
                    && $this->shiftScheduleService->isPulangCepat($schedule, $record, $jamKeluarRaw);

                if ($kodeStatus !== null) {
                    match ($record?->status) {
                        'Izin' => $izinCount++,
                        'Sakit' => $sakitCount++,
                        'Cuti' => $cutiCount++,
                        'Dinas Luar' => $dinasLuarCount++,
                        default => null,
                    };
                } elseif ($record !== null && $jamMasukRaw !== null) {
                    $hadir++;
                    if ($jamKeluarRaw !== null) {
                        $lengkap++;
                    } else {
                        $belumPulang++;
                    }
                    if ($isTerlambat) {
                        $terlambatCount++;
                    }
                    if ($isPulangCepat) {
                        $pulangCepatCount++;
                    }
                } elseif ($schedule['is_working_day'] && $dayInfo['date'] <= $todayDate) {
                    $tidakHadir++;
                }

                $cells[$day] = [
                    'masuk' => $masukShort,
                    'keluar' => $keluarShort,
                    'terlambat' => $isTerlambat,
                    'pulang_cepat' => $isPulangCepat,
                    'is_working_day' => $schedule['is_working_day'],
                    'status' => $record?->status,
                    'kode_status' => $kodeStatus,
                ];
            }

            $rows[] = [
                'pegawai' => $pegawai,
                'cells' => $cells,
                'summary' => [
                    'hadir' => $hadir,
                    'lengkap' => $lengkap,
                    'terlambat' => $terlambatCount,
                    'pulang_cepat' => $pulangCepatCount,
                    'belum_pulang' => $belumPulang,
                    'tidak_hadir' => $tidakHadir,
                    'izin' => $izinCount,
                    'sakit' => $sakitCount,
                    'cuti' => $cutiCount,
                    'dinas_luar' => $dinasLuarCount,
                ],
            ];
        }

        return [
            'days' => $days,
            'rows' => $rows,
        ];
    }

    /**
     * Generate a UTF-8 BOM CSV file formatted like an Excel attendance matrix.
     *
     * @param  Collection<int, Pegawai>  $pegawais
     */
    public function generateCsv(
        Collection $pegawais,
        Carbon $periodeStart,
        AbsensiPengaturan $pengaturan
    ): string {
        $matrix = $this->buildMonthlyMatrix($pegawais, $periodeStart, $pengaturan);

        $headers = [
            'No',
            'Nama Pegawai',
            'NIP',
            'Tim Shift',
            'Jabatan',
            'Unit',
        ];

        foreach ($matrix['days'] as $dayInfo) {
            $headers[] = "{$dayInfo['day_padded']} Masuk";
            $headers[] = "{$dayInfo['day_padded']} Keluar";
        }

        $headers[] = 'Total Hadir';
        $headers[] = 'Terlambat';
        $headers[] = 'Pulang Cepat';
        $headers[] = 'Belum Pulang';
        $headers[] = 'Izin';
        $headers[] = 'Sakit';
        $headers[] = 'Cuti';
        $headers[] = 'Dinas Luar';

        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);

        foreach ($matrix['rows'] as $index => $row) {
            $pegawai = $row['pegawai'];
            $summary = $row['summary'];

            $line = [
                (string) ($index + 1),
                $pegawai->nama,
                $pegawai->nip ?? '-',
                $pegawai->shiftTimLabel(),
                $pegawai->jabatan?->nama_jabatan ?? '-',
                $pegawai->unit?->nama_unit ?? '-',
            ];

            foreach ($matrix['days'] as $dayInfo) {
                $cell = $row['cells'][$dayInfo['day']];
                $kodeStatus = $cell['kode_status'];

                if ($cell['masuk'] !== null && $kodeStatus !== null) {
                    $line[] = $cell['masuk'];
                    $line[] = $cell['keluar'] !== null
                        ? "{$cell['keluar']} ({$kodeStatus})"
                        : $kodeStatus;
                } else {
                    $line[] = $cell['masuk'] ?? ($kodeStatus ?? '-');
                    $line[] = $cell['keluar'] ?? '-';
                }
            }

            $line[] = (string) $summary['hadir'];
            $line[] = (string) $summary['terlambat'];
            $line[] = (string) $summary['pulang_cepat'];
            $line[] = (string) $summary['belum_pulang'];
            $line[] = (string) $summary['izin'];
            $line[] = (string) $summary['sakit'];
            $line[] = (string) $summary['cuti'];
            $line[] = (string) $summary['dinas_luar'];

            fputcsv($handle, $line);
        }

        rewind($handle);
        $contents = stream_get_contents($handle);
        fclose($handle);

        return $contents === false ? '' : $contents;
    }

    /**
     * Build a day-by-day monthly attendance and daily activity (kinerja harian) recap for a single user.
     *
     * @return array{
     *     days: list<array{
     *         day: int,
     *         date: string,
     *         date_label: string,
     *         day_name: string,
     *         is_working_day: bool,
     *         is_sunday: bool,
     *         is_saturday: bool,
     *         is_future: bool,
     *         schedule_label: string,
     *         masuk: ?string,
     *         keluar: ?string,
     *         durasi: ?string,
     *         terlambat: bool,
     *         pulang_cepat: bool,
     *         status: ?string,
     *         kode_status: ?string,
     *         status_label: string,
     *         status_tone: string,
     *         kegiatan_harian: ?string,
     *         keterangan: ?string,
     *         lokasi_masuk: ?string,
     *         lokasi_keluar: ?string,
     *         has_record: bool
     *     }>,
     *     summary: array{
     *         hadir: int,
     *         lengkap: int,
     *         terlambat: int,
     *         pulang_cepat: int,
     *         belum_pulang: int,
     *         tidak_hadir: int,
     *         izin: int,
     *         sakit: int,
     *         cuti: int,
     *         dinas_luar: int,
     *         kinerja_terisi: int
     *     }
     * }
     */
    public function buildPersonalDailyRecap(
        User $user,
        ?Pegawai $pegawai,
        Carbon $periodeStart,
        AbsensiPengaturan $pengaturan,
    ): array {
        $periodeEnd = $periodeStart->copy()->endOfMonth();
        $daysInMonth = $periodeStart->daysInMonth;
        $todayDate = now(self::TIMEZONE)->toDateString();

        $dayNames = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $schedulesByDay = $pegawai !== null
            ? ($this->shiftScheduleService->loadMonthlySchedulesForPegawais(
                collect([$pegawai]),
                $periodeStart,
                $periodeEnd,
            )[$pegawai->id] ?? [])
            : [];

        $records = Absensi::query()
            ->with([
                'lokasiMasuk:id,nama_lokasi',
                'lokasiKeluar:id,nama_lokasi',
            ])
            ->where('user_id', $user->id)
            ->whereBetween('tanggal', [$periodeStart->toDateString(), $periodeEnd->toDateString()])
            ->get([
                'id',
                'user_id',
                'shift_id',
                'lokasi_masuk_id',
                'lokasi_keluar_id',
                'tanggal',
                'shift_date',
                'jam_masuk',
                'checked_in_at',
                'jam_keluar',
                'checked_out_at',
                'status',
                'keterangan',
                'kegiatan_harian',
                'foto_masuk_path',
                'foto_keluar_path',
            ]);

        /** @var array<int, Absensi> $recordsByDay */
        $recordsByDay = [];
        foreach ($records as $record) {
            $dayNum = $record->tanggal instanceof Carbon
                ? $record->tanggal->day
                : Carbon::parse((string) $record->tanggal)->day;
            $recordsByDay[$dayNum] = $record;
        }

        $days = [];
        $hadir = 0;
        $lengkap = 0;
        $terlambatCount = 0;
        $pulangCepatCount = 0;
        $belumPulang = 0;
        $tidakHadir = 0;
        $izinCount = 0;
        $sakitCount = 0;
        $cutiCount = 0;
        $dinasLuarCount = 0;
        $kinerjaTerisi = 0;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = $periodeStart->copy()->day($day);
            $dateStr = $date->toDateString();
            $isFuture = $dateStr > $todayDate;
            $preloadedShift = $schedulesByDay[$day] ?? null;
            $schedule = $this->shiftScheduleService->resolveScheduleForDate(
                pegawai: $pegawai,
                date: $date,
                pengaturan: $pengaturan,
                preloadedSchedule: $preloadedShift,
                usePreloadedOnly: true,
            );
            $record = $recordsByDay[$day] ?? null;

            $jamMasukRaw = $record?->jam_masuk ? substr((string) $record->jam_masuk, 0, 8) : null;
            $jamKeluarRaw = $record?->jam_keluar ? substr((string) $record->jam_keluar, 0, 8) : null;

            $masukShort = $jamMasukRaw !== null ? substr($jamMasukRaw, 0, 5) : null;
            $keluarShort = $jamKeluarRaw !== null ? substr($jamKeluarRaw, 0, 5) : null;

            $kodeStatus = $record?->status !== null
                ? (self::NON_HADIR_CODES[$record->status] ?? null)
                : null;

            $isTerlambat = $kodeStatus === null && $record !== null && (
                $record->status === 'Terlambat'
                || (
                    $jamMasukRaw !== null
                    && $schedule['batas_terlambat'] !== null
                    && $jamMasukRaw > $schedule['batas_terlambat']
                )
            );

            $isPulangCepat = $kodeStatus === null
                && $this->shiftScheduleService->isPulangCepat($schedule, $record, $jamKeluarRaw);

            if (filled($record?->kegiatan_harian)) {
                $kinerjaTerisi++;
            }

            if ($kodeStatus !== null) {
                match ($record?->status) {
                    'Izin' => $izinCount++,
                    'Sakit' => $sakitCount++,
                    'Cuti' => $cutiCount++,
                    'Dinas Luar' => $dinasLuarCount++,
                    default => null,
                };
                $statusLabel = (string) $record?->status;
                $statusTone = 'blue';
            } elseif ($record !== null && $jamMasukRaw !== null) {
                $hadir++;
                if ($jamKeluarRaw !== null) {
                    $lengkap++;
                } else {
                    $belumPulang++;
                }
                if ($isTerlambat) {
                    $terlambatCount++;
                }
                if ($isPulangCepat) {
                    $pulangCepatCount++;
                }

                if ($jamKeluarRaw === null) {
                    $statusLabel = $isTerlambat ? 'Terlambat · Belum Pulang' : 'Belum Pulang';
                    $statusTone = $isTerlambat ? 'error' : 'neutral';
                } elseif ($isTerlambat) {
                    $statusLabel = 'Terlambat';
                    $statusTone = 'error';
                } elseif ($isPulangCepat) {
                    $statusLabel = 'Pulang Cepat';
                    $statusTone = 'warning';
                } else {
                    $statusLabel = 'Hadir';
                    $statusTone = 'brand';
                }
            } elseif (! $schedule['is_working_day']) {
                $statusLabel = $schedule['shift_kode'] === 'OFF' ? 'Libur (OFF)' : 'Libur';
                $statusTone = 'muted';
            } elseif ($isFuture) {
                $statusLabel = 'Belum Berlangsung';
                $statusTone = 'muted';
            } else {
                $tidakHadir++;
                $statusLabel = 'Tidak Hadir';
                $statusTone = 'error';
            }

            $days[] = [
                'day' => $day,
                'date' => $dateStr,
                'date_label' => $date->locale('id')->translatedFormat('d M Y'),
                'day_name' => $dayNames[$date->dayOfWeek],
                'is_working_day' => $schedule['is_working_day'],
                'is_sunday' => $date->isSunday(),
                'is_saturday' => $date->isSaturday(),
                'is_future' => $isFuture,
                'schedule_label' => $schedule['keterangan'],
                'masuk' => $masukShort,
                'keluar' => $keluarShort,
                'durasi' => $record?->durasiKerja(),
                'terlambat' => $isTerlambat,
                'pulang_cepat' => $isPulangCepat,
                'status' => $record?->status,
                'kode_status' => $kodeStatus,
                'status_label' => $statusLabel,
                'status_tone' => $statusTone,
                'kegiatan_harian' => $record?->kegiatan_harian,
                'keterangan' => $record?->keterangan,
                'lokasi_masuk' => $record?->lokasiMasuk?->nama_lokasi,
                'lokasi_keluar' => $record?->lokasiKeluar?->nama_lokasi,
                'absensi_id' => $record?->id,
                'has_foto_masuk' => filled($record?->foto_masuk_path),
                'has_foto_keluar' => filled($record?->foto_keluar_path),
                'has_record' => $record !== null,
            ];
        }

        return [
            'days' => $days,
            'summary' => [
                'hadir' => $hadir,
                'lengkap' => $lengkap,
                'terlambat' => $terlambatCount,
                'pulang_cepat' => $pulangCepatCount,
                'belum_pulang' => $belumPulang,
                'tidak_hadir' => $tidakHadir,
                'izin' => $izinCount,
                'sakit' => $sakitCount,
                'cuti' => $cutiCount,
                'dinas_luar' => $dinasLuarCount,
                'kinerja_terisi' => $kinerjaTerisi,
            ],
        ];
    }

    /**
     * Generate a UTF-8 BOM CSV file for a single user's daily attendance and activity recap.
     */
    public function generatePersonalDailyCsv(
        User $user,
        ?Pegawai $pegawai,
        Carbon $periodeStart,
        AbsensiPengaturan $pengaturan,
    ): string {
        $recap = $this->buildPersonalDailyRecap($user, $pegawai, $periodeStart, $pengaturan);

        $headers = [
            'No',
            'Tanggal',
            'Hari',
            'Status',
            'Jam Masuk',
            'Jam Keluar',
            'Durasi Kerja',
            'Keterangan',
            'Kegiatan / Kinerja Harian',
        ];

        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);

        foreach ($recap['days'] as $index => $day) {
            $keluarCell = $day['masuk'] !== null && $day['kode_status'] !== null
                ? ($day['keluar'] !== null ? "{$day['keluar']} ({$day['kode_status']})" : $day['kode_status'])
                : ($day['keluar'] ?? '-');

            fputcsv($handle, [
                (string) ($index + 1),
                $day['date'],
                $day['day_name'],
                $day['status_label'],
                $day['masuk'] ?? ($day['kode_status'] ?? '-'),
                $keluarCell,
                $day['durasi'] ?? '-',
                $this->neutralizeCsvFormula($day['keterangan'] ?? '-'),
                $this->neutralizeCsvFormula($day['kegiatan_harian'] ?? '-'),
            ]);
        }

        rewind($handle);
        $contents = stream_get_contents($handle);
        fclose($handle);

        return $contents === false ? '' : $contents;
    }

    private function neutralizeCsvFormula(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && $value !== '-') {
            return "'".$value;
        }

        return $value;
    }
}
