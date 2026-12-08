<?php

namespace App\Services\Spm;

use Symfony\Component\HttpFoundation\StreamedResponse;

class SpmExportService
{
    /**
     * @var array<int, string>
     */
    private const array MONTH_ABBREVIATIONS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public function __construct(private readonly SpmKalkulasiService $kalkulasiService) {}

    /**
     * Stream the annual 12-month (with triwulan subtotals) or per-triwulan SPM recap matrix as an Excel-safe UTF-8 BOM CSV.
     */
    public function streamRekapBulanan(int $tahun, ?int $triwulan = null): StreamedResponse
    {
        $normalizedTriwulan = ($triwulan !== null && isset(SpmKalkulasiService::TRIWULAN_GROUPS[$triwulan]))
            ? $triwulan
            : null;

        $rekap = $this->kalkulasiService->getRekapMatriksBulanan($tahun);

        if ($normalizedTriwulan !== null) {
            return $this->streamTriwulanCsv($tahun, $normalizedTriwulan, $rekap['rows']);
        }

        return $this->streamFullYearCsv($tahun, $rekap['rows']);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function streamFullYearCsv(int $tahun, array $rows): StreamedResponse
    {
        $headers = [
            'No',
            'Kode',
            'Nama Indikator',
            'Klaster ILP',
            'Satuan Sasaran',
        ];

        foreach (SpmKalkulasiService::TRIWULAN_GROUPS as $group) {
            foreach ($group['months'] as $month) {
                $headers[] = self::MONTH_ABBREVIATIONS[$month];
            }
            $headers[] = $group['short_label'];
        }

        $headers[] = 'Total YTD';
        $headers[] = 'Target Tahunan';
        $headers[] = '% YTD';
        $headers[] = 'Kategori';

        $filename = "rekap-spm-{$tahun}.csv";

        $csvRows = [];
        foreach ($rows as $index => $row) {
            $persenFormatted = $row['persen_ytd'] === null
                ? '—'
                : $this->formatPersen($row['persen_ytd']);

            $line = [
                $index + 1,
                $row['kode'],
                $row['nama_indikator'],
                $row['klaster_nama'],
                $row['satuan_sasaran'],
            ];

            foreach (SpmKalkulasiService::TRIWULAN_GROUPS as $quarter => $group) {
                foreach ($group['months'] as $month) {
                    $line[] = $row['bulan_values'][$month] ?? 0;
                }
                $line[] = $row['triwulan_values'][$quarter] ?? 0;
            }

            $line[] = $row['total_ytd'];
            $line[] = $row['target_tahunan'];
            $line[] = $persenFormatted;
            $line[] = $row['kategori']->label();

            $csvRows[] = $line;
        }

        return $this->streamCsv($filename, $headers, $csvRows);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function streamTriwulanCsv(int $tahun, int $triwulan, array $rows): StreamedResponse
    {
        $group = SpmKalkulasiService::TRIWULAN_GROUPS[$triwulan];
        $shortLabel = $group['short_label'];
        $months = $group['months'];
        $endMonth = $months[2];
        $targetProporsionalPersen = round(($endMonth / 12) * 100, 2);

        $headers = [
            'No',
            'Kode',
            'Nama Indikator',
            'Klaster ILP',
            'Satuan Sasaran',
        ];

        foreach ($months as $month) {
            $headers[] = self::MONTH_ABBREVIATIONS[$month];
        }

        $headers[] = "Total {$shortLabel}";
        $headers[] = "% {$shortLabel}";
        $headers[] = 'Total YTD';
        $headers[] = 'Target Tahunan';
        $headers[] = '% YTD';
        $headers[] = 'Kategori';

        $filename = "rekap-spm-{$tahun}-tw{$triwulan}.csv";

        $csvRows = [];
        foreach ($rows as $index => $row) {
            $totalTriwulan = (int) ($row['triwulan_values'][$triwulan] ?? 0);
            $totalYtd = 0;
            for ($m = 1; $m <= $endMonth; $m++) {
                $totalYtd += (int) ($row['bulan_values'][$m] ?? 0);
            }

            $targetTahunan = (int) $row['target_tahunan'];
            $persenTriwulan = $targetTahunan > 0
                ? round(($totalTriwulan / $targetTahunan) * 100, 2)
                : null;
            $persenYtd = $targetTahunan > 0
                ? round(($totalYtd / $targetTahunan) * 100, 2)
                : null;
            $kategori = $this->kalkulasiService->resolveKategori(
                $targetTahunan,
                $persenYtd,
                $targetProporsionalPersen,
            );

            $line = [
                $index + 1,
                $row['kode'],
                $row['nama_indikator'],
                $row['klaster_nama'],
                $row['satuan_sasaran'],
            ];

            foreach ($months as $month) {
                $line[] = $row['bulan_values'][$month] ?? 0;
            }

            $line[] = $totalTriwulan;
            $line[] = $persenTriwulan === null ? '—' : $this->formatPersen($persenTriwulan);
            $line[] = $totalYtd;
            $line[] = $targetTahunan;
            $line[] = $persenYtd === null ? '—' : $this->formatPersen($persenYtd);
            $line[] = $kategori->label();

            $csvRows[] = $line;
        }

        return $this->streamCsv($filename, $headers, $csvRows);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $csvRows
     */
    private function streamCsv(string $filename, array $headers, array $csvRows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $csvRows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map($this->sanitizeCsvCell(...), $headers));

            foreach ($csvRows as $row) {
                fputcsv($handle, array_map($this->sanitizeCsvCell(...), $row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Neutralize spreadsheet formula injection by prefixing dangerous leading characters with a single quote.
     */
    public function sanitizeCsvCell(string|int|float|null $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if ($value === '') {
            return '';
        }

        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)
            || preg_match('/^\s*[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    private function formatPersen(float $value): string
    {
        if (abs($value - round($value)) < 0.001) {
            return number_format($value, 0, ',', '.').'%';
        }

        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',').'%';
    }
}
