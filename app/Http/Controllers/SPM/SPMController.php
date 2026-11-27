<?php

namespace App\Http\Controllers\SPM;

use App\Enums\SPM\StatusDataBulanan;
use App\Enums\SPM\StatusRtl;
use App\Http\Controllers\Controller;
use App\Models\Master\Unit;
use App\Models\SPM\DataBulanan;
use App\Models\SPM\Evaluasi;
use App\Models\SPM\Indikator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SPMController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = (int) $request->integer('tahun', (int) now()->year);
        $unitId = (string) $request->string('unit_id');

        $indikators = Indikator::query()
            ->aktif()
            ->with([
                'unit:id,nama_unit',
                'penanggungJawab:id,nama',
                'targets' => fn ($query) => $query->where('tahun', $tahun)->with('dataBulanan'),
            ])
            ->when($unitId !== '', function (Builder $query) use ($unitId): void {
                $query->where('unit_id', $unitId);
            })
            ->orderBy('urutan')
            ->orderBy('nama_indikator')
            ->get();

        $ringkasanIndikator = $indikators->map(function (Indikator $indikator) use ($tahun): array {
            $target = $indikator->targetForYear($tahun);
            $capaianPersen = $target?->persentaseKumulatif(verifiedOnly: true) ?? 0.0;
            $targetPersen = $target !== null ? (float) $target->target_persentase : 100.0;

            return [
                'indikator' => $indikator,
                'target' => $target,
                'total_terlayani' => $target?->totalTerlayani(verifiedOnly: true) ?? 0,
                'capaian_persentase' => $capaianPersen,
                'tercapai' => $target !== null && $capaianPersen >= $targetPersen,
            ];
        });

        $totalIndikator = $ringkasanIndikator->count();
        $indikatorTercapai = $ringkasanIndikator->where('tercapai', true)->count();
        $rataRataCapaian = $totalIndikator > 0
            ? round((float) $ringkasanIndikator->avg('capaian_persentase'), 2)
            : 0.0;

        $menungguVerifikasi = DataBulanan::query()
            ->where('status', StatusDataBulanan::Diajukan->value)
            ->whereHas('target', function (Builder $query) use ($tahun, $unitId): void {
                $query->where('tahun', $tahun)
                    ->when($unitId !== '', function (Builder $subQuery) use ($unitId): void {
                        $subQuery->whereHas('indikator', fn (Builder $indQuery) => $indQuery->where('unit_id', $unitId));
                    });
            })
            ->count();

        $rtlAktif = Evaluasi::query()
            ->whereIn('status_rtl', [StatusRtl::BelumMulai->value, StatusRtl::Berjalan->value])
            ->whereHas('target', function (Builder $query) use ($tahun, $unitId): void {
                $query->where('tahun', $tahun)
                    ->when($unitId !== '', function (Builder $subQuery) use ($unitId): void {
                        $subQuery->whereHas('indikator', fn (Builder $indQuery) => $indQuery->where('unit_id', $unitId));
                    });
            })
            ->count();

        $trenBulanan = collect(range(1, 12))->mapWithKeys(function (int $bulan) use ($ringkasanIndikator): array {
            $totalBulan = $ringkasanIndikator->sum(function (array $item) use ($bulan): int {
                $target = $item['target'];

                if ($target === null) {
                    return 0;
                }

                return (int) $target->dataBulanan
                    ->where('bulan', $bulan)
                    ->where('status', StatusDataBulanan::Diverifikasi)
                    ->sum('jumlah_terlayani');
            });

            return [$bulan => $totalBulan];
        });

        $units = Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);

        return view('spm.dashboard', compact(
            'tahun',
            'unitId',
            'units',
            'ringkasanIndikator',
            'totalIndikator',
            'indikatorTercapai',
            'rataRataCapaian',
            'menungguVerifikasi',
            'rtlAktif',
            'trenBulanan',
        ));
    }

    public function rekap(Request $request): View
    {
        $tahun = (int) $request->integer('tahun', (int) now()->year);
        $unitId = (string) $request->string('unit_id');

        $indikators = Indikator::query()
            ->aktif()
            ->with([
                'unit:id,nama_unit',
                'penanggungJawab:id,nama',
                'targets' => fn ($query) => $query->where('tahun', $tahun)->with('dataBulanan'),
            ])
            ->when($unitId !== '', function (Builder $query) use ($unitId): void {
                $query->where('unit_id', $unitId);
            })
            ->orderBy('urutan')
            ->orderBy('nama_indikator')
            ->get();

        $units = Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);

        return view('spm.rekap', compact('tahun', 'unitId', 'units', 'indikators'));
    }
}
