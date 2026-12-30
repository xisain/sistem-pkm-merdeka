<?php

namespace App\Http\Controllers\Absensi;

use App\Enums\Absensi\KategoriHariLibur;
use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\StoreAbsensiHariLiburRequest;
use App\Http\Requests\Absensi\SyncSkbHariLiburRequest;
use App\Http\Requests\Absensi\UpdateAbsensiHariLiburRequest;
use App\Models\AbsensiHariLibur;
use App\Services\Absensi\AbsensiHariLiburService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AbsensiHariLiburController extends Controller
{
    public function __construct(
        private readonly AbsensiHariLiburService $hariLiburService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $currentYear = (int) now('Asia/Jakarta')->year;
        $tahun = $request->filled('tahun')
            ? max(2024, min(2035, (int) $request->query('tahun')))
            : $currentYear;
        $kategori = (string) $request->query('kategori', '');
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $query = AbsensiHariLibur::query()
            ->forYear($tahun)
            ->orderBy('tanggal');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('nama', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if (KategoriHariLibur::tryFrom($kategori) !== null) {
            $query->where('kategori', $kategori);
        }

        if ($status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        }

        $daftarLibur = $query->get();

        $yearBase = AbsensiHariLibur::query()->forYear($tahun);
        $stats = [
            'total' => (clone $yearBase)->count(),
            'aktif' => (clone $yearBase)->where('is_active', true)->count(),
            'libur_nasional' => (clone $yearBase)->where('kategori', KategoriHariLibur::LiburNasional->value)->count(),
            'cuti_bersama' => (clone $yearBase)->where('kategori', KategoriHariLibur::CutiBersama->value)->count(),
            'libur_instansi' => (clone $yearBase)->where('kategori', KategoriHariLibur::LiburInstansi->value)->count(),
        ];

        $yearOptions = collect(range($currentYear - 1, $currentYear + 2))
            ->push($tahun)
            ->unique()
            ->sort()
            ->values();

        return view('absensi.hari-libur', [
            'daftarLibur' => $daftarLibur,
            'stats' => $stats,
            'tahun' => $tahun,
            'yearOptions' => $yearOptions,
            'filters' => [
                'q' => $search,
                'kategori' => $kategori,
                'status' => $status,
            ],
            'routePrefix' => $this->resolveAbsensiRoutePrefix($request),
        ]);
    }

    public function store(StoreAbsensiHariLiburRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['blokir_presensi'] = $request->boolean('blokir_presensi', false);

        $result = $this->hariLiburService->create($validated, $request->user());
        $tahun = (int) date('Y', strtotime((string) $validated['tanggal']));
        $prefix = $this->resolveAbsensiRoutePrefix($request);

        if ($result['created'] === 0) {
            return redirect()
                ->route("{$prefix}.pengaturan.hari-libur.index", ['tahun' => $tahun])
                ->with('warning', 'Semua tanggal pada rentang tersebut sudah terdaftar sebelumnya.');
        }

        $message = $result['skipped'] > 0
            ? "{$result['created']} hari libur berhasil ditambahkan ({$result['skipped']} tanggal sudah ada dan dilewati)."
            : "{$result['created']} hari libur berhasil ditambahkan.";

        return redirect()
            ->route("{$prefix}.pengaturan.hari-libur.index", ['tahun' => $tahun])
            ->with('success', $message);
    }

    public function update(UpdateAbsensiHariLiburRequest $request, AbsensiHariLibur $hariLibur): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', false);
        $validated['blokir_presensi'] = $request->boolean('blokir_presensi', false);

        $updated = $this->hariLiburService->update($hariLibur, $validated, $request->user());
        $prefix = $this->resolveAbsensiRoutePrefix($request);

        return redirect()
            ->route("{$prefix}.pengaturan.hari-libur.index", ['tahun' => $updated->tanggal?->year])
            ->with('success', "Penetapan hari libur \"{$updated->nama}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, AbsensiHariLibur $hariLibur): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $tahun = $hariLibur->tanggal?->year ?? now('Asia/Jakarta')->year;
        $nama = $hariLibur->nama;
        $this->hariLiburService->delete($hariLibur, $request->user());

        $prefix = $this->resolveAbsensiRoutePrefix($request);

        return redirect()
            ->route("{$prefix}.pengaturan.hari-libur.index", ['tahun' => $tahun])
            ->with('success', "Hari libur \"{$nama}\" berhasil dihapus.");
    }

    public function syncSkb(SyncSkbHariLiburRequest $request): RedirectResponse
    {
        $tahun = (int) $request->validated('tahun');
        $overwrite = $request->boolean('overwrite', false);
        $blokirPresensi = $request->boolean('blokir_presensi', false);

        $result = $this->hariLiburService->syncSkbMenteri($tahun, $request->user(), $overwrite, $blokirPresensi);
        $prefix = $this->resolveAbsensiRoutePrefix($request);

        if ($result['total'] === 0) {
            return redirect()
                ->route("{$prefix}.pengaturan.hari-libur.index", ['tahun' => $tahun])
                ->with('warning', "Data SKB 3 Menteri untuk tahun {$tahun} belum tersedia dari API maupun dataset bawaan.");
        }

        $message = sprintf(
            'Sinkronisasi SKB 3 Menteri %d selesai (%s): %d baru, %d diperbarui, %d dilewati.',
            $tahun,
            $result['source_label'],
            $result['created'],
            $result['updated'],
            $result['skipped'],
        );

        return redirect()
            ->route("{$prefix}.pengaturan.hari-libur.index", ['tahun' => $tahun])
            ->with('success', $message);
    }

    private function resolveAbsensiRoutePrefix(Request $request): string
    {
        $routeName = $request->route()?->getName() ?? '';

        return str_contains($routeName, '.absensi.')
            ? Str::before($routeName, '.absensi.').'.absensi'
            : 'absensi';
    }
}
