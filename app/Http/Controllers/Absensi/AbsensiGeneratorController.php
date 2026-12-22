<?php

namespace App\Http\Controllers\Absensi;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\GenerateAbsensiRequest;
use App\Models\AbsensiPengaturan;
use App\Models\Audit\ActivityAuditLog;
use App\Models\Master\Lokasi;
use App\Models\Master\Unit;
use App\Models\User;
use App\Services\Absensi\AbsensiGeneratorService;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AbsensiGeneratorController extends Controller
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * Display the admin attendance generator page for self or other employees.
     */
    public function index(Request $request): View
    {
        $actor = $request->user()->loadMissing(['role', 'pegawai.unit', 'pegawai.jabatan']);
        abort_unless($actor->hasRole('admin'), 403);

        $today = now(self::TIMEZONE)->toDateString();
        $pengaturan = AbsensiPengaturan::current();

        $users = User::query()
            ->with([
                'role:id,nama,slug',
                'pegawai:id,user_id,unit_id,jabatan_id,nama,nip,shift_tim',
                'pegawai.unit:id,nama_unit',
                'pegawai.jabatan:id,nama_jabatan',
                'absensi' => fn ($q) => $q->whereDate('tanggal', $today)
                    ->select(['id', 'user_id', 'tanggal', 'jam_masuk', 'jam_keluar', 'status']),
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'role_id']);

        $units = Unit::query()
            ->orderBy('nama_unit')
            ->get(['id', 'nama_unit']);

        $lokasis = Lokasi::query()
            ->orderBy('nama_lokasi')
            ->get(['id', 'nama_lokasi', 'alamat']);

        $riwayatGenerate = ActivityAuditLog::query()
            ->with('actor:id,name')
            ->where('modul', ModulAuditAktivitas::Absensi->value)
            ->where('subject_label', 'Generator Presensi')
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('absensi.generator', compact(
            'actor',
            'today',
            'pengaturan',
            'users',
            'units',
            'lokasis',
            'riwayatGenerate',
        ));
    }

    /**
     * Generate or update attendance records based on admin form input.
     */
    public function generate(
        GenerateAbsensiRequest $request,
        AbsensiGeneratorService $generatorService,
    ): RedirectResponse {
        $validated = $request->validated();
        $actor = $request->user()->loadMissing('pegawai');
        $targetMode = (string) $validated['target_mode'];

        $targetUsers = $this->resolveTargetUsers(
            actor: $actor,
            targetMode: $targetMode,
            userIds: array_values(array_map('strval', $validated['user_ids'] ?? [])),
            unitId: isset($validated['unit_id']) ? (string) $validated['unit_id'] : null,
        );

        if ($targetUsers->isEmpty()) {
            return back()
                ->withInput()
                ->with('error', 'Tidak ada pengguna/pegawai yang sesuai dengan target yang dipilih.');
        }

        $lokasi = filled($validated['lokasi_id'] ?? null)
            ? Lokasi::query()->find($validated['lokasi_id'])
            : null;

        $pengaturan = AbsensiPengaturan::current();

        $result = $generatorService->generate(
            targetUsers: $targetUsers,
            options: [
                'tanggal_mulai' => (string) $validated['tanggal_mulai'],
                'tanggal_selesai' => (string) $validated['tanggal_selesai'],
                'status' => (string) $validated['status'],
                'mode_waktu' => (string) $validated['mode_waktu'],
                'jam_masuk' => $validated['jam_masuk'] ?? null,
                'jam_keluar' => $validated['jam_keluar'] ?? null,
                'include_keluar' => $request->boolean('include_keluar', true),
                'variasi_menit' => (int) ($validated['variasi_menit'] ?? 0),
                'lokasi' => $lokasi,
                'kegiatan_harian' => $validated['kegiatan_harian'] ?? null,
                'keterangan' => $validated['keterangan'] ?? null,
                'skip_hari_libur' => $request->boolean('skip_hari_libur', false),
                'timpa_existing' => $request->boolean('timpa_existing', false),
            ],
            pengaturan: $pengaturan,
        );

        $targetLabel = match ($targetMode) {
            'diri_sendiri' => 'Diri Sendiri ('.($actor->pegawai?->nama ?? $actor->name).')',
            'unit' => 'Klaster '.(Unit::query()->whereKey($validated['unit_id'] ?? null)->value('nama_unit') ?? '-'),
            default => "{$result['total_users']} Pegawai Terpilih",
        };

        $rangeLabel = $validated['tanggal_mulai'] === $validated['tanggal_selesai']
            ? (string) $validated['tanggal_mulai']
            : "{$validated['tanggal_mulai']} s.d. {$validated['tanggal_selesai']}";

        $summaryParts = [
            "{$result['created']} dibuat",
            "{$result['updated']} diperbarui",
        ];

        if ($result['skipped_existing'] > 0) {
            $summaryParts[] = "{$result['skipped_existing']} dilewati (sudah ada)";
        }

        if ($result['skipped_off'] > 0) {
            $summaryParts[] = "{$result['skipped_off']} dilewati (hari libur/OFF)";
        }

        $summaryText = implode(', ', $summaryParts);

        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Create,
            actor: $actor,
            deskripsi: "Menjalankan generator presensi ({$validated['status']}) untuk {$targetLabel} periode {$rangeLabel}: {$summaryText}.",
            subjectLabel: 'Generator Presensi',
            metadata: [
                'target_mode' => $targetMode,
                'target_user_ids' => $targetUsers->pluck('id')->all(),
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'status' => $validated['status'],
                'mode_waktu' => $validated['mode_waktu'],
                'created' => $result['created'],
                'updated' => $result['updated'],
                'skipped_existing' => $result['skipped_existing'],
                'skipped_off' => $result['skipped_off'],
            ],
            request: $request,
        );

        if ($result['created'] === 0 && $result['updated'] === 0) {
            return back()
                ->withInput()
                ->with('error', "Tidak ada data presensi yang dibuat atau diperbarui ({$summaryText}).");
        }

        return back()->with('success', "Generator presensi selesai untuk {$targetLabel} ({$rangeLabel}): {$summaryText}.");
    }

    /**
     * Resolve target users for self, selected user IDs, or a specific klaster/unit.
     *
     * @param  list<string>  $userIds
     * @return Collection<int, User>
     */
    private function resolveTargetUsers(
        User $actor,
        string $targetMode,
        array $userIds,
        ?string $unitId,
    ): Collection {
        if ($targetMode === 'diri_sendiri') {
            return User::query()
                ->with('pegawai:id,user_id,shift_tim,nama')
                ->whereKey($actor->id)
                ->get();
        }

        if ($targetMode === 'unit' && $unitId !== null) {
            return User::query()
                ->with('pegawai:id,user_id,shift_tim,nama')
                ->whereHas('pegawai', function ($query) use ($unitId): void {
                    $query->where('unit_id', $unitId);
                })
                ->orderBy('name')
                ->get();
        }

        return User::query()
            ->with('pegawai:id,user_id,shift_tim,nama')
            ->whereIn('id', $userIds)
            ->orderBy('name')
            ->get();
    }
}
