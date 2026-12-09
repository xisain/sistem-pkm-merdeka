<?php

namespace App\Http\Controllers\Master;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\LokasiRequest;
use App\Models\Master\Lokasi;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class LokasiController extends Controller
{
    public function __construct(private readonly ActivityAuditService $activityAuditService) {}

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
        $lokasi = Lokasi::create($request->validated());

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Create,
            actor: $request->user(),
            deskripsi: "Menambahkan lokasi baru \"{$lokasi->nama_lokasi}\".",
            subject: $lokasi,
            subjectLabel: $lokasi->nama_lokasi,
            changes: $this->activityAuditService->buildDiff([], [
                'nama_lokasi' => $lokasi->nama_lokasi,
                'alamat' => $lokasi->alamat,
                'radius' => $lokasi->radius,
            ], ['nama_lokasi' => 'Nama Lokasi', 'alamat' => 'Alamat', 'radius' => 'Radius (m)']),
            request: $request,
        );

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
        $before = [
            'nama_lokasi' => $lokasi->nama_lokasi,
            'alamat' => $lokasi->alamat,
            'latitude' => $lokasi->latitude,
            'longitude' => $lokasi->longitude,
            'radius' => $lokasi->radius,
        ];

        $lokasi->update($request->validated());

        $after = [
            'nama_lokasi' => $lokasi->nama_lokasi,
            'alamat' => $lokasi->alamat,
            'latitude' => $lokasi->latitude,
            'longitude' => $lokasi->longitude,
            'radius' => $lokasi->radius,
        ];

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Update,
            actor: $request->user(),
            deskripsi: "Memperbarui data lokasi \"{$lokasi->nama_lokasi}\".",
            subject: $lokasi,
            subjectLabel: $lokasi->nama_lokasi,
            changes: $this->activityAuditService->buildDiff($before, $after, [
                'nama_lokasi' => 'Nama Lokasi',
                'alamat' => 'Alamat',
                'latitude' => 'Latitude',
                'longitude' => 'Longitude',
                'radius' => 'Radius (m)',
            ]),
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data lokasi berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Lokasi $lokasi): RedirectResponse
    {
        $namaLokasi = $lokasi->nama_lokasi;
        $lokasi->delete();

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Delete,
            actor: $request->user(),
            deskripsi: "Menghapus data lokasi \"{$namaLokasi}\".",
            subject: $lokasi,
            subjectLabel: $namaLokasi,
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data lokasi berhasil dihapus.');
    }

    private function indexRoute(): string
    {
        return Route::has('lokasi.index') ? 'lokasi.index' : 'admin.lokasi.index';
    }
}
