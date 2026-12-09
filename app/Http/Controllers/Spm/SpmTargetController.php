<?php

namespace App\Http\Controllers\Spm;

use App\Enums\Spm\TipeEventAuditSpm;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spm\CopySpmTargetRequest;
use App\Http\Requests\Spm\StoreSpmTargetRequest;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmTargetTahunan;
use App\Services\Spm\SpmAuditService;
use App\Services\Spm\SpmCapaianService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SpmTargetController extends Controller
{
    public function __construct(
        private readonly SpmCapaianService $spmCapaianService,
        private readonly SpmAuditService $spmAuditService,
    ) {}

    /**
     * Display the annual SPM target settings page for Puskesmas Merdeka.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu'), 403);

        $currentYear = Carbon::now('Asia/Jakarta')->year;
        $requestedYear = $request->integer('tahun');
        $tahun = ($requestedYear >= 2020 && $requestedYear <= 2100)
            ? $requestedYear
            : min(2100, max(2020, $currentYear));

        $indikatorList = SpmIndikator::query()
            ->with('unit:id,nama_unit')
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();

        $targetsByIndikator = SpmTargetTahunan::query()
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('indikator_id');

        $yearOptions = collect(range(max(2020, $currentYear - 2), min(2100, $currentYear + 2)))
            ->push($tahun)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $canEditTarget = $request->user()?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;

        return view('spm.target.index', compact(
            'tahun',
            'currentYear',
            'yearOptions',
            'indikatorList',
            'targetsByIndikator',
            'canEditTarget',
        ));
    }

    /**
     * Upsert annual target numbers for active SPM indicators.
     */
    public function upsert(StoreSpmTargetRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $validated = $request->validated();
        $tahun = (int) $validated['tahun'];

        $indikatorIds = array_values(array_map(
            static fn (array $item): string => (string) $item['indikator_id'],
            $validated['targets'],
        ));

        $indikatorMap = SpmIndikator::query()
            ->whereIn('id', $indikatorIds)
            ->get(['id', 'kode', 'nama_indikator'])
            ->keyBy('id');

        $existingTargets = SpmTargetTahunan::query()
            ->where('tahun', $tahun)
            ->whereIn('indikator_id', $indikatorIds)
            ->get()
            ->keyBy('indikator_id');

        $this->spmCapaianService->upsertTargetTahunan(
            $tahun,
            $validated['targets'],
            $request->user(),
        );

        $changes = [];

        foreach ($validated['targets'] as $item) {
            $id = (string) $item['indikator_id'];
            $ind = $indikatorMap->get($id);
            $prefix = $ind !== null ? $ind->kode : $id;
            $existing = $existingTargets->get($id);

            $oldSasaran = $existing?->jumlah_sasaran;
            $newSasaran = max(0, (int) $item['jumlah_sasaran']);

            if ($oldSasaran !== $newSasaran) {
                $changes[] = [
                    'field' => "{$prefix}.jumlah_sasaran",
                    'label' => "{$prefix} · Target Sasaran",
                    'before' => $oldSasaran,
                    'after' => $newSasaran,
                ];
            }

            $oldCatatan = $existing?->catatan;
            $newCatatan = isset($item['catatan']) && trim((string) $item['catatan']) !== ''
                ? trim((string) $item['catatan'])
                : null;

            if ($oldCatatan !== $newCatatan) {
                $changes[] = [
                    'field' => "{$prefix}.catatan",
                    'label' => "{$prefix} · Catatan Target",
                    'before' => $oldCatatan,
                    'after' => $newCatatan,
                ];
            }
        }

        $targetCount = count($validated['targets']);
        $this->spmAuditService->record(
            tipeEvent: TipeEventAuditSpm::TargetDisimpan,
            actor: $request->user(),
            deskripsi: "Menyimpan {$targetCount} target sasaran tahunan SPM tahun {$tahun}.",
            tahun: $tahun,
            metadata: [
                'jumlah_indikator' => $targetCount,
                'changes' => $changes,
            ],
            request: $request,
        );

        $routePrefix = $this->resolveRoutePrefix($request);

        return redirect()
            ->route("{$routePrefix}.target.index", ['tahun' => $tahun])
            ->with('success', "Target sasaran tahunan Puskesmas Merdeka tahun {$tahun} berhasil disimpan.");
    }

    /**
     * Copy annual target numbers from a source year to a target year.
     */
    public function copyFromYear(CopySpmTargetRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $validated = $request->validated();
        $sourceTahun = (int) $validated['source_tahun'];
        $targetTahun = (int) $validated['target_tahun'];
        $overwriteExisting = (bool) ($validated['overwrite_existing'] ?? false);

        $existingTargetBefore = SpmTargetTahunan::query()
            ->where('tahun', $targetTahun)
            ->get()
            ->keyBy('indikator_id');

        $copiedCount = $this->spmCapaianService->copyTargetFromYear(
            $sourceTahun,
            $targetTahun,
            $overwriteExisting,
            $request->user(),
        );

        $afterTargets = SpmTargetTahunan::query()
            ->with('indikator:id,kode,nama_indikator')
            ->where('tahun', $targetTahun)
            ->get();

        $changes = [];

        foreach ($afterTargets as $afterTarget) {
            $beforeTarget = $existingTargetBefore->get($afterTarget->indikator_id);
            $prefix = $afterTarget->indikator?->kode ?? (string) $afterTarget->indikator_id;

            if ($beforeTarget?->jumlah_sasaran !== $afterTarget->jumlah_sasaran) {
                $changes[] = [
                    'field' => "{$prefix}.jumlah_sasaran",
                    'label' => "{$prefix} · Target Sasaran ({$targetTahun})",
                    'before' => $beforeTarget?->jumlah_sasaran,
                    'after' => $afterTarget->jumlah_sasaran,
                ];
            }
        }

        $this->spmAuditService->record(
            tipeEvent: TipeEventAuditSpm::TargetDisalin,
            actor: $request->user(),
            deskripsi: "Menyalin {$copiedCount} target sasaran SPM dari tahun {$sourceTahun} ke tahun {$targetTahun}.",
            tahun: $targetTahun,
            metadata: [
                'source_tahun' => $sourceTahun,
                'target_tahun' => $targetTahun,
                'copied_count' => $copiedCount,
                'overwrite_existing' => $overwriteExisting,
                'changes' => $changes,
            ],
            request: $request,
        );

        $routePrefix = $this->resolveRoutePrefix($request);
        $message = $copiedCount > 0
            ? "Berhasil menyalin {$copiedCount} target sasaran dari tahun {$sourceTahun} ke tahun {$targetTahun}."
            : "Tidak ada target sasaran baru yang disalin dari tahun {$sourceTahun} ke tahun {$targetTahun}.";

        return redirect()
            ->route("{$routePrefix}.target.index", ['tahun' => $targetTahun])
            ->with('success', $message);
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
