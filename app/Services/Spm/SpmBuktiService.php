<?php

namespace App\Services\Spm;

use App\Enums\Spm\StatusPeriodeSpm;
use App\Models\Spm\SpmCapaianBukti;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmPeriode;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SpmBuktiService
{
    /**
     * Unggah banyak file bukti laporan bulanan ke penyimpanan privat selama periode terbuka.
     *
     * @param  array<int, UploadedFile>  $files
     * @return Collection<int, SpmCapaianBukti>
     *
     * @throws ValidationException
     */
    public function uploadBukti(
        SpmIndikator $indikator,
        int $tahun,
        int $bulan,
        array $files,
        ?string $keterangan,
        User $actor
    ): Collection {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($indikator, $tahun, $bulan, $files, $keterangan, $actor, &$storedPaths): Collection {
                $periode = $this->lockPeriodeRowForUpdate($tahun, $bulan);

                if ($periode->isLocked()) {
                    throw ValidationException::withMessages([
                        'periode' => 'Periode pelaporan ini sudah dikunci sehingga bukti laporan tidak dapat diunggah.',
                    ]);
                }

                $capaian = $this->firstOrCreateCapaianRow($indikator, $tahun, $bulan, $actor);
                $normalizedKeterangan = $this->normalizeNullableText($keterangan);
                $directory = "spm-bukti/{$tahun}/{$bulan}/{$indikator->kode}";
                $createdRecords = new Collection;

                foreach ($files as $file) {
                    $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin'));
                    $storedName = Str::uuid()->toString().'.'.$extension;
                    $storedPath = Storage::disk('local')->putFileAs($directory, $file, $storedName);

                    if ($storedPath === false) {
                        throw new \RuntimeException('Gagal menyimpan file bukti ke penyimpanan privat.');
                    }

                    $storedPaths[] = $storedPath;

                    $createdRecords->push(SpmCapaianBukti::query()->create([
                        'capaian_id' => $capaian->id,
                        'file_path' => $storedPath,
                        'nama_file_asli' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream',
                        'ukuran_byte' => max(0, (int) $file->getSize()),
                        'keterangan' => $normalizedKeterangan,
                        'diunggah_oleh' => $actor->id,
                    ]));
                }

                return $createdRecords;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }
    }

    /**
     * Hapus satu file bukti laporan bulanan selama periode masih terbuka.
     *
     * @throws ValidationException
     */
    public function deleteBukti(SpmCapaianBukti $bukti, User $actor): void
    {
        $bukti->loadMissing('capaian');
        $capaian = $bukti->capaian;

        DB::transaction(function () use ($bukti, $capaian): void {
            if ($capaian !== null) {
                $periode = $this->lockPeriodeRowForUpdate((int) $capaian->tahun, (int) $capaian->bulan);

                if ($periode->isLocked()) {
                    throw ValidationException::withMessages([
                        'periode' => 'Periode pelaporan ini sudah dikunci sehingga bukti laporan tidak dapat dihapus.',
                    ]);
                }
            }

            $filePath = $bukti->file_path;
            $bukti->delete();

            DB::afterCommit(static function () use ($filePath): void {
                if ($filePath !== '') {
                    Storage::disk('local')->delete($filePath);
                }
            });
        });
    }

    private function lockPeriodeRowForUpdate(int $tahun, int $bulan): SpmPeriode
    {
        try {
            DB::transaction(static function () use ($tahun, $bulan): void {
                SpmPeriode::query()->firstOrCreate(
                    ['tahun' => $tahun, 'bulan' => $bulan],
                    ['status' => StatusPeriodeSpm::Terbuka],
                );
            });
        } catch (UniqueConstraintViolationException) {
            // Baris sudah dibuat oleh transaksi lain.
        }

        return SpmPeriode::query()
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function firstOrCreateCapaianRow(SpmIndikator $indikator, int $tahun, int $bulan, User $actor): SpmCapaianBulanan
    {
        try {
            return DB::transaction(static function () use ($indikator, $tahun, $bulan, $actor): SpmCapaianBulanan {
                return SpmCapaianBulanan::query()->firstOrCreate(
                    [
                        'indikator_id' => $indikator->id,
                        'tahun' => $tahun,
                        'bulan' => $bulan,
                    ],
                    [
                        'jumlah_dilayani' => 0,
                        'diinput_oleh' => $actor->id,
                        'diubah_oleh' => $actor->id,
                    ],
                );
            });
        } catch (UniqueConstraintViolationException) {
            return SpmCapaianBulanan::query()
                ->where('indikator_id', $indikator->id)
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->firstOrFail();
        }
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
