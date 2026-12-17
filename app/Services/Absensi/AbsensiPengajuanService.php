<?php

namespace App\Services\Absensi;

use App\Enums\Absensi\JenisPengajuanAbsensi;
use App\Enums\Absensi\StatusPengajuanAbsensi;
use App\Enums\Absensi\TingkatAnomali;
use App\Enums\Absensi\TipeEventAudit;
use App\Models\Absensi;
use App\Models\AbsensiPengajuan;
use App\Models\Master\Pegawai;
use App\Models\User;
use App\Notifications\StatusPengajuanNotification;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AbsensiPengajuanService
{
    public function __construct(
        private readonly AbsensiSecurityService $securityService,
    ) {}

    /**
     * Approve an attendance leave or correction request and synchronize attendance records.
     */
    public function approve(
        AbsensiPengajuan $pengajuan,
        User $actor,
        ?string $catatan = null,
        ?Request $request = null,
    ): AbsensiPengajuan {
        $result = DB::transaction(function () use ($pengajuan, $actor, $catatan, $request): AbsensiPengajuan {
            $locked = AbsensiPengajuan::query()
                ->where('id', $pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== StatusPengajuanAbsensi::Menunggu) {
                throw new InvalidArgumentException('Pengajuan ini sudah diproses sebelumnya.');
            }

            $locked->update([
                'status' => StatusPengajuanAbsensi::Disetujui,
                'diproses_oleh' => $actor->id,
                'diproses_pada' => now(),
                'catatan_penyetuju' => $catatan,
            ]);

            $pegawaiId = $locked->pegawai_id
                ?? Pegawai::query()->where('user_id', $locked->user_id)->value('id');

            $syncedAbsensiId = $this->syncAttendanceFromApprovedRequest($locked, $pegawaiId);

            $this->securityService->recordAudit(
                tipeEvent: TipeEventAudit::PengajuanDisetujui,
                tingkat: TingkatAnomali::Info,
                deskripsi: "Pengajuan {$locked->jenis->label()} ({$locked->tanggal_mulai->toDateString()} s/d {$locked->tanggal_selesai->toDateString()}) disetujui oleh {$actor->name}.",
                userId: $locked->user_id,
                pegawaiId: $pegawaiId,
                absensiId: $syncedAbsensiId,
                actorUserId: $actor->id,
                request: $request,
                metadata: [
                    'pengajuan_id' => $locked->id,
                    'jenis' => $locked->jenis->value,
                    'tanggal_mulai' => $locked->tanggal_mulai->toDateString(),
                    'tanggal_selesai' => $locked->tanggal_selesai->toDateString(),
                    'jam_koreksi' => $locked->jam_koreksi,
                    'catatan_penyetuju' => $catatan,
                ],
            );

            return $locked->fresh(['user', 'pegawai', 'pemroses']) ?? $locked;
        });

        $this->notifyPengajuanStatus($result);

        return $result;
    }

    /**
     * Reject an attendance leave or correction request and write an audit log entry.
     */
    public function reject(
        AbsensiPengajuan $pengajuan,
        User $actor,
        ?string $catatan = null,
        ?Request $request = null,
    ): AbsensiPengajuan {
        $result = DB::transaction(function () use ($pengajuan, $actor, $catatan, $request): AbsensiPengajuan {
            $locked = AbsensiPengajuan::query()
                ->where('id', $pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== StatusPengajuanAbsensi::Menunggu) {
                throw new InvalidArgumentException('Pengajuan ini sudah diproses sebelumnya.');
            }

            $locked->update([
                'status' => StatusPengajuanAbsensi::Ditolak,
                'diproses_oleh' => $actor->id,
                'diproses_pada' => now(),
                'catatan_penyetuju' => $catatan,
            ]);

            $pegawaiId = $locked->pegawai_id
                ?? Pegawai::query()->where('user_id', $locked->user_id)->value('id');

            $this->securityService->recordAudit(
                tipeEvent: TipeEventAudit::PengajuanDitolak,
                tingkat: TingkatAnomali::Info,
                deskripsi: "Pengajuan {$locked->jenis->label()} ({$locked->tanggal_mulai->toDateString()} s/d {$locked->tanggal_selesai->toDateString()}) ditolak oleh {$actor->name}.",
                userId: $locked->user_id,
                pegawaiId: $pegawaiId,
                actorUserId: $actor->id,
                request: $request,
                metadata: [
                    'pengajuan_id' => $locked->id,
                    'jenis' => $locked->jenis->value,
                    'catatan_penyetuju' => $catatan,
                ],
            );

            return $locked->fresh(['user', 'pegawai', 'pemroses']) ?? $locked;
        });

        $this->notifyPengajuanStatus($result);

        return $result;
    }

    private function notifyPengajuanStatus(AbsensiPengajuan $pengajuan): void
    {
        $owner = $pengajuan->user;

        if ($owner === null || ! $owner->fcmTokens()->exists()) {
            return;
        }

        $owner->notify(new StatusPengajuanNotification($pengajuan));
    }

    private function syncAttendanceFromApprovedRequest(AbsensiPengajuan $pengajuan, ?string $pegawaiId): ?string
    {
        if ($pengajuan->jenis->isKoreksi()) {
            $tanggal = $pengajuan->tanggal_mulai->toDateString();
            $record = Absensi::query()
                ->where('user_id', $pengajuan->user_id)
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();

            $jamKoreksi = $pengajuan->jam_koreksi !== null
                ? substr((string) $pengajuan->jam_koreksi, 0, 5).':00'
                : null;

            $field = $pengajuan->jenis === JenisPengajuanAbsensi::KoreksiMasuk
                ? 'jam_masuk'
                : 'jam_keluar';

            $note = "Koreksi ({$pengajuan->jenis->value}): {$pengajuan->alasan}";

            if ($record !== null) {
                $record->update([
                    'pegawai_id' => $record->pegawai_id ?? $pegawaiId,
                    $field => $jamKoreksi,
                    'status' => 'Hadir',
                    'keterangan' => filled($record->keterangan) ? "{$record->keterangan} | {$note}" : $note,
                ]);

                return $record->id;
            }

            $created = Absensi::create([
                'user_id' => $pengajuan->user_id,
                'pegawai_id' => $pegawaiId,
                'tanggal' => $tanggal,
                $field => $jamKoreksi,
                'status' => 'Hadir',
                'keterangan' => $note,
            ]);

            return $created->id;
        }

        $period = CarbonPeriod::create($pengajuan->tanggal_mulai, $pengajuan->tanggal_selesai);
        $lastAbsensiId = null;

        foreach ($period as $date) {
            $tanggal = $date->toDateString();
            $record = Absensi::query()
                ->where('user_id', $pengajuan->user_id)
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();

            $payload = [
                'pegawai_id' => $pegawaiId,
                'status' => $pengajuan->jenis->value,
                'keterangan' => $pengajuan->alasan,
            ];

            if ($record !== null) {
                $record->update($payload);
                $lastAbsensiId = $record->id;
            } else {
                $created = Absensi::create(array_merge([
                    'user_id' => $pengajuan->user_id,
                    'tanggal' => $tanggal,
                ], $payload));
                $lastAbsensiId = $created->id;
            }
        }

        return $lastAbsensiId;
    }
}
