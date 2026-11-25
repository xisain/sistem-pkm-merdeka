<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PegawaiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $unitId = (string) $request->string('unit_id');
        $statusKepegawaian = (string) $request->string('status_kepegawaian');

        $data = Pegawai::query()
            ->with([
                'jabatan:id,nama_jabatan,jenis_jabatan',
                'unit:id,nama_unit',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nomor_hp', 'like', "%{$search}%");
                });
            })
            ->when($unitId !== '', function (Builder $query) use ($unitId): void {
                $query->where('unit_id', $unitId);
            })
            ->when($statusKepegawaian !== '', function (Builder $query) use ($statusKepegawaian): void {
                $query->where('status_kepegawaian', $statusKepegawaian);
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $units = Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);

        return view('master.pegawai.index', compact('data', 'units'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $unit = Unit::query()->orderBy('nama_unit')->get();
        $jabatan = Jabatan::query()->orderBy('nama_jabatan')->get();

        return view('master.pegawai.create', compact('unit', 'jabatan'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): void
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Pegawai $pegawai): View
    {
        return view('master.pegawai.show', compact('pegawai'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Pegawai $pegawai): View
    {
        return view('master.pegawai.edit', compact('pegawai'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Pegawai $pegawai): void
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Pegawai $pegawai): RedirectResponse
    {
        $pegawai->delete();

        $currentRouteName = $request->route()?->getName() ?? '';
        $indexRoute = str_contains($currentRouteName, '.pegawai.')
            ? Str::before($currentRouteName, '.pegawai.').'.pegawai.index'
            : 'admin.pegawai.index';

        return redirect()
            ->route($indexRoute)
            ->with('success', 'Data pegawai berhasil dihapus.');
    }
}
