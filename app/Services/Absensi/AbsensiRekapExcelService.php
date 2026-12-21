<?php

namespace App\Services\Absensi;

use App\Models\AbsensiPengaturan;
use App\Models\Master\Pegawai;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;
use XMLWriter;
use ZipArchive;

class AbsensiRekapExcelService
{
    private const int STYLE_DEFAULT = 0;

    private const int STYLE_TITLE = 1;

    private const int STYLE_SUBTITLE = 2;

    private const int STYLE_HEADER_MAIN = 3;

    private const int STYLE_HEADER_SUB = 4;

    private const int STYLE_HEADER_SUNDAY = 5;

    private const int STYLE_HEADER_SATURDAY = 6;

    private const int STYLE_HEADER_GREEN = 7;

    private const int STYLE_HEADER_RED = 8;

    private const int STYLE_HEADER_AMBER = 9;

    private const int STYLE_HEADER_BLUE = 10;

    private const int STYLE_HEADER_GRAY = 11;

    private const int STYLE_TEXT_LEFT = 12;

    private const int STYLE_TEXT_LEFT_WRAP = 13;

    private const int STYLE_TEXT_CENTER = 14;

    private const int STYLE_NUM_CENTER = 15;

    private const int STYLE_ON_TIME = 16;

    private const int STYLE_ON_TIME_BOLD = 17;

    private const int STYLE_LATE = 18;

    private const int STYLE_EARLY_OUT = 19;

    private const int STYLE_LEAVE = 20;

    private const int STYLE_OFF_DAY = 21;

    private const int STYLE_BELUM_PULANG = 22;

    private const int STYLE_MINUS_ALERT = 23;

    private const int STYLE_MINUS_ALERT_NUM = 24;

    private const int STYLE_LATE_NUM = 25;

    private const int STYLE_EARLY_NUM = 26;

    private const int STYLE_LEAVE_NUM = 27;

    private const int STYLE_ON_TIME_NUM = 28;

    private const int STYLE_MUTED_NUM = 29;

    private const int STYLE_TOTAL_LABEL = 30;

    private const int STYLE_TOTAL_NUM = 31;

    private const int STYLE_TOTAL_GREEN = 32;

    private const int STYLE_TOTAL_RED = 33;

    private const int STYLE_TOTAL_RED_NUM = 34;

    public function __construct(
        private readonly AbsensiRekapService $rekapService = new AbsensiRekapService,
    ) {}

