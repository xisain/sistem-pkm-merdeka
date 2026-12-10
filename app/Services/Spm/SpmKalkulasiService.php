<?php

namespace App\Services\Spm;

use App\Enums\Spm\KategoriCapaianSpm;
use App\Models\Spm\SpmCapaianBukti;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmPeriode;
use App\Models\Spm\SpmTargetTahunan;
use Illuminate\Support\Collection;

class SpmKalkulasiService
{
    /**
     * @var array<int, array{short_label: string, full_label: string, range_label: string, months: list<int>}>
     */
    public const array TRIWULAN_GROUPS = [
        1 => ['short_label' => 'TW I', 'full_label' => 'Triwulan I', 'range_label' => 'Jan–Mar', 'months' => [1, 2, 3]],
        2 => ['short_label' => 'TW II', 'full_label' => 'Triwulan II', 'range_label' => 'Apr–Jun', 'months' => [4, 5, 6]],
        3 => ['short_label' => 'TW III', 'full_label' => 'Triwulan III', 'range_label' => 'Jul–Sep', 'months' => [7, 8, 9]],
        4 => ['short_label' => 'TW IV', 'full_label' => 'Triwulan IV', 'range_label' => 'Okt–Des', 'months' => [10, 11, 12]],
    ];

    /**
     * Hitung ringkasan dashboard SPM terpusat untuk tahun dan bulan acuan.
     *
     * @return array{
     *     indikator_rows: list<array{
     *         indikator: SpmIndikator,
     *         indikator_id: string,
     *         kode: string,
     *         nama_indikator: string,
     *         satuan_sasaran: string,
     *         definisi_operasional: ?string,
     *         urutan: int,
     *         unit_id: ?string,
     *         klaster_nama: string,
     *         pj_user_id: ?string,
     *         pj_nama: string,
     *         capaian_id: ?string,
     *         bukti_count: int,
     *         bukti_list: Collection<int, SpmCapaianBukti>,
     *         target_tahunan: int,
     *         capaian_bulan: int,
     *         capaian_ytd: int,
     *         target_proporsional_persen: float,
     *         persen_ytd: ?float,
     *         persen_bulan: ?float,
     *         gap_sasaran: int,
     *         melebihi_target: bool,
     *         progress_bar_width: float,
     *         kategori: KategoriCapaianSpm,
     *         kendala: ?string,
     *         rencana_tindak_lanjut: ?string
     *     }>,
     *     kpi: array{
     *         tahun: int,
     *         bulan: int,
     *         target_proporsional_persen: float,
     *         total_indikator: int,
     *         indikator_bertarget: int,
     *         indikator_belum_ada_target: int,
     *         tercapai_count: int,
     *         hampir_tercapai_count: int,
     *         perlu_perhatian_count: int,
     *         melebihi_target_count: int,
     *         total_sasaran: int,
     *         total_capaian_bulan: int,
     *         total_capaian_ytd: int,
     *         total_gap_sasaran: int,
     *         rata_rata_persen_ytd: ?float
     *     },
     *     klaster_summary: list<array{
     *         unit_id: ?string,
     *         nama_klaster: string,
     *         total_indikator: int,
     *         indikator_bertarget: int,
     *         tercapai_count: int,
     *         hampir_tercapai_count: int,
     *         perlu_perhatian_count: int,
     *         belum_ada_target_count: int,
     *         total_sasaran: int,
     *         total_capaian_ytd: int,
     *         total_gap_sasaran: int,
     *         rata_rata_persen_ytd: ?float
     *     }>,
     *     top_gaps: list<array<string, mixed>>,
     *     periode: ?SpmPeriode
     * }
     */
    public function getDashboardSummary(int $tahun, int $bulan, bool $includeBuktiList = false): array
    {
        $bulan = max(1, min(12, $bulan));
        $targetProporsionalPersen = round(($bulan / 12) * 100, 2);

        $indikators = $this->loadActiveIndicators();
        $targetsByIndikator = $this->loadTargetsByIndikator($tahun);

        $capaianAggregates = SpmCapaianBulanan::query()
            ->selectRaw(
                'spm_capaian_bulanan.indikator_id, '
                .'SUM(CASE WHEN spm_capaian_bulanan.bulan = ? THEN spm_capaian_bulanan.jumlah_dilayani ELSE 0 END) as bulan_ini, '
                .'SUM(spm_capaian_bulanan.jumlah_dilayani) as ytd, '
                .'MAX(CASE WHEN spm_capaian_bulanan.bulan = ? THEN CAST(spm_capaian_bulanan.id AS TEXT) ELSE NULL END) as capaian_id, '
                .'MAX(CASE WHEN spm_capaian_bulanan.bulan = ? THEN spm_capaian_bulanan.kendala ELSE NULL END) as kendala, '
                .'MAX(CASE WHEN spm_capaian_bulanan.bulan = ? THEN spm_capaian_bulanan.rencana_tindak_lanjut ELSE NULL END) as rencana_tindak_lanjut, '
                .'SUM(CASE WHEN spm_capaian_bulanan.bulan = ? THEN COALESCE(bukti_counts.total_bukti, 0) ELSE 0 END) as bukti_count',
                [$bulan, $bulan, $bulan, $bulan, $bulan]
            )
            ->leftJoinSub(
                SpmCapaianBukti::query()
                    ->selectRaw('capaian_id, COUNT(*) as total_bukti')
                    ->groupBy('capaian_id'),
                'bukti_counts',
                'bukti_counts.capaian_id',
                '=',
                'spm_capaian_bulanan.id'
            )
            ->where('spm_capaian_bulanan.tahun', $tahun)
            ->where('spm_capaian_bulanan.bulan', '<=', $bulan)
            ->groupBy('spm_capaian_bulanan.indikator_id')
            ->get()
            ->keyBy('indikator_id');

        $periode = SpmPeriode::query()
            ->with('pengunci')
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        $buktiByIndikator = $includeBuktiList
            ? SpmCapaianBukti::query()
                ->select('spm_capaian_bukti.*', 'spm_capaian_bulanan.indikator_id as spm_indikator_id')
                ->join('spm_capaian_bulanan', 'spm_capaian_bulanan.id', '=', 'spm_capaian_bukti.capaian_id')
                ->with('pengunggah:id,name')
                ->where('spm_capaian_bulanan.tahun', $tahun)
                ->where('spm_capaian_bulanan.bulan', $bulan)
                ->orderBy('spm_capaian_bukti.created_at')
                ->get()
                ->groupBy('spm_indikator_id')
            : new Collection;

        $indikatorRows = [];

        foreach ($indikators as $indikator) {
            $targetTahunan = max(0, (int) ($targetsByIndikator->get($indikator->id) ?? 0));
            $aggregate = $capaianAggregates->get($indikator->id);
            $buktiList = $includeBuktiList
                ? ($buktiByIndikator->get($indikator->id) ?? new Collection)
                : new Collection;
            $capaianBulan = (int) ($aggregate?->bulan_ini ?? 0);
            $capaianYtd = (int) ($aggregate?->ytd ?? 0);

            $metrics = $this->buildAchievementMetrics($targetTahunan, $capaianYtd, $targetProporsionalPersen);
            $persenBulan = $targetTahunan > 0
                ? round(($capaianBulan / $targetTahunan) * 100, 2)
                : null;

            $indikatorRows[] = [
                'indikator' => $indikator,
                'indikator_id' => $indikator->id,
                'kode' => $indikator->kode,
                'nama_indikator' => $indikator->nama_indikator,
                'satuan_sasaran' => $indikator->satuan_sasaran,
                'definisi_operasional' => $indikator->definisi_operasional,
                'urutan' => $indikator->urutan,
                'unit_id' => $indikator->unit_id,
                'klaster_nama' => $indikator->unit?->nama_unit ?? 'Tanpa Klaster ILP',
                'pj_user_id' => $indikator->pj_user_id,
                'pj_nama' => $indikator->pjUser?->name ?? 'Belum ditentukan',
                'capaian_id' => $aggregate?->capaian_id ? (string) $aggregate->capaian_id : null,
                'bukti_count' => (int) ($aggregate?->bukti_count ?? 0),
                'bukti_list' => $buktiList,
                'target_tahunan' => $targetTahunan,
                'capaian_bulan' => $capaianBulan,
                'capaian_ytd' => $capaianYtd,
                'target_proporsional_persen' => $targetProporsionalPersen,
                'persen_ytd' => $metrics['persen_ytd'],
                'persen_bulan' => $persenBulan,
                'gap_sasaran' => $metrics['gap_sasaran'],
                'melebihi_target' => $metrics['melebihi_target'],
                'progress_bar_width' => $metrics['progress_bar_width'],
                'kategori' => $metrics['kategori'],
                'kendala' => $aggregate?->kendala,
                'rencana_tindak_lanjut' => $aggregate?->rencana_tindak_lanjut,
            ];
        }

        return [
            'indikator_rows' => $indikatorRows,
            'kpi' => $this->buildKpiSummary($indikatorRows, $tahun, $bulan, $targetProporsionalPersen),
            'klaster_summary' => $this->buildKlasterSummary($indikatorRows),
            'top_gaps' => $this->buildTopGaps($indikatorRows),
            'periode' => $periode,
        ];
    }

