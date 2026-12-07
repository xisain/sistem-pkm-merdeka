<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use App\Services\Spm\SpmKalkulasiService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SpmVisualisasiController extends Controller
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
     * Display interactive presentation charts and PNG export view for SPM data.
     */
    public function index(Request $request): View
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

        $visualisasi = $this->kalkulasiService->getVisualisasiData($tahun, $bulan);

        $yearOptions = collect(range(max(2020, $currentYear - 2), min(2100, $currentYear + 2)))
            ->push($tahun)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $monthOptions = self::MONTH_NAMES;
        $summary = $visualisasi['summary'];
        $kpi = $summary['kpi'];
        $periode = $summary['periode'];

        return view('spm.visualisasi.index', compact(
            'tahun',
            'bulan',
            'currentYear',
            'yearOptions',
            'monthOptions',
            'visualisasi',
            'kpi',
            'periode',
        ));
    }
}
