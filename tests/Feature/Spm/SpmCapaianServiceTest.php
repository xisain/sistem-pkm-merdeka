<?php

namespace Tests\Feature\Spm;

use App\Enums\Spm\StatusPeriodeSpm;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmPeriode;
use App\Models\Spm\SpmTargetTahunan;
use App\Models\User;
use App\Services\Spm\SpmCapaianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SpmCapaianServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_upserts_monthly_capaian_within_open_period_and_updates_existing_rows(): void
    {
        $indikator1 = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'urutan' => 1]);
        $indikator2 = SpmIndikator::factory()->create(['kode' => 'SPM-02', 'urutan' => 2]);
        $actor1 = User::factory()->create();
        $actor2 = User::factory()->create();

        $service = app(SpmCapaianService::class);

        $service->upsertCapaianBulanan(2026, 6, [
            [
                'indikator_id' => $indikator1->id,
                'jumlah_dilayani' => 45,
                'kendala' => 'Kunjungan awal masih rendah',
                'rencana_tindak_lanjut' => 'Sweeping posyandu',
            ],
        ], $actor1);

        $firstRecord = SpmCapaianBulanan::query()
            ->where('indikator_id', $indikator1->id)
            ->where('tahun', 2026)
            ->where('bulan', 6)
            ->firstOrFail();

        $this->assertSame(45, $firstRecord->jumlah_dilayani);
        $this->assertSame('Kunjungan awal masih rendah', $firstRecord->kendala);
        $this->assertSame('Sweeping posyandu', $firstRecord->rencana_tindak_lanjut);
        $this->assertSame($actor1->id, $firstRecord->diinput_oleh);
        $this->assertSame($actor1->id, $firstRecord->diubah_oleh);

        $periode = SpmPeriode::query()->where('tahun', 2026)->where('bulan', 6)->firstOrFail();
        $this->assertSame(StatusPeriodeSpm::Terbuka, $periode->status);

        $service->upsertCapaianBulanan(2026, 6, [
            [
                'indikator_id' => $indikator1->id,
                'jumlah_dilayani' => 60,
                'kendala' => 'Sudah membaik',
                'rencana_tindak_lanjut' => 'Pertahankan jadwal kunjungan',
            ],
            [
                'indikator_id' => $indikator2->id,
                'jumlah_dilayani' => 25,
                'kendala' => null,
                'rencana_tindak_lanjut' => null,
            ],
        ], $actor2);

        $firstRecord->refresh();
        $this->assertSame(60, $firstRecord->jumlah_dilayani);
        $this->assertSame('Sudah membaik', $firstRecord->kendala);
        $this->assertSame('Pertahankan jadwal kunjungan', $firstRecord->rencana_tindak_lanjut);
        $this->assertSame($actor1->id, $firstRecord->diinput_oleh);
        $this->assertSame($actor2->id, $firstRecord->diubah_oleh);

        $secondRecord = SpmCapaianBulanan::query()
            ->where('indikator_id', $indikator2->id)
            ->where('tahun', 2026)
            ->where('bulan', 6)
            ->firstOrFail();

        $this->assertSame(25, $secondRecord->jumlah_dilayani);
        $this->assertSame($actor2->id, $secondRecord->diinput_oleh);
        $this->assertSame($actor2->id, $secondRecord->diubah_oleh);
    }

    public function test_rejects_upsert_capaian_when_period_is_locked(): void
    {
        $indikator = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'urutan' => 1]);
        $actor1 = User::factory()->create();
        $actor2 = User::factory()->create();

        $service = app(SpmCapaianService::class);

        $service->upsertCapaianBulanan(2026, 6, [
            [
                'indikator_id' => $indikator->id,
                'jumlah_dilayani' => 40,
                'kendala' => 'Kendala awal',
                'rencana_tindak_lanjut' => 'RTL awal',
            ],
        ], $actor1);

        Carbon::setTestNow(Carbon::create(2026, 6, 30, 14, 30, 0, 'Asia/Jakarta'));

        try {
            $lockedPeriode = $service->lockPeriode(2026, 6, $actor1, 'Rekap bulanan sudah diverifikasi');
        } finally {
            Carbon::setTestNow();
        }

        $freshPeriode = SpmPeriode::query()
            ->where('tahun', 2026)
            ->where('bulan', 6)
            ->firstOrFail();

        $this->assertSame(StatusPeriodeSpm::Terkunci, $lockedPeriode->status);
        $this->assertTrue($lockedPeriode->isLocked());
        $this->assertSame($actor1->id, $lockedPeriode->dikunci_oleh);
        $this->assertNotNull($lockedPeriode->dikunci_pada);
        $this->assertSame('2026-06-30 07:30:00', $freshPeriode->getRawOriginal('dikunci_pada'));
        $this->assertSame('2026-06-30 14:30:00', $freshPeriode->dikunci_pada?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
        $this->assertSame('Rekap bulanan sudah diverifikasi', $lockedPeriode->catatan_kunci);

        try {
            $service->upsertCapaianBulanan(2026, 6, [
                [
                    'indikator_id' => $indikator->id,
                    'jumlah_dilayani' => 99,
                    'kendala' => 'Seharusnya ditolak',
                    'rencana_tindak_lanjut' => 'Seharusnya ditolak',
                ],
            ], $actor2);

            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('periode', $exception->errors());
        }

        $record = SpmCapaianBulanan::query()
            ->where('indikator_id', $indikator->id)
            ->where('tahun', 2026)
            ->where('bulan', 6)
            ->firstOrFail();

        $this->assertSame(40, $record->jumlah_dilayani);
        $this->assertSame('Kendala awal', $record->kendala);
        $this->assertSame('RTL awal', $record->rencana_tindak_lanjut);
        $this->assertSame($actor1->id, $record->diinput_oleh);
        $this->assertSame($actor1->id, $record->diubah_oleh);
    }

    public function test_unlock_period_allows_subsequent_capaian_updates(): void
    {
        $indikator = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'urutan' => 1]);
        $actor1 = User::factory()->create();
        $actor2 = User::factory()->create();

        $service = app(SpmCapaianService::class);
        $service->lockPeriode(2026, 6, $actor1, 'Dikunci sementara');

        $unlockedPeriode = $service->unlockPeriode(2026, 6, $actor2, 'Dibuka untuk revisi angka');

        $this->assertSame(StatusPeriodeSpm::Terbuka, $unlockedPeriode->status);
        $this->assertFalse($unlockedPeriode->isLocked());
        $this->assertNull($unlockedPeriode->dikunci_oleh);
        $this->assertNull($unlockedPeriode->dikunci_pada);
        $this->assertSame('Dibuka untuk revisi angka', $unlockedPeriode->catatan_kunci);

        $service->upsertCapaianBulanan(2026, 6, [
            [
                'indikator_id' => $indikator->id,
                'jumlah_dilayani' => 75,
                'kendala' => 'Revisi selesai',
                'rencana_tindak_lanjut' => 'Monitoring rutin',
            ],
        ], $actor2);

        $record = SpmCapaianBulanan::query()
            ->where('indikator_id', $indikator->id)
            ->where('tahun', 2026)
            ->where('bulan', 6)
            ->firstOrFail();

        $this->assertSame(75, $record->jumlah_dilayani);
        $this->assertSame($actor2->id, $record->diinput_oleh);
        $this->assertSame($actor2->id, $record->diubah_oleh);
    }

    public function test_copy_target_from_previous_year_respects_overwrite_flag(): void
    {
        $indikatorA = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'urutan' => 1]);
        $indikatorB = SpmIndikator::factory()->create(['kode' => 'SPM-02', 'urutan' => 2]);
        $actor1 = User::factory()->create();
        $actor2 = User::factory()->create();

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikatorA->id,
            'tahun' => 2025,
            'jumlah_sasaran' => 300,
            'catatan' => 'Sasaran 2025 A',
            'created_by' => $actor1->id,
            'updated_by' => $actor1->id,
        ]);
        SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikatorB->id,
            'tahun' => 2025,
            'jumlah_sasaran' => 500,
            'catatan' => 'Sasaran 2025 B',
            'created_by' => $actor1->id,
            'updated_by' => $actor1->id,
        ]);

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $indikatorA->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 350,
            'catatan' => 'Sasaran existing 2026 A',
            'created_by' => $actor1->id,
            'updated_by' => $actor1->id,
        ]);

        $service = app(SpmCapaianService::class);

        $copiedWithoutOverwrite = $service->copyTargetFromYear(2025, 2026, false, $actor2);
        $this->assertSame(1, $copiedWithoutOverwrite);

        $target2026A = SpmTargetTahunan::query()
            ->where('indikator_id', $indikatorA->id)
            ->where('tahun', 2026)
            ->firstOrFail();
        $this->assertSame(350, $target2026A->jumlah_sasaran);
        $this->assertSame('Sasaran existing 2026 A', $target2026A->catatan);
        $this->assertSame($actor1->id, $target2026A->created_by);
        $this->assertSame($actor1->id, $target2026A->updated_by);

        $target2026B = SpmTargetTahunan::query()
            ->where('indikator_id', $indikatorB->id)
            ->where('tahun', 2026)
            ->firstOrFail();
        $this->assertSame(500, $target2026B->jumlah_sasaran);
        $this->assertSame('Sasaran 2025 B', $target2026B->catatan);
        $this->assertSame($actor2->id, $target2026B->created_by);
        $this->assertSame($actor2->id, $target2026B->updated_by);

        $copiedWithOverwrite = $service->copyTargetFromYear(2025, 2026, true, $actor2);
        $this->assertSame(2, $copiedWithOverwrite);

        $target2026A->refresh();
        $this->assertSame(300, $target2026A->jumlah_sasaran);
        $this->assertSame('Sasaran 2025 A', $target2026A->catatan);
        $this->assertSame($actor1->id, $target2026A->created_by);
        $this->assertSame($actor2->id, $target2026A->updated_by);
    }

    public function test_upsert_target_tahunan_preserves_created_by_on_update_and_updates_updated_by(): void
    {
        $indikator = SpmIndikator::factory()->create(['kode' => 'SPM-01', 'urutan' => 1]);
        $actor1 = User::factory()->create();
        $actor2 = User::factory()->create();

        $service = app(SpmCapaianService::class);

        $service->upsertTargetTahunan(2026, [
            [
                'indikator_id' => $indikator->id,
                'jumlah_sasaran' => 420,
                'catatan' => 'Target awal tahun',
            ],
        ], $actor1);

        $target = SpmTargetTahunan::query()
            ->where('indikator_id', $indikator->id)
            ->where('tahun', 2026)
            ->firstOrFail();

        $this->assertSame(420, $target->jumlah_sasaran);
        $this->assertSame('Target awal tahun', $target->catatan);
        $this->assertSame($actor1->id, $target->created_by);
        $this->assertSame($actor1->id, $target->updated_by);

        $service->upsertTargetTahunan(2026, [
            [
                'indikator_id' => $indikator->id,
                'jumlah_sasaran' => 480,
                'catatan' => 'Penyesuaian proyeksi penduduk',
            ],
        ], $actor2);

        $target->refresh();
        $this->assertSame(480, $target->jumlah_sasaran);
        $this->assertSame('Penyesuaian proyeksi penduduk', $target->catatan);
        $this->assertSame($actor1->id, $target->created_by);
        $this->assertSame($actor2->id, $target->updated_by);
    }
}