    /**
     * Hitung rekap matriks bulanan (Jan–Des) untuk seluruh indikator aktif pada tahun tertentu.
     *
     * @return array{
     *     rows: list<array{
     *         indikator: SpmIndikator,
     *         indikator_id: string,
     *         kode: string,
     *         nama_indikator: string,
     *         satuan_sasaran: string,
     *         urutan: int,
     *         unit_id: ?string,
     *         klaster_nama: string,
     *         bulan_values: array<int, int>,
     *         triwulan_values: array<int, int>,
     *         total_ytd: int,
     *         target_tahunan: int,
     *         persen_ytd: ?float,
     *         gap_sasaran: int,
     *         melebihi_target: bool,
     *         progress_bar_width: float,
     *         kategori: KategoriCapaianSpm
     *     }>,
     *     bulan_totals: array<int, int>,
     *     triwulan_totals: array<int, int>
     * }
     */
    public function getRekapMatriksBulanan(int $tahun): array
    {
        $indikators = $this->loadActiveIndicators();
        $targetsByIndikator = $this->loadTargetsByIndikator($tahun);

        $monthSelects = [];
        $bulanTotals = [];
        $triwulanTotals = [1 => 0, 2 => 0, 3 => 0, 4 => 0];

        for ($m = 1; $m <= 12; $m++) {
            $monthSelects[] = "SUM(CASE WHEN bulan = {$m} THEN jumlah_dilayani ELSE 0 END) as bulan_{$m}";
            $bulanTotals[$m] = 0;
        }

        $capaianByIndikator = SpmCapaianBulanan::query()
            ->selectRaw('indikator_id, '.implode(', ', $monthSelects).', SUM(jumlah_dilayani) as total_ytd')
            ->where('tahun', $tahun)
            ->groupBy('indikator_id')
            ->get()
            ->keyBy('indikator_id');

        $rows = [];

        foreach ($indikators as $indikator) {
            $targetTahunan = max(0, (int) ($targetsByIndikator->get($indikator->id) ?? 0));
            $aggregate = $capaianByIndikator->get($indikator->id);

            $bulanValues = [];
            for ($m = 1; $m <= 12; $m++) {
                $field = "bulan_{$m}";
                $value = (int) ($aggregate?->{$field} ?? 0);
                $bulanValues[$m] = $value;
                $bulanTotals[$m] += $value;
            }

            $triwulanValues = [];
            foreach (self::TRIWULAN_GROUPS as $quarter => $group) {
                $quarterSum = 0;
                foreach ($group['months'] as $month) {
                    $quarterSum += $bulanValues[$month] ?? 0;
                }
                $triwulanValues[$quarter] = $quarterSum;
                $triwulanTotals[$quarter] += $quarterSum;
            }

            $totalYtd = (int) ($aggregate?->total_ytd ?? 0);
            $metrics = $this->buildAchievementMetrics($targetTahunan, $totalYtd, 100.0);

            $rows[] = [
                'indikator' => $indikator,
                'indikator_id' => $indikator->id,
                'kode' => $indikator->kode,
                'nama_indikator' => $indikator->nama_indikator,
                'satuan_sasaran' => $indikator->satuan_sasaran,
                'urutan' => $indikator->urutan,
                'unit_id' => $indikator->unit_id,
                'klaster_nama' => $indikator->unit?->nama_unit ?? 'Tanpa Klaster ILP',
                'bulan_values' => $bulanValues,
                'triwulan_values' => $triwulanValues,
                'total_ytd' => $totalYtd,
                'target_tahunan' => $targetTahunan,
                'persen_ytd' => $metrics['persen_ytd'],
                'gap_sasaran' => $metrics['gap_sasaran'],
                'melebihi_target' => $metrics['melebihi_target'],
                'progress_bar_width' => $metrics['progress_bar_width'],
                'kategori' => $metrics['kategori'],
            ];
        }

        return [
            'rows' => $rows,
            'bulan_totals' => $bulanTotals,
            'triwulan_totals' => $triwulanTotals,
        ];
    }

