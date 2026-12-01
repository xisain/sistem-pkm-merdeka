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
            $dataBulanan = $target?->dataBulanan ?? collect();
            $jumlahSasaran = (int) ($target?->jumlah_sasaran ?? 0);
            $capaianPersen = $target?->persentaseKumulatif(verifiedOnly: true) ?? 0.0;
            $targetPersen = $target !== null ? (float) $target->target_persentase : 100.0;

            if ($dataBulanan->contains('status', StatusDataBulanan::Ditolak)) {
                $statusPelaporan = 'ditolak';
            } elseif ($dataBulanan->contains('status', StatusDataBulanan::Diajukan)) {
                $statusPelaporan = 'diajukan';
            } elseif ($dataBulanan->contains('status', StatusDataBulanan::Draft)) {
                $statusPelaporan = 'draft';
            } elseif ($dataBulanan->contains('status', StatusDataBulanan::Diverifikasi)) {
                $statusPelaporan = 'diverifikasi';
            } else {
                $statusPelaporan = 'belum_input';
            }

            $triwulan = [];
            foreach (range(1, 4) as $quarter) {
                $startMonth = ($quarter - 1) * 3 + 1;
                $endMonth = $quarter * 3;
                $verifiedQuarterRows = $dataBulanan
                    ->whereBetween('bulan', [$startMonth, $endMonth])
                    ->where('status', StatusDataBulanan::Diverifikasi);

                if ($verifiedQuarterRows->isEmpty() || $jumlahSasaran <= 0) {
                    $triwulan[$quarter] = null;
                } else {
                    $triwulan[$quarter] = round(((int) $verifiedQuarterRows->sum('jumlah_terlayani') / $jumlahSasaran) * 100, 1);
                }
            }

            $bulanan = collect(range(1, 12))->mapWithKeys(function (int $bulan) use ($dataBulanan): array {
                $jumlah = (int) $dataBulanan
                    ->where('bulan', $bulan)
                    ->where('status', StatusDataBulanan::Diverifikasi)
                    ->sum('jumlah_terlayani');

                return [$bulan => $jumlah];
            })->all();

            return [
                'indikator' => $indikator,
                'target' => $target,
                'jumlah_sasaran' => $jumlahSasaran,
                'total_terlayani' => $target?->totalTerlayani(verifiedOnly: true) ?? 0,
                'capaian_persentase' => $capaianPersen,
                'target_persentase' => $targetPersen,
                'tercapai' => $target !== null && $capaianPersen >= $targetPersen,
                'has_input' => $dataBulanan->isNotEmpty(),
                'status_pelaporan' => $statusPelaporan,
                'triwulan' => $triwulan,
                'bulanan' => $bulanan,
            ];
        });

        $totalIndikator = $ringkasanIndikator->count();
        $indikatorTercapai = $ringkasanIndikator->where('tercapai', true)->count();
        $rataRataCapaian = $totalIndikator > 0
            ? round((float) $ringkasanIndikator->avg('capaian_persentase'), 2)
            : 0.0;

        $indikatorTerinput = $ringkasanIndikator->where('has_input', true)->count();
        $laporanTertunda = max(0, $totalIndikator - $indikatorTerinput);
        $indikatorTervalidasi = $ringkasanIndikator->where('status_pelaporan', 'diverifikasi')->count();
        $persenTervalidasi = $totalIndikator > 0
            ? round(($indikatorTervalidasi / $totalIndikator) * 100, 1)
            : 0.0;

        $currentYear = (int) now()->year;
        if ($tahun === $currentYear) {
            $triwulanAktif = (int) ceil(now()->month / 3);
        } elseif ($tahun < $currentYear) {
            $triwulanAktif = 4;
        } else {
            $triwulanAktif = 1;
        }

        $labelTriwulanAktif = match ($triwulanAktif) {
            1 => 'Jan - Mar',
            2 => 'Apr - Jun',
            3 => 'Jul - Sep',
            default => 'Okt - Des',
        };

        $distribusiStatus = [
            'diverifikasi' => $ringkasanIndikator->where('status_pelaporan', 'diverifikasi')->count(),
            'diajukan' => $ringkasanIndikator->where('status_pelaporan', 'diajukan')->count(),
            'draft' => $ringkasanIndikator->whereIn('status_pelaporan', ['draft', 'belum_input'])->count(),
            'ditolak' => $ringkasanIndikator->where('status_pelaporan', 'ditolak')->count(),
        ];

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
            $totalBulan = $ringkasanIndikator->sum(fn (array $item): int => $item['bulanan'][$bulan] ?? 0);

            return [$bulan => $totalBulan];
        });

        $indikatorDenganSasaran = $ringkasanIndikator->filter(fn (array $item): bool => $item['jumlah_sasaran'] > 0);
        $trenAllMonths = [];
        foreach (range(1, 12) as $bulan) {
            $realisasiBulan = (int) ($trenBulanan[$bulan] ?? 0);
            $rataPersenBulan = $indikatorDenganSasaran->isNotEmpty()
                ? round((float) $indikatorDenganSasaran->avg(function (array $item) use ($bulan): float {
                    $kumulatif = 0;
                    for ($m = 1; $m <= $bulan; $m++) {
                        $kumulatif += $item['bulanan'][$m] ?? 0;
                    }

                    return round(($kumulatif / $item['jumlah_sasaran']) * 100, 1);
                }), 1)
                : 0.0;

            $trenAllMonths[] = [
                'bulan' => $bulan,
                'realisasi' => $realisasiBulan,
                'persen' => $rataPersenBulan,
            ];
        }

        $trenPerIndikator = [
            'all' => [
                'label' => 'Semua Indikator',
                'months' => $trenAllMonths,
            ],
        ];

        foreach ($ringkasanIndikator as $item) {
            $ind = $item['indikator'];
            $sasaran = $item['jumlah_sasaran'];
            $kumulatif = 0;
            $months = [];

            foreach (range(1, 12) as $bulan) {
                $realisasiBulan = (int) ($item['bulanan'][$bulan] ?? 0);
                $kumulatif += $realisasiBulan;
                $persen = $sasaran > 0 ? round(($kumulatif / $sasaran) * 100, 1) : 0.0;

                $months[] = [
                    'bulan' => $bulan,
                    'realisasi' => $realisasiBulan,
                    'persen' => $persen,
                ];
            }

            $trenPerIndikator[(string) $ind->id] = [
                'label' => $ind->nama_indikator,
                'months' => $months,
            ];
        }

        $units = Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);

        return view('spm.dashboard', compact(
            'tahun',
            'unitId',
            'units',
            'ringkasanIndikator',
            'totalIndikator',
            'indikatorTercapai',
            'rataRataCapaian',
            'indikatorTerinput',
            'laporanTertunda',
            'indikatorTervalidasi',
            'persenTervalidasi',
            'triwulanAktif',
            'labelTriwulanAktif',
            'distribusiStatus',
            'menungguVerifikasi',
            'rtlAktif',
            'trenBulanan',
            'trenPerIndikator',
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
