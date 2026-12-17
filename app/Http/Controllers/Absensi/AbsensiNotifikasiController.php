<?php

namespace App\Http\Controllers\Absensi;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\SendAbsensiNotifikasiRequest;
use App\Models\AbsensiPengaturan;
use App\Models\Audit\ActivityAuditLog;
use App\Models\User;
use App\Models\UserFcmToken;
use App\Notifications\PengingatPresensiNotification;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

class AbsensiNotifikasiController extends Controller
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * Display the manual attendance push notification management page for admin, kapus, and kepala_tu.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing('role');
        abort_unless($user->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $now = now(self::TIMEZONE);
        $today = $now->toDateString();
        $pengaturan = AbsensiPengaturan::current();

        $mobileUsers = User::query()
            ->with([
                'pegawai:id,user_id,unit_id,jabatan_id,nama,nip,shift_tim',
                'pegawai.unit:id,nama_unit',
                'fcmTokens:id,user_id,platform,last_used_at',
                'absensi' => fn ($q) => $q->whereDate('tanggal', $today)->select(['id', 'user_id', 'tanggal', 'jam_masuk', 'jam_keluar', 'status']),
            ])
            ->whereHas('fcmTokens')
            ->orderBy('name')
            ->get();

        $belumMasukCount = $this->resolveRecipients('belum_masuk', [], $now, $pengaturan)->count();
        $belumPulangCount = $this->resolveRecipients('belum_pulang', [], $now, $pengaturan)->count();

        $stats = [
            'total_perangkat' => UserFcmToken::query()->count(),
            'total_pengguna' => $mobileUsers->count(),
            'belum_masuk' => $belumMasukCount,
            'belum_pulang' => $belumPulangCount,
        ];

        $riwayatKirim = ActivityAuditLog::query()
            ->with('actor:id,name')
            ->where('modul', ModulAuditAktivitas::Absensi->value)
            ->where('subject_label', 'Notifikasi Presensi')
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('absensi.notifikasi', compact(
            'mobileUsers',
            'stats',
            'riwayatKirim',
            'today',
        ));
    }

    /**
     * Send push notifications to selected mobile users from the web interface.
     */
    public function send(SendAbsensiNotifikasiRequest $request): RedirectResponse
    {
        $result = $this->dispatchNotification($request);

        if ($result['count'] === 0) {
            return back()
                ->withInput()
                ->with('error', 'Tidak ada pengguna aplikasi mobile (dengan token FCM aktif) yang sesuai dengan target tersebut.');
        }

        return back()->with('success', "Notifikasi presensi berhasil dijadwalkan untuk dikirim ke {$result['count']} pengguna aplikasi.");
    }

    /**
     * Send push notifications to selected mobile users via the v1 API.
     */
    public function sendApi(SendAbsensiNotifikasiRequest $request): JsonResponse
    {
        $result = $this->dispatchNotification($request);

        if ($result['count'] === 0) {
            return response()->json([
                'message' => 'Tidak ada pengguna aplikasi mobile yang sesuai dengan target tersebut.',
                'data' => [
                    'sent_count' => 0,
                ],
            ], 422);
        }

        return response()->json([
            'message' => "Notifikasi presensi berhasil dikirim ke {$result['count']} pengguna aplikasi.",
            'data' => [
                'sent_count' => $result['count'],
                'target' => $result['target'],
                'tipe' => $result['tipe'],
            ],
        ]);
    }

    /**
     * Resolve target users, dispatch FCM notification, and log to the activity audit trail.
     *
     * @return array{count: int, target: string, tipe: string}
     */
    private function dispatchNotification(SendAbsensiNotifikasiRequest $request): array
    {
        $validated = $request->validated();
        $target = (string) $validated['target'];
        $tipe = (string) $validated['tipe'];
        $judul = filled($validated['judul'] ?? null) ? trim((string) $validated['judul']) : null;
        $pesan = filled($validated['pesan'] ?? null) ? trim((string) $validated['pesan']) : null;

        /** @var list<string> $userIds */
        $userIds = array_values(array_map('strval', $validated['user_ids'] ?? []));

        $now = now(self::TIMEZONE);
        $pengaturan = AbsensiPengaturan::current();
        $recipients = $this->resolveRecipients($target, $userIds, $now, $pengaturan);

        if ($recipients->isEmpty()) {
            return [
                'count' => 0,
                'target' => $target,
                'tipe' => $tipe,
            ];
        }

        $notification = new PengingatPresensiNotification(
            tipe: $tipe,
            customTitle: $judul,
            customBody: $pesan,
        );

        Notification::send($recipients, $notification);

        $count = $recipients->count();
        $targetLabel = match ($target) {
            'semua' => 'Semua Pengguna Mobile',
            'belum_masuk' => 'Pegawai Belum Presensi Masuk',
            'belum_pulang' => 'Pegawai Belum Presensi Keluar',
            'terpilih' => 'Pegawai Terpilih',
            default => $target,
        };

        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Create,
            actor: $request->user(),
            deskripsi: "Mengirim notifikasi presensi ({$tipe}) ke {$count} pengguna ({$targetLabel}).",
            subjectLabel: 'Notifikasi Presensi',
            metadata: [
                'target' => $target,
                'tipe' => $tipe,
                'jumlah_penerima' => $count,
                'judul' => $judul,
            ],
            request: $request,
        );

        return [
            'count' => $count,
            'target' => $target,
            'tipe' => $tipe,
        ];
    }

    /**
     * Resolve eligible mobile users matching the selected notification audience.
     *
     * @param  list<string>  $userIds
     * @return Collection<int, User>
     */
    private function resolveRecipients(
        string $target,
        array $userIds,
        Carbon $now,
        AbsensiPengaturan $pengaturan,
    ): Collection {
        $today = $now->toDateString();

        $query = User::query()
            ->with('pegawai:id,user_id,shift_tim')
            ->whereHas('fcmTokens');

        if ($target === 'terpilih') {
            return $query->whereIn('id', $userIds)->get();
        }

        if ($target === 'semua') {
            return $query->get();
        }

        if ($target === 'belum_masuk') {
            $users = $query->whereDoesntHave('absensi', function ($q) use ($today): void {
                $q->whereDate('tanggal', $today)
                    ->where(function ($sub): void {
                        $sub->whereNotNull('jam_masuk')
                            ->orWhereIn('status', ['Izin', 'Sakit', 'Cuti']);
                    });
            })->get();

            return $users->filter(function (User $user) use ($now, $pengaturan): bool {
                $schedule = $pengaturan->resolveScheduleForDate($now, $user->pegawai?->shift_tim);

                return $schedule['is_working_day'];
            })->values();
        }

        return $query->whereHas('absensi', function ($q) use ($today): void {
            $q->whereDate('tanggal', $today)
                ->whereNotNull('jam_masuk')
                ->whereNull('jam_keluar');
        })->get();
    }
}
