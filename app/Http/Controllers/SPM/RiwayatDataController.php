<?php

namespace App\Http\Controllers\SPM;

use App\Enums\SPM\AksiRiwayatData;
use App\Http\Controllers\Controller;
use App\Models\SPM\RiwayatData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class RiwayatDataController extends Controller
{
    public function index(Request $request): View
    {
        $aksi = (string) $request->string('aksi');
        $dataBulananId = (string) $request->string('data_bulanan_id');
        $tahun = $request->filled('tahun') ? (int) $request->integer('tahun') : null;

        $riwayat = RiwayatData::query()
            ->with([
                'dataBulanan:id,target_id,bulan,jumlah_terlayani,status',
                'dataBulanan.target:id,indikator_id,tahun',
                'dataBulanan.target.indikator:id,kode_indikator,nama_indikator',
                'changedBy:id,name',
            ])
            ->when($aksi !== '', fn (Builder $query) => $query->where('aksi', $aksi))
            ->when($dataBulananId !== '', fn (Builder $query) => $query->where('data_bulanan_id', $dataBulananId))
            ->when($tahun !== null, function (Builder $query) use ($tahun): void {
                $query->whereHas('dataBulanan.target', fn (Builder $subQuery) => $subQuery->where('tahun', $tahun));
            })
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $aksiOptions = AksiRiwayatData::cases();

        return view('spm.riwayat.index', compact('riwayat', 'aksi', 'tahun', 'aksiOptions'));
    }

    public function show(RiwayatData $riwayatData): View
    {
        $riwayatData->load([
            'dataBulanan.target.indikator:id,kode_indikator,nama_indikator',
            'changedBy:id,name',
        ]);

        return view('spm.riwayat.show', compact('riwayatData'));
    }
}
