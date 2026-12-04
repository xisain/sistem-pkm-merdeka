<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spm\ToggleSpmPeriodeRequest;
use App\Http\Requests\Spm\UpsertSpmCapaianRequest;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmPeriode;
use App\Models\Spm\SpmTargetTahunan;
use App\Services\Spm\SpmCapaianService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SpmCapaianController extends Controller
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

    public function __construct(private readonly SpmCapaianService $spmCapaianService) {}

    /**
     * Display the monthly SPM achievement, constraints, and period-locking page.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu'), 403);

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

        $indikatorList = SpmIndikator::query()
            ->with('unit:id,nama_unit')
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();

        $targetsByIndikator = SpmTargetTahunan::query()
            ->where('tahun', $tahun)
            ->pluck('jumlah_sasaran', 'indikator_id');

        $ytdSebelumnyaByIndikator = SpmCapaianBulanan::query()
            ->selectRaw('indikator_id, SUM(jumlah_dilayani) as total_sebelumnya')
            ->where('tahun', $tahun)
            ->where('bulan', '<', $bulan)
            ->groupBy('indikator_id')
            ->pluck('total_sebelumnya', 'indikator_id');

        $capaianByIndikator = SpmCapaianBulanan::query()
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->get()
            ->keyBy('indikator_id');

        $periode = SpmPeriode::query()
            ->with('pengunci:id,name')
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        $yearOptions = collect(range(max(2020, $currentYear - 2), min(2100, $currentYear + 2)))
            ->push($tahun)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $monthOptions = self::MONTH_NAMES;
        $isLocked = $periode?->isLocked() ?? false;
        $targetProporsionalPersen = round(($bulan / 12) * 100, 2);

        return view('spm.capaian.index', compact(
            'tahun',
            'bulan',
            'currentYear',
            'yearOptions',
            'monthOptions',
            'indikatorList',
            'targetsByIndikator',
            'ytdSebelumnyaByIndikator',
            'capaianByIndikator',
            'periode',
            'isLocked',
            'targetProporsionalPersen',
        ));
    }

    /**
     * Upsert monthly realization, constraints, and follow-up plans for an unlocked period.
     */
    public function upsert(UpsertSpmCapaianRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu'), 403);

        $validated = $request->validated();
        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];

        $this->spmCapaianService->upsertCapaianBulanan(
            $tahun,
            $bulan,
            $validated['items'],
            $request->user(),
        );

        $routePrefix = $this->resolveRoutePrefix($request);
        $namaBulan = self::MONTH_NAMES[$bulan] ?? (string) $bulan;

        return redirect()
            ->route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('success', "Capaian SPM bulan {$namaBulan} {$tahun} berhasil disimpan.");
    }

    /**
     * Lock the selected reporting period to prevent further edits.
     */
    public function lockPeriode(ToggleSpmPeriodeRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu'), 403);

        $validated = $request->validated();
        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];

        $this->spmCapaianService->lockPeriode(
            $tahun,
            $bulan,
            $request->user(),
            $validated['catatan_kunci'] ?? null,
        );

        $routePrefix = $this->resolveRoutePrefix($request);
        $namaBulan = self::MONTH_NAMES[$bulan] ?? (string) $bulan;

        return redirect()
            ->route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('success', "Periode pelaporan {$namaBulan} {$tahun} berhasil dikunci.");
    }

    /**
     * Unlock the selected reporting period to allow edits again.
     */
    public function unlockPeriode(ToggleSpmPeriodeRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu'), 403);

        $validated = $request->validated();
        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];

        $this->spmCapaianService->unlockPeriode(
            $tahun,
            $bulan,
            $request->user(),
            $validated['catatan_kunci'] ?? null,
        );

        $routePrefix = $this->resolveRoutePrefix($request);
        $namaBulan = self::MONTH_NAMES[$bulan] ?? (string) $bulan;

        return redirect()
            ->route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('success', "Kunci periode pelaporan {$namaBulan} {$tahun} berhasil dibuka.");
    }

    private function resolveRoutePrefix(Request $request): string
    {
        $routeName = $request->route()?->getName() ?? '';

        if (str_contains($routeName, '.spm.')) {
            return Str::before($routeName, '.spm.').'.spm';
        }

        return 'spm';
    }
}