    /**
     * Siapkan payload terstruktur untuk halaman Visualisasi Data & Mode Presentasi SPM.
     *
     * @return array<string, mixed>
     */
    public function getVisualisasiData(int $tahun, int $bulan): array
    {
        $bulan = max(1, min(12, $bulan));
        $summary = $this->getDashboardSummary($tahun, $bulan);
        $matriks = $this->getRekapMatriksBulanan($tahun);

        $indikatorRows = $summary['indikator_rows'];
        $kpi = $summary['kpi'];
        $klasterSummary = $summary['klaster_summary'];

        $indikatorLabels = [];
        $indikatorFullLabels = [];
        $indikatorValues = [];
        $indikatorRawPersen = [];
        $indikatorCapaianYtd = [];
        $indikatorCapaianBulan = [];
        $indikatorTargetTahunan = [];
        $indikatorSatuan = [];
        $indikatorColors = [];
        $indikatorKategoriLabels = [];

        foreach ($indikatorRows as $row) {
            /** @var KategoriCapaianSpm $kategori */
            $kategori = $row['kategori'];
            $indikatorLabels[] = $row['kode'];
            $indikatorFullLabels[] = "{$row['kode']} - {$row['nama_indikator']}";
            $indikatorValues[] = $row['persen_ytd'] ?? 0.0;
            $indikatorRawPersen[] = $row['persen_ytd'];
            $indikatorCapaianYtd[] = $row['capaian_ytd'];
            $indikatorCapaianBulan[] = $row['capaian_bulan'];
            $indikatorTargetTahunan[] = $row['target_tahunan'];
            $indikatorSatuan[] = $row['satuan_sasaran'];
            $indikatorKategoriLabels[] = $kategori->label();
            $indikatorColors[] = match ($kategori) {
                KategoriCapaianSpm::Tercapai => '#16b3ac',
                KategoriCapaianSpm::HampirTercapai => '#eebb04',
                KategoriCapaianSpm::PerluPerhatian => '#f02d2d',
                KategoriCapaianSpm::BelumAdaTarget => '#cacccf',
            };
        }

        $shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $idealLine = [];
        for ($m = 1; $m <= 12; $m++) {
            $idealLine[] = round(($m / 12) * 100, 2);
        }

        $indikatorOptions = [];
        $perIndikatorTrend = [];
        $perIndikatorTrendAngka = [];
        $perIndikatorBulanan = [];
        $perIndikatorIdealAngka = [];
        $perIndikatorSatuan = [];
        $monthlySumPercents = array_fill(0, 12, 0.0);
        $monthlySumAngka = array_fill(0, 12, 0);
        $targetedCount = 0;
        $totalTargetTahunan = 0;

        foreach ($matriks['rows'] as $row) {
            $indikatorOptions[] = [
                'id' => $row['indikator_id'],
                'label' => "{$row['kode']} - {$row['nama_indikator']}",
            ];

            $target = $row['target_tahunan'];
            $totalTargetTahunan += $target;
            $running = 0;
            $series = [];
            $seriesAngka = [];
            $seriesBulanan = [];
            $seriesIdealAngka = [];

            for ($m = 1; $m <= 12; $m++) {
                $bulananVal = (int) ($row['bulan_values'][$m] ?? 0);
                $running += $bulananVal;
                $pct = $target > 0 ? round(($running / $target) * 100, 2) : null;
                $series[] = $pct;
                $seriesAngka[] = $running;
                $seriesBulanan[] = $bulananVal;
                $seriesIdealAngka[] = $target > 0 ? (int) round(($target * $m) / 12) : null;
                $monthlySumAngka[$m - 1] += $bulananVal;

                if ($pct !== null) {
                    $monthlySumPercents[$m - 1] += $pct;
                }
            }

            if ($target > 0) {
                $targetedCount++;
            }

            $perIndikatorTrend[$row['indikator_id']] = $series;
            $perIndikatorTrendAngka[$row['indikator_id']] = $seriesAngka;
            $perIndikatorBulanan[$row['indikator_id']] = $seriesBulanan;
            $perIndikatorIdealAngka[$row['indikator_id']] = $seriesIdealAngka;
            $perIndikatorSatuan[$row['indikator_id']] = $row['satuan_sasaran'];
        }

        $puskesmasAvgYtd = [];
        $puskesmasTotalYtd = [];
        $idealLineAngka = [];
        $runningTotalAngka = 0;

        for ($i = 0; $i < 12; $i++) {
            $puskesmasAvgYtd[] = $targetedCount > 0
                ? round($monthlySumPercents[$i] / $targetedCount, 2)
                : null;
            $runningTotalAngka += $monthlySumAngka[$i];
            $puskesmasTotalYtd[] = $runningTotalAngka;
            $idealLineAngka[] = $totalTargetTahunan > 0
                ? (int) round(($totalTargetTahunan * ($i + 1)) / 12)
                : 0;
        }

        $klasterLabels = [];
        $klasterValues = [];
        $klasterCapaianYtd = [];
        $klasterTargetSasaran = [];
        $klasterTercapaiCounts = [];
        $klasterTotalCounts = [];

        foreach ($klasterSummary as $klaster) {
            $klasterLabels[] = $klaster['nama_klaster'];
            $klasterValues[] = $klaster['rata_rata_persen_ytd'] ?? 0.0;
            $klasterCapaianYtd[] = $klaster['total_capaian_ytd'];
            $klasterTargetSasaran[] = $klaster['total_sasaran'];
            $klasterTercapaiCounts[] = $klaster['tercapai_count'];
            $klasterTotalCounts[] = $klaster['total_indikator'];
        }

        $gapRows = array_values(array_filter(
            $indikatorRows,
            static fn (array $row): bool => $row['target_tahunan'] > 0 && $row['gap_sasaran'] > 0
        ));

        usort(
            $gapRows,
            static fn (array $a, array $b): int => ($b['gap_sasaran'] <=> $a['gap_sasaran'])
                ?: ($a['urutan'] <=> $b['urutan'])
        );

        $gapLabels = [];
        $gapFullLabels = [];
        $gapValues = [];
        $gapKendala = [];
        $gapRtl = [];

        foreach ($gapRows as $gapRow) {
            $gapLabels[] = $gapRow['kode'];
            $gapFullLabels[] = "{$gapRow['kode']} - {$gapRow['nama_indikator']}";
            $gapValues[] = $gapRow['gap_sasaran'];
            $gapKendala[] = $gapRow['kendala'];
            $gapRtl[] = $gapRow['rencana_tindak_lanjut'];
        }

        return [
            'summary' => $summary,
            'indikator_chart' => [
                'labels' => $indikatorLabels,
                'full_labels' => $indikatorFullLabels,
                'values' => $indikatorValues,
                'raw_persen_ytd' => $indikatorRawPersen,
                'capaian_ytd' => $indikatorCapaianYtd,
                'capaian_bulan' => $indikatorCapaianBulan,
                'target_tahunan' => $indikatorTargetTahunan,
                'satuan_sasaran' => $indikatorSatuan,
                'colors' => $indikatorColors,
                'kategori_labels' => $indikatorKategoriLabels,
                'target_proporsional_persen' => $kpi['target_proporsional_persen'],
            ],
            'trend_chart' => [
                'labels' => $shortMonths,
                'ideal_line' => $idealLine,
                'ideal_line_angka' => $idealLineAngka,
                'puskesmas_avg_ytd' => $puskesmasAvgYtd,
                'puskesmas_total_ytd' => $puskesmasTotalYtd,
                'puskesmas_total_bulanan' => $monthlySumAngka,
                'indikator_options' => $indikatorOptions,
                'per_indikator' => $perIndikatorTrend,
                'per_indikator_angka' => $perIndikatorTrendAngka,
                'per_indikator_bulanan' => $perIndikatorBulanan,
                'per_indikator_ideal_angka' => $perIndikatorIdealAngka,
                'per_indikator_satuan' => $perIndikatorSatuan,
            ],
            'status_donut' => [
                'labels' => ['Tercapai', 'Hampir Tercapai', 'Perlu Perhatian', 'Belum Ada Target'],
                'values' => [
                    $kpi['tercapai_count'],
                    $kpi['hampir_tercapai_count'],
                    $kpi['perlu_perhatian_count'],
                    $kpi['indikator_belum_ada_target'],
                ],
                'colors' => ['#16b3ac', '#eebb04', '#f02d2d', '#cacccf'],
            ],
            'klaster_chart' => [
                'labels' => $klasterLabels,
                'values' => $klasterValues,
                'capaian_ytd' => $klasterCapaianYtd,
                'target_sasaran' => $klasterTargetSasaran,
                'tercapai_counts' => $klasterTercapaiCounts,
                'total_counts' => $klasterTotalCounts,
            ],
            'gap_chart' => [
                'labels' => $gapLabels,
                'full_labels' => $gapFullLabels,
                'values' => $gapValues,
                'kendala' => $gapKendala,
                'rtl' => $gapRtl,
            ],
        ];
    }

