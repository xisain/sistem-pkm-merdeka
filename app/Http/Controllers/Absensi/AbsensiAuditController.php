<?php

namespace App\Http\Controllers\Absensi;

use App\Enums\Absensi\TingkatAnomali;
use App\Enums\Absensi\TipeEventAudit;
use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Models\AbsensiAuditLog;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AbsensiAuditController extends Controller
{
    public function __construct(private readonly ActivityAuditService $activityAuditService) {}

    /**
     * Display attendance security and operational audit logs.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing('role');
        abort_unless($user->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $tipeEvent = (string) $request->string('tipe_event');
        $tingkat = (string) $request->string('tingkat');
        $statusTinjau = (string) $request->string('sudah_ditinjau');
        $tanggalDari = (string) $request->string('tanggal_dari');
        $tanggalSampai = (string) $request->string('tanggal_sampai');

        $logs = AbsensiAuditLog::query()
            ->with([
                'user:id,name,email',
                'pegawai:id,user_id,nama,nip',
                'peninjau:id,name',
            ])
            ->when($tipeEvent !== '', function (Builder $query) use ($tipeEvent): void {
                $query->where('tipe_event', $tipeEvent);
            })
            ->when($tingkat !== '', function (Builder $query) use ($tingkat): void {
                $query->where('tingkat', $tingkat);
            })
            ->when($statusTinjau !== '', function (Builder $query) use ($statusTinjau): void {
                $query->where('sudah_ditinjau', $statusTinjau === '1');
            })
            ->when($tanggalDari !== '', function (Builder $query) use ($tanggalDari): void {
                $query->whereDate('created_at', '>=', $tanggalDari);
            })
            ->when($tanggalSampai !== '', function (Builder $query) use ($tanggalSampai): void {
                $query->whereDate('created_at', '<=', $tanggalSampai);
            })
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'belum_ditinjau' => AbsensiAuditLog::query()->where('sudah_ditinjau', false)->count(),
            'kritis_belum_ditinjau' => AbsensiAuditLog::query()
                ->where('sudah_ditinjau', false)
                ->where('tingkat', TingkatAnomali::Kritis->value)
                ->count(),
            'peringatan_belum_ditinjau' => AbsensiAuditLog::query()
                ->where('sudah_ditinjau', false)
                ->where('tingkat', TingkatAnomali::Peringatan->value)
                ->count(),
            'total_event' => AbsensiAuditLog::query()->count(),
        ];

        $tipeOptions = TipeEventAudit::cases();
        $tingkatOptions = TingkatAnomali::cases();

        return view('absensi.audit', compact('logs', 'summary', 'tipeOptions', 'tingkatOptions'));
    }

    /**
     * Mark a single audit log entry as reviewed.
     */
    public function markReviewed(Request $request, AbsensiAuditLog $auditLog): RedirectResponse
    {
        $user = $request->user()->loadMissing('role');
        abort_unless($user->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        if (! $auditLog->sudah_ditinjau) {
            $auditLog->update([
                'sudah_ditinjau' => true,
                'ditinjau_oleh' => $user->id,
                'ditinjau_pada' => now(),
            ]);

            $this->activityAuditService->record(
                modul: ModulAuditAktivitas::Absensi,
                aksi: AksiAuditAktivitas::Update,
                actor: $user,
                deskripsi: "Menandai log anomali absensi ({$auditLog->tipe_event->label()}) sebagai sudah ditinjau.",
                subject: $auditLog,
                subjectLabel: $auditLog->tipe_event->label(),
                request: $request,
            );
        }

        return back()->with('success', 'Log audit berhasil ditandai sudah ditinjau.');
    }

    /**
     * Mark all unreviewed audit log entries as reviewed.
     */
    public function markAllReviewed(Request $request): RedirectResponse
    {
        $user = $request->user()->loadMissing('role');
        abort_unless($user->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $updatedCount = AbsensiAuditLog::query()
            ->where('sudah_ditinjau', false)
            ->update([
                'sudah_ditinjau' => true,
                'ditinjau_oleh' => $user->id,
                'ditinjau_pada' => now(),
            ]);

        if ($updatedCount > 0) {
            $this->activityAuditService->record(
                modul: ModulAuditAktivitas::Absensi,
                aksi: AksiAuditAktivitas::Update,
                actor: $user,
                deskripsi: "Menandai {$updatedCount} log anomali absensi sebagai sudah ditinjau sekaligus.",
                subjectLabel: 'Audit Anomali Absensi',
                metadata: ['jumlah_ditinjau' => $updatedCount],
                request: $request,
            );
        }

        return back()->with('success', 'Seluruh log audit yang belum ditinjau berhasil ditandai selesai.');
    }
}
