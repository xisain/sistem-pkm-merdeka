<?php

namespace Tests\Feature\Spm;

use App\Enums\Spm\StatusPeriodeSpm;
use App\Models\Role;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmPeriode;
use App\Models\Spm\SpmTargetTahunan;
use App\Models\User;
use Database\Seeders\RoleSeeders;
use Database\Seeders\SpmSeeder;
use Database\Seeders\UnitSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpmCapaianControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleSlug): User
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'name' => "User {$roleSlug}",
            'role_id' => $role->id,
        ]);
    }

    #[TestWith(['admin', 'admin.spm'])]
    #[TestWith(['kapus', 'kepala-puskesmas.spm'])]
    #[TestWith(['kepala_tu', 'kepala-tu.spm'])]
    public function test_authorized_roles_can_open_capaian_index_and_save_monthly_capaian_with_kendala_and_rtl(
        string $roleSlug,
        string $routePrefix,
    ): void {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $user = $this->createUserWithRole($roleSlug);

        // 2027-01-01 01:30 WIB is 2026-12-31 18:30 UTC: verifies Asia/Jakarta default year & month.
        Carbon::setTestNow(Carbon::create(2027, 1, 1, 1, 30, 0, 'Asia/Jakarta'));

        try {
            $defaultResponse = $this->actingAs($user)->get(route("{$routePrefix}.capaian.index"));
        } finally {
            Carbon::setTestNow();
        }

        $defaultResponse->assertOk();
        $defaultResponse->assertViewIs('spm.capaian.index');
        $defaultResponse->assertViewHas('tahun', 2027);
        $defaultResponse->assertViewHas('bulan', 1);

        $indikatorList = SpmIndikator::query()
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get();

        $this->assertCount(12, $indikatorList);

        $spm01 = $indikatorList->firstWhere('kode', 'SPM-01');
        $this->assertNotNull($spm01);

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 200,
        ]);

        // Prior month achievement (bulan < 6) should be included in ytd_sebelumnya
        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 5,
            'jumlah_dilayani' => 35,
            'diinput_oleh' => $user->id,
            'diubah_oleh' => $user->id,
        ]);

        $filteredResponse = $this->actingAs($user)->get(route("{$routePrefix}.capaian.index", [
            'tahun' => 2026,
            'bulan' => 6,
        ]));

        $filteredResponse->assertOk();
        $filteredResponse->assertViewIs('spm.capaian.index');
        $filteredResponse->assertViewHas('tahun', 2026);
        $filteredResponse->assertViewHas('bulan', 6);
        $filteredResponse->assertSeeText('Periode Terbuka');
        $filteredResponse->assertSeeText('SPM-01');
        $filteredResponse->assertSeeText('SPM-12');

        $payload = $indikatorList->values()->map(function (SpmIndikator $indikator, int $index): array {
            return [
                'indikator_id' => $indikator->id,
                'jumlah_dilayani' => 15 + ($index * 2),
                'kendala' => $index === 0 ? 'Kunjungan ibu hamil K6 terhambat cuaca' : null,
                'rencana_tindak_lanjut' => $index === 0 ? 'Penjadwalan ulang kunjungan rumah bidan desa' : null,
            ];
        })->all();

        $saveResponse = $this->actingAs($user)
            ->from(route("{$routePrefix}.capaian.index", ['tahun' => 2026, 'bulan' => 6]))
            ->put(route("{$routePrefix}.capaian.upsert"), [
                'tahun' => 2026,
                'bulan' => 6,
                'items' => $payload,
            ]);

        $saveResponse->assertRedirect(route("{$routePrefix}.capaian.index", [
            'tahun' => 2026,
            'bulan' => 6,
        ]));
        $saveResponse->assertSessionHas('success');

        $savedSpm01 = SpmCapaianBulanan::query()
            ->where('indikator_id', $spm01->id)
            ->where('tahun', 2026)
            ->where('bulan', 6)
            ->firstOrFail();

        $this->assertSame(15, $savedSpm01->jumlah_dilayani);
        $this->assertSame('Kunjungan ibu hamil K6 terhambat cuaca', $savedSpm01->kendala);
        $this->assertSame('Penjadwalan ulang kunjungan rumah bidan desa', $savedSpm01->rencana_tindak_lanjut);
        $this->assertSame($user->id, $savedSpm01->diinput_oleh);
        $this->assertSame($user->id, $savedSpm01->diubah_oleh);
    }

    public function test_saving_jumlah_dilayani_exceeding_annual_target_is_accepted_cleanly(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $kepalaTu = $this->createUserWithRole('kepala_tu');

        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();

        SpmTargetTahunan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'jumlah_sasaran' => 100,
        ]);

        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 5,
            'jumlah_dilayani' => 40,
            'diinput_oleh' => $kepalaTu->id,
            'diubah_oleh' => $kepalaTu->id,
        ]);

        $response = $this->actingAs($kepalaTu)
            ->from(route('kepala-tu.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]))
            ->put(route('kepala-tu.spm.capaian.upsert'), [
                'tahun' => 2026,
                'bulan' => 6,
                'items' => [
                    [
                        'indikator_id' => $spm01->id,
                        'jumlah_dilayani' => 75,
                        'kendala' => 'Sasaran riil melebihi proyeksi awal',
                        'rencana_tindak_lanjut' => 'Catat sebagai kunjungan luar proyeksi tahunan',
                    ],
                ],
            ]);

        $response->assertRedirect(route('kepala-tu.spm.capaian.index', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));
        $response->assertSessionHas('success');

        $saved = SpmCapaianBulanan::query()
            ->where('indikator_id', $spm01->id)
            ->where('tahun', 2026)
            ->where('bulan', 6)
            ->firstOrFail();

        $this->assertSame(75, $saved->jumlah_dilayani);

        $viewResponse = $this->actingAs($kepalaTu)->get(route('kepala-tu.spm.capaian.index', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));

        $viewResponse->assertOk();
        $viewResponse->assertSeeText('115');
        $viewResponse->assertSeeText('115,00%');
    }

    public function test_locking_period_displays_jakarta_timestamp_and_blocks_direct_put_requests_until_unlocked(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $kapus = $this->createUserWithRole('kapus');
        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();

        SpmCapaianBulanan::factory()->create([
            'indikator_id' => $spm01->id,
            'tahun' => 2026,
            'bulan' => 6,
            'jumlah_dilayani' => 28,
            'kendala' => 'Kendala awal sebelum dikunci',
            'rencana_tindak_lanjut' => 'RTL awal sebelum dikunci',
            'diinput_oleh' => $kapus->id,
            'diubah_oleh' => $kapus->id,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 6, 30, 14, 45, 0, 'Asia/Jakarta'));

        try {
            $lockResponse = $this->actingAs($kapus)
                ->from(route('kepala-puskesmas.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]))
                ->post(route('kepala-puskesmas.spm.periode.lock'), [
                    'tahun' => 2026,
                    'bulan' => 6,
                    'catatan_kunci' => 'Verifikasi akhir bulan Juni selesai',
                ]);
        } finally {
            Carbon::setTestNow();
        }

        $lockResponse->assertRedirect(route('kepala-puskesmas.spm.capaian.index', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));
        $lockResponse->assertSessionHas('success');

        $periode = SpmPeriode::query()
            ->where('tahun', 2026)
            ->where('bulan', 6)
            ->firstOrFail();

        $this->assertSame(StatusPeriodeSpm::Terkunci, $periode->status);
        $this->assertSame($kapus->id, $periode->dikunci_oleh);
        $this->assertNotNull($periode->dikunci_pada);

        $lockedPageResponse = $this->actingAs($kapus)->get(route('kepala-puskesmas.spm.capaian.index', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));

        $lockedPageResponse->assertOk();
        $lockedPageResponse->assertSeeText('Periode Terkunci');
        $lockedPageResponse->assertSeeText($kapus->name);
        $lockedPageResponse->assertSeeText('30 Jun 2026 14:45 WIB');
        $lockedPageResponse->assertSeeText('Verifikasi akhir bulan Juni selesai');

        // Direct web PUT bypass attempt while locked
        $bypassWebResponse = $this->actingAs($kapus)
            ->from(route('kepala-puskesmas.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]))
            ->put(route('kepala-puskesmas.spm.capaian.upsert'), [
                'tahun' => 2026,
                'bulan' => 6,
                'items' => [
                    [
                        'indikator_id' => $spm01->id,
                        'jumlah_dilayani' => 999,
                        'kendala' => 'Bypass',
                        'rencana_tindak_lanjut' => 'Bypass',
                    ],
                ],
            ]);

        $bypassWebResponse->assertRedirect(route('kepala-puskesmas.spm.capaian.index', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));
        $bypassWebResponse->assertSessionHasErrors('periode');

        // Direct JSON PUT bypass attempt while locked
        $bypassJsonResponse = $this->actingAs($kapus)
            ->putJson(route('kepala-puskesmas.spm.capaian.upsert'), [
                'tahun' => 2026,
                'bulan' => 6,
                'items' => [
                    [
                        'indikator_id' => $spm01->id,
                        'jumlah_dilayani' => 999,
                    ],
                ],
            ]);

        $bypassJsonResponse->assertUnprocessable();
        $bypassJsonResponse->assertJsonValidationErrors(['periode']);

        $unchanged = SpmCapaianBulanan::query()
            ->where('indikator_id', $spm01->id)
            ->where('tahun', 2026)
            ->where('bulan', 6)
            ->firstOrFail();

        $this->assertSame(28, $unchanged->jumlah_dilayani);
        $this->assertSame('Kendala awal sebelum dikunci', $unchanged->kendala);
        $this->assertSame('RTL awal sebelum dikunci', $unchanged->rencana_tindak_lanjut);

        // Unlock period and verify PUT succeeds again
        $unlockResponse = $this->actingAs($kapus)
            ->from(route('kepala-puskesmas.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]))
            ->post(route('kepala-puskesmas.spm.periode.unlock'), [
                'tahun' => 2026,
                'bulan' => 6,
                'catatan_kunci' => 'Dibuka kembali untuk koreksi data',
            ]);

        $unlockResponse->assertRedirect(route('kepala-puskesmas.spm.capaian.index', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));
        $unlockResponse->assertSessionHas('success');

        $periode->refresh();
        $this->assertSame(StatusPeriodeSpm::Terbuka, $periode->status);
        $this->assertNull($periode->dikunci_oleh);
        $this->assertNull($periode->dikunci_pada);

        $updateAfterUnlock = $this->actingAs($kapus)
            ->from(route('kepala-puskesmas.spm.capaian.index', ['tahun' => 2026, 'bulan' => 6]))
            ->put(route('kepala-puskesmas.spm.capaian.upsert'), [
                'tahun' => 2026,
                'bulan' => 6,
                'items' => [
                    [
                        'indikator_id' => $spm01->id,
                        'jumlah_dilayani' => 42,
                        'kendala' => 'Sudah diperbaiki',
                        'rencana_tindak_lanjut' => 'Monitoring lanjutan',
                    ],
                ],
            ]);

        $updateAfterUnlock->assertRedirect(route('kepala-puskesmas.spm.capaian.index', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));
        $updateAfterUnlock->assertSessionHas('success');

        $unchanged->refresh();
        $this->assertSame(42, $unchanged->jumlah_dilayani);
        $this->assertSame('Sudah diperbaiki', $unchanged->kendala);
        $this->assertSame('Monitoring lanjutan', $unchanged->rencana_tindak_lanjut);
    }

    public function test_pegawai_receives_403_on_capaian_and_periode_routes(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);
        $pegawai = $this->createUserWithRole('pegawai');
        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();

        foreach (['pegawai.spm', 'spm'] as $prefix) {
            $this->actingAs($pegawai)
                ->get(route("{$prefix}.capaian.index"))
                ->assertForbidden();

            $this->actingAs($pegawai)
                ->put(route("{$prefix}.capaian.upsert"), [
                    'tahun' => 2026,
                    'bulan' => 6,
                    'items' => [
                        ['indikator_id' => $spm01->id, 'jumlah_dilayani' => 10],
                    ],
                ])
                ->assertForbidden();

            $this->actingAs($pegawai)
                ->post(route("{$prefix}.periode.lock"), [
                    'tahun' => 2026,
                    'bulan' => 6,
                ])
                ->assertForbidden();

            $this->actingAs($pegawai)
                ->post(route("{$prefix}.periode.unlock"), [
                    'tahun' => 2026,
                    'bulan' => 6,
                ])
                ->assertForbidden();
        }
    }

    public function test_capaian_index_displays_indonesian_empty_state_when_no_active_indicators_exist(): void
    {
        $admin = $this->createUserWithRole('admin');
        SpmIndikator::factory()->create(['is_active' => false]);

        $response = $this->actingAs($admin)->get(route('admin.spm.capaian.index', [
            'tahun' => 2026,
            'bulan' => 6,
        ]));

        $response->assertOk();
        $response->assertSeeText('Belum ada indikator SPM aktif');
    }

    public function test_capaian_index_uses_role_aware_default_view_mode_and_renders_hybrid_stepper(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);

        $programmer = $this->createUserWithRole('programmer');
        $kepalaTu = $this->createUserWithRole('kepala_tu');

        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();
        $spm01->update(['pj_user_id' => $programmer->id]);

        $programmerResponse = $this->actingAs($programmer)->get(route('programmer.spm.capaian.index'));
        $programmerResponse->assertOk();
        $programmerResponse->assertViewHas('defaultViewMode', 'guided');
        $programmerResponse->assertViewHas('hasExplicitPeriod', false);
        $programmerResponse->assertSeeText('Periode');
        $programmerResponse->assertSeeText('Capaian');
        $programmerResponse->assertSeeText('Bukti');
        $programmerResponse->assertSeeText('Review');
        $programmerResponse->assertSeeText('Mode Fokus (1/1)');
        $programmerResponse->assertSeeText('Tampilkan Semua');

        $kepalaTuResponse = $this->actingAs($kepalaTu)->get(route('kepala-tu.spm.capaian.index', [
            'tahun' => 2026,
            'bulan' => 6,
            'step' => 3,
        ]));
        $kepalaTuResponse->assertOk();
        $kepalaTuResponse->assertViewHas('defaultViewMode', 'table');
        $kepalaTuResponse->assertViewHas('hasExplicitPeriod', true);
        $kepalaTuResponse->assertViewHas('requestedStep', 3);
    }

    public function test_programmer_can_review_capaian_and_bukti_but_cannot_lock_or_unlock_periode(): void
    {
        $this->seed(UnitSeeders::class);
        $this->seed(SpmSeeder::class);

        $programmer = $this->createUserWithRole('programmer');
        $spm01 = SpmIndikator::query()->where('kode', 'SPM-01')->firstOrFail();
        $spm01->update(['pj_user_id' => $programmer->id]);

        $response = $this->actingAs($programmer)->get(route('programmer.spm.capaian.index', [
            'tahun' => 2026,
            'bulan' => 6,
            'step' => 4,
        ]));

        $response->assertOk();
        $response->assertViewHas('canLockPeriode', false);
        $response->assertSeeText('Tahap Pelaporan Selesai');
        $response->assertDontSeeText('Kunci Periode Pelaporan');
        $response->assertDontSeeText('Kunci Periode Sekarang');
        $response->assertDontSee(route('programmer.spm.periode.lock'), false);
        $response->assertDontSee(route('programmer.spm.periode.unlock'), false);

        foreach (['programmer.spm', 'spm'] as $prefix) {
            $this->actingAs($programmer)
                ->post(route("{$prefix}.periode.lock"), [
                    'tahun' => 2026,
                    'bulan' => 6,
                ])
                ->assertForbidden();

            $this->actingAs($programmer)
                ->post(route("{$prefix}.periode.unlock"), [
                    'tahun' => 2026,
                    'bulan' => 6,
                ])
                ->assertForbidden();
        }
    }
}
