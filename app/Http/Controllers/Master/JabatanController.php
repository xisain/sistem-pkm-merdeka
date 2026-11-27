<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\JabatanRequest;
use App\Models\Master\Jabatan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class JabatanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $jenisJabatan = (string) $request->string('jenis_jabatan');

        $data = Jabatan::query()
            ->withCount('pegawai')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where('nama_jabatan', 'like', "%{$search}%");
            })
            ->when($jenisJabatan !== '', function (Builder $query) use ($jenisJabatan): void {
                $query->where('jenis_jabatan', $jenisJabatan);
            })
            ->orderBy('nama_jabatan')
            ->paginate(10)
            ->withQueryString();

        return view('master.jabatan.index', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('master.jabatan.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(JabatanRequest $request): RedirectResponse
    {
        Jabatan::create($request->validated());

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data jabatan berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Jabatan $jabatan): void
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Jabatan $jabatan): View
    {
        return view('master.jabatan.edit', compact('jabatan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(JabatanRequest $request, Jabatan $jabatan): RedirectResponse
    {
        $jabatan->update($request->validated());

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data jabatan berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        $jabatan->delete();

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data jabatan berhasil dihapus.');
    }

    private function indexRoute(): string
    {
        return Route::has('jabatan.index') ? 'jabatan.index' : 'admin.jabatan.index';
    }
}
