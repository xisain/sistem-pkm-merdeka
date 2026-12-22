<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AppDownloadController extends Controller
{
    /**
     * Display the public attendance mobile app download page.
     */
    public function index(Request $request): View
    {
        $appConfig = config('services.presensi_app', []);
        $diskName = (string) ($appConfig['disk'] ?? 'public');
        $storagePath = trim((string) ($appConfig['storage_path'] ?? 'apk/presensi-pkm-merdeka.apk'), '/');

        $storageAvailable = false;
        $autoSize = null;
        $autoUpdatedAt = null;

        if ($storagePath !== '') {
            try {
                $disk = Storage::disk($diskName);
                if ($disk->exists($storagePath)) {
                    $storageAvailable = true;
                    $bytes = $disk->size($storagePath);
                    $autoSize = $this->formatBytes($bytes);
                    $timestamp = $disk->lastModified($storagePath);
                    $autoUpdatedAt = Carbon::createFromTimestamp($timestamp, 'Asia/Jakarta')
                        ->translatedFormat('d M Y, H:i').' WIB';
                }
            } catch (Throwable) {
                $storageAvailable = false;
            }
        }

        $externalUrl = filled($appConfig['download_url'] ?? null)
            ? (string) $appConfig['download_url']
            : null;

        $downloadUrl = $storageAvailable
            ? route('download-presensi.file')
            : $externalUrl;

        return view('download.presensi', [
            'downloadUrl' => $downloadUrl,
            'storageAvailable' => $storageAvailable,
            'storageDisk' => $diskName,
            'storagePath' => $storagePath,
            'version' => filled($appConfig['version'] ?? null) ? (string) $appConfig['version'] : null,
            'fileSize' => filled($appConfig['file_size'] ?? null) ? (string) $appConfig['file_size'] : $autoSize,
            'updatedAt' => filled($appConfig['updated_at'] ?? null) ? (string) $appConfig['updated_at'] : $autoUpdatedAt,
            'minAndroid' => (string) ($appConfig['min_android'] ?? 'Android 8.0+'),
            'detectedPlatform' => self::detectPlatformFromUserAgent((string) $request->userAgent()),
            'user' => $request->user()?->loadMissing('role'),
        ]);
    }

    /**
     * Stream the attendance APK file directly from configured Laravel storage.
     */
    public function download(): StreamedResponse
    {
        $appConfig = config('services.presensi_app', []);
        $diskName = (string) ($appConfig['disk'] ?? 'public');
        $storagePath = trim((string) ($appConfig['storage_path'] ?? 'apk/presensi-pkm-merdeka.apk'), '/');
        $downloadName = (string) ($appConfig['download_name'] ?? 'presensi-pkm-merdeka.apk');

        abort_if($storagePath === '', 404, 'File aplikasi belum dikonfigurasi.');

        $disk = Storage::disk($diskName);
        abort_unless($disk->exists($storagePath), 404, 'File APK presensi belum tersedia di storage.');

        return $disk->download($storagePath, $downloadName, [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    /**
     * Detect whether the visitor is on Android, iOS, Chrome website, or another desktop browser.
     */
    public static function detectPlatformFromUserAgent(string $userAgent): string
    {
        if (preg_match('/android/i', $userAgent) === 1) {
            return 'android';
        }

        if (preg_match('/iphone|ipad|ipod/i', $userAgent) === 1) {
            return 'ios';
        }

        if (preg_match('/chrome|crios/i', $userAgent) === 1 && preg_match('/edg|opr|opera/i', $userAgent) !== 1) {
            return 'chrome_web';
        }

        return 'desktop_web';
    }

    /**
     * Format file size in bytes into a readable MB/KB label.
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
