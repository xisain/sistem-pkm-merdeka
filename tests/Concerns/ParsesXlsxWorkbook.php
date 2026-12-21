<?php

namespace Tests\Concerns;

use SimpleXMLElement;
use ZipArchive;

trait ParsesXlsxWorkbook
{
    /**
     * Parse an .xlsx binary payload into structured rows, resolved fill colors, and formulas.
     *
     * @return array{
     *     sheet_name: string,
     *     rows: array<int, array<string, array{value: string, style: int, fill: ?string, formula: ?string}>>,
     *     merges: list<string>
     * }
     */
    protected function parseXlsx(string $binary): array
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        $this->assertNotFalse($tempPath);
        file_put_contents($tempPath, $binary);

        $zip = new ZipArchive;
        $opened = $zip->open($tempPath);
        $this->assertSame(true, $opened, 'Generated .xlsx must be a valid ZIP archive.');

        try {
            $workbookXml = $zip->getFromName('xl/workbook.xml');
            $stylesXml = $zip->getFromName('xl/styles.xml');
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

            $this->assertIsString($workbookXml);
            $this->assertIsString($stylesXml);
            $this->assertIsString($sheetXml);

            $workbook = new SimpleXMLElement($workbookXml);
            $workbook->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $sheetNodes = $workbook->xpath('//x:sheets/x:sheet');
            $sheetName = isset($sheetNodes[0]) ? (string) $sheetNodes[0]['name'] : '';

            $styles = new SimpleXMLElement($stylesXml);
            $styles->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

            /** @var array<int, ?string> $fills */
            $fills = [];
            foreach ($styles->xpath('//x:fills/x:fill') ?: [] as $fillIdx => $fillNode) {
                $fillNode->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $fg = $fillNode->xpath('./x:patternFill/x:fgColor');
                $fills[$fillIdx] = isset($fg[0]) ? (string) $fg[0]['rgb'] : null;
            }

            /** @var array<int, ?string> $styleToFill */
            $styleToFill = [];
            foreach ($styles->xpath('//x:cellXfs/x:xf') ?: [] as $xfIdx => $xfNode) {
                $fillId = (int) $xfNode['fillId'];
                $styleToFill[$xfIdx] = $fills[$fillId] ?? null;
            }

            $sheet = new SimpleXMLElement($sheetXml);
            $sheet->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

            $rows = [];
            foreach ($sheet->xpath('//x:sheetData/x:row') ?: [] as $rowNode) {
                $rowNum = (int) $rowNode['r'];
                $rowNode->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

                foreach ($rowNode->xpath('./x:c') ?: [] as $cellNode) {
                    $ref = (string) $cellNode['r'];
                    $col = (string) preg_replace('/\d+/', '', $ref);
                    $styleIdx = (int) $cellNode['s'];
                    $type = (string) $cellNode['t'];

                    $cellNode->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                    $formulaNodes = $cellNode->xpath('./x:f');
                    $formula = isset($formulaNodes[0]) ? (string) $formulaNodes[0] : null;

                    if ($type === 'inlineStr') {
                        $textNodes = $cellNode->xpath('./x:is/x:t');
                        $value = isset($textNodes[0]) ? (string) $textNodes[0] : '';
                    } else {
                        $valNodes = $cellNode->xpath('./x:v');
                        $value = isset($valNodes[0]) ? (string) $valNodes[0] : '';
                    }

                    $rows[$rowNum][$col] = [
                        'value' => $value,
                        'style' => $styleIdx,
                        'fill' => $styleToFill[$styleIdx] ?? null,
                        'formula' => $formula,
                    ];
                }
            }

            $merges = [];
            foreach ($sheet->xpath('//x:mergeCells/x:mergeCell') ?: [] as $mergeNode) {
                $merges[] = (string) $mergeNode['ref'];
            }

            return [
                'sheet_name' => $sheetName,
                'rows' => $rows,
                'merges' => $merges,
            ];
        } finally {
            $zip->close();
            @unlink($tempPath);
        }
    }

    /**
     * Build a column-header-to-cell associative map for a given data row of the monthly matrix sheet.
     *
     * @param  array<int, array<string, array{value: string, style: int, fill: ?string, formula: ?string}>>  $rows
     * @return array<string, array{value: string, style: int, fill: ?string, formula: ?string}>
     */
    protected function mapMatrixXlsxRow(array $rows, int $dataRowNum): array
    {
        $row5 = $rows[5] ?? [];
        $row6 = $rows[6] ?? [];
        $dataRow = $rows[$dataRowNum] ?? [];

        $mapped = [];
        $currentDayPrefix = null;

        foreach ($row5 as $col => $headerCell) {
            $top = trim($headerCell['value']);
            $sub = trim($row6[$col]['value'] ?? '');

            if ($sub === 'M' && preg_match('/^(\d{2})\b/', $top, $matches) === 1) {
                $currentDayPrefix = $matches[1];
                $key = "{$currentDayPrefix} Masuk";
            } elseif ($sub === 'K' && $currentDayPrefix !== null) {
                $key = "{$currentDayPrefix} Keluar";
                $currentDayPrefix = null;
            } else {
                $key = $top;
            }

            if ($key !== '' && isset($dataRow[$col])) {
                $mapped[$key] = $dataRow[$col];
            }
        }

        return $mapped;
    }

    /**
     * Build a column-header-to-cell associative map for a given data row of the personal daily sheet.
     *
     * @param  array<int, array<string, array{value: string, style: int, fill: ?string, formula: ?string}>>  $rows
     * @return array<string, array{value: string, style: int, fill: ?string, formula: ?string}>
     */
    protected function mapPersonalXlsxRow(array $rows, int $dataRowNum): array
    {
        $headerRow = $rows[5] ?? [];
        $dataRow = $rows[$dataRowNum] ?? [];

        $mapped = [];
        foreach ($headerRow as $col => $headerCell) {
            $key = trim($headerCell['value']);
            if ($key !== '' && isset($dataRow[$col])) {
                $mapped[$key] = $dataRow[$col];
            }
        }

        return $mapped;
    }
}
