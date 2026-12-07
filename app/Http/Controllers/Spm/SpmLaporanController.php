<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use App\Models\Master\Unit;
use App\Models\Spm\SpmIndikator;
use App\Services\Spm\SpmKalkulasiService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SpmLaporanController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const array MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function __construct(private readonly SpmKalkulasiService $kalkulasiService) {}

    /**
     * Display the complete monthly SPM report across all 12 indicators (filterable by Klaster ILP).
     */
    public function index(Request $request): View
    {
        [$tahun, $bulan, $currentYear, $yearOptions] = $this->resolvePeriodFilters($request);

        $unitId = $request->string('unit_id')->trim()->toString();
        $selectedUnitId = $unitId !== '' ? $unitId : null;

        $summary = $this->kalkulasiService->getDashboardSummary($tahun, $bulan, includeBuktiList: true);
        $allRows = collect($summary['indikator_rows']);
        $filteredRows = $selectedUnitId !== null
            ? $allRows->where('unit_id', $selectedUnitId)->values()
            : $allRows->values();

        $klasterOptions = Unit::query()
            ->where('is_active', true)
            ->orderBy('nama_unit')
            ->get(['id', 'nama_unit']);

        $monthOptions = self::MONTH_NAMES;
        $periode = $summary['periode'];
        $kpi = $summary['kpi'];
        $canAccessBukti = $request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false;

        return view('spm.laporan.index', compact(
            'tahun',
            'bulan',
            'currentYear',
            'yearOptions',
            'monthOptions',
            'selectedUnitId',
            'klasterOptions',
            'filteredRows',
            'periode',
            'kpi',
            'canAccessBukti',
        ));
    }

    /**
     * Display the monthly detail report for a single SPM indicator, including 12-month trend and evidence files.
     */
    public function show(Request $request, SpmIndikator $indikator): View
    {
        [$tahun, $bulan, $currentYear, $yearOptions] = $this->resolvePeriodFilters($request);

        $detail = $this->kalkulasiService->getIndikatorDetailBulanan($indikator, $tahun, $bulan);
        $monthOptions = self::MONTH_NAMES;
        $canAccessBukti = $request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false;

        return view('spm.laporan.show', compact(
            'tahun',
            'bulan',
            'currentYear',
            'yearOptions',
            'monthOptions',
            'detail',
            'canAccessBukti',
        ));
    }

    /**
     * @return array{0: int, 1: int, 2: int, 3: list<int>}
     */
    private function resolvePeriodFilters(Request $request): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $currentYear = $now->year;

        $requestedYear = $request->integer('tahun');
        $tahun = ($requestedYear >= 2020 && $requestedYear <= 2100)
            ? $requestedYear
            : min(2100, max(2020, $currentYear));

        $requestedMonth = $request->integer('bulan');
        $bulan = ($requestedMonth >= 1 && $requestedMonth <= 12)
            ? $requestedMonth
            : $now->month;

        $yearOptions = collect(range(max(2020, $currentYear - 2), min(2100, $currentYear + 2)))
            ->push($tahun)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [$tahun, $bulan, $currentYear, $yearOptions];
    }
}
