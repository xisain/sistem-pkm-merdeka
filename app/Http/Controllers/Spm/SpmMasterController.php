<?php

namespace App\Http\Controllers\Spm;

use App\Enums\Spm\TipeEventAuditSpm;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spm\UpdateSpmIndikatorRequest;
use App\Models\Master\Unit;
use App\Models\Spm\SpmIndikator;
use App\Models\User;
use App\Services\Audit\ActivityAuditService;
use App\Services\Spm\SpmAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SpmMasterController extends Controller
{
    public function __construct(
        private readonly SpmAuditService $spmAuditService,
        private readonly ActivityAuditService $activityAuditService,
    ) {}

    /**
     * Display the 12 SPM indicators, Klaster ILP mapping, and PJ assignments.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer', 'kepala_tu', 'kapus'), 403);

        $indikatorList = SpmIndikator::query()
            ->with(['unit:id,nama_unit', 'pjUser:id,name'])
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();

        $klasterOptions = Unit::query()
            ->where('is_active', true)
            ->orderBy('nama_unit')
            ->get(['id', 'nama_unit']);

        $assignedPjIds = $indikatorList->pluck('pj_user_id')->filter()->unique()->values()->all();

        $pjOptions = User::query()
            ->with([
                'role:id,nama,slug',
                'pegawai:id,user_id,nama,nip',
            ])
            ->where(function ($query) use ($assignedPjIds): void {
                $query->whereHas('role', function ($roleQuery): void {
                    $roleQuery->where('slug', 'programmer');
                });

                if ($assignedPjIds !== []) {
                    $query->orWhereIn('id', $assignedPjIds);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'role_id']);

        $canEditMaster = $request->user()?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;

        return view('spm.master.index', compact('indikatorList', 'klasterOptions', 'pjOptions', 'canEditMaster'));
    }

    /**
     * Update metadata, Klaster ILP mapping, and PJ for a single SPM indicator.
     */
    public function updateIndikator(UpdateSpmIndikatorRequest $request, SpmIndikator $indikator): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $validated = $request->validated();

        $indikator->loadMissing(['unit:id,nama_unit', 'pjUser:id,name']);

        $before = [
            'nama_indikator' => $indikator->nama_indikator,
            'unit_id' => $indikator->unit_id,
            'pj_user_id' => $indikator->pj_user_id,
            'satuan_sasaran' => $indikator->satuan_sasaran,
            'definisi_operasional' => $indikator->definisi_operasional,
            'is_active' => (bool) $indikator->is_active,
        ];

        $beforeReadable = [
            'nama_indikator' => $indikator->nama_indikator,
            'klaster' => $indikator->unit?->nama_unit ?? 'Belum dipetakan',
            'pj' => $indikator->pjUser?->name ?? 'Belum ditentukan',
            'satuan_sasaran' => $indikator->satuan_sasaran,
            'definisi_operasional' => $indikator->definisi_operasional,
            'status' => $indikator->is_active ? 'Aktif' : 'Nonaktif',
        ];

        $indikator->update([
            'nama_indikator' => $validated['nama_indikator'],
            'unit_id' => $validated['unit_id'] ?? null,
            'pj_user_id' => $validated['pj_user_id'] ?? null,
            'satuan_sasaran' => $validated['satuan_sasaran'],
            'definisi_operasional' => $validated['definisi_operasional'] ?? null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        $indikator->load(['unit:id,nama_unit', 'pjUser:id,name']);

        $after = [
            'nama_indikator' => $indikator->nama_indikator,
            'unit_id' => $indikator->unit_id,
            'pj_user_id' => $indikator->pj_user_id,
            'satuan_sasaran' => $indikator->satuan_sasaran,
            'definisi_operasional' => $indikator->definisi_operasional,
            'is_active' => (bool) $indikator->is_active,
        ];

        $afterReadable = [
            'nama_indikator' => $indikator->nama_indikator,
            'klaster' => $indikator->unit?->nama_unit ?? 'Belum dipetakan',
            'pj' => $indikator->pjUser?->name ?? 'Belum ditentukan',
            'satuan_sasaran' => $indikator->satuan_sasaran,
            'definisi_operasional' => $indikator->definisi_operasional,
            'status' => $indikator->is_active ? 'Aktif' : 'Nonaktif',
        ];

        $changes = $this->activityAuditService->buildDiff($beforeReadable, $afterReadable, [
            'nama_indikator' => 'Nama Indikator',
            'klaster' => 'Klaster ILP',
            'pj' => 'Penanggung Jawab (PJ)',
            'satuan_sasaran' => 'Satuan Sasaran',
            'definisi_operasional' => 'Definisi Operasional',
            'status' => 'Status Indikator',
        ]);

        $this->spmAuditService->record(
            tipeEvent: TipeEventAuditSpm::IndikatorDiubah,
            actor: $request->user(),
            deskripsi: "Memperbarui master indikator {$indikator->kode} ({$indikator->nama_indikator}).",
            indikator: $indikator,
            metadata: [
                'kode' => $indikator->kode,
                'before' => $before,
                'after' => $after,
                'changes' => $changes,
            ],
            request: $request,
        );

        return redirect()
            ->back()
            ->with('success', "Indikator {$indikator->kode} ({$indikator->nama_indikator}) berhasil diperbarui.");
    }
}
