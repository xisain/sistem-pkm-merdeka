<?php

namespace App\Services\Spm;

use App\Enums\Spm\StatusPeriodeSpm;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmPeriode;
use App\Models\Spm\SpmTargetTahunan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SpmCapaianService
{
    /**
     * Simpan massal capaian bulanan pada periode yang belum dikunci.
     *
     * @param  array<int, array{
     *     indikator_id: string,
     *     jumlah_dilayani: int|string,
     *     kendala?: string|null,
     *     rencana_tindak_lanjut?: string|null
     * }>  $items
     *
     * @throws ValidationException
     */
    public function upsertCapaianBulanan(int $tahun, int $bulan, array $items, User $actor): void
    {
        DB::transaction(function () use ($tahun, $bulan, $items, $actor): void {
            $periode = $this->lockPeriodeRowForUpdate($tahun, $bulan);

            if ($periode->isLocked()) {
                throw ValidationException::withMessages([
                    'periode' => 'Periode pelaporan ini sudah dikunci dan tidak dapat diubah.',
                ]);
            }

            foreach ($items as $item) {
                $record = SpmCapaianBulanan::query()->firstOrNew([
                    'indikator_id' => (string) $item['indikator_id'],
                    'tahun' => $tahun,
                    'bulan' => $bulan,
                ]);

                $record->jumlah_dilayani = max(0, (int) $item['jumlah_dilayani']);
                $record->kendala = $this->normalizeNullableText($item['kendala'] ?? null);
                $record->rencana_tindak_lanjut = $this->normalizeNullableText($item['rencana_tindak_lanjut'] ?? null);

                if (! $record->exists) {
                    $record->diinput_oleh = $actor->id;
                }

                $record->diubah_oleh = $actor->id;
                $record->save();
            }
        });
    }

    /**
     * Simpan massal target sasaran tahunan Puskesmas Merdeka.
     *
     * @param  array<int, array{
     *     indikator_id: string,
     *     jumlah_sasaran: int|string,
     *     catatan?: string|null
     * }>  $items
     */
    public function upsertTargetTahunan(int $tahun, array $items, User $actor): void
    {
        DB::transaction(function () use ($tahun, $items, $actor): void {
            $existingTargets = SpmTargetTahunan::query()
                ->where('tahun', $tahun)
                ->get()
                ->keyBy('indikator_id');

            foreach ($items as $item) {
                $indikatorId = (string) $item['indikator_id'];
                $record = $existingTargets->get($indikatorId) ?? new SpmTargetTahunan([
                    'indikator_id' => $indikatorId,
                    'tahun' => $tahun,
                ]);

                $this->saveTargetRecord(
                    $record,
                    max(0, (int) $item['jumlah_sasaran']),
                    $this->normalizeNullableText($item['catatan'] ?? null),
                    $actor,
                );

                $existingTargets->put($indikatorId, $record);
            }
        });
    }

    /**
     * Salin target sasaran tahunan dari tahun sumber ke tahun tujuan.
     */
    public function copyTargetFromYear(int $sourceTahun, int $targetTahun, bool $overwriteExisting, User $actor): int
    {
        return DB::transaction(function () use ($sourceTahun, $targetTahun, $overwriteExisting, $actor): int {
            $sourceTargets = SpmTargetTahunan::query()
                ->where('tahun', $sourceTahun)
                ->get();

            if ($sourceTargets->isEmpty()) {
                return 0;
            }

            $existingTargets = SpmTargetTahunan::query()
                ->where('tahun', $targetTahun)
                ->get()
                ->keyBy('indikator_id');

            $copiedCount = 0;

            foreach ($sourceTargets as $source) {
                $record = $existingTargets->get($source->indikator_id) ?? new SpmTargetTahunan([
                    'indikator_id' => $source->indikator_id,
                    'tahun' => $targetTahun,
                ]);

                if ($record->exists && ! $overwriteExisting) {
                    continue;
                }

                $this->saveTargetRecord(
                    $record,
                    (int) $source->jumlah_sasaran,
                    $source->catatan,
                    $actor,
                );

                $existingTargets->put($source->indikator_id, $record);
                $copiedCount++;
            }

            return $copiedCount;
        });
    }

    /**
     * Kunci periode pelaporan bulanan agar capaian tidak dapat diubah.
     */
    public function lockPeriode(int $tahun, int $bulan, User $actor, ?string $catatan = null): SpmPeriode
    {
        return DB::transaction(function () use ($tahun, $bulan, $actor, $catatan): SpmPeriode {
            $periode = $this->lockPeriodeRowForUpdate($tahun, $bulan);
            $periode->status = StatusPeriodeSpm::Terkunci;
            $periode->dikunci_oleh = $actor->id;
            $periode->dikunci_pada = Carbon::now('Asia/Jakarta');
            $periode->catatan_kunci = $this->normalizeNullableText($catatan);
            $periode->save();

            return $periode;
        });
    }

    /**
     * Buka kunci periode pelaporan bulanan untuk mengizinkan pembaruan capaian.
     */
    public function unlockPeriode(int $tahun, int $bulan, User $actor, ?string $catatan = null): SpmPeriode
    {
        return DB::transaction(function () use ($tahun, $bulan, $catatan): SpmPeriode {
            $periode = $this->lockPeriodeRowForUpdate($tahun, $bulan);
            $periode->status = StatusPeriodeSpm::Terbuka;
            $periode->dikunci_oleh = null;
            $periode->dikunci_pada = null;
            $periode->catatan_kunci = $this->normalizeNullableText($catatan);
            $periode->save();

            return $periode;
        });
    }

    private function lockPeriodeRowForUpdate(int $tahun, int $bulan): SpmPeriode
    {
        SpmPeriode::query()->firstOrCreate(
            ['tahun' => $tahun, 'bulan' => $bulan],
            ['status' => StatusPeriodeSpm::Terbuka],
        );

        return SpmPeriode::query()
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function saveTargetRecord(
        SpmTargetTahunan $record,
        int $jumlahSasaran,
        ?string $catatan,
        User $actor,
    ): void {
        $record->jumlah_sasaran = $jumlahSasaran;
        $record->catatan = $catatan;

        if (! $record->exists) {
            $record->created_by = $actor->id;
        }

        $record->updated_by = $actor->id;
        $record->save();
    }

    private function normalizeNullableText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
