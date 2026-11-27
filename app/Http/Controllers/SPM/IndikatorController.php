<?php

namespace App\Http\Controllers\SPM;

use App\Http\Controllers\Controller;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\SPM\Indikator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IndikatorController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $unitId = (string) $request->string('unit_id');
        $status = $request->input('status');

        $indikator = Indikator::query()
            ->with([
                'unit:id,nama_unit',
                'penanggungJawab:id,nama',
            ])
            ->withCount('targets')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('kode_indikator', 'like', "%{$search}%")
                        ->orWhere('nama_indikator', 'like', "%{$search}%");
                });
            })
            ->when($unitId !== '', function (Builder $query) use ($unitId): void {
                $query->where('unit_id', $unitId);
            })
            ->when($status !== null && $status !== '', function (Builder $query) use ($status): void {
                $query->where('is_active', $status === '1');
            })
            ->orderBy('urutan')
            ->orderBy('nama_indikator')
            ->paginate(12)
            ->withQueryString();

        $units = Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);

        return view('spm.indikator.index', compact('indikator', 'units'));
    }

    public function create(): View
    {
        $units = Unit::query()->where('is_active', true)->orderBy('nama_unit')->get(['id', 'nama_unit']);
        $pegawai = Pegawai::query()->orderBy('nama')->get(['id', 'nama']);

        return view('spm.indikator.create', compact('units', 'pegawai'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_indikator' => ['required', 'string', 'max:30', Rule::unique('spm_indikator', 'kode_indikator')],
            'nama_indikator' => ['required', 'string', 'max:255'],
            'definisi_operasional' => ['nullable', 'string'],
            'satuan' => ['required', 'string', 'max:50'],
            'unit_id' => ['nullable', 'uuid', 'exists:master_unit,id'],
            'penanggung_jawab_id' => ['nullable', 'uuid', 'exists:master_pegawai,id'],
            'is_active' => ['required', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        Indikator::create([
            ...$validated,
            'urutan' => $validated['urutan'] ?? 0,
        ]);

        return redirect()
            ->route($this->spmRoutePrefix($request).'.indikator.index')
            ->with('success', 'Data indikator SPM berhasil ditambahkan.');
    }

    public function show(Indikator $indikator): View
    {
        $indikator->load([
            'unit:id,nama_unit',
            'penanggungJawab:id,nama',
            'targets' => fn ($query) => $query->orderByDesc('tahun')->with('dataBulanan'),
        ]);

        return view('spm.indikator.show', compact('indikator'));
    }

    public function edit(Indikator $indikator): View
    {
        $units = Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);
        $pegawai = Pegawai::query()->orderBy('nama')->get(['id', 'nama']);

        return view('spm.indikator.edit', compact('indikator', 'units', 'pegawai'));
    }

    public function update(Request $request, Indikator $indikator): RedirectResponse
    {
        $validated = $request->validate([
            'kode_indikator' => [
                'required',
                'string',
                'max:30',
                Rule::unique('spm_indikator', 'kode_indikator')->ignore($indikator->id),
            ],
            'nama_indikator' => ['required', 'string', 'max:255'],
            'definisi_operasional' => ['nullable', 'string'],
            'satuan' => ['required', 'string', 'max:50'],
            'unit_id' => ['nullable', 'uuid', 'exists:master_unit,id'],
            'penanggung_jawab_id' => ['nullable', 'uuid', 'exists:master_pegawai,id'],
            'is_active' => ['required', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        $indikator->update([
            ...$validated,
            'urutan' => $validated['urutan'] ?? 0,
        ]);

        return redirect()
            ->route($this->spmRoutePrefix($request).'.indikator.index')
            ->with('success', 'Data indikator SPM berhasil diperbarui.');
    }

    public function destroy(Request $request, Indikator $indikator): RedirectResponse
    {
        $indikator->delete();

        return redirect()
            ->route($this->spmRoutePrefix($request).'.indikator.index')
            ->with('success', 'Data indikator SPM berhasil dihapus.');
    }

    private function spmRoutePrefix(Request $request): string
    {
        $currentRouteName = $request->route()?->getName() ?? '';

        return str_contains($currentRouteName, '.spm.')
            ? Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    }
}
