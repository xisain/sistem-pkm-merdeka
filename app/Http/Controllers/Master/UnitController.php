<?php

namespace App\Http\Controllers\Master;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\UnitRequest;
use App\Models\Master\Unit;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class UnitController extends Controller
{
    public function __construct(private readonly ActivityAuditService $activityAuditService) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $status = $request->input('status');

        $data = Unit::query()
            ->withCount('pegawai')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where('nama_unit', 'like', "%{$search}%");
            })
            ->when($status !== null && $status !== '', function (Builder $query) use ($status): void {
                $query->where('is_active', $status === '1');
            })
            ->orderBy('nama_unit')
            ->paginate(10)
            ->withQueryString();

        return view('master.unit.index', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('master.unit.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UnitRequest $request): RedirectResponse
    {
        $unit = Unit::create($request->validated());

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Create,
            actor: $request->user(),
            deskripsi: "Menambahkan unit baru \"{$unit->nama_unit}\".",
            subject: $unit,
            subjectLabel: $unit->nama_unit,
            changes: $this->activityAuditService->buildDiff([], [
                'nama_unit' => $unit->nama_unit,
                'is_active' => (bool) $unit->is_active,
            ], ['nama_unit' => 'Nama Unit', 'is_active' => 'Status Aktif']),
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data unit berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Unit $unit): void
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Unit $unit): View
    {
        return view('master.unit.edit', compact('unit'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UnitRequest $request, Unit $unit): RedirectResponse
    {
        $before = [
            'nama_unit' => $unit->nama_unit,
            'is_active' => (bool) $unit->is_active,
        ];

        $unit->update($request->validated());

        $after = [
            'nama_unit' => $unit->nama_unit,
            'is_active' => (bool) $unit->is_active,
        ];

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Update,
            actor: $request->user(),
            deskripsi: "Memperbarui data unit \"{$unit->nama_unit}\".",
            subject: $unit,
            subjectLabel: $unit->nama_unit,
            changes: $this->activityAuditService->buildDiff($before, $after, [
                'nama_unit' => 'Nama Unit',
                'is_active' => 'Status Aktif',
            ]),
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data unit berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Unit $unit): RedirectResponse
    {
        $namaUnit = $unit->nama_unit;
        $unit->delete();

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Delete,
            actor: $request->user(),
            deskripsi: "Menghapus data unit \"{$namaUnit}\".",
            subject: $unit,
            subjectLabel: $namaUnit,
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data unit berhasil dihapus.');
    }

    private function indexRoute(): string
    {
        return Route::has('unit.index') ? 'unit.index' : 'admin.unit.index';
    }
}
