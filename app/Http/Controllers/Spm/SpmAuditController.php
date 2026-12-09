<?php

namespace App\Http\Controllers\Spm;

use App\Enums\Spm\TipeEventAuditSpm;
use App\Http\Controllers\Controller;
use App\Models\Spm\SpmAuditLog;
use App\Models\Spm\SpmIndikator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SpmAuditController extends Controller
{
    /**
     * Display SPM operational audit logs for oversight roles.
     */
    public function index(Request $request): View
    {
        $user = $request->user()?->loadMissing('role');
        abort_unless($user !== null && $user->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $tipeEvent = (string) $request->string('tipe_event');
        $indikatorId = (string) $request->string('indikator_id');
        $tanggalDari = (string) $request->string('tanggal_dari');
        $tanggalSampai = (string) $request->string('tanggal_sampai');
        $search = trim((string) $request->string('search'));

        $logs = SpmAuditLog::query()
            ->with([
                'actor:id,name,username,role_id',
                'actor.role:id,nama,slug',
                'indikator:id,kode,nama_indikator',
            ])
            ->when($tipeEvent !== '', function (Builder $query) use ($tipeEvent): void {
                $query->where('tipe_event', $tipeEvent);
            })
            ->when($indikatorId !== '', function (Builder $query) use ($indikatorId): void {
                $query->where('indikator_id', $indikatorId);
            })
            ->when($tanggalDari !== '', function (Builder $query) use ($tanggalDari): void {
                $query->whereDate('created_at', '>=', $tanggalDari);
            })
            ->when($tanggalSampai !== '', function (Builder $query) use ($tanggalSampai): void {
                $query->whereDate('created_at', '<=', $tanggalSampai);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(function (Builder $nested) use ($like): void {
                    $nested->where('deskripsi', 'like', $like)
                        ->orWhereHas('actor', function (Builder $actorQuery) use ($like): void {
                            $actorQuery->where('name', 'like', $like)
                                ->orWhere('username', 'like', $like);
                        });
                });
            })
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total_event' => SpmAuditLog::query()->count(),
            'hari_ini' => SpmAuditLog::query()
                ->whereDate('created_at', now('Asia/Jakarta')->toDateString())
                ->count(),
            'perubahan_capaian' => SpmAuditLog::query()
                ->where('tipe_event', TipeEventAuditSpm::CapaianDisimpan->value)
                ->count(),
            'perubahan_master' => SpmAuditLog::query()
                ->where('tipe_event', TipeEventAuditSpm::IndikatorDiubah->value)
                ->count(),
        ];

        $tipeOptions = TipeEventAuditSpm::cases();
        $indikatorOptions = SpmIndikator::query()
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get(['id', 'kode', 'nama_indikator']);

        return view('spm.audit.index', compact(
            'logs',
            'summary',
            'tipeOptions',
            'indikatorOptions',
        ));
    }
}
