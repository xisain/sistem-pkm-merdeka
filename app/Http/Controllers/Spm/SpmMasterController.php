<?php

namespace App\Http\Controllers\Spm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spm\UpdateSpmIndikatorRequest;
use App\Models\Master\Unit;
use App\Models\Spm\SpmIndikator;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SpmMasterController extends Controller
{
    /**
     * Display the 12 SPM indicators, Klaster ILP mapping, and PJ assignments.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer'), 403);

        $indikatorList = SpmIndikator::query()
            ->with(['unit:id,nama_unit', 'pjUser:id,name'])
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();

        $klasterOptions = Unit::query()
            ->where('is_active', true)
            ->orderBy('nama_unit')
            ->get(['id', 'nama_unit']);

        $pjOptions = User::query()
            ->with(['role:id,nama,slug', 'pegawai:id,user_id,nama_lengkap,nip'])
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'role_id']);

        return view('spm.master.index', compact('indikatorList', 'klasterOptions', 'pjOptions'));
    }

    /**
     * Update metadata, Klaster ILP mapping, and PJ for a single SPM indicator.
     */
    public function updateIndikator(UpdateSpmIndikatorRequest $request, SpmIndikator $indikator): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'programmer'), 403);

        $validated = $request->validated();

        $indikator->update([
            'nama_indikator' => $validated['nama_indikator'],
            'unit_id' => $validated['unit_id'] ?? null,
            'pj_user_id' => $validated['pj_user_id'] ?? null,
            'satuan_sasaran' => $validated['satuan_sasaran'],
            'definisi_operasional' => $validated['definisi_operasional'] ?? null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()
            ->back()
            ->with('success', "Indikator {$indikator->kode} ({$indikator->nama_indikator}) berhasil diperbarui.");
    }
}
