<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class UnitController extends Controller
{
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
    public function create(): void
    {
        //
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
    public function show(Unit $unit): void
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Unit $unit): void
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Unit $unit): void
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Unit $unit): RedirectResponse
    {
        $unit->delete();

        $indexRoute = Route::has('unit.index') ? 'unit.index' : 'admin.unit.index';

        return redirect()
            ->route($indexRoute)
            ->with('success', 'Data unit berhasil dihapus.');
    }
}
