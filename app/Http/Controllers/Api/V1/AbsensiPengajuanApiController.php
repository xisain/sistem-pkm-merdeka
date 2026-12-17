<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Absensi\JenisPengajuanAbsensi;
use App\Enums\Absensi\StatusPengajuanAbsensi;
use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\StoreAbsensiPengajuanRequest;
use App\Http\Resources\Api\V1\AbsensiPengajuanResource;
use App\Models\AbsensiPengajuan;
use App\Models\Master\Pegawai;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AbsensiPengajuanApiController extends Controller
{
    public function __construct(
        private readonly ActivityAuditService $activityAuditService,
    ) {}

    /**
     * List paginated leave and attendance correction requests owned by the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $statusFilter = trim((string) $request->string('status'));
        $jenisFilter = trim((string) $request->string('jenis'));
        $perPage = max(1, min(50, $request->integer('per_page', 15)));

        $data = AbsensiPengajuan::query()
            ->with(['pemroses:id,name'])
            ->where('user_id', $user->id)
            ->when($statusFilter !== '', function (Builder $query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->when($jenisFilter !== '', function (Builder $query) use ($jenisFilter): void {
                $query->where('jenis', $jenisFilter);
            })
            ->latest('created_at')
            ->paginate($perPage);

        $pendingCount = AbsensiPengajuan::query()
            ->where('user_id', $user->id)
            ->where('status', StatusPengajuanAbsensi::Menunggu->value)
            ->count();

        return AbsensiPengajuanResource::collection($data)->additional([
            'meta' => [
                'pending_count' => $pendingCount,
                'jenis_options' => array_map(
                    static fn (JenisPengajuanAbsensi $case): array => [
                        'value' => $case->value,
                        'label' => $case->label(),
                        'is_koreksi' => $case->isKoreksi(),
                    ],
                    JenisPengajuanAbsensi::cases(),
                ),
                'status_options' => array_map(
                    static fn (StatusPengajuanAbsensi $case): array => [
                        'value' => $case->value,
                        'label' => $case->label(),
                    ],
                    StatusPengajuanAbsensi::cases(),
                ),
            ],
        ]);
    }

    /**
     * Store a new leave or attendance correction request from the mobile app.
     */
    public function store(StoreAbsensiPengajuanRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $pegawai = Pegawai::query()->where('user_id', $user->id)->first();
        $jenis = JenisPengajuanAbsensi::from($validated['jenis']);

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('absensi/pengajuan');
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

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Create,
            actor: $user,
            deskripsi: "Mengajukan {$jenis->label()} untuk tanggal {$pengajuan->tanggal_mulai} melalui API.",
            subject: $pengajuan,
            subjectLabel: $jenis->label(),
            metadata: ['channel' => 'api'],
            request: $request,
        );

        return response()->json([
            'message' => 'Pengajuan absensi berhasil dikirim dan menunggu persetujuan.',
            'data' => new AbsensiPengajuanResource($pengajuan),
        ], 201);
    }

    /**
     * Show a single attendance request to its owner or privileged approver roles.
     */
    public function show(Request $request, AbsensiPengajuan $pengajuan): JsonResponse
    {
        $user = $request->user()->loadMissing('role');
        $isAuthorized = $user->id === $pengajuan->user_id
            || $user->hasRole('admin', 'kapus', 'kepala_tu');

        abort_unless($isAuthorized, 403);

        $pengajuan->loadMissing(['pemroses:id,name']);

        return response()->json([
            'data' => new AbsensiPengajuanResource($pengajuan),
        ]);
    }
}
