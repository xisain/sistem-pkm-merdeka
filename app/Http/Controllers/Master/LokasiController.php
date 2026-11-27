<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\LokasiRequest;
use App\Models\Master\Lokasi;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class LokasiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));

        $data = Lokasi::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('nama_lokasi', 'like', "%{$search}%")
                        ->orWhere('alamat', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama_lokasi')
            ->paginate(10)
            ->withQueryString();

        return view('master.lokasi.index', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('master.lokasi.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(LokasiRequest $request): RedirectResponse
    {
        Lokasi::create($request->validated());

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data lokasi berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Lokasi $lokasi): void
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Lokasi $lokasi): View
    {
        return view('master.lokasi.edit', compact('lokasi'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(LokasiRequest $request, Lokasi $lokasi): RedirectResponse
    {
        $lokasi->update($request->validated());

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data lokasi berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Lokasi $lokasi): RedirectResponse
    {
        $lokasi->delete();

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data lokasi berhasil dihapus.');
    }

    private function indexRoute(): string
    {
        return Route::has('lokasi.index') ? 'lokasi.index' : 'admin.lokasi.index';
    }
}
