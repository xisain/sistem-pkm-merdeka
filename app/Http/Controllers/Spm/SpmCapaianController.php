<?php

namespace App\Http\Controllers\Spm;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Enums\Spm\TipeEventAuditSpm;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spm\StoreSpmCapaianBuktiRequest;
use App\Http\Requests\Spm\ToggleSpmPeriodeRequest;
use App\Http\Requests\Spm\UpsertSpmCapaianRequest;
use App\Models\Spm\SpmCapaianBukti;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmPeriode;
use App\Models\Spm\SpmTargetTahunan;
use App\Services\Audit\ActivityAuditService;
use App\Services\Spm\SpmAuditService;
use App\Services\Spm\SpmBuktiService;
use App\Services\Spm\SpmCapaianService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function __construct(
        private readonly SpmCapaianService $spmCapaianService,
        private readonly SpmBuktiService $spmBuktiService,
        private readonly SpmAuditService $spmAuditService,
        private readonly ActivityAuditService $activityAuditService,
    ) {}

    /**
     * Display the monthly SPM achievement, constraints, evidence files, and period-locking page.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManageAll = $user?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false;
        $canFillAllIndikators = $user?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;
        $canLockPeriode = $canFillAllIndikators;

        $indikatorQuery = SpmIndikator::query()
            ->with(['unit:id,nama_unit', 'pjUser:id,name'])
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('kode');

        if (! $canFillAllIndikators) {
            abort_if($user === null, 403);
            $indikatorQuery->where('pj_user_id', $user->id);
        }

        $indikatorList = $indikatorQuery->get();

        if (! $canManageAll && $indikatorList->isEmpty()) {
            abort(403, 'Anda belum ditugaskan sebagai Penanggung Jawab indikator SPM.');
        }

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

        $indikatorIds = $indikatorList->pluck('id')->all();

        $targetsByIndikator = $indikatorIds === []
            ? collect()
            : SpmTargetTahunan::query()
                ->where('tahun', $tahun)
                ->whereIn('indikator_id', $indikatorIds)
                ->pluck('jumlah_sasaran', 'indikator_id');

        $ytdSebelumnyaByIndikator = $indikatorIds === []
            ? collect()
            : SpmCapaianBulanan::query()
                ->selectRaw('indikator_id, SUM(jumlah_dilayani) as total_sebelumnya')
                ->where('tahun', $tahun)
                ->where('bulan', '<', $bulan)
                ->whereIn('indikator_id', $indikatorIds)
                ->groupBy('indikator_id')
                ->pluck('total_sebelumnya', 'indikator_id');

        $capaianByIndikator = $indikatorIds === []
            ? collect()
            : SpmCapaianBulanan::query()
                ->with(['bukti.pengunggah:id,name'])
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->whereIn('indikator_id', $indikatorIds)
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
        $canDownloadBukti = $canManageAll;
        $defaultViewMode = $canFillAllIndikators ? 'table' : 'guided';
        $hasExplicitPeriod = $request->hasAny(['bulan', 'tahun']);
        $stepCandidate = $request->integer('step') ?: (int) session('spm_active_step', 0);
        $requestedStep = ($stepCandidate >= 1 && $stepCandidate <= 4) ? $stepCandidate : null;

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
            'canManageAll',
            'canFillAllIndikators',
            'canLockPeriode',
            'canDownloadBukti',
            'defaultViewMode',
            'hasExplicitPeriod',
            'requestedStep',
        ));
    }

    /**
     * Upsert monthly realization, constraints, and follow-up plans for an unlocked period.
     */
    public function upsert(UpsertSpmCapaianRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validated();
        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];

        $indikatorIds = array_values(array_map(
            static fn (array $item): string => (string) $item['indikator_id'],
            $validated['items'],
        ));

        $indikatorMap = SpmIndikator::query()
            ->whereIn('id', $indikatorIds)
            ->get(['id', 'kode', 'nama_indikator'])
            ->keyBy('id');

        $existingByIndikator = SpmCapaianBulanan::query()
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->whereIn('indikator_id', $indikatorIds)
            ->get()
            ->keyBy('indikator_id');

        $this->spmCapaianService->upsertCapaianBulanan(
            $tahun,
            $bulan,
            $validated['items'],
            $user,
        );

        $changes = [];

        foreach ($validated['items'] as $item) {
            $id = (string) $item['indikator_id'];
            $ind = $indikatorMap->get($id);
            $prefix = $ind !== null ? $ind->kode : $id;
            $existing = $existingByIndikator->get($id);

            $oldJumlah = $existing?->jumlah_dilayani;
            $newJumlah = max(0, (int) $item['jumlah_dilayani']);

            if ($oldJumlah !== $newJumlah) {
                $changes[] = [
                    'field' => "{$prefix}.jumlah_dilayani",
                    'label' => "{$prefix} · Jumlah Dilayani",
                    'before' => $oldJumlah,
                    'after' => $newJumlah,
                ];
            }

            $oldKendala = $existing?->kendala;
            $newKendala = isset($item['kendala']) && trim((string) $item['kendala']) !== ''
                ? trim((string) $item['kendala'])
                : null;

            if ($oldKendala !== $newKendala) {
                $changes[] = [
                    'field' => "{$prefix}.kendala",
                    'label' => "{$prefix} · Kendala",
                    'before' => $oldKendala,
                    'after' => $newKendala,
                ];
            }

            $oldRtl = $existing?->rencana_tindak_lanjut;
            $newRtl = isset($item['rencana_tindak_lanjut']) && trim((string) $item['rencana_tindak_lanjut']) !== ''
                ? trim((string) $item['rencana_tindak_lanjut'])
                : null;

            if ($oldRtl !== $newRtl) {
                $changes[] = [
                    'field' => "{$prefix}.rencana_tindak_lanjut",
                    'label' => "{$prefix} · Rencana Tindak Lanjut",
                    'before' => $oldRtl,
                    'after' => $newRtl,
                ];
            }
        }

        $namaBulan = self::MONTH_NAMES[$bulan] ?? (string) $bulan;
        $itemCount = count($validated['items']);
        $singleIndikator = $itemCount === 1
            ? $indikatorMap->get($indikatorIds[0])
            : null;

        $this->spmAuditService->record(
            tipeEvent: TipeEventAuditSpm::CapaianDisimpan,
            actor: $user,
            deskripsi: $singleIndikator !== null
                ? "Menyimpan capaian {$singleIndikator->kode} periode {$namaBulan} {$tahun}."
                : "Menyimpan capaian {$itemCount} indikator periode {$namaBulan} {$tahun}.",
            indikator: $singleIndikator,
            tahun: $tahun,
            bulan: $bulan,
            metadata: [
                'jumlah_indikator' => $itemCount,
                'indikator_ids' => $indikatorIds,
                'changes' => $changes,
            ],
            request: $request,
        );

        $routePrefix = $this->resolveRoutePrefix($request);

        return redirect()
            ->route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('success', "Capaian SPM bulan {$namaBulan} {$tahun} berhasil disimpan.");
    }

    /**
     * Upload one or more evidence files for an indicator in the selected period.
     */
    public function storeBukti(StoreSpmCapaianBuktiRequest $request, SpmIndikator $indikator): RedirectResponse
    {
        $user = $request->user();
        abort_unless($indikator->isHandledBy($user), 403);

        $validated = $request->validated();
        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];

        $uploaded = $this->spmBuktiService->uploadBukti(
            $indikator,
            $tahun,
            $bulan,
            $request->file('files', []),
            $validated['keterangan'] ?? null,
            $user,
        );

        $routePrefix = $this->resolveRoutePrefix($request);
        $namaBulan = self::MONTH_NAMES[$bulan] ?? (string) $bulan;

        $this->spmAuditService->record(
            tipeEvent: TipeEventAuditSpm::BuktiDiunggah,
            actor: $user,
            deskripsi: "Mengunggah {$uploaded->count()} berkas bukti {$indikator->kode} periode {$namaBulan} {$tahun}.",
            indikator: $indikator,
            tahun: $tahun,
            bulan: $bulan,
            metadata: [
                'jumlah_file' => $uploaded->count(),
                'nama_file' => $uploaded->pluck('nama_file_asli')->values()->all(),
            ],
            request: $request,
        );

        return redirect()
            ->route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('spm_active_step', 3)
            ->with('success', "{$uploaded->count()} berkas bukti {$indikator->kode} bulan {$namaBulan} {$tahun} berhasil diunggah.");
    }

    /**
     * Delete an evidence file while its reporting period is unlocked.
     */
    public function destroyBukti(Request $request, SpmCapaianBukti $bukti): RedirectResponse
    {
        $bukti->loadMissing('capaian.indikator');
        $user = $request->user();
        $capaian = $bukti->capaian;
        $indikator = $capaian?->indikator;

        abort_unless($indikator !== null && $indikator->isHandledBy($user), 403);

        $tahun = (int) $capaian->tahun;
        $bulan = (int) $capaian->bulan;

        $namaFileAsli = $bukti->nama_file_asli;
        $this->spmBuktiService->deleteBukti($bukti, $user);

        $namaBulan = self::MONTH_NAMES[$bulan] ?? (string) $bulan;
        $this->spmAuditService->record(
            tipeEvent: TipeEventAuditSpm::BuktiDihapus,
            actor: $user,
            deskripsi: "Menghapus berkas bukti {$namaFileAsli} pada {$indikator->kode} periode {$namaBulan} {$tahun}.",
            indikator: $indikator,
            tahun: $tahun,
            bulan: $bulan,
            metadata: [
                'nama_file' => $namaFileAsli,
            ],
            request: $request,
        );

        $routePrefix = $this->resolveRoutePrefix($request);

        return redirect()
            ->route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('spm_active_step', 3)
            ->with('success', "Berkas bukti {$namaFileAsli} berhasil dihapus.");
    }

    /**
     * Download a private evidence file (privileged roles only).
     */
    public function downloadBukti(Request $request, SpmCapaianBukti $bukti): StreamedResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false, 403);
        abort_unless(Storage::disk('local')->exists($bukti->file_path), 404);

        $safeName = $this->sanitizeDownloadFilename($bukti->nama_file_asli);
        $bukti->loadMissing('capaian.indikator');
        $indikator = $bukti->capaian?->indikator;

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Spm,
            aksi: AksiAuditAktivitas::Export,
            actor: $request->user(),
            deskripsi: "Mengunduh berkas bukti SPM {$bukti->nama_file_asli}".($indikator !== null ? " ({$indikator->kode})." : '.'),
            subject: $bukti,
            subjectLabel: $bukti->nama_file_asli,
            metadata: array_filter([
                'nama_file' => $bukti->nama_file_asli,
                'indikator_kode' => $indikator?->kode,
                'tahun' => $bukti->capaian?->tahun,
                'bulan' => $bukti->capaian?->bulan,
            ], static fn (mixed $v): bool => $v !== null),
            request: $request,
        );

        return Storage::disk('local')->download($bukti->file_path, $safeName);
    }

    /**
     * Preview a private evidence file inline when supported (PDF/image), or download otherwise.
     */
    public function previewBukti(Request $request, SpmCapaianBukti $bukti): StreamedResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false, 403);
        abort_unless(Storage::disk('local')->exists($bukti->file_path), 404);

        $safeName = $this->sanitizeDownloadFilename($bukti->nama_file_asli);

        if (! $bukti->isPreviewable()) {
            return Storage::disk('local')->download($bukti->file_path, $safeName);
        }

        return Storage::disk('local')->response($bukti->file_path, $safeName, [
            'Content-Type' => $bukti->mime_type,
            'Content-Disposition' => "inline; filename=\"{$safeName}\"",
        ]);
    }

    /**
     * Lock the selected reporting period to prevent further edits.
     */
    public function lockPeriode(ToggleSpmPeriodeRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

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

        $this->spmAuditService->record(
            tipeEvent: TipeEventAuditSpm::PeriodeDikunci,
            actor: $request->user(),
            deskripsi: "Mengunci periode pelaporan SPM {$namaBulan} {$tahun}.",
            tahun: $tahun,
            bulan: $bulan,
            metadata: array_filter([
                'catatan_kunci' => $validated['catatan_kunci'] ?? null,
            ], static fn (mixed $v): bool => $v !== null && $v !== ''),
            request: $request,
        );

        return redirect()
            ->route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('spm_active_step', 4)
            ->with('success', "Periode pelaporan {$namaBulan} {$tahun} berhasil dikunci.");
    }

    /**
     * Unlock the selected reporting period to allow edits again.
     */
    public function unlockPeriode(ToggleSpmPeriodeRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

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

        $this->spmAuditService->record(
            tipeEvent: TipeEventAuditSpm::PeriodeDibuka,
            actor: $request->user(),
            deskripsi: "Membuka kunci periode pelaporan SPM {$namaBulan} {$tahun}.",
            tahun: $tahun,
            bulan: $bulan,
            metadata: array_filter([
                'catatan_kunci' => $validated['catatan_kunci'] ?? null,
            ], static fn (mixed $v): bool => $v !== null && $v !== ''),
            request: $request,
        );

        return redirect()
            ->route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('spm_active_step', 4)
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

    private function sanitizeDownloadFilename(string $filename): string
    {
        $cleaned = str_replace(['"', "\r", "\n", '\\', '/'], '_', basename($filename));

        return $cleaned !== '' ? $cleaned : 'bukti-spm';
    }
}