    /**
     * Generate a color-formatted .xlsx monthly attendance matrix for supervisors/admins.
     *
     * @param  Collection<int, Pegawai>  $pegawais
     */
    public function generateMonthlyMatrixXlsx(
        Collection $pegawais,
        Carbon $periodeStart,
        AbsensiPengaturan $pengaturan,
    ): string {
        $matrix = $this->rekapService->buildMonthlyMatrix($pegawais, $periodeStart, $pengaturan);
        $periodeLabel = $periodeStart->copy()->locale('id')->translatedFormat('F Y');
        $days = $matrix['days'];
        $rows = $matrix['rows'];

        $fixedColCount = 6; // No, Nama, NIP, Tim Shift, Jabatan, Unit
        $dayColCount = count($days) * 2;
        $summaryColCount = 15;
        $totalCols = $fixedColCount + $dayColCount + $summaryColCount;
        $lastColLetter = $this->colLetter($totalCols);

        /** @var list<array{row: int, height?: float, cells: list<array{col: int, value: string|int|float, type: 'str'|'num'|'formula', style: int, cached?: int|float}>}> $sheetRows */
        $sheetRows = [];
        /** @var list<string> $merges */
        $merges = [];

        // Row 1: Title
        $sheetRows[] = [
            'row' => 1,
            'height' => 26.0,
            'cells' => [
                ['col' => 1, 'value' => 'REKAP ABSENSI & JAM KERJA PEGAWAI — PUSKESMAS MERDEKA BOGOR', 'type' => 'str', 'style' => self::STYLE_TITLE],
            ],
        ];
        $merges[] = "A1:{$lastColLetter}1";

        // Row 2: Subtitle & formula rule note
        $sheetRows[] = [
            'row' => 2,
            'height' => 19.0,
            'cells' => [
                ['col' => 1, 'value' => "Periode: {$periodeLabel} | Minus Waktu = Telat masuk (tanpa toleransi) + Pulang cepat | Alpha dipisah per hari", 'type' => 'str', 'style' => self::STYLE_SUBTITLE],
            ],
        ];
        $merges[] = "A2:{$lastColLetter}2";

        // Row 3: Color legend for supervisors (merged cleanly across wide columns so text never clips)
        $sheetRows[] = [
            'row' => 3,
            'height' => 20.0,
            'cells' => [
                ['col' => 1, 'value' => 'Legenda Warna:', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
                ['col' => 2, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
                ['col' => 3, 'value' => 'Hijau = Tepat Waktu / 0 Minus', 'type' => 'str', 'style' => self::STYLE_ON_TIME_BOLD],
                ['col' => 4, 'value' => 'Merah = Terlambat / Ada Minus', 'type' => 'str', 'style' => self::STYLE_LATE],
                ['col' => 5, 'value' => '', 'type' => 'str', 'style' => self::STYLE_LATE],
                ['col' => 6, 'value' => 'Kuning = Pulang Cepat', 'type' => 'str', 'style' => self::STYLE_EARLY_OUT],
                ['col' => 7, 'value' => 'Biru = I/S/C/DL', 'type' => 'str', 'style' => self::STYLE_LEAVE],
                ['col' => 8, 'value' => '', 'type' => 'str', 'style' => self::STYLE_LEAVE],
                ['col' => 9, 'value' => '', 'type' => 'str', 'style' => self::STYLE_LEAVE],
                ['col' => 10, 'value' => 'Abu = Libur / Blm Plg', 'type' => 'str', 'style' => self::STYLE_OFF_DAY],
                ['col' => 11, 'value' => '', 'type' => 'str', 'style' => self::STYLE_OFF_DAY],
                ['col' => 12, 'value' => '', 'type' => 'str', 'style' => self::STYLE_OFF_DAY],
            ],
        ];
        $merges[] = 'A3:B3';
        $merges[] = 'D3:E3';
        $merges[] = 'G3:I3';
        $merges[] = 'J3:L3';

        // Row 4: Blank spacer
        $sheetRows[] = [
            'row' => 4,
            'height' => 8.0,
            'cells' => [],
        ];

        // Row 5 & Row 6: Two-row matrix headers
        $headerRow5 = [];
        $headerRow6 = [];

        $fixedHeaders = ['No', 'Nama Pegawai', 'NIP', 'Tim Shift', 'Jabatan', 'Unit'];
        foreach ($fixedHeaders as $idx => $label) {
            $col = $idx + 1;
            $colStr = $this->colLetter($col);
            $headerRow5[] = ['col' => $col, 'value' => $label, 'type' => 'str', 'style' => self::STYLE_HEADER_MAIN];
            $headerRow6[] = ['col' => $col, 'value' => '', 'type' => 'str', 'style' => self::STYLE_HEADER_MAIN];
            $merges[] = "{$colStr}5:{$colStr}6";
        }

        $cursorCol = $fixedColCount + 1;
        foreach ($days as $dayInfo) {
            $mCol = $cursorCol;
            $kCol = $cursorCol + 1;
            $mColStr = $this->colLetter($mCol);
            $kColStr = $this->colLetter($kCol);

            $dayHeaderStyle = match (true) {
                $dayInfo['is_sunday'] => self::STYLE_HEADER_SUNDAY,
                $dayInfo['is_saturday'] => self::STYLE_HEADER_SATURDAY,
                default => self::STYLE_HEADER_MAIN,
            };
            $subHeaderStyle = match (true) {
                $dayInfo['is_sunday'] => self::STYLE_HEADER_SUNDAY,
                $dayInfo['is_saturday'] => self::STYLE_HEADER_SATURDAY,
                default => self::STYLE_HEADER_SUB,
            };

            $dayTitle = "{$dayInfo['day_padded']} ({$dayInfo['day_short']})";
            if ($dayInfo['saturday_shift'] !== null) {
                $dayTitle .= " {$dayInfo['saturday_shift']}";
            }

            $headerRow5[] = ['col' => $mCol, 'value' => $dayTitle, 'type' => 'str', 'style' => $dayHeaderStyle];
            $headerRow5[] = ['col' => $kCol, 'value' => '', 'type' => 'str', 'style' => $dayHeaderStyle];
            $merges[] = "{$mColStr}5:{$kColStr}5";

            $headerRow6[] = ['col' => $mCol, 'value' => 'M', 'type' => 'str', 'style' => $subHeaderStyle];
            $headerRow6[] = ['col' => $kCol, 'value' => 'K', 'type' => 'str', 'style' => $subHeaderStyle];

            $cursorCol += 2;
        }

        $summaryStartCol = $cursorCol;
        $summaryHeaders = [
            ['Total Hadir', self::STYLE_HEADER_GREEN],
            ['Terlambat', self::STYLE_HEADER_RED],
            ['Pulang Cepat', self::STYLE_HEADER_AMBER],
            ['Belum Pulang', self::STYLE_HEADER_GRAY],
            ['Tidak Hadir', self::STYLE_HEADER_RED],
            ['Izin', self::STYLE_HEADER_BLUE],
            ['Sakit', self::STYLE_HEADER_BLUE],
            ['Cuti', self::STYLE_HEADER_BLUE],
            ['Dinas Luar', self::STYLE_HEADER_BLUE],
            ['Total Jam Kerja', self::STYLE_HEADER_GREEN],
            ['Target Jam Kerja', self::STYLE_HEADER_MAIN],
            ['Total Telat', self::STYLE_HEADER_RED],
            ['Total Pulang Cepat', self::STYLE_HEADER_AMBER],
            ['Total Minus Waktu', self::STYLE_HEADER_RED],
            ['Total Minus (Menit)', self::STYLE_HEADER_RED],
        ];

        foreach ($summaryHeaders as $offset => [$label, $style]) {
            $col = $summaryStartCol + $offset;
            $colStr = $this->colLetter($col);
            $headerRow5[] = ['col' => $col, 'value' => $label, 'type' => 'str', 'style' => $style];
            $headerRow6[] = ['col' => $col, 'value' => '', 'type' => 'str', 'style' => $style];
            $merges[] = "{$colStr}5:{$colStr}6";
        }

        $sheetRows[] = ['row' => 5, 'height' => 24.0, 'cells' => $headerRow5];
        $sheetRows[] = ['row' => 6, 'height' => 20.0, 'cells' => $headerRow6];

        // Data rows start at row 7
        $firstDataRow = 7;
        $currentRow = $firstDataRow;

        $grandHadir = 0;
        $grandTerlambat = 0;
        $grandPulangCepat = 0;
        $grandBelumPulang = 0;
        $grandTidakHadir = 0;
        $grandIzin = 0;
        $grandSakit = 0;
        $grandCuti = 0;
        $grandDinasLuar = 0;
        $grandKerjaMenit = 0;
        $grandTargetMenit = 0;
        $grandTelatMenit = 0;
        $grandPulangCepatMenit = 0;
        $grandMinusMenit = 0;

        foreach ($rows as $index => $row) {
            $pegawai = $row['pegawai'];
            $summary = $row['summary'];

            $grandHadir += $summary['hadir'];
            $grandTerlambat += $summary['terlambat'];
            $grandPulangCepat += $summary['pulang_cepat'];
            $grandBelumPulang += $summary['belum_pulang'];
            $grandTidakHadir += $summary['tidak_hadir'];
            $grandIzin += $summary['izin'];
            $grandSakit += $summary['sakit'];
            $grandCuti += $summary['cuti'];
            $grandDinasLuar += $summary['dinas_luar'];
            $grandKerjaMenit += $summary['total_kerja_menit'];
            $grandTargetMenit += $summary['total_target_menit'];
            $grandTelatMenit += $summary['total_terlambat_menit'];
            $grandPulangCepatMenit += $summary['total_pulang_cepat_menit'];
            $grandMinusMenit += $summary['total_minus_menit'];

            $cells = [
                ['col' => 1, 'value' => $index + 1, 'type' => 'num', 'style' => self::STYLE_NUM_CENTER],
                ['col' => 2, 'value' => $pegawai->nama, 'type' => 'str', 'style' => self::STYLE_TEXT_LEFT],
                ['col' => 3, 'value' => $pegawai->nip ?? '-', 'type' => 'str', 'style' => self::STYLE_TEXT_CENTER],
                ['col' => 4, 'value' => $pegawai->shiftTimLabel(), 'type' => 'str', 'style' => self::STYLE_TEXT_CENTER],
                ['col' => 5, 'value' => $pegawai->jabatan?->nama_jabatan ?? '-', 'type' => 'str', 'style' => self::STYLE_TEXT_LEFT],
                ['col' => 6, 'value' => $pegawai->unit?->nama_unit ?? '-', 'type' => 'str', 'style' => self::STYLE_TEXT_LEFT],
            ];

            $col = $fixedColCount + 1;
            foreach ($days as $dayInfo) {
                $cell = $row['cells'][$dayInfo['day']];
                $kodeStatus = $cell['kode_status'];
                $hasMasukWithStatus = $cell['masuk'] !== null && $kodeStatus !== null;

                if ($hasMasukWithStatus) {
                    $masukVal = $cell['masuk'];
                    $keluarVal = $cell['keluar'] !== null ? "{$cell['keluar']} ({$kodeStatus})" : $kodeStatus;
                } else {
                    $masukVal = $cell['masuk'] ?? ($kodeStatus ?? '-');
                    $keluarVal = $cell['keluar'] ?? '-';
                }

                $isLateCell = $kodeStatus === null && ($cell['terlambat'] || $cell['menit_terlambat'] > 0);
                $isEarlyCell = $kodeStatus === null && ($cell['pulang_cepat'] || $cell['menit_pulang_cepat'] > 0);

                $masukStyle = match (true) {
                    $kodeStatus !== null => self::STYLE_LEAVE,
                    $cell['masuk'] !== null && $isLateCell => self::STYLE_LATE,
                    $cell['masuk'] !== null => self::STYLE_ON_TIME,
                    ! $cell['is_working_day'] => self::STYLE_OFF_DAY,
                    default => self::STYLE_TEXT_CENTER,
                };

                $keluarStyle = match (true) {
                    $kodeStatus !== null => self::STYLE_LEAVE,
                    $cell['keluar'] !== null && $isEarlyCell => self::STYLE_EARLY_OUT,
                    $cell['keluar'] !== null => self::STYLE_ON_TIME,
                    $cell['masuk'] !== null => self::STYLE_BELUM_PULANG,
                    ! $cell['is_working_day'] => self::STYLE_OFF_DAY,
                    default => self::STYLE_TEXT_CENTER,
                };

                $cells[] = ['col' => $col, 'value' => $masukVal, 'type' => 'str', 'style' => $masukStyle];
                $cells[] = ['col' => $col + 1, 'value' => $keluarVal, 'type' => 'str', 'style' => $keluarStyle];
                $col += 2;
            }

            $cells[] = ['col' => $col++, 'value' => $summary['hadir'], 'type' => 'num', 'style' => $summary['hadir'] > 0 ? self::STYLE_ON_TIME_NUM : self::STYLE_MUTED_NUM];
            $cells[] = ['col' => $col++, 'value' => $summary['terlambat'], 'type' => 'num', 'style' => $summary['terlambat'] > 0 ? self::STYLE_LATE_NUM : self::STYLE_MUTED_NUM];
            $cells[] = ['col' => $col++, 'value' => $summary['pulang_cepat'], 'type' => 'num', 'style' => $summary['pulang_cepat'] > 0 ? self::STYLE_EARLY_NUM : self::STYLE_MUTED_NUM];
            $cells[] = ['col' => $col++, 'value' => $summary['belum_pulang'], 'type' => 'num', 'style' => $summary['belum_pulang'] > 0 ? self::STYLE_BELUM_PULANG : self::STYLE_MUTED_NUM];
            $cells[] = ['col' => $col++, 'value' => $summary['tidak_hadir'], 'type' => 'num', 'style' => $summary['tidak_hadir'] > 0 ? self::STYLE_LATE_NUM : self::STYLE_MUTED_NUM];
            $cells[] = ['col' => $col++, 'value' => $summary['izin'], 'type' => 'num', 'style' => $summary['izin'] > 0 ? self::STYLE_LEAVE_NUM : self::STYLE_MUTED_NUM];
            $cells[] = ['col' => $col++, 'value' => $summary['sakit'], 'type' => 'num', 'style' => $summary['sakit'] > 0 ? self::STYLE_LEAVE_NUM : self::STYLE_MUTED_NUM];
            $cells[] = ['col' => $col++, 'value' => $summary['cuti'], 'type' => 'num', 'style' => $summary['cuti'] > 0 ? self::STYLE_LEAVE_NUM : self::STYLE_MUTED_NUM];
            $cells[] = ['col' => $col++, 'value' => $summary['dinas_luar'], 'type' => 'num', 'style' => $summary['dinas_luar'] > 0 ? self::STYLE_LEAVE_NUM : self::STYLE_MUTED_NUM];
            $cells[] = ['col' => $col++, 'value' => $summary['total_kerja_label'], 'type' => 'str', 'style' => self::STYLE_ON_TIME_BOLD];
            $cells[] = ['col' => $col++, 'value' => $summary['total_target_label'], 'type' => 'str', 'style' => self::STYLE_TEXT_CENTER];
            $cells[] = ['col' => $col++, 'value' => $summary['total_terlambat_label'], 'type' => 'str', 'style' => $summary['total_terlambat_menit'] > 0 ? self::STYLE_LATE : self::STYLE_TEXT_CENTER];
            $cells[] = ['col' => $col++, 'value' => $summary['total_pulang_cepat_label'], 'type' => 'str', 'style' => $summary['total_pulang_cepat_menit'] > 0 ? self::STYLE_EARLY_OUT : self::STYLE_TEXT_CENTER];
            $cells[] = ['col' => $col++, 'value' => $summary['total_minus_label'], 'type' => 'str', 'style' => $summary['total_minus_menit'] > 0 ? self::STYLE_MINUS_ALERT : self::STYLE_ON_TIME_BOLD];
            $cells[] = ['col' => $col++, 'value' => $summary['total_minus_menit'], 'type' => 'num', 'style' => $summary['total_minus_menit'] > 0 ? self::STYLE_MINUS_ALERT_NUM : self::STYLE_ON_TIME_NUM];

            $sheetRows[] = ['row' => $currentRow, 'height' => 20.0, 'cells' => $cells];
            $currentRow++;
        }

        // Bottom Grand Total Row with live SUM formulas for numeric columns
        if ($rows !== []) {
            $lastDataRow = $currentRow - 1;
            $totalCells = [];
            $labelEndCol = $summaryStartCol - 1;
            $totalCells[] = ['col' => 1, 'value' => 'TOTAL KESELURUHAN', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL];
            for ($c = 2; $c <= $labelEndCol; $c++) {
                $totalCells[] = ['col' => $c, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL];
            }
            $merges[] = 'A'.$currentRow.':'.$this->colLetter($labelEndCol).$currentRow;

            $numericTotals = [
                [$grandHadir, self::STYLE_TOTAL_NUM],
                [$grandTerlambat, self::STYLE_TOTAL_NUM],
                [$grandPulangCepat, self::STYLE_TOTAL_NUM],
                [$grandBelumPulang, self::STYLE_TOTAL_NUM],
                [$grandTidakHadir, self::STYLE_TOTAL_NUM],
                [$grandIzin, self::STYLE_TOTAL_NUM],
                [$grandSakit, self::STYLE_TOTAL_NUM],
                [$grandCuti, self::STYLE_TOTAL_NUM],
                [$grandDinasLuar, self::STYLE_TOTAL_NUM],
            ];

            $c = $summaryStartCol;
            foreach ($numericTotals as [$cachedVal, $style]) {
                $colL = $this->colLetter($c);
                $totalCells[] = [
                    'col' => $c,
                    'value' => "SUM({$colL}{$firstDataRow}:{$colL}{$lastDataRow})",
                    'type' => 'formula',
                    'style' => $style,
                    'cached' => $cachedVal,
                ];
                $c++;
            }

            $totalCells[] = ['col' => $c++, 'value' => $this->formatWorkDuration($grandKerjaMenit), 'type' => 'str', 'style' => self::STYLE_TOTAL_GREEN];
            $totalCells[] = ['col' => $c++, 'value' => $this->formatWorkDuration($grandTargetMenit), 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL];
            $totalCells[] = ['col' => $c++, 'value' => $this->formatMinutes($grandTelatMenit), 'type' => 'str', 'style' => $grandTelatMenit > 0 ? self::STYLE_LATE : self::STYLE_TOTAL_LABEL];
            $totalCells[] = ['col' => $c++, 'value' => $this->formatMinutes($grandPulangCepatMenit), 'type' => 'str', 'style' => $grandPulangCepatMenit > 0 ? self::STYLE_EARLY_OUT : self::STYLE_TOTAL_LABEL];
            $totalCells[] = ['col' => $c++, 'value' => $this->formatMinutes($grandMinusMenit, asNegative: true), 'type' => 'str', 'style' => $grandMinusMenit > 0 ? self::STYLE_TOTAL_RED : self::STYLE_TOTAL_GREEN];

            $minusMinColL = $this->colLetter($c);
            $totalCells[] = [
                'col' => $c,
                'value' => "SUM({$minusMinColL}{$firstDataRow}:{$minusMinColL}{$lastDataRow})",
                'type' => 'formula',
                'style' => $grandMinusMenit > 0 ? self::STYLE_TOTAL_RED_NUM : self::STYLE_TOTAL_GREEN,
                'cached' => $grandMinusMenit,
            ];

            $sheetRows[] = ['row' => $currentRow, 'height' => 22.0, 'cells' => $totalCells];
        }

        // Column widths
        $colWidths = [
            1 => 5.5,
            2 => 26.0,
            3 => 21.0,
            4 => 14.0,
            5 => 22.0,
            6 => 22.0,
        ];
        for ($i = 0; $i < $dayColCount; $i++) {
            $colWidths[$fixedColCount + 1 + $i] = 7.5;
        }
        $summaryWidths = [11, 11, 13, 13, 12, 8, 8, 8, 11, 15, 16, 13, 17, 18, 18];
        foreach ($summaryWidths as $idx => $width) {
            $colWidths[$summaryStartCol + $idx] = (float) $width;
        }

        return $this->buildWorkbookXlsx(
            sheetName: 'Rekap Absensi',
            sheetRows: $sheetRows,
            merges: $merges,
            colWidths: $colWidths,
            freezeCols: 2,
            freezeRows: 6,
        );
    }

    /**
     * Generate a color-formatted .xlsx personal daily attendance and activity recap.
     */
    public function generatePersonalDailyXlsx(
        User $user,
        ?Pegawai $pegawai,
        Carbon $periodeStart,
        AbsensiPengaturan $pengaturan,
    ): string {
        $recap = $this->rekapService->buildPersonalDailyRecap($user, $pegawai, $periodeStart, $pengaturan);
        $periodeLabel = $periodeStart->copy()->locale('id')->translatedFormat('F Y');
        $summary = $recap['summary'];
        $days = $recap['days'];

        $displayName = $pegawai?->nama ?? $user->name;
        $nip = $pegawai?->nip ?? '-';
        $jabatan = $pegawai?->jabatan?->nama_jabatan ?? '-';
        $unit = $pegawai?->unit?->nama_unit ?? '-';
        $shiftLabel = $pegawai?->shiftTimLabel() ?? 'Reguler';

        $totalCols = 15;
        $lastColLetter = $this->colLetter($totalCols);

        $sheetRows = [];
        $merges = [];

        // Row 1: Title
        $sheetRows[] = [
            'row' => 1,
            'height' => 26.0,
            'cells' => [
                ['col' => 1, 'value' => 'REKAP ABSENSI, JAM KERJA & KINERJA HARIAN — PUSKESMAS MERDEKA BOGOR', 'type' => 'str', 'style' => self::STYLE_TITLE],
            ],
        ];
        $merges[] = "A1:{$lastColLetter}1";

        // Row 2: Employee identity
        $sheetRows[] = [
            'row' => 2,
            'height' => 19.0,
            'cells' => [
                ['col' => 1, 'value' => "Nama: {$displayName} | NIP: {$nip} | Jabatan: {$jabatan} | Unit: {$unit} | Shift: {$shiftLabel} | Periode: {$periodeLabel}", 'type' => 'str', 'style' => self::STYLE_SUBTITLE],
            ],
        ];
        $merges[] = "A2:{$lastColLetter}2";

        // Row 3: Quick monthly summary strip (merged across wide columns)
        $sheetRows[] = [
            'row' => 3,
            'height' => 22.0,
            'cells' => [
                ['col' => 1, 'value' => 'Ringkasan Bulanan:', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
                ['col' => 2, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
                ['col' => 3, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
                ['col' => 4, 'value' => "Hadir: {$summary['hadir']} hari", 'type' => 'str', 'style' => self::STYLE_ON_TIME_BOLD],
                ['col' => 5, 'value' => "Jam Kerja: {$summary['total_kerja_label']}", 'type' => 'str', 'style' => self::STYLE_ON_TIME_BOLD],
                ['col' => 6, 'value' => "Target: {$summary['total_target_label']}", 'type' => 'str', 'style' => self::STYLE_TEXT_CENTER],
                ['col' => 7, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TEXT_CENTER],
                ['col' => 8, 'value' => "Telat: {$summary['total_terlambat_label']}", 'type' => 'str', 'style' => $summary['total_terlambat_menit'] > 0 ? self::STYLE_LATE : self::STYLE_TEXT_CENTER],
                ['col' => 9, 'value' => '', 'type' => 'str', 'style' => $summary['total_terlambat_menit'] > 0 ? self::STYLE_LATE : self::STYLE_TEXT_CENTER],
                ['col' => 10, 'value' => "Pulang Cepat: {$summary['total_pulang_cepat_label']}", 'type' => 'str', 'style' => $summary['total_pulang_cepat_menit'] > 0 ? self::STYLE_EARLY_OUT : self::STYLE_TEXT_CENTER],
                ['col' => 11, 'value' => '', 'type' => 'str', 'style' => $summary['total_pulang_cepat_menit'] > 0 ? self::STYLE_EARLY_OUT : self::STYLE_TEXT_CENTER],
                ['col' => 12, 'value' => "Minus: {$summary['total_minus_label']}", 'type' => 'str', 'style' => $summary['total_minus_menit'] > 0 ? self::STYLE_MINUS_ALERT : self::STYLE_ON_TIME_BOLD],
                ['col' => 13, 'value' => '', 'type' => 'str', 'style' => $summary['total_minus_menit'] > 0 ? self::STYLE_MINUS_ALERT : self::STYLE_ON_TIME_BOLD],
            ],
        ];
        $merges[] = 'A3:C3';
        $merges[] = 'F3:G3';
        $merges[] = 'H3:I3';
        $merges[] = 'J3:K3';
        $merges[] = 'L3:M3';

        // Row 4: Spacer
        $sheetRows[] = [
            'row' => 4,
            'height' => 8.0,
            'cells' => [],
        ];

        // Row 5: Headers
        $headers = [
            ['No', self::STYLE_HEADER_MAIN],
            ['Tanggal', self::STYLE_HEADER_MAIN],
            ['Hari', self::STYLE_HEADER_MAIN],
            ['Jadwal', self::STYLE_HEADER_MAIN],
            ['Status', self::STYLE_HEADER_MAIN],
            ['Jam Masuk', self::STYLE_HEADER_MAIN],
            ['Jam Keluar', self::STYLE_HEADER_MAIN],
            ['Durasi Kerja', self::STYLE_HEADER_GREEN],
            ['Target Jam Kerja', self::STYLE_HEADER_MAIN],
            ['Terlambat', self::STYLE_HEADER_RED],
            ['Pulang Cepat', self::STYLE_HEADER_AMBER],
            ['Minus Waktu', self::STYLE_HEADER_RED],
            ['Minus (Menit)', self::STYLE_HEADER_RED],
            ['Keterangan', self::STYLE_HEADER_MAIN],
            ['Kegiatan / Kinerja Harian', self::STYLE_HEADER_MAIN],
        ];

        $headerCells = [];
        foreach ($headers as $idx => [$label, $style]) {
            $headerCells[] = ['col' => $idx + 1, 'value' => $label, 'type' => 'str', 'style' => $style];
        }
        $sheetRows[] = ['row' => 5, 'height' => 24.0, 'cells' => $headerCells];

        // Daily data rows starting at row 6
        $firstDataRow = 6;
        $currentRow = $firstDataRow;

        foreach ($days as $index => $day) {
            $keluarCell = $day['masuk'] !== null && $day['kode_status'] !== null
                ? ($day['keluar'] !== null ? "{$day['keluar']} ({$day['kode_status']})" : $day['kode_status'])
                : ($day['keluar'] ?? '-');

            $isOffDay = ! $day['is_working_day'] && ! $day['has_record'];
            $statusStyle = match ($day['status_tone']) {
                'brand' => self::STYLE_ON_TIME_BOLD,
                'blue' => self::STYLE_LEAVE,
                'warning' => self::STYLE_EARLY_OUT,
                'error' => self::STYLE_LATE,
                'neutral' => self::STYLE_BELUM_PULANG,
                default => self::STYLE_OFF_DAY,
            };

            $masukStyle = match (true) {
                $day['kode_status'] !== null => self::STYLE_LEAVE,
                $day['masuk'] !== null && ($day['terlambat'] || $day['menit_terlambat'] > 0) => self::STYLE_LATE,
                $day['masuk'] !== null => self::STYLE_ON_TIME,
                $isOffDay => self::STYLE_OFF_DAY,
                default => self::STYLE_TEXT_CENTER,
            };

            $keluarStyle = match (true) {
                $day['kode_status'] !== null => self::STYLE_LEAVE,
                $day['keluar'] !== null && ($day['pulang_cepat'] || $day['menit_pulang_cepat'] > 0) => self::STYLE_EARLY_OUT,
                $day['keluar'] !== null => self::STYLE_ON_TIME,
                $day['masuk'] !== null => self::STYLE_BELUM_PULANG,
                $isOffDay => self::STYLE_OFF_DAY,
                default => self::STYLE_TEXT_CENTER,
            };

            $baseCenterStyle = $isOffDay ? self::STYLE_OFF_DAY : self::STYLE_TEXT_CENTER;
            $baseLeftStyle = $isOffDay ? self::STYLE_OFF_DAY : self::STYLE_TEXT_LEFT;
            $wrapStyle = $isOffDay ? self::STYLE_OFF_DAY : self::STYLE_TEXT_LEFT_WRAP;

            $cells = [
                ['col' => 1, 'value' => $index + 1, 'type' => 'num', 'style' => $isOffDay ? self::STYLE_OFF_DAY : self::STYLE_NUM_CENTER],
                ['col' => 2, 'value' => $day['date'], 'type' => 'str', 'style' => $baseCenterStyle],
                ['col' => 3, 'value' => $day['day_name'], 'type' => 'str', 'style' => $day['is_sunday'] ? self::STYLE_LATE : $baseCenterStyle],
                ['col' => 4, 'value' => $day['schedule_label'], 'type' => 'str', 'style' => $baseLeftStyle],
                ['col' => 5, 'value' => $day['status_label'], 'type' => 'str', 'style' => $statusStyle],
                ['col' => 6, 'value' => $day['masuk'] ?? ($day['kode_status'] ?? '-'), 'type' => 'str', 'style' => $masukStyle],
                ['col' => 7, 'value' => $keluarCell, 'type' => 'str', 'style' => $keluarStyle],
                ['col' => 8, 'value' => $day['durasi'] ?? '-', 'type' => 'str', 'style' => $day['durasi'] !== null ? self::STYLE_ON_TIME_BOLD : $baseCenterStyle],
                ['col' => 9, 'value' => $day['target_label'] ?? '-', 'type' => 'str', 'style' => $baseCenterStyle],
                ['col' => 10, 'value' => $day['menit_terlambat'] > 0 ? $this->formatMinutes($day['menit_terlambat']) : '-', 'type' => 'str', 'style' => $day['menit_terlambat'] > 0 ? self::STYLE_LATE : $baseCenterStyle],
                ['col' => 11, 'value' => $day['menit_pulang_cepat'] > 0 ? $this->formatMinutes($day['menit_pulang_cepat']) : '-', 'type' => 'str', 'style' => $day['menit_pulang_cepat'] > 0 ? self::STYLE_EARLY_OUT : $baseCenterStyle],
                ['col' => 12, 'value' => $day['minus_menit'] > 0 ? ($day['minus_label'] ?? '0m') : '0m', 'type' => 'str', 'style' => $day['minus_menit'] > 0 ? self::STYLE_MINUS_ALERT : $baseCenterStyle],
                ['col' => 13, 'value' => $day['minus_menit'], 'type' => 'num', 'style' => $day['minus_menit'] > 0 ? self::STYLE_MINUS_ALERT_NUM : ($isOffDay ? self::STYLE_OFF_DAY : self::STYLE_MUTED_NUM)],
                ['col' => 14, 'value' => $day['keterangan'] ?? '-', 'type' => 'str', 'style' => $wrapStyle],
                ['col' => 15, 'value' => $day['kegiatan_harian'] ?? '-', 'type' => 'str', 'style' => $wrapStyle],
            ];

            $sheetRows[] = ['row' => $currentRow, 'height' => 20.0, 'cells' => $cells];
            $currentRow++;
        }

        // Bottom Total Row
        $lastDataRow = $currentRow - 1;
        $totalCells = [
            ['col' => 1, 'value' => 'TOTAL BULANAN', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
            ['col' => 2, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
            ['col' => 3, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
            ['col' => 4, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
            ['col' => 5, 'value' => "Hadir {$summary['hadir']} hari", 'type' => 'str', 'style' => self::STYLE_TOTAL_GREEN],
            ['col' => 6, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
            ['col' => 7, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
            ['col' => 8, 'value' => $summary['total_kerja_label'], 'type' => 'str', 'style' => self::STYLE_TOTAL_GREEN],
            ['col' => 9, 'value' => $summary['total_target_label'], 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
            ['col' => 10, 'value' => $summary['total_terlambat_label'], 'type' => 'str', 'style' => $summary['total_terlambat_menit'] > 0 ? self::STYLE_LATE : self::STYLE_TOTAL_LABEL],
            ['col' => 11, 'value' => $summary['total_pulang_cepat_label'], 'type' => 'str', 'style' => $summary['total_pulang_cepat_menit'] > 0 ? self::STYLE_EARLY_OUT : self::STYLE_TOTAL_LABEL],
            ['col' => 12, 'value' => $summary['total_minus_label'], 'type' => 'str', 'style' => $summary['total_minus_menit'] > 0 ? self::STYLE_TOTAL_RED : self::STYLE_TOTAL_GREEN],
            [
                'col' => 13,
                'value' => "SUM(M{$firstDataRow}:M{$lastDataRow})",
                'type' => 'formula',
                'style' => $summary['total_minus_menit'] > 0 ? self::STYLE_TOTAL_RED_NUM : self::STYLE_TOTAL_GREEN,
                'cached' => $summary['total_minus_menit'],
            ],
            ['col' => 14, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
            ['col' => 15, 'value' => '', 'type' => 'str', 'style' => self::STYLE_TOTAL_LABEL],
        ];
        $merges[] = "A{$currentRow}:D{$currentRow}";
        $sheetRows[] = ['row' => $currentRow, 'height' => 22.0, 'cells' => $totalCells];

        $colWidths = [
            1 => 5.5,
            2 => 13.0,
            3 => 11.0,
            4 => 28.0,
            5 => 22.0,
            6 => 12.0,
            7 => 14.0,
            8 => 13.0,
            9 => 15.0,
            10 => 12.0,
            11 => 14.0,
            12 => 14.0,
            13 => 14.0,
            14 => 26.0,
            15 => 42.0,
        ];

        return $this->buildWorkbookXlsx(
            sheetName: 'Rekap Harian',
            sheetRows: $sheetRows,
            merges: $merges,
            colWidths: $colWidths,
            freezeCols: 0,
            freezeRows: 5,
        );
    }

    /**
     * Package a single-sheet Office Open XML (.xlsx) workbook into binary bytes.
     *
     * @param  list<array{row: int, height?: float, cells: list<array{col: int, value: string|int|float, type: 'str'|'num'|'formula', style: int, cached?: int|float}>}>  $sheetRows
     * @param  list<string>  $merges
     * @param  array<int, float>  $colWidths
     */
    private function buildWorkbookXlsx(
        string $sheetName,
        array $sheetRows,
        array $merges,
        array $colWidths,
        int $freezeCols,
        int $freezeRows,
    ): string {
        $tempPath = tempnam(sys_get_temp_dir(), 'rekap_xlsx_');

        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk ekspor Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);

            throw new RuntimeException('Gagal membuka arsip Excel (.xlsx).');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
            $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml($sheetName));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($sheetRows, $merges, $colWidths, $freezeCols, $freezeRows));
            $zip->close();

            $binary = file_get_contents($tempPath);

            if ($binary === false) {
                throw new RuntimeException('Gagal membaca hasil berkas Excel (.xlsx).');
            }

            return $binary;
        } finally {
            @unlink($tempPath);
        }
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function buildWorkbookXml(string $sheetName): string
    {
        $safeName = htmlspecialchars(mb_substr($sheetName, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            ."<sheet name=\"{$safeName}\" sheetId=\"1\" r:id=\"rId1\"/>"
            .'</sheets>'
            .'</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function buildStylesXml(): string
    {
        $fonts = [
            // 0: default body
            ['size' => 10, 'color' => 'FF1F2937', 'bold' => false],
            // 1: title
            ['size' => 14, 'color' => 'FF0F766E', 'bold' => true],
            // 2: subtitle
            ['size' => 10, 'color' => 'FF4B5563', 'bold' => false],
            // 3: white bold header
            ['size' => 10, 'color' => 'FFFFFFFF', 'bold' => true],
            // 4: dark red bold (alert / sunday)
            ['size' => 10, 'color' => 'FF991B1B', 'bold' => true],
            // 5: blue bold (leave / saturday)
            ['size' => 10, 'color' => 'FF1D4ED8', 'bold' => true],
            // 6: green regular (on time)
            ['size' => 10, 'color' => 'FF166534', 'bold' => false],
            // 7: green bold (total work / 0 minus)
            ['size' => 10, 'color' => 'FF166534', 'bold' => true],
            // 8: amber bold (early out)
            ['size' => 10, 'color' => 'FF92400E', 'bold' => true],
            // 9: muted gray (off day / zero)
            ['size' => 10, 'color' => 'FF9CA3AF', 'bold' => false],
            // 10: dark slate bold (total / belum pulang)
            ['size' => 10, 'color' => 'FF374151', 'bold' => true],
            // 11: red bold (late cell)
            ['size' => 10, 'color' => 'FFB91C1C', 'bold' => true],
        ];

        $solidFills = [
            // 2: teal main header
            'FF0F766E',
            // 3: darker teal subheader
            'FF115E59',
            // 4: soft red (late / sunday)
            'FFFEE2E2',
            // 5: stronger red (total minus > 0 alert)
            'FFFECACA',
            // 6: soft amber (pulang cepat)
            'FFFEF3C7',
            // 7: soft green (on time / jam kerja / 0 minus)
            'FFDCFCE7',
            // 8: soft blue (I/S/C/DL / saturday)
            'FFDBEAFE',
            // 9: soft gray (off day)
            'FFF3F4F6',
            // 10: slate gray (belum pulang / total row)
            'FFE5E7EB',
        ];

        // CellXfs indexed by STYLE_* constants (0..34)
        $xfs = [
            self::STYLE_DEFAULT => ['font' => 0, 'fill' => 0, 'border' => 0, 'h' => 'left', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_TITLE => ['font' => 1, 'fill' => 0, 'border' => 0, 'h' => 'left', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_SUBTITLE => ['font' => 2, 'fill' => 0, 'border' => 0, 'h' => 'left', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_HEADER_MAIN => ['font' => 3, 'fill' => 2, 'border' => 2, 'h' => 'center', 'wrap' => true, 'numFmt' => 0],
            self::STYLE_HEADER_SUB => ['font' => 3, 'fill' => 3, 'border' => 2, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_HEADER_SUNDAY => ['font' => 4, 'fill' => 4, 'border' => 2, 'h' => 'center', 'wrap' => true, 'numFmt' => 0],
            self::STYLE_HEADER_SATURDAY => ['font' => 5, 'fill' => 8, 'border' => 2, 'h' => 'center', 'wrap' => true, 'numFmt' => 0],
            self::STYLE_HEADER_GREEN => ['font' => 7, 'fill' => 7, 'border' => 2, 'h' => 'center', 'wrap' => true, 'numFmt' => 0],
            self::STYLE_HEADER_RED => ['font' => 4, 'fill' => 5, 'border' => 2, 'h' => 'center', 'wrap' => true, 'numFmt' => 0],
            self::STYLE_HEADER_AMBER => ['font' => 8, 'fill' => 6, 'border' => 2, 'h' => 'center', 'wrap' => true, 'numFmt' => 0],
            self::STYLE_HEADER_BLUE => ['font' => 5, 'fill' => 8, 'border' => 2, 'h' => 'center', 'wrap' => true, 'numFmt' => 0],
            self::STYLE_HEADER_GRAY => ['font' => 10, 'fill' => 10, 'border' => 2, 'h' => 'center', 'wrap' => true, 'numFmt' => 0],
            self::STYLE_TEXT_LEFT => ['font' => 0, 'fill' => 0, 'border' => 1, 'h' => 'left', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_TEXT_LEFT_WRAP => ['font' => 0, 'fill' => 0, 'border' => 1, 'h' => 'left', 'wrap' => true, 'numFmt' => 0],
            self::STYLE_TEXT_CENTER => ['font' => 0, 'fill' => 0, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_NUM_CENTER => ['font' => 0, 'fill' => 0, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 3],
            self::STYLE_ON_TIME => ['font' => 6, 'fill' => 7, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_ON_TIME_BOLD => ['font' => 7, 'fill' => 7, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_LATE => ['font' => 11, 'fill' => 4, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_EARLY_OUT => ['font' => 8, 'fill' => 6, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_LEAVE => ['font' => 5, 'fill' => 8, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_OFF_DAY => ['font' => 9, 'fill' => 9, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_BELUM_PULANG => ['font' => 10, 'fill' => 10, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_MINUS_ALERT => ['font' => 4, 'fill' => 5, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_MINUS_ALERT_NUM => ['font' => 4, 'fill' => 5, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 3],
            self::STYLE_LATE_NUM => ['font' => 11, 'fill' => 4, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 3],
            self::STYLE_EARLY_NUM => ['font' => 8, 'fill' => 6, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 3],
            self::STYLE_LEAVE_NUM => ['font' => 5, 'fill' => 8, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 3],
            self::STYLE_ON_TIME_NUM => ['font' => 7, 'fill' => 7, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 3],
            self::STYLE_MUTED_NUM => ['font' => 9, 'fill' => 0, 'border' => 1, 'h' => 'center', 'wrap' => false, 'numFmt' => 3],
            self::STYLE_TOTAL_LABEL => ['font' => 10, 'fill' => 10, 'border' => 2, 'h' => 'left', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_TOTAL_NUM => ['font' => 10, 'fill' => 10, 'border' => 2, 'h' => 'center', 'wrap' => false, 'numFmt' => 3],
            self::STYLE_TOTAL_GREEN => ['font' => 7, 'fill' => 7, 'border' => 2, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_TOTAL_RED => ['font' => 4, 'fill' => 5, 'border' => 2, 'h' => 'center', 'wrap' => false, 'numFmt' => 0],
            self::STYLE_TOTAL_RED_NUM => ['font' => 4, 'fill' => 5, 'border' => 2, 'h' => 'center', 'wrap' => false, 'numFmt' => 3],
        ];

        $w = new XMLWriter;
        $w->openMemory();
        $w->startDocument('1.0', 'UTF-8', 'yes');
        $w->startElement('styleSheet');
        $w->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        // Fonts
        $w->startElement('fonts');
        $w->writeAttribute('count', (string) count($fonts));
        foreach ($fonts as $font) {
            $w->startElement('font');
            if ($font['bold']) {
                $w->writeElement('b');
            }
            $w->startElement('sz');
            $w->writeAttribute('val', (string) $font['size']);
            $w->endElement();
            $w->startElement('color');
            $w->writeAttribute('rgb', $font['color']);
            $w->endElement();
            $w->startElement('name');
            $w->writeAttribute('val', 'Arial');
            $w->endElement();
            $w->endElement();
        }
        $w->endElement();

        // Fills (0 = none, 1 = gray125 required by OOXML spec)
        $w->startElement('fills');
        $w->writeAttribute('count', (string) (count($solidFills) + 2));

        $w->startElement('fill');
        $w->startElement('patternFill');
        $w->writeAttribute('patternType', 'none');
        $w->endElement();
        $w->endElement();

        $w->startElement('fill');
        $w->startElement('patternFill');
        $w->writeAttribute('patternType', 'gray125');
        $w->endElement();
        $w->endElement();

        foreach ($solidFills as $rgb) {
            $w->startElement('fill');
            $w->startElement('patternFill');
            $w->writeAttribute('patternType', 'solid');
            $w->startElement('fgColor');
            $w->writeAttribute('rgb', $rgb);
            $w->endElement();
            $w->startElement('bgColor');
            $w->writeAttribute('indexed', '64');
            $w->endElement();
            $w->endElement();
            $w->endElement();
        }
        $w->endElement();

        // Borders (0 = none, 1 = thin grid, 2 = header/total)
        $w->startElement('borders');
        $w->writeAttribute('count', '3');

        // 0: empty
        $w->startElement('border');
        $w->writeElement('left');
        $w->writeElement('right');
        $w->writeElement('top');
        $w->writeElement('bottom');
        $w->writeElement('diagonal');
        $w->endElement();

        // 1: thin border
        $this->writeBorder($w, 'thin', 'FFD1D5DB', 'thin', 'FFD1D5DB');

        // 2: header / total border
        $this->writeBorder($w, 'thin', 'FF9CA3AF', 'medium', 'FF374151');

        $w->endElement();

        // cellStyleXfs
        $w->startElement('cellStyleXfs');
        $w->writeAttribute('count', '1');
        $w->startElement('xf');
        $w->writeAttribute('numFmtId', '0');
        $w->writeAttribute('fontId', '0');
        $w->writeAttribute('fillId', '0');
        $w->writeAttribute('borderId', '0');
        $w->endElement();
        $w->endElement();

        // cellXfs
        ksort($xfs);
        $w->startElement('cellXfs');
        $w->writeAttribute('count', (string) count($xfs));
        foreach ($xfs as $xf) {
            $w->startElement('xf');
            $w->writeAttribute('numFmtId', (string) $xf['numFmt']);
            $w->writeAttribute('fontId', (string) $xf['font']);
            $w->writeAttribute('fillId', (string) $xf['fill']);
            $w->writeAttribute('borderId', (string) $xf['border']);
            $w->writeAttribute('xfId', '0');
            if ($xf['numFmt'] > 0) {
                $w->writeAttribute('applyNumberFormat', '1');
            }
            if ($xf['font'] > 0) {
                $w->writeAttribute('applyFont', '1');
            }
            if ($xf['fill'] > 0) {
                $w->writeAttribute('applyFill', '1');
            }
            if ($xf['border'] > 0) {
                $w->writeAttribute('applyBorder', '1');
            }
            $w->writeAttribute('applyAlignment', '1');
            $w->startElement('alignment');
            $w->writeAttribute('horizontal', $xf['h']);
            $w->writeAttribute('vertical', 'center');
            if ($xf['wrap']) {
                $w->writeAttribute('wrapText', '1');
            }
            $w->endElement();
            $w->endElement();
        }
        $w->endElement();

        // cellStyles
        $w->startElement('cellStyles');
        $w->writeAttribute('count', '1');
        $w->startElement('cellStyle');
        $w->writeAttribute('name', 'Normal');
        $w->writeAttribute('xfId', '0');
        $w->writeAttribute('builtinId', '0');
        $w->endElement();
        $w->endElement();

        $w->endElement();
        $w->endDocument();

        return $w->outputMemory();
    }

    private function writeBorder(XMLWriter $w, string $sideStyle, string $sideColor, string $bottomStyle, string $bottomColor): void
    {
        $w->startElement('border');
        foreach (['left', 'right', 'top'] as $edge) {
            $w->startElement($edge);
            $w->writeAttribute('style', $sideStyle);
            $w->startElement('color');
            $w->writeAttribute('rgb', $sideColor);
            $w->endElement();
            $w->endElement();
        }
        $w->startElement('bottom');
        $w->writeAttribute('style', $bottomStyle);
        $w->startElement('color');
        $w->writeAttribute('rgb', $bottomColor);
        $w->endElement();
        $w->endElement();
        $w->writeElement('diagonal');
        $w->endElement();
    }

    /**
     * @param  list<array{row: int, height?: float, cells: list<array{col: int, value: string|int|float, type: 'str'|'num'|'formula', style: int, cached?: int|float}>}>  $sheetRows
     * @param  list<string>  $merges
     * @param  array<int, float>  $colWidths
     */
    private function buildWorksheetXml(
        array $sheetRows,
        array $merges,
        array $colWidths,
        int $freezeCols,
        int $freezeRows,
    ): string {
        $w = new XMLWriter;
        $w->openMemory();
        $w->startDocument('1.0', 'UTF-8', 'yes');
        $w->startElement('worksheet');
        $w->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        // 1. sheetViews (freeze panes)
        $w->startElement('sheetViews');
        $w->startElement('sheetView');
        $w->writeAttribute('tabSelected', '1');
        $w->writeAttribute('workbookViewId', '0');

        if ($freezeCols > 0 || $freezeRows > 0) {
            $topLeftCell = $this->colLetter($freezeCols + 1).($freezeRows + 1);
            $activePane = match (true) {
                $freezeCols > 0 && $freezeRows > 0 => 'bottomRight',
                $freezeRows > 0 => 'bottomLeft',
                default => 'topRight',
            };

            $w->startElement('pane');
            if ($freezeCols > 0) {
                $w->writeAttribute('xSplit', (string) $freezeCols);
            }
            if ($freezeRows > 0) {
                $w->writeAttribute('ySplit', (string) $freezeRows);
            }
            $w->writeAttribute('topLeftCell', $topLeftCell);
            $w->writeAttribute('activePane', $activePane);
            $w->writeAttribute('state', 'frozen');
            $w->endElement();
        }

        $w->endElement();
        $w->endElement();

        // 2. sheetFormatPr
        $w->startElement('sheetFormatPr');
        $w->writeAttribute('defaultRowHeight', '20');
        $w->endElement();

        // 3. cols
        if ($colWidths !== []) {
            ksort($colWidths);
            $w->startElement('cols');
            foreach ($colWidths as $colIdx => $width) {
                $w->startElement('col');
                $w->writeAttribute('min', (string) $colIdx);
                $w->writeAttribute('max', (string) $colIdx);
                $w->writeAttribute('width', number_format($width, 2, '.', ''));
                $w->writeAttribute('customWidth', '1');
                $w->endElement();
            }
            $w->endElement();
        }

        // 4. sheetData
        $w->startElement('sheetData');
        foreach ($sheetRows as $rowSpec) {
            $rowNum = $rowSpec['row'];
            $w->startElement('row');
            $w->writeAttribute('r', (string) $rowNum);
            if (isset($rowSpec['height'])) {
                $w->writeAttribute('ht', number_format($rowSpec['height'], 1, '.', ''));
                $w->writeAttribute('customHeight', '1');
            }

            foreach ($rowSpec['cells'] as $cell) {
                $ref = $this->colLetter($cell['col']).$rowNum;
                $w->startElement('c');
                $w->writeAttribute('r', $ref);
                $w->writeAttribute('s', (string) $cell['style']);

                if ($cell['type'] === 'num') {
                    $w->writeElement('v', (string) $cell['value']);
                } elseif ($cell['type'] === 'formula') {
                    $w->writeElement('f', (string) $cell['value']);
                    if (array_key_exists('cached', $cell)) {
                        $w->writeElement('v', (string) $cell['cached']);
                    }
                } else {
                    $w->writeAttribute('t', 'inlineStr');
                    $w->startElement('is');
                    $w->startElement('t');
                    $sanitized = $this->sanitizeXmlText((string) $cell['value']);
                    if ($sanitized !== '' && (str_starts_with($sanitized, ' ') || str_ends_with($sanitized, ' '))) {
                        $w->writeAttribute('xml:space', 'preserve');
                    }
                    $w->text($sanitized);
                    $w->endElement();
                    $w->endElement();
                }

                $w->endElement();
            }

            $w->endElement();
        }
        $w->endElement();

        // 5. mergeCells
        if ($merges !== []) {
            $w->startElement('mergeCells');
            $w->writeAttribute('count', (string) count($merges));
            foreach ($merges as $ref) {
                $w->startElement('mergeCell');
                $w->writeAttribute('ref', $ref);
                $w->endElement();
            }
            $w->endElement();
        }

        // 6. pageSetup (landscape fit-to-1-page-wide for easy printing)
        $w->startElement('pageSetup');
        $w->writeAttribute('paperSize', '9');
        $w->writeAttribute('orientation', 'landscape');
        $w->endElement();

        $w->endElement();
        $w->endDocument();

        return $w->outputMemory();
    }

    private function colLetter(int $columnNumber): string
    {
        $letter = '';
        $num = $columnNumber;

        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $num = intdiv($num - 1, 26);
        }

        return $letter;
    }

    private function sanitizeXmlText(string $value): string
    {
        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value);
    }

    private function formatWorkDuration(int $totalMinutes): string
    {
        $safeMinutes = max(0, $totalMinutes);
        $hours = intdiv($safeMinutes, 60);
        $minutes = $safeMinutes % 60;

        return "{$hours}j {$minutes}m";
    }

    private function formatMinutes(int $totalMinutes, bool $asNegative = false): string
    {
        $safeMinutes = max(0, $totalMinutes);

        if ($safeMinutes === 0) {
            return '0m';
        }

        $prefix = $asNegative ? '-' : '';
        $hours = intdiv($safeMinutes, 60);
        $minutes = $safeMinutes % 60;

        if ($hours > 0) {
            return "{$prefix}{$hours}j {$minutes}m";
        }

        return "{$prefix}{$minutes}m";
    }
}
