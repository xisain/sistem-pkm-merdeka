<?php

namespace App\Http\Controllers\Spm;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Services\Audit\ActivityAuditService;
use App\Services\Spm\SpmExportService;
use App\Services\Spm\SpmKalkulasiService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpmRekapController extends Controller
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

    public function __construct(
        private readonly SpmKalkulasiService $kalkulasiService,
        private readonly SpmExportService $exportService,
        private readonly ActivityAuditService $activityAuditService,
    ) {}

    /**
     * Display the annual 12-month SPM achievement matrix.
     */
    public function index(Request $request): View
    {
        [$tahun, $currentYear] = $this->resolveTahun($request);
        $rekap = $this->kalkulasiService->getRekapMatriksBulanan($tahun);

        $yearOptions = collect(range(max(2020, $currentYear - 2), min(2100, $currentYear + 2)))
            ->push($tahun)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $monthAbbreviations = self::MONTH_ABBREVIATIONS;
        $rows = $rekap['rows'];
        $bulanTotals = $rekap['bulan_totals'];
        $triwulanTotals = $rekap['triwulan_totals'];
        $triwulanGroups = SpmKalkulasiService::TRIWULAN_GROUPS;

        return view('spm.rekap.index', compact(
            'tahun',
            'currentYear',
            'yearOptions',
            'monthAbbreviations',
            'rows',
            'bulanTotals',
            'triwulanTotals',
            'triwulanGroups',
        ));
    }

    /**
     * Export the annual 12-month or per-triwulan SPM achievement matrix as a safe CSV download.
     */
    public function export(Request $request): StreamedResponse
    {
        [$tahun] = $this->resolveTahun($request);
        $triwulan = $this->resolveTriwulan($request);

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Spm,
            aksi: AksiAuditAktivitas::Export,
            actor: $request->user(),
            deskripsi: $triwulan !== null
                ? "Mengekspor rekap matriks SPM Triwulan {$triwulan} tahun {$tahun} (CSV)."
                : "Mengekspor rekap matriks SPM tahun {$tahun} (CSV).",
            subjectLabel: "Rekap SPM {$tahun}".($triwulan !== null ? " TW {$triwulan}" : ''),
            metadata: array_filter([
                'tahun' => $tahun,
                'triwulan' => $triwulan,
            ], static fn (mixed $v): bool => $v !== null),
            request: $request,
        );

        return $this->exportService->streamRekapBulanan($tahun, $triwulan);
    }

    private function resolveTriwulan(Request $request): ?int
    {
        $raw = $request->query('triwulan');

        if (! is_scalar($raw) || ! is_numeric((string) $raw)) {
            return null;
        }

        $triwulan = (int) $raw;

        return isset(SpmKalkulasiService::TRIWULAN_GROUPS[$triwulan]) ? $triwulan : null;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolveTahun(Request $request): array
    {
        $currentYear = Carbon::now('Asia/Jakarta')->year;
        $requestedYear = $request->integer('tahun');
        $tahun = ($requestedYear >= 2020 && $requestedYear <= 2100)
            ? $requestedYear
            : min(2100, max(2020, $currentYear));

        return [$tahun, $currentYear];
    }
}
