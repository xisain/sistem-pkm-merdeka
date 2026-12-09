<?php

namespace App\Http\Controllers\Audit;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Models\Audit\ActivityAuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ActivityAuditController extends Controller
{
    /**
     * Display global system activity audit logs for oversight roles.
     */
    public function index(Request $request): View
    {
        $user = $request->user()?->loadMissing('role');
        abort_unless($user !== null && $user->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $modul = (string) $request->string('modul');
        $aksi = (string) $request->string('aksi');
        $tanggalDari = (string) $request->string('tanggal_dari');
        $tanggalSampai = (string) $request->string('tanggal_sampai');
        $search = trim((string) $request->string('search'));

        $logs = ActivityAuditLog::query()
            ->with([
                'actor:id,name,username,role_id',
                'actor.role:id,nama,slug',
            ])
            ->when($modul !== '', function (Builder $query) use ($modul): void {
                $query->where('modul', $modul);
            })
            ->when($aksi !== '', function (Builder $query) use ($aksi): void {
                $query->where('aksi', $aksi);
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
                        ->orWhere('subject_label', 'like', $like)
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
            'total_event' => ActivityAuditLog::query()->count(),
            'hari_ini' => ActivityAuditLog::query()
                ->whereDate('created_at', now('Asia/Jakarta')->toDateString())
                ->count(),
            'perubahan_data' => ActivityAuditLog::query()
                ->whereIn('aksi', [
                    AksiAuditAktivitas::Create->value,
                    AksiAuditAktivitas::Update->value,
                    AksiAuditAktivitas::Delete->value,
                    AksiAuditAktivitas::Import->value,
                ])
                ->count(),
            'autentikasi' => ActivityAuditLog::query()
                ->where('modul', ModulAuditAktivitas::Auth->value)
                ->count(),
        ];

        $modulOptions = ModulAuditAktivitas::cases();
        $aksiOptions = AksiAuditAktivitas::cases();

        return view('audit.index', compact(
            'logs',
            'summary',
            'modulOptions',
            'aksiOptions',
        ));
    }
}