    public function resolveKategori(
        int $targetTahunan,
        ?float $persenYtd,
        float $targetProporsionalPersen
    ): KategoriCapaianSpm {
        if ($targetTahunan <= 0 || $persenYtd === null) {
            return KategoriCapaianSpm::BelumAdaTarget;
        }

        if ($persenYtd >= $targetProporsionalPersen) {
            return KategoriCapaianSpm::Tercapai;
        }

        if ($persenYtd >= round($targetProporsionalPersen * 0.8, 2)) {
            return KategoriCapaianSpm::HampirTercapai;
        }

        return KategoriCapaianSpm::PerluPerhatian;
    }

    /**
     * Hitung detail laporan bulanan untuk 1 indikator beserta tren 12 bulan dan bukti terlampir.
     *
     * @return array{
     *     indikator: SpmIndikator,
     *     tahun: int,
     *     bulan: int,
     *     klaster_nama: string,
     *     pj_nama: string,
     *     target_tahunan: int,
     *     capaian_bulan: int,
     *     capaian_ytd: int,
     *     target_proporsional_persen: float,
     *     persen_ytd: ?float,
     *     persen_bulan: ?float,
     *     gap_sasaran: int,
     *     melebihi_target: bool,
     *     progress_bar_width: float,
     *     kategori: KategoriCapaianSpm,
     *     kendala: ?string,
     *     rencana_tindak_lanjut: ?string,
     *     capaian_record: ?SpmCapaianBulanan,
     *     bukti_list: Collection<int, SpmCapaianBukti>,
     *     periode: ?SpmPeriode,
     *     monthly_trend: array<int, array{bulan: int, jumlah_dilayani: int, kumulatif_ytd: int, persen_ytd: ?float, kendala: ?string, rencana_tindak_lanjut: ?string, bukti_count: int}>
     * }
     */
    public function getIndikatorDetailBulanan(SpmIndikator $indikator, int $tahun, int $bulan): array
    {
        $bulan = max(1, min(12, $bulan));
        $indikator->loadMissing(['unit:id,nama_unit', 'pjUser:id,name']);

        $targetTahunan = max(0, (int) (SpmTargetTahunan::query()
            ->where('indikator_id', $indikator->id)
            ->where('tahun', $tahun)
            ->value('jumlah_sasaran') ?? 0));

        $yearlyRecords = SpmCapaianBulanan::query()
            ->withCount('bukti')
            ->where('indikator_id', $indikator->id)
            ->where('tahun', $tahun)
            ->orderBy('bulan')
            ->get()
            ->keyBy('bulan');

        $selectedRecord = SpmCapaianBulanan::query()
            ->with('bukti.pengunggah:id,name')
            ->where('indikator_id', $indikator->id)
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        $periode = SpmPeriode::query()
            ->with('pengunci:id,name')
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        $monthlyTrend = [];
        $runningYtd = 0;
        $capaianYtdSelected = 0;

        for ($m = 1; $m <= 12; $m++) {
            $record = $yearlyRecords->get($m);
            $jumlah = (int) ($record?->jumlah_dilayani ?? 0);
            $runningYtd += $jumlah;

            if ($m === $bulan) {
                $capaianYtdSelected = $runningYtd;
            }

            $monthlyTrend[$m] = [
                'bulan' => $m,
                'jumlah_dilayani' => $jumlah,
                'kumulatif_ytd' => $runningYtd,
                'persen_ytd' => $targetTahunan > 0 ? round(($runningYtd / $targetTahunan) * 100, 2) : null,
                'kendala' => $record?->kendala,
                'rencana_tindak_lanjut' => $record?->rencana_tindak_lanjut,
                'bukti_count' => (int) ($record?->bukti_count ?? 0),
            ];
        }

        $targetProporsionalPersen = round(($bulan / 12) * 100, 2);
        $capaianBulan = (int) ($selectedRecord?->jumlah_dilayani ?? 0);
        $metrics = $this->buildAchievementMetrics($targetTahunan, $capaianYtdSelected, $targetProporsionalPersen);
        $persenBulan = $targetTahunan > 0 ? round(($capaianBulan / $targetTahunan) * 100, 2) : null;

        return [
            'indikator' => $indikator,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'klaster_nama' => $indikator->unit?->nama_unit ?? 'Tanpa Klaster ILP',
            'pj_nama' => $indikator->pjUser?->name ?? 'Belum ditentukan',
            'target_tahunan' => $targetTahunan,
            'capaian_bulan' => $capaianBulan,
            'capaian_ytd' => $capaianYtdSelected,
            'target_proporsional_persen' => $targetProporsionalPersen,
            'persen_ytd' => $metrics['persen_ytd'],
            'persen_bulan' => $persenBulan,
            'gap_sasaran' => $metrics['gap_sasaran'],
            'melebihi_target' => $metrics['melebihi_target'],
            'progress_bar_width' => $metrics['progress_bar_width'],
            'kategori' => $metrics['kategori'],
            'kendala' => $selectedRecord?->kendala,
            'rencana_tindak_lanjut' => $selectedRecord?->rencana_tindak_lanjut,
            'capaian_record' => $selectedRecord,
            'bukti_list' => $selectedRecord?->bukti ?? new Collection,
            'periode' => $periode,
            'monthly_trend' => $monthlyTrend,
        ];
    }

