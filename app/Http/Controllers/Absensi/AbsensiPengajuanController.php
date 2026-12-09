<?php

namespace App\Http\Controllers\Absensi;

use App\Enums\Absensi\JenisPengajuanAbsensi;
use App\Enums\Absensi\StatusPengajuanAbsensi;
use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\ProcessAbsensiPengajuanRequest;
use App\Http\Requests\Absensi\StoreAbsensiPengajuanRequest;
use App\Models\AbsensiPengajuan;
use App\Models\Master\Pegawai;
use App\Services\Absensi\AbsensiPengajuanService;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AbsensiPengajuanController extends Controller
{
    /**
     * Display leave and attendance correction requests.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing('role');
        $canApprove = $user->hasRole('admin', 'kapus', 'kepala_tu');

        $statusFilter = (string) $request->string('status');
        $jenisFilter = (string) $request->string('jenis');
        $search = trim((string) $request->string('search'));

        $data = AbsensiPengajuan::query()
            ->with([
                'user:id,name,email',
                'pegawai:id,user_id,unit_id,jabatan_id,nama,nip',
                'pegawai.unit:id,nama_unit',
                'pemroses:id,name',
            ])
            ->when(! $canApprove, function (Builder $query) use ($user): void {
                $query->where('user_id', $user->id);
            })
            ->when($statusFilter !== '', function (Builder $query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->when($jenisFilter !== '', function (Builder $query) use ($jenisFilter): void {
                $query->where('jenis', $jenisFilter);
            })
            ->when($canApprove && $search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->whereHas('pegawai', function (Builder $pegawaiQuery) use ($search): void {
                        $pegawaiQuery->where('nama', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    })->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $pendingCount = AbsensiPengajuan::query()
            ->when(! $canApprove, function (Builder $query) use ($user): void {
                $query->where('user_id', $user->id);
            })
            ->where('status', StatusPengajuanAbsensi::Menunggu->value)
            ->count();

        $jenisOptions = JenisPengajuanAbsensi::cases();
        $statusOptions = StatusPengajuanAbsensi::cases();

        return view('absensi.pengajuan.index', compact(
            'data',
            'canApprove',
            'pendingCount',
            'jenisOptions',
            'statusOptions',
        ));
    }

    /**
     * Show the form for submitting a new leave or attendance correction request.
     */
    public function create(): View
    {
        $jenisOptions = JenisPengajuanAbsensi::cases();

        return view('absensi.pengajuan.create', compact('jenisOptions'));
    }

    /**
     * Store a new leave or attendance correction request.
     */
    public function store(StoreAbsensiPengajuanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $pegawai = Pegawai::query()->where('user_id', $user->id)->first();
        $jenis = JenisPengajuanAbsensi::from($validated['jenis']);

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('absensi/pengajuan', 'local');
        }

        $pengajuan = AbsensiPengajuan::create([
            'user_id' => $user->id,
            'pegawai_id' => $pegawai?->id,
            'jenis' => $jenis,
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $jenis->isKoreksi() ? $validated['tanggal_mulai'] : $validated['tanggal_selesai'],
            'jam_koreksi' => $jenis->isKoreksi() && filled($validated['jam_koreksi'] ?? null)
                ? $validated['jam_koreksi'].':00'
                : null,
            'alasan' => $validated['alasan'],
            'lampiran_path' => $lampiranPath,
            'status' => StatusPengajuanAbsensi::Menunggu,
        ]);

        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Create,
            actor: $user,
            deskripsi: "Mengajukan {$jenis->label()} untuk tanggal {$pengajuan->tanggal_mulai}.",
            subject: $pengajuan,
            subjectLabel: $jenis->label(),
            request: $request,
        );

        $routePrefix = $this->resolveAbsensiRoutePrefix($request);

        return redirect()
            ->route("{$routePrefix}.pengajuan.index")
            ->with('success', 'Pengajuan absensi berhasil dikirim dan menunggu persetujuan.');
    }

    /**
     * Serve private request attachment file to the owner or privileged roles.
     */
    public function lampiran(Request $request, AbsensiPengajuan $pengajuan): StreamedResponse
    {
        $user = $request->user()->loadMissing('role');
        $isAuthorized = $user->id === $pengajuan->user_id
            || $user->hasRole('admin', 'kapus', 'kepala_tu');

        abort_unless($isAuthorized, 403);

        if ($pengajuan->lampiran_path === null || ! Storage::disk('local')->exists($pengajuan->lampiran_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($pengajuan->lampiran_path);
    }

    /**
     * Approve a pending request and sync with attendance records.
     */
    public function approve(
        ProcessAbsensiPengajuanRequest $request,
        AbsensiPengajuan $pengajuan,
        AbsensiPengajuanService $pengajuanService,
    ): RedirectResponse {
        try {
            $pengajuanService->approve(
                pengajuan: $pengajuan,
                actor: $request->user(),
                catatan: $request->validated('catatan_penyetuju'),
                request: $request,
            );
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $pengajuan->loadMissing('user:id,name');
        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Approve,
            actor: $request->user(),
            deskripsi: "Menyetujui pengajuan {$pengajuan->jenis->label()} milik ".($pengajuan->user?->name ?? 'Pegawai').'.',
            subject: $pengajuan,
            subjectLabel: $pengajuan->jenis->label(),
            changes: [[
                'field' => 'status',
                'label' => 'Status Pengajuan',
                'before' => 'Menunggu',
                'after' => 'Disetujui',
            ]],
            request: $request,
        );

        return back()->with('success', 'Pengajuan disetujui dan data absensi telah disinkronkan.');
    }

    /**
     * Reject a pending request.
     */
    public function reject(
        ProcessAbsensiPengajuanRequest $request,
        AbsensiPengajuan $pengajuan,
        AbsensiPengajuanService $pengajuanService,
    ): RedirectResponse {
        try {
            $pengajuanService->reject(
                pengajuan: $pengajuan,
                actor: $request->user(),
                catatan: $request->validated('catatan_penyetuju'),
                request: $request,
            );
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $pengajuan->loadMissing('user:id,name');
        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Reject,
            actor: $request->user(),
            deskripsi: "Menolak pengajuan {$pengajuan->jenis->label()} milik ".($pengajuan->user?->name ?? 'Pegawai').'.',
            subject: $pengajuan,
            subjectLabel: $pengajuan->jenis->label(),
            changes: [[
                'field' => 'status',
                'label' => 'Status Pengajuan',
                'before' => 'Menunggu',
                'after' => 'Ditolak',
            ]],
            request: $request,
        );

        return back()->with('success', 'Pengajuan berhasil ditolak.');
    }

    private function resolveAbsensiRoutePrefix(Request $request): string
    {
        $currentRouteName = $request->route()?->getName() ?? '';

        return str_contains($currentRouteName, '.absensi.')
            ? Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';
    }
}
