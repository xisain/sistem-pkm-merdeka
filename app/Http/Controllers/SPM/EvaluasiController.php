<?php

namespace App\Http\Controllers\SPM;

use App\Enums\SPM\PeriodeEvaluasi;
use App\Enums\SPM\StatusRtl;
use App\Http\Controllers\Controller;
use App\Models\Master\Pegawai;
use App\Models\SPM\DataBulanan;
use App\Models\SPM\Evaluasi;
use App\Models\SPM\Target;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EvaluasiController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = (int) $request->integer('tahun', (int) now()->year);
        $periodeTipe = (string) $request->string('periode_tipe');
        $statusRtl = (string) $request->string('status_rtl');

        $evaluasi = Evaluasi::query()
            ->with([
                'target:id,indikator_id,tahun',
                'target.indikator:id,kode_indikator,nama_indikator',
                'dataBulanan:id,bulan,jumlah_terlayani,capaian_persentase',
                'picPegawai:id,nama',
                'evaluatedBy:id,name',
            ])
            ->whereHas('target', fn (Builder $query) => $query->where('tahun', $tahun))
            ->when($periodeTipe !== '', fn (Builder $query) => $query->where('periode_tipe', $periodeTipe))
            ->when($statusRtl !== '', fn (Builder $query) => $query->where('status_rtl', $statusRtl))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $periodeOptions = PeriodeEvaluasi::cases();
        $statusRtlOptions = StatusRtl::cases();

        return view('spm.evaluasi.index', compact('evaluasi', 'tahun', 'periodeTipe', 'statusRtl', 'periodeOptions', 'statusRtlOptions'));
    }

    public function create(Request $request): View
    {
        $targets = Target::query()
            ->with('indikator:id,kode_indikator,nama_indikator')
            ->orderByDesc('tahun')
            ->get();

        $dataBulananList = DataBulanan::query()
            ->with('target.indikator:id,kode_indikator,nama_indikator')
            ->orderByDesc('created_at')
            ->get(['id', 'target_id', 'bulan', 'capaian_persentase']);

        $pegawai = Pegawai::query()->orderBy('nama')->get(['id', 'nama']);
        $periodeOptions = PeriodeEvaluasi::cases();
        $statusRtlOptions = StatusRtl::cases();
        $selectedTargetId = (string) $request->string('target_id');
        $selectedDataBulananId = (string) $request->string('data_bulanan_id');

        return view('spm.evaluasi.create', compact(
            'targets',
            'dataBulananList',
            'pegawai',
            'periodeOptions',
            'statusRtlOptions',
            'selectedTargetId',
            'selectedDataBulananId',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEvaluasi($request);

        Evaluasi::create([
            ...$validated,
            'evaluated_by' => $request->user()?->id,
        ]);

        return redirect()
            ->route($this->spmRoutePrefix($request).'.evaluasi.index')
            ->with('success', 'Data evaluasi dan RTL berhasil ditambahkan.');
    }

    public function show(Evaluasi $evaluasi): View
    {
        $evaluasi->load([
            'target.indikator.unit:id,nama_unit',
            'dataBulanan',
            'picPegawai:id,nama',
            'evaluatedBy:id,name',
        ]);

        return view('spm.evaluasi.show', compact('evaluasi'));
    }

    public function edit(Evaluasi $evaluasi): View
    {
        $targets = Target::query()
            ->with('indikator:id,kode_indikator,nama_indikator')
            ->orderByDesc('tahun')
            ->get();

        $dataBulananList = DataBulanan::query()
            ->with('target.indikator:id,kode_indikator,nama_indikator')
            ->orderByDesc('created_at')
            ->get(['id', 'target_id', 'bulan', 'capaian_persentase']);

        $pegawai = Pegawai::query()->orderBy('nama')->get(['id', 'nama']);
        $periodeOptions = PeriodeEvaluasi::cases();
        $statusRtlOptions = StatusRtl::cases();

        return view('spm.evaluasi.edit', compact(
            'evaluasi',
            'targets',
            'dataBulananList',
            'pegawai',
            'periodeOptions',
            'statusRtlOptions',
        ));
    }

    public function update(Request $request, Evaluasi $evaluasi): RedirectResponse
    {
        $validated = $this->validateEvaluasi($request);
        $evaluasi->update($validated);

        return redirect()
            ->route($this->spmRoutePrefix($request).'.evaluasi.index')
            ->with('success', 'Data evaluasi dan RTL berhasil diperbarui.');
    }

    public function destroy(Request $request, Evaluasi $evaluasi): RedirectResponse
    {
        $evaluasi->delete();

        return redirect()
            ->route($this->spmRoutePrefix($request).'.evaluasi.index')
            ->with('success', 'Data evaluasi dan RTL berhasil dihapus.');
    }

    public function updateStatus(Request $request, Evaluasi $evaluasi): RedirectResponse
    {
        $validated = $request->validate([
            'status_rtl' => ['required', Rule::enum(StatusRtl::class)],
        ]);

        $evaluasi->update([
            'status_rtl' => $validated['status_rtl'],
        ]);

        return back()->with('success', 'Status tindak lanjut berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEvaluasi(Request $request): array
    {
        $periodeTipe = (string) $request->string('periode_tipe');
        $periodeNilaiRules = match ($periodeTipe) {
            PeriodeEvaluasi::Bulanan->value => ['required', 'integer', 'between:1,12'],
            PeriodeEvaluasi::Triwulan->value => ['required', 'integer', 'between:1,4'],
            PeriodeEvaluasi::Semester->value => ['required', 'integer', 'between:1,2'],
            default => ['nullable', 'integer', 'min:1', 'max:12'],
        };

        $validated = $request->validate([
            'target_id' => ['required', 'uuid', 'exists:spm_target,id'],
            'data_bulanan_id' => ['nullable', 'uuid', 'exists:spm_data_bulanan,id'],
            'periode_tipe' => ['required', Rule::enum(PeriodeEvaluasi::class)],
            'periode_nilai' => $periodeNilaiRules,
            'analisis_masalah' => ['required', 'string'],
            'akar_penyebab' => ['nullable', 'string'],
            'rencana_tindak_lanjut' => ['required', 'string'],
            'pic_pegawai_id' => ['nullable', 'uuid', 'exists:master_pegawai,id'],
            'tenggat_waktu' => ['nullable', 'date'],
            'status_rtl' => ['required', Rule::enum(StatusRtl::class)],
        ]);

        if ($validated['periode_tipe'] === PeriodeEvaluasi::Tahunan->value) {
            $validated['periode_nilai'] = null;
        }

        return $validated;
    }

    private function spmRoutePrefix(Request $request): string
    {
        $currentRouteName = $request->route()?->getName() ?? '';

        return str_contains($currentRouteName, '.spm.')
            ? Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    }
}