    /**
     * @return Collection<int, SpmIndikator>
     */
    private function loadActiveIndicators(): Collection
    {
        return SpmIndikator::query()
            ->with(['unit', 'pjUser:id,name'])
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();
    }

    /**
     * @return Collection<string, int>
     */
    private function loadTargetsByIndikator(int $tahun): Collection
    {
        return SpmTargetTahunan::query()
            ->where('tahun', $tahun)
            ->pluck('jumlah_sasaran', 'indikator_id');
    }

    /**
     * @return array{
     *     persen_ytd: ?float,
     *     gap_sasaran: int,
     *     melebihi_target: bool,
     *     progress_bar_width: float,
     *     kategori: KategoriCapaianSpm
     * }
     */
    private function buildAchievementMetrics(
        int $targetTahunan,
        int $capaianYtd,
        float $targetProporsionalPersen
    ): array {
        $persenYtd = $targetTahunan > 0
            ? round(($capaianYtd / $targetTahunan) * 100, 2)
            : null;

        return [
            'persen_ytd' => $persenYtd,
            'gap_sasaran' => max(0, $targetTahunan - $capaianYtd),
            'melebihi_target' => $persenYtd !== null && $persenYtd > 100.0,
            'progress_bar_width' => $persenYtd === null ? 0.0 : min(100.0, max(0.0, $persenYtd)),
            'kategori' => $this->resolveKategori($targetTahunan, $persenYtd, $targetProporsionalPersen),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $indikatorRows
     * @return array{
     *     tahun: int,
     *     bulan: int,
     *     target_proporsional_persen: float,
     *     total_indikator: int,
     *     indikator_bertarget: int,
     *     indikator_belum_ada_target: int,
     *     tercapai_count: int,
     *     hampir_tercapai_count: int,
     *     perlu_perhatian_count: int,
     *     melebihi_target_count: int,
     *     total_sasaran: int,
     *     total_capaian_bulan: int,
     *     total_capaian_ytd: int,
     *     total_gap_sasaran: int,
     *     rata_rata_persen_ytd: ?float
     * }
     */
    private function buildKpiSummary(
        array $indikatorRows,
        int $tahun,
        int $bulan,
        float $targetProporsionalPersen
    ): array {
        $counts = [
            'tercapai_count' => 0,
            'hampir_tercapai_count' => 0,
            'perlu_perhatian_count' => 0,
            'belum_ada_target_count' => 0,
        ];
        $melebihiTargetCount = 0;
        $totalSasaran = 0;
        $totalCapaianBulan = 0;
        $totalCapaianYtd = 0;
        $totalGapSasaran = 0;
        $persenYtdValues = [];

        foreach ($indikatorRows as $row) {
            $totalSasaran += $row['target_tahunan'];
            $totalCapaianBulan += $row['capaian_bulan'];
            $totalCapaianYtd += $row['capaian_ytd'];
            $totalGapSasaran += $row['gap_sasaran'];

            if ($row['melebihi_target']) {
                $melebihiTargetCount++;
            }

            if ($row['persen_ytd'] !== null) {
                $persenYtdValues[] = $row['persen_ytd'];
            }

            $counts[$this->categoryCountKey($row['kategori'])]++;
        }

        $bertargetCount = count($persenYtdValues);

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'target_proporsional_persen' => $targetProporsionalPersen,
            'total_indikator' => count($indikatorRows),
            'indikator_bertarget' => $bertargetCount,
            'indikator_belum_ada_target' => $counts['belum_ada_target_count'],
            'tercapai_count' => $counts['tercapai_count'],
            'hampir_tercapai_count' => $counts['hampir_tercapai_count'],
            'perlu_perhatian_count' => $counts['perlu_perhatian_count'],
            'melebihi_target_count' => $melebihiTargetCount,
            'total_sasaran' => $totalSasaran,
            'total_capaian_bulan' => $totalCapaianBulan,
            'total_capaian_ytd' => $totalCapaianYtd,
            'total_gap_sasaran' => $totalGapSasaran,
            'rata_rata_persen_ytd' => $bertargetCount > 0
                ? round(array_sum($persenYtdValues) / $bertargetCount, 2)
                : null,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $indikatorRows
     * @return list<array{
     *     unit_id: ?string,
     *     nama_klaster: string,
     *     total_indikator: int,
     *     indikator_bertarget: int,
     *     tercapai_count: int,
     *     hampir_tercapai_count: int,
     *     perlu_perhatian_count: int,
     *     belum_ada_target_count: int,
     *     total_sasaran: int,
     *     total_capaian_ytd: int,
     *     total_gap_sasaran: int,
     *     rata_rata_persen_ytd: ?float
     * }>
     */
    private function buildKlasterSummary(array $indikatorRows): array
    {
        $groups = [];

        foreach ($indikatorRows as $row) {
            $key = $row['unit_id'] ?? '__tanpa_klaster__';

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'unit_id' => $row['unit_id'],
                    'nama_klaster' => $row['klaster_nama'],
                    'total_indikator' => 0,
                    'indikator_bertarget' => 0,
                    'tercapai_count' => 0,
                    'hampir_tercapai_count' => 0,
                    'perlu_perhatian_count' => 0,
                    'belum_ada_target_count' => 0,
                    'total_sasaran' => 0,
                    'total_capaian_ytd' => 0,
                    'total_gap_sasaran' => 0,
                    'persen_values' => [],
                ];
            }

            $groups[$key]['total_indikator']++;
            $groups[$key]['total_sasaran'] += $row['target_tahunan'];
            $groups[$key]['total_capaian_ytd'] += $row['capaian_ytd'];
            $groups[$key]['total_gap_sasaran'] += $row['gap_sasaran'];

            if ($row['persen_ytd'] !== null) {
                $groups[$key]['indikator_bertarget']++;
                $groups[$key]['persen_values'][] = $row['persen_ytd'];
            }

            $groups[$key][$this->categoryCountKey($row['kategori'])]++;
        }

        $summary = [];

        foreach ($groups as $group) {
            $persenValues = $group['persen_values'];
            unset($group['persen_values']);

            $group['rata_rata_persen_ytd'] = count($persenValues) > 0
                ? round(array_sum($persenValues) / count($persenValues), 2)
                : null;

            $summary[] = $group;
        }

        return $summary;
    }

    private function categoryCountKey(KategoriCapaianSpm $kategori): string
    {
        return match ($kategori) {
            KategoriCapaianSpm::Tercapai => 'tercapai_count',
            KategoriCapaianSpm::HampirTercapai => 'hampir_tercapai_count',
            KategoriCapaianSpm::PerluPerhatian => 'perlu_perhatian_count',
            KategoriCapaianSpm::BelumAdaTarget => 'belum_ada_target_count',
        };
    }

    /**
     * @param  list<array<string, mixed>>  $indikatorRows
     * @return list<array<string, mixed>>
     */
    private function buildTopGaps(array $indikatorRows): array
    {
        $gapRows = array_values(array_filter(
            $indikatorRows,
            static fn (array $row): bool => $row['target_tahunan'] > 0
                && $row['kategori'] !== KategoriCapaianSpm::Tercapai
        ));

        usort(
            $gapRows,
            static fn (array $a, array $b): int => ($b['gap_sasaran'] <=> $a['gap_sasaran'])
                ?: ($a['urutan'] <=> $b['urutan'])
        );

        return array_slice($gapRows, 0, 3);
    }
}
