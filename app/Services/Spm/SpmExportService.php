<?php

namespace App\Services\Spm;

use Symfony\Component\HttpFoundation\StreamedResponse;

class SpmExportService
{
    /**
     * @var list<string>
     */
    private const array MONTH_ABBREVIATIONS = [
        'Jan',
        'Feb',
        'Mar',
        'Apr',
        'Mei',
        'Jun',
        'Jul',
        'Agu',
        'Sep',
        'Okt',
        'Nov',
        'Des',
    ];

    public function __construct(private readonly SpmKalkulasiService $kalkulasiService) {}

    /**
     * Stream the annual 12-month SPM recap matrix as an Excel-safe UTF-8 BOM CSV.
     */
    public function streamRekapBulanan(int $tahun): StreamedResponse
    {
        $rekap = $this->kalkulasiService->getRekapMatriksBulanan($tahun);

        $headers = [
            'No',
            'Kode',
            'Nama Indikator',
            'Klaster ILP',
            'Satuan Sasaran',
            ...self::MONTH_ABBREVIATIONS,
            'Total YTD',
            'Target Tahunan',
            '% YTD',
            'Kategori',
        ];

        $filename = "rekap-spm-{$tahun}.csv";

        return response()->streamDownload(function () use ($headers, $rekap): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map($this->sanitizeCsvCell(...), $headers));

            foreach ($rekap['rows'] as $index => $row) {
                $persenFormatted = $row['persen_ytd'] === null
                    ? '—'
                    : $this->formatPersen($row['persen_ytd']);

                $line = [
                    $this->sanitizeCsvCell($index + 1),
                    $this->sanitizeCsvCell($row['kode']),
                    $this->sanitizeCsvCell($row['nama_indikator']),
                    $this->sanitizeCsvCell($row['klaster_nama']),
                    $this->sanitizeCsvCell($row['satuan_sasaran']),
                ];

                for ($bulan = 1; $bulan <= 12; $bulan++) {
                    $line[] = $this->sanitizeCsvCell($row['bulan_values'][$bulan] ?? 0);
                }

                $line[] = $this->sanitizeCsvCell($row['total_ytd']);
                $line[] = $this->sanitizeCsvCell($row['target_tahunan']);
                $line[] = $this->sanitizeCsvCell($persenFormatted);
                $line[] = $this->sanitizeCsvCell($row['kategori']->label());

                fputcsv($handle, $line);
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
