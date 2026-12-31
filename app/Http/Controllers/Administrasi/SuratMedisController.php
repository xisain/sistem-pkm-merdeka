<?php

namespace App\Http\Controllers\Administrasi;

use App\Enums\Administrasi\JenisSuratMedis;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administrasi\StoreSuratMedisRequest;
use App\Http\Requests\Administrasi\UpdateSuratMedisRequest;
use App\Models\Administrasi\SuratMedis;
use App\Models\User;
use App\Services\Administrasi\SuratMedisService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SuratMedisController extends Controller
{
    public function __construct(
        private readonly SuratMedisService $suratMedisService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $search = trim((string) $request->query('q', ''));
        $jenisFilter = (string) $request->query('jenis', '');
        $bulanFilter = $request->filled('bulan') ? (int) $request->query('bulan') : null;
        $tahunFilter = $request->filled('tahun') ? (int) $request->query('tahun') : null;

        $query = SuratMedis::query()
            ->with(['creator:id,name', 'dokterPegawai:id,nama'])
            ->latest('tanggal_surat')
            ->latest('created_at');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('nama_pasien', 'like', "%{$search}%")
                    ->orWhere('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nama_dokter', 'like', "%{$search}%");
            });
        }

        if (in_array($jenisFilter, [JenisSuratMedis::Sehat->value, JenisSuratMedis::Sakit->value], true)) {
            $query->where('jenis', $jenisFilter);
        }

        if ($bulanFilter !== null && $bulanFilter >= 1 && $bulanFilter <= 12) {
            $query->where('bulan', $bulanFilter);
        }

        if ($tahunFilter !== null && $tahunFilter >= 2020 && $tahunFilter <= 2100) {
            $query->where('tahun', $tahunFilter);
        }

        $daftarSurat = $query->paginate(15)->withQueryString();

        $now = now();
        $statBase = SuratMedis::query()
            ->where('tahun', $now->year)
            ->where('bulan', $now->month);

        $stats = [
            'total_bulan_ini' => (clone $statBase)->count(),
            'sehat_bulan_ini' => (clone $statBase)->where('jenis', JenisSuratMedis::Sehat->value)->count(),
            'sakit_bulan_ini' => (clone $statBase)->where('jenis', JenisSuratMedis::Sakit->value)->count(),
            'total_arsip' => SuratMedis::query()->count(),
        ];

        $availableYears = SuratMedis::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->push($now->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('administrasi.surat-medis.index', [
            'daftarSurat' => $daftarSurat,
            'stats' => $stats,
            'availableYears' => $availableYears,
            'filters' => [
                'q' => $search,
                'jenis' => $jenisFilter,
                'bulan' => $bulanFilter,
                'tahun' => $tahunFilter,
            ],
            'routePrefix' => $this->resolveRoutePrefix($user),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $defaultJenis = JenisSuratMedis::tryFrom((string) $request->query('jenis', 'sehat'))
            ?? JenisSuratMedis::Sehat;

        $today = now();
        $previewNomor = [
            'sehat' => $this->suratMedisService->previewNextNomorSurat(JenisSuratMedis::Sehat, $today)['nomor_surat'],
            'sakit' => $this->suratMedisService->previewNextNomorSurat(JenisSuratMedis::Sakit, $today)['nomor_surat'],
        ];

        return view('administrasi.surat-medis.form', [
            'mode' => 'create',
            'surat' => null,
            'defaultJenis' => $defaultJenis->value,
            'previewNomor' => $previewNomor,
            'dokterOptions' => $this->suratMedisService->resolveDokterOptions(),
            'kop' => config('administrasi.kop'),
            'routePrefix' => $this->resolveRoutePrefix($user),
        ]);
    }

    public function store(StoreSuratMedisRequest $request): RedirectResponse
    {
        $user = $request->user();
        $surat = $this->suratMedisService->create($request->validated(), $user);
        $prefix = $this->resolveRoutePrefix($user);

        if ($request->input('action') === 'save_and_print') {
            return redirect()
                ->route("{$prefix}administrasi.surat-medis.print", $surat)
                ->with('success', "{$surat->jenis->label()} ({$surat->nomor_surat}) berhasil dibuat dan siap dicetak.");
        }

        return redirect()
            ->route("{$prefix}administrasi.surat-medis.index")
            ->with('success', "{$surat->jenis->label()} ({$surat->nomor_surat}) berhasil disimpan ke arsip.");
    }

    public function edit(Request $request, SuratMedis $suratMedis): View
    {
        $user = $request->user();
        abort_unless($user?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $today = $suratMedis->tanggal_surat ?? now();
        $previewNomor = [
            'sehat' => $suratMedis->jenis === JenisSuratMedis::Sehat
                ? $suratMedis->nomor_surat
                : $this->suratMedisService->previewNextNomorSurat(JenisSuratMedis::Sehat, $today)['nomor_surat'],
            'sakit' => $suratMedis->jenis === JenisSuratMedis::Sakit
                ? $suratMedis->nomor_surat
                : $this->suratMedisService->previewNextNomorSurat(JenisSuratMedis::Sakit, $today)['nomor_surat'],
        ];

        return view('administrasi.surat-medis.form', [
            'mode' => 'edit',
            'surat' => $suratMedis,
            'defaultJenis' => $suratMedis->jenis->value,
            'previewNomor' => $previewNomor,
            'dokterOptions' => $this->suratMedisService->resolveDokterOptions(),
            'kop' => config('administrasi.kop'),
            'routePrefix' => $this->resolveRoutePrefix($user),
        ]);
    }

    public function update(UpdateSuratMedisRequest $request, SuratMedis $suratMedis): RedirectResponse
    {
        $user = $request->user();
        $surat = $this->suratMedisService->update($suratMedis, $request->validated(), $user);
        $prefix = $this->resolveRoutePrefix($user);

        if ($request->input('action') === 'save_and_print') {
            return redirect()
                ->route("{$prefix}administrasi.surat-medis.print", $surat)
                ->with('success', "{$surat->jenis->label()} ({$surat->nomor_surat}) berhasil diperbarui dan siap dicetak.");
        }

        return redirect()
            ->route("{$prefix}administrasi.surat-medis.index")
            ->with('success', "{$surat->jenis->label()} ({$surat->nomor_surat}) berhasil diperbarui.");
    }

    public function print(Request $request, SuratMedis $suratMedis): View
    {
        $user = $request->user();
        abort_unless($user?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $paper = in_array($request->query('paper'), ['a4', 'f4'], true)
            ? (string) $request->query('paper')
            : 'a4';

        return view('administrasi.surat-medis.print', [
            'surat' => $suratMedis,
            'kop' => config('administrasi.kop'),
            'paper' => $paper,
            'routePrefix' => $this->resolveRoutePrefix($user),
        ]);
    }

    public function destroy(Request $request, SuratMedis $suratMedis): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $nomorSurat = $suratMedis->nomor_surat;
        $this->suratMedisService->delete($suratMedis, $user);

        $prefix = $this->resolveRoutePrefix($user);

        return redirect()
            ->route("{$prefix}administrasi.surat-medis.index")
            ->with('success', "Arsip surat {$nomorSurat} berhasil dihapus.");
    }

    private function resolveRoutePrefix(User $user): string
    {
        return match ($user->role?->slug) {
            'admin' => 'admin.',
            'kapus' => 'kepala-puskesmas.',
            'kepala_tu' => 'kepala-tu.',
            default => '',
        };
    }
}
