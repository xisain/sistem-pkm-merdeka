<?php

namespace App\Services\Absensi;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AbsensiSelfieService
{
    private const int MAX_BYTES = 2_097_152; // 2 MB

    /**
     * Validate and store a base64-encoded live selfie image on the private disk.
     */
    public function storeBase64Selfie(string $base64Data, string $userId, string $tanggal, string $tipe): string
    {
        $trimmed = trim($base64Data);

        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/is', $trimmed, $matches)) {
            throw new InvalidArgumentException('Format foto selfie tidak valid. Gunakan gambar JPEG, PNG, atau WebP.');
        }

        $declaredSubType = strtolower($matches[1]);
        $rawBase64 = preg_replace('/\s+/', '', $matches[2]) ?? '';
        $binary = base64_decode($rawBase64, true);

        if ($binary === false || $binary === '') {
            throw new InvalidArgumentException('Data foto selfie tidak dapat didekode.');
        }

        if (strlen($binary) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Ukuran foto selfie melebihi batas maksimal 2 MB.');
        }

        $imageInfo = @getimagesizefromstring($binary);
        if ($imageInfo === false) {
            throw new InvalidArgumentException('File foto selfie bukan gambar yang valid.');
        }

        $detectedMime = strtolower((string) ($imageInfo['mime'] ?? ''));
        $extension = match ($detectedMime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new InvalidArgumentException('Tipe gambar foto selfie tidak didukung.'),
        };

        $expectedMime = $declaredSubType === 'jpg' ? 'image/jpeg' : "image/{$declaredSubType}";
        if ($detectedMime !== $expectedMime) {
            throw new InvalidArgumentException('Format MIME foto selfie tidak sesuai dengan isi gambar.');
        }

        $safeTipe = $tipe === 'keluar' ? 'keluar' : 'masuk';
        $filename = "{$userId}-{$safeTipe}-".Str::uuid().'.'.$extension;
        $path = "absensi/selfie/{$tanggal}/{$filename}";

        Storage::disk('local')->put($path, $binary);

        return $path;
    }
}
