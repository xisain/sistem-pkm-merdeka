<?php

namespace App\Http\Controllers\SPM;

use App\Http\Controllers\Controller;
use App\Models\SPM\Indikator;
use App\Models\SPM\Target;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TargetController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = (int) $request->integer('tahun', (int) now()->year);
        $indikatorId = (string) $request->string('indikator_id');

        $targets = Target::query()
            ->with([
                'indikator:id,kode_indikator,nama_indikator,satuan,unit_id,urutan',
                'indikator.unit:id,nama_unit',
                'dataBulanan:id,target_id,jumlah_terlayani,status',
            ])
            ->where('tahun', $tahun)
            ->when($indikatorId !== '', function (Builder $query) use ($indikatorId): void {
                $query->where('indikator_id', $indikatorId);
            })
            ->orderByDesc('tahun')
            ->paginate(12)
            ->withQueryString();

        $indikators = Indikator::query()
            ->aktif()
            ->orderBy('urutan')
            ->orderBy('nama_indikator')
            ->get(['id', 'kode_indikator', 'nama_indikator']);

        return view('spm.target.index', compact('targets', 'indikators', 'tahun'));
    }

    public function create(Request $request): View
    {
        $tahunDefault = (int) $request->integer('tahun', (int) now()->year);

        $indikators = Indikator::query()
            ->aktif()
            ->whereNotIn('id', function ($query) use ($tahunDefault) {
                $query->select('indikator_id')
                    ->from('spm_target')
                    ->where('tahun', $tahunDefault);
            })
            ->orderBy('urutan')
            ->orderBy('nama_indikator')
            ->get(['id', 'kode_indikator', 'nama_indikator', 'satuan']);

        return view('spm.target.create', compact('indikators', 'tahunDefault'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'indikator_id' => ['required', 'uuid', 'exists:spm_indikator,id'],
            'tahun' => [
                'required',
                'integer',
                'between:2020,2100',
                Rule::unique('spm_target', 'tahun')
                    ->where(fn($query) => $query->where('indikator_id', $request->input('indikator_id'))),
            ],
            'jumlah_sasaran' => ['required', 'integer', 'min:0'],
            'target_persentase' => ['required', 'numeric', 'between:0,100'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        Target::create([
            ...$validated,
            'created_by' => $request->user()?->id,
        ]);

        return redirect()
            ->route($this->spmRoutePrefix($request) . '.target.index', ['tahun' => $validated['tahun']])
            ->with('success', 'Target tahunan SPM berhasil ditambahkan.');
    }

    public function edit(Target $target): View
    {
        $indikators = Indikator::query()
            ->orderBy('urutan')
            ->orderBy('nama_indikator')
            ->get(['id', 'kode_indikator', 'nama_indikator', 'satuan']);

        return view('spm.target.edit', compact('target', 'indikators'));
    }

    public function update(Request $request, Target $target): RedirectResponse
    {
        $validated = $request->validate([
            'indikator_id' => ['required', 'uuid', 'exists:spm_indikator,id'],
            'tahun' => [
                'required',
                'integer',
                'between:2020,2100',
                Rule::unique('spm_target', 'tahun')
                    ->where(fn($query) => $query->where('indikator_id', $request->input('indikator_id')))
                    ->ignore($target->id),
            ],
            'jumlah_sasaran' => ['required', 'integer', 'min:0'],
            'target_persentase' => ['required', 'numeric', 'between:0,100'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $target->update($validated);

        return redirect()
            ->route($this->spmRoutePrefix($request) . '.target.index', ['tahun' => $validated['tahun']])
            ->with('success', 'Target tahunan SPM berhasil diperbarui.');
    }

    public function destroy(Request $request, Target $target): RedirectResponse
    {
        $tahun = $target->tahun;
        $target->delete();

        return redirect()
            ->route($this->spmRoutePrefix($request) . '.target.index', ['tahun' => $tahun])
            ->with('success', 'Target tahunan SPM berhasil dihapus.');
    }

    public function copyPreviousYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_sumber' => ['required', 'integer', 'between:2020,2100'],
            'tahun_tujuan' => ['required', 'integer', 'between:2020,2100', 'different:tahun_sumber'],
        ]);

        $copied = 0;

        DB::transaction(function () use ($validated, $request, &$copied): void {
            $sumberTargets = Target::query()
                ->where('tahun', $validated['tahun_sumber'])
                ->get();

            $existingIndikatorIds = Target::query()
                ->where('tahun', $validated['tahun_tujuan'])
                ->pluck('indikator_id')
                ->all();

            foreach ($sumberTargets as $sumber) {
                if (in_array($sumber->indikator_id, $existingIndikatorIds, true)) {
                    continue;
                }

                Target::create([
                    'indikator_id' => $sumber->indikator_id,
                    'tahun' => $validated['tahun_tujuan'],
                    'jumlah_sasaran' => $sumber->jumlah_sasaran,
                    'target_persentase' => $sumber->target_persentase,
                    'keterangan' => $sumber->keterangan,
                    'created_by' => $request->user()?->id,
                ]);
                $copied++;
            }
        });

        return redirect()
            ->route($this->spmRoutePrefix($request) . '.target.index', ['tahun' => $validated['tahun_tujuan']])
            ->with('success', "{$copied} target SPM berhasil disalin dari tahun {$validated['tahun_sumber']}.");
    }

    private function spmRoutePrefix(Request $request): string
    {
        $currentRouteName = $request->route()?->getName() ?? '';

        return str_contains($currentRouteName, '.spm.')
            ? Str::before($currentRouteName, '.spm.') . '.spm'
            : 'admin.spm';
    }
}
