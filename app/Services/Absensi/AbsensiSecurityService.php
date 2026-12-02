<?php

namespace App\Services\Absensi;

use App\Enums\Absensi\TingkatAnomali;
use App\Enums\Absensi\TipeEventAudit;
use App\Models\Absensi;
use App\Models\AbsensiAuditLog;
use App\Models\AbsensiPengaturan;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

class AbsensiSecurityService
{
    /**
     * Derive a stable SHA-256 device fingerprint from client device ID, user agent, and IP.
     */
    public function resolveDeviceHash(Request $request, ?string $clientDeviceId): string
    {
        $normalizedDeviceId = filled($clientDeviceId) ? trim((string) $clientDeviceId) : '';

        if ($normalizedDeviceId !== '') {
            return hash('sha256', 'device:'.$normalizedDeviceId);
        }

        $userAgent = (string) $request->userAgent();
        $ip = (string) $request->ip();

        return hash('sha256', "fallback:{$userAgent}|{$ip}");
    }

    /**
     * Validate GPS accuracy against manipulation signals and configured threshold.
     *
     * @return array{valid: bool, message: ?string}
     */
    public function validateGpsAccuracy(?float $accuracy, AbsensiPengaturan $pengaturan): array
    {
        if ($accuracy !== null && $accuracy <= 0.0) {
            return [
                'valid' => false,
                'message' => 'Akurasi GPS tidak valid (<= 0 meter), terindikasi manipulasi lokasi.',
            ];
        }

        if ($pengaturan->maks_akurasi_gps_meter !== null) {
            if ($accuracy === null) {
                return [
                    'valid' => false,
                    'message' => 'Data akurasi GPS wajib tersedia sesuai pengaturan keamanan.',
                ];
            }

            if ($accuracy > $pengaturan->maks_akurasi_gps_meter) {
                $rounded = (int) round($accuracy);

                return [
                    'valid' => false,
                    'message' => "Akurasi GPS terlalu rendah (± {$rounded}m, maksimal {$pengaturan->maks_akurasi_gps_meter}m). Pastikan sinyal GPS aktif di area terbuka.",
                ];
            }
        }

        return [
            'valid' => true,
            'message' => null,
        ];
    }

    /**
     * Verify whether the request IP matches the configured office IP / CIDR allowlist.
     */
    public function validateOfficeIp(string $ip, AbsensiPengaturan $pengaturan): bool
    {
        if (! $pengaturan->wajib_wifi_kantor) {
            return true;
        }

        $allowedIps = $pengaturan->parsedAllowedIps();
        if ($allowedIps === []) {
            return false;
        }

        return IpUtils::checkIp($ip, $allowedIps);
    }

    /**
     * Check if another user has already used the same device hash on the given date.
     */
    public function detectMultiAccountDevice(string $deviceHash, string $userId, string $tanggal): ?Absensi
    {
        return Absensi::query()
            ->whereDate('tanggal', $tanggal)
            ->where('user_id', '!=', $userId)
            ->where(function ($query) use ($deviceHash): void {
                $query->where('device_hash_masuk', $deviceHash)
                    ->orWhere('device_hash_keluar', $deviceHash);
            })
            ->with(['user:id,name', 'pegawai:id,user_id,nama'])
            ->first();
    }

    /**
     * Persist an attendance security or operational audit event.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public function recordAudit(
        TipeEventAudit $tipeEvent,
        TingkatAnomali $tingkat,
        string $deskripsi,
        ?string $userId = null,
        ?string $pegawaiId = null,
        ?string $absensiId = null,
        ?string $actorUserId = null,
        ?Request $request = null,
        ?string $deviceHash = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?float $akurasiGps = null,
        ?array $metadata = null,
    ): AbsensiAuditLog {
        return AbsensiAuditLog::create([
            'user_id' => $userId,
            'pegawai_id' => $pegawaiId,
            'absensi_id' => $absensiId,
            'actor_user_id' => $actorUserId,
            'tipe_event' => $tipeEvent,
            'tingkat' => $tingkat,
            'deskripsi' => $deskripsi,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? substr((string) $request->userAgent(), 0, 255) : null,
            'device_hash' => $deviceHash,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'akurasi_gps' => $akurasiGps,
            'metadata' => $metadata,
        ]);
    }
}
