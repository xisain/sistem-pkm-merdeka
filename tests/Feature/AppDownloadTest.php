<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AppDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_public_app_download_page_with_placeholder_state(): void
    {
        Storage::fake('public');
        config([
            'services.presensi_app.disk' => 'public',
            'services.presensi_app.storage_path' => 'apk/presensi-pkm-merdeka.apk',
            'services.presensi_app.download_url' => null,
            'services.presensi_app.version' => null,
            'services.presensi_app.file_size' => null,
        ]);

        $response = $this->get(route('download-presensi.index'));

        $response->assertOk();
        $response->assertSeeText('Unduh Aplikasi Presensi PKM Merdeka');
        $response->assertSeeText('File APK Sedang Disiapkan');
        $response->assertSeeText('Masuk Web');

        $this->get(route('download-presensi.file'))->assertNotFound();
    }

    public function test_serves_apk_from_storage_and_auto_detects_file_size(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('apk/presensi-pkm-merdeka.apk', str_repeat('A', 2048));

        config([
            'services.presensi_app.disk' => 'public',
            'services.presensi_app.storage_path' => 'apk/presensi-pkm-merdeka.apk',
            'services.presensi_app.download_name' => 'presensi-pkm-merdeka.apk',
            'services.presensi_app.download_url' => null,
            'services.presensi_app.version' => 'v1.2.0',
            'services.presensi_app.file_size' => null,
            'services.presensi_app.updated_at' => null,
        ]);

        $response = $this->get(route('download-presensi.index'));

        $response->assertOk();
        $response->assertSee(route('download-presensi.file'), false);
        $response->assertSeeText('Unduh APK Presensi');
        $response->assertSeeText('v1.2.0');
        $response->assertSeeText('2 KB');

        $download = $this->get(route('download-presensi.file'));
        $download->assertOk();
        $download->assertHeader('content-type', 'application/vnd.android.package-archive');
        $download->assertDownload('presensi-pkm-merdeka.apk');
    }

    public function test_falls_back_to_external_download_url_when_storage_file_is_absent(): void
    {
        Storage::fake('public');
        config([
            'services.presensi_app.disk' => 'public',
            'services.presensi_app.storage_path' => 'apk/presensi-pkm-merdeka.apk',
            'services.presensi_app.download_url' => 'https://cdn.punyasain.my.id/puskesmas-merdeka/presensi-v1.0.0.apk',
            'services.presensi_app.version' => 'v1.0.0',
            'services.presensi_app.file_size' => '24 MB',
            'services.presensi_app.updated_at' => '22 Desember 2026',
        ]);

        $response = $this->get(route('download-presensi.index'));

        $response->assertOk();
        $response->assertSee('https://cdn.punyasain.my.id/puskesmas-merdeka/presensi-v1.0.0.apk', false);
        $response->assertSeeText('Unduh APK Presensi');
        $response->assertSeeText('v1.0.0');
        $response->assertSeeText('24 MB');
        $response->assertSeeText('22 Desember 2026');
    }

    public function test_authenticated_user_sees_dashboard_back_link_and_sidebar_menu(): void
    {
        Storage::fake('public');
        $role = Role::firstOrCreate(
            ['slug' => 'pegawai'],
            ['nama' => 'Pegawai', 'tugas' => 'Tugas Pegawai']
        );
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get(route('download-presensi.index'))
            ->assertOk()
            ->assertSeeText('Dashboard')
            ->assertSeeText('Buka Presensi Versi Web');

        $this->actingAs($user)
            ->get(route('pegawai.dashboard'))
            ->assertOk()
            ->assertSeeText('Unduh Aplikasi')
            ->assertSee(route('download-presensi.index'), false);

        $this->actingAs($user)
            ->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/126.0.0.0 Mobile Safari/537.36')
            ->get(route('pegawai.absensi.dashboard'))
            ->assertOk()
            ->assertSeeText('Aplikasi Presensi (APK) Sudah Tersedia')
            ->assertSee(route('download-presensi.index'), false);

        $this->actingAs($user)
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 Version/17.5 Mobile/15E148 Safari/604.1')
            ->get(route('pegawai.absensi.dashboard'))
            ->assertOk()
            ->assertDontSeeText('Aplikasi Presensi (APK) Sudah Tersedia');

        $this->actingAs($user)
            ->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36')
            ->get(route('pegawai.absensi.dashboard'))
            ->assertOk()
            ->assertDontSeeText('Aplikasi Presensi (APK) Sudah Tersedia');
    }

    public function test_login_page_displays_link_to_app_download(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSeeText('Unduh Aplikasi Presensi (Android)');
        $response->assertSee(route('download-presensi.index'), false);
    }

    public function test_detects_android_ios_and_chrome_web_platforms_from_user_agent(): void
    {
        Storage::fake('public');

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/126.0.0.0 Mobile Safari/537.36')
            ->get(route('download-presensi.index'))
            ->assertOk()
            ->assertViewHas('detectedPlatform', 'android');

        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 Version/17.5 Mobile/15E148 Safari/604.1')
            ->get(route('download-presensi.index'))
            ->assertOk()
            ->assertViewHas('detectedPlatform', 'ios');

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36')
            ->get(route('download-presensi.index'))
            ->assertOk()
            ->assertViewHas('detectedPlatform', 'chrome_web');

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:127.0) Gecko/20100101 Firefox/127.0')
            ->get(route('download-presensi.index'))
            ->assertOk()
            ->assertViewHas('detectedPlatform', 'desktop_web');
    }
}
