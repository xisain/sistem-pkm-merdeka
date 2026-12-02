<?php

namespace App\Services\Absensi;

use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Pegawai;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AbsensiRekapService
{
    private const string TIMEZONE = 'Asia/Jakarta';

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

        if ($userIds->isNotEmpty()) {
            $records = Absensi::query()
                ->whereIn('user_id', $userIds)
                ->whereBetween('tanggal', [$periodeStart->toDateString(), $periodeEnd->toDateString()])
                ->get([
                    'id',
                    'user_id',
                    'tanggal',
                    'jam_masuk',
                    'jam_keluar',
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
                $schedule = $pengaturan->resolveScheduleForDate($date, $pegawai->shift_tim);
                $record = $userRecords[$day] ?? null;

                $jamMasukRaw = $record?->jam_masuk ? substr((string) $record->jam_masuk, 0, 8) : null;
                $jamKeluarRaw = $record?->jam_keluar ? substr((string) $record->jam_keluar, 0, 8) : null;

                $masukShort = $jamMasukRaw !== null ? substr($jamMasukRaw, 0, 5) : null;
                $keluarShort = $jamKeluarRaw !== null ? substr($jamKeluarRaw, 0, 5) : null;

                $kodeStatus = $record?->status !== null
                    ? (self::NON_HADIR_CODES[$record->status] ?? null)
                    : null;

                $isTerlambat = $record !== null && (
                    $record->status === 'Terlambat'
                    || (
                        $jamMasukRaw !== null
                        && $schedule['batas_terlambat'] !== null
                        && $jamMasukRaw > $schedule['batas_terlambat']
                    )
                );

                $isPulangCepat = $jamKeluarRaw !== null
                    && $schedule['jam_pulang'] !== null
                    && $jamKeluarRaw < $schedule['jam_pulang'];

                if ($record !== null && $jamMasukRaw !== null) {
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
                } elseif ($kodeStatus !== null) {
                    match ($record?->status) {
                        'Izin' => $izinCount++,
                        'Sakit' => $sakitCount++,
                        'Cuti' => $cutiCount++,
                        'Dinas Luar' => $dinasLuarCount++,
                        default => null,
                    };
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
                $pegawai->shift_tim ? "Tim {$pegawai->shift_tim}" : 'Non-Shift',
                $pegawai->jabatan?->nama_jabatan ?? '-',
                $pegawai->unit?->nama_unit ?? '-',
            ];

            foreach ($matrix['days'] as $dayInfo) {
                $cell = $row['cells'][$dayInfo['day']];
                $line[] = $cell['masuk'] ?? ($cell['kode_status'] ?? '-');
                $line[] = $cell['keluar'] ?? '-';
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
}
