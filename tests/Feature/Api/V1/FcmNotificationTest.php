<?php

namespace Tests\Feature\Api\V1;

use App\Enums\Absensi\JenisPengajuanAbsensi;
use App\Enums\Absensi\StatusPengajuanAbsensi;
use App\Listeners\PruneInvalidFcmToken;
use App\Models\Absensi;
use App\Models\AbsensiPengajuan;
use App\Models\Master\Pegawai;
use App\Models\Role;
use App\Models\User;
use App\Models\UserFcmToken;
use App\Notifications\PengingatPresensiNotification;
use App\Notifications\StatusPengajuanNotification;
use App\Services\Absensi\AbsensiPengajuanService;
use Database\Seeders\RoleSeeders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\MessageTarget;
use Kreait\Firebase\Messaging\SendReport;
use NotificationChannels\Fcm\FcmChannel;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class FcmNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createPegawaiUser(string $username = 'pegawai.fcm', ?string $shiftTim = null): User
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', 'pegawai')->firstOrFail();

        $user = User::factory()->create([
            'username' => $username,
            'role_id' => $role->id,
        ]);

        Pegawai::query()->create([
            'user_id' => $user->id,
            'nama' => "Pegawai {$username}",
            'shift_tim' => $shiftTim,
        ]);

        return $user;
    }

    public function test_fcm_token_endpoint_requires_authentication_and_validates_payload(): void
    {
        $this->postJson('/api/v1/auth/fcm-token', [
            'fcm_token' => 'token-unauthenticated',
        ])->assertUnauthorized();

        $user = $this->createPegawaiUser();
        $bearer = $user->createToken('android-device')->plainTextToken;

        $this->withToken($bearer)
            ->postJson('/api/v1/auth/fcm-token', [
                'fcm_token' => '',
                'platform' => 'windows',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fcm_token', 'platform']);
    }

    public function test_authenticated_user_can_store_and_refresh_fcm_token(): void
    {
        $user = $this->createPegawaiUser();
        $bearer = $user->createToken('android-pixel')->plainTextToken;

        $this->withToken($bearer)
            ->postJson('/api/v1/auth/fcm-token', [
                'fcm_token' => 'fcm-device-token-001',
                'platform' => 'android',
            ])
            ->assertOk()
            ->assertExactJson([
                'message' => 'FCM token berhasil disimpan.',
            ]);

        $this->assertDatabaseHas('user_fcm_tokens', [
            'user_id' => $user->id,
            'token' => 'fcm-device-token-001',
            'platform' => 'android',
        ]);

        $this->assertSame(['fcm-device-token-001'], $user->routeNotificationForFcm());

        // Refreshing the same token updates rather than duplicating
        $this->withToken($bearer)
            ->postJson('/api/v1/auth/fcm-token', [
                'fcm_token' => 'fcm-device-token-001',
                'platform' => 'ios',
            ])
            ->assertOk();

        $this->assertDatabaseCount('user_fcm_tokens', 1);
        $this->assertDatabaseHas('user_fcm_tokens', [
            'user_id' => $user->id,
            'token' => 'fcm-device-token-001',
            'platform' => 'ios',
        ]);
    }

    public function test_logout_deletes_only_current_device_fcm_token_and_logout_all_deletes_all(): void
    {
        $user = $this->createPegawaiUser();

        $deviceOneBearer = $user->createToken('device-1')->plainTextToken;
        $deviceTwoBearer = $user->createToken('device-2')->plainTextToken;

        $this->withToken($deviceOneBearer)
            ->postJson('/api/v1/auth/fcm-token', ['fcm_token' => 'fcm-token-device-1'])
            ->assertOk();

        Auth::forgetGuards();

        $this->withToken($deviceTwoBearer)
            ->postJson('/api/v1/auth/fcm-token', ['fcm_token' => 'fcm-token-device-2'])
            ->assertOk();

        $this->assertDatabaseCount('user_fcm_tokens', 2);

        // Logout device 1 -> only device 1's FCM token removed
        Auth::forgetGuards();

        $this->withToken($deviceOneBearer)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseMissing('user_fcm_tokens', ['token' => 'fcm-token-device-1']);
        $this->assertDatabaseHas('user_fcm_tokens', ['token' => 'fcm-token-device-2']);

        // Add another token then logout-all -> all tokens removed
        UserFcmToken::query()->create([
            'user_id' => $user->id,
            'token' => 'fcm-token-device-3',
            'platform' => 'android',
        ]);

        Auth::forgetGuards();

        $this->withToken($deviceTwoBearer)
            ->postJson('/api/v1/auth/logout-all')
            ->assertOk();

        $this->assertDatabaseCount('user_fcm_tokens', 0);
    }

    public function test_pengingat_presensi_notification_builds_expected_flutter_fcm_payload(): void
    {
        $user = $this->createPegawaiUser();

        $masukPayload = (new PengingatPresensiNotification('presensi_masuk'))
            ->toFcm($user)
            ->toArray();

        $this->assertSame('Waktunya Presensi Masuk', $masukPayload['notification']['title']);
        $this->assertSame('presensi_masuk', $masukPayload['data']['type']);
        $this->assertSame('/presensi/masuk', $masukPayload['data']['route']);
        $this->assertSame('high', $masukPayload['android']['priority']);
        $this->assertSame('presensi_reminder_channel', $masukPayload['android']['notification']['channel_id']);

        $keluarPayload = (new PengingatPresensiNotification('presensi_keluar'))
            ->toFcm($user)
            ->toArray();

        $this->assertSame('Waktunya Presensi Pulang', $keluarPayload['notification']['title']);
        $this->assertSame('presensi_keluar', $keluarPayload['data']['type']);
        $this->assertSame('/presensi/keluar', $keluarPayload['data']['route']);
        $this->assertSame('presensi_reminder_channel', $keluarPayload['android']['notification']['channel_id']);
    }

    public function test_approving_and_rejecting_pengajuan_dispatches_fcm_notification_with_deep_link(): void
    {
        Notification::fake();

        $user = $this->createPegawaiUser('pegawai.pengajuan.fcm');
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $admin = User::factory()->create([
            'username' => 'admin.approver.fcm',
            'role_id' => $adminRole->id,
        ]);

        UserFcmToken::query()->create([
            'user_id' => $user->id,
            'token' => 'fcm-token-pengajuan',
            'platform' => 'android',
        ]);

        $pengajuanApprove = AbsensiPengajuan::query()->create([
            'user_id' => $user->id,
            'pegawai_id' => $user->pegawai->id,
            'jenis' => JenisPengajuanAbsensi::Izin,
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-10',
            'alasan' => 'Keperluan keluarga',
            'status' => StatusPengajuanAbsensi::Menunggu,
        ]);

        $service = app(AbsensiPengajuanService::class);
        $approved = $service->approve($pengajuanApprove, $admin, 'Disetujui sesuai prosedur');

        Notification::assertSentTo(
            $user,
            StatusPengajuanNotification::class,
            function (StatusPengajuanNotification $notification) use ($user, $approved): bool {
                $payload = $notification->toFcm($user)->toArray();

                return $payload['data']['type'] === 'pengajuan_status'
                    && $payload['data']['pengajuan_id'] === (string) $approved->id
                    && $payload['data']['route'] === '/pengajuan/'.$approved->id
                    && $payload['android']['notification']['channel_id'] === 'presensi_reminder_channel'
                    && str_contains($payload['notification']['title'], 'Disetujui');
            },
        );

        $pengajuanReject = AbsensiPengajuan::query()->create([
            'user_id' => $user->id,
            'pegawai_id' => $user->pegawai->id,
            'jenis' => JenisPengajuanAbsensi::Cuti,
            'tanggal_mulai' => '2026-12-11',
            'tanggal_selesai' => '2026-12-11',
            'alasan' => 'Cuti tahunan',
            'status' => StatusPengajuanAbsensi::Menunggu,
        ]);

        $service->reject($pengajuanReject, $admin, 'Jadwal pelayanan padat');

        Notification::assertSentToTimes($user, StatusPengajuanNotification::class, 2);
    }

    public function test_reminder_command_notifies_only_eligible_employees_on_working_day(): void
    {
        Notification::fake();

        // Monday 2026-12-07 07:15 WIB (working day)
        Carbon::setTestNow(Carbon::parse('2026-12-07 07:15:00', 'Asia/Jakarta'));

        $belumAbsen = $this->createPegawaiUser('user.belum.absen');
        $sudahMasuk = $this->createPegawaiUser('user.sudah.masuk');
        $sedangIzin = $this->createPegawaiUser('user.sedang.izin');

        foreach ([$belumAbsen, $sudahMasuk, $sedangIzin] as $idx => $u) {
            UserFcmToken::query()->create([
                'user_id' => $u->id,
                'token' => "fcm-reminder-{$idx}",
                'platform' => 'android',
            ]);
        }

        Absensi::query()->create([
            'user_id' => $sudahMasuk->id,
            'pegawai_id' => $sudahMasuk->pegawai->id,
            'tanggal' => '2026-12-07',
            'jam_masuk' => '07:10:00',
            'status' => 'Hadir',
        ]);

        Absensi::query()->create([
            'user_id' => $sedangIzin->id,
            'pegawai_id' => $sedangIzin->pegawai->id,
            'tanggal' => '2026-12-07',
            'status' => 'Izin',
        ]);

        $this->artisan('absensi:send-reminders', ['tipe' => 'presensi_masuk'])
            ->assertSuccessful();

        Notification::assertSentTo($belumAbsen, PengingatPresensiNotification::class);
        Notification::assertNotSentTo($sudahMasuk, PengingatPresensiNotification::class);
        Notification::assertNotSentTo($sedangIzin, PengingatPresensiNotification::class);

        // Now test presensi_keluar -> only $sudahMasuk (checked in, not checked out) should be notified
        Notification::fake();

        $this->artisan('absensi:send-reminders', ['tipe' => 'presensi_keluar'])
            ->assertSuccessful();

        Notification::assertSentTo($sudahMasuk, PengingatPresensiNotification::class);
        Notification::assertNotSentTo($belumAbsen, PengingatPresensiNotification::class);
        Notification::assertNotSentTo($sedangIzin, PengingatPresensiNotification::class);

        Carbon::setTestNow();
    }

    public function test_prune_invalid_fcm_token_listener_deletes_unregistered_token(): void
    {
        $user = $this->createPegawaiUser('user.prune.fcm');

        UserFcmToken::query()->create([
            'user_id' => $user->id,
            'token' => 'expired-token-xyz',
            'platform' => 'android',
        ]);

        UserFcmToken::query()->create([
            'user_id' => $user->id,
            'token' => 'valid-token-abc',
            'platform' => 'android',
        ]);

        $target = MessageTarget::with(MessageTarget::TOKEN, 'expired-token-xyz');
        $report = SendReport::failure($target, new NotFound('Requested entity was not found.'));

        $event = new NotificationFailed(
            $user,
            new PengingatPresensiNotification('presensi_masuk'),
            FcmChannel::class,
            ['report' => $report],
        );

        app(PruneInvalidFcmToken::class)->handle($event);

        $this->assertDatabaseMissing('user_fcm_tokens', ['token' => 'expired-token-xyz']);
        $this->assertDatabaseHas('user_fcm_tokens', ['token' => 'valid-token-abc']);
    }

    #[TestWith(['admin', 'admin.absensi'])]
    #[TestWith(['kapus', 'kepala-puskesmas.absensi'])]
    #[TestWith(['kepala_tu', 'kepala-tu.absensi'])]
    public function test_admin_kapus_and_kepala_tu_can_send_presensi_notifications_via_web_and_api(
        string $roleSlug,
        string $routePrefix,
    ): void {
        Notification::fake();

        $this->seed(RoleSeeders::class);
        $actorRole = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $actor = User::factory()->create([
            'username' => "{$roleSlug}.notif.sender",
            'role_id' => $actorRole->id,
        ]);

        $targetOne = $this->createPegawaiUser("{$roleSlug}.target.one");
        $targetTwo = $this->createPegawaiUser("{$roleSlug}.target.two");

        UserFcmToken::query()->create([
            'user_id' => $targetOne->id,
            'token' => "fcm-{$roleSlug}-1",
            'platform' => 'android',
        ]);
        UserFcmToken::query()->create([
            'user_id' => $targetTwo->id,
            'token' => "fcm-{$roleSlug}-2",
            'platform' => 'android',
        ]);

        // Web page accessible
        $this->actingAs($actor)
            ->get(route("{$routePrefix}.notifikasi.index"))
            ->assertOk()
            ->assertSee('Kirim Notifikasi Presensi Mobile');

        // Send via web to selected user with custom title & body
        $this->actingAs($actor)
            ->from(route("{$routePrefix}.notifikasi.index"))
            ->post(route("{$routePrefix}.notifikasi.send"), [
                'target' => 'terpilih',
                'user_ids' => [$targetOne->id],
                'tipe' => 'presensi_masuk',
                'judul' => 'Apel Pagi PKM Merdeka',
                'pesan' => 'Harap segera presensi masuk sebelum apel dimulai.',
            ])
            ->assertRedirect(route("{$routePrefix}.notifikasi.index"))
            ->assertSessionHas('success');

        Notification::assertSentTo(
            $targetOne,
            PengingatPresensiNotification::class,
            function (PengingatPresensiNotification $notification) use ($targetOne): bool {
                $payload = $notification->toFcm($targetOne)->toArray();

                return $payload['notification']['title'] === 'Apel Pagi PKM Merdeka'
                    && $payload['notification']['body'] === 'Harap segera presensi masuk sebelum apel dimulai.'
                    && $payload['data']['route'] === '/presensi/masuk';
            },
        );
        Notification::assertNotSentTo($targetTwo, PengingatPresensiNotification::class);

        // Send via API to all mobile users
        Notification::fake();
        $bearer = $actor->createToken('mobile-leader')->plainTextToken;

        $this->withToken($bearer)
            ->postJson('/api/v1/absensi/notifikasi/kirim', [
                'target' => 'semua',
                'tipe' => 'presensi_keluar',
            ])
            ->assertOk()
            ->assertJsonPath('data.sent_count', 2);

        Notification::assertSentTo($targetOne, PengingatPresensiNotification::class);
        Notification::assertSentTo($targetTwo, PengingatPresensiNotification::class);
    }

    #[TestWith(['pegawai'])]
    #[TestWith(['programmer'])]
    public function test_non_privileged_roles_cannot_send_presensi_notifications(string $roleSlug): void
    {
        $this->seed(RoleSeeders::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create([
            'username' => "{$roleSlug}.notif.blocked",
            'role_id' => $role->id,
        ]);

        $this->actingAs($user)
            ->get(route('absensi.notifikasi.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('absensi.notifikasi.send'), [
                'target' => 'semua',
                'tipe' => 'presensi_masuk',
            ])
            ->assertForbidden();

        $bearer = $user->createToken('mobile-blocked')->plainTextToken;

        $this->withToken($bearer)
            ->postJson('/api/v1/absensi/notifikasi/kirim', [
                'target' => 'semua',
                'tipe' => 'presensi_masuk',
            ])
            ->assertForbidden();
    }
}
