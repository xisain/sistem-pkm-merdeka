<?php

namespace App\Services\Absensi;

use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class AbsensiSelfieService
{
    private const int MAX_BYTES = 2_097_152; // 2 MB

    /**
     * Validate and decode a base64-encoded live selfie image.
     *
     * @return array{binary: string, extension: string, mime: string}
     */
    public function decodeBase64Selfie(string $base64Data): array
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

        return [
            'binary' => $binary,
            'extension' => $extension,
            'mime' => $detectedMime,
        ];
    }

    /**
     * Validate and decode an uploaded multipart selfie image.
     *
     * @return array{binary: string, extension: string, mime: string}
     */
    public function decodeUploadedSelfie(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('Upload foto selfie gagal diproses.');
        }

        $binary = $file->get();
        if ($binary === false || $binary === '') {
            throw new InvalidArgumentException('Data foto selfie tidak dapat dibaca.');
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

        return [
            'binary' => $binary,
            'extension' => $extension,
            'mime' => $detectedMime,
        ];
    }

    /**
     * Store a decoded selfie image on the configured storage disk under foto_selfie/<Y>/<m>/<d>/<id_absensi>/{masuk|keluar}.<ext>.
     *
     * @param  array{binary: string, extension: string, mime: string}  $decoded
     */
    public function storeDecodedSelfie(array $decoded, string $absensiId, CarbonInterface|string $tanggal, string $tipe): string
    {
        $safeTipe = $tipe === 'keluar' ? 'keluar' : 'masuk';
        $datePath = $tanggal instanceof CarbonInterface
            ? $tanggal->format('Y/m/d')
            : Carbon::parse($tanggal)->format('Y/m/d');
        $path = "foto_selfie/{$datePath}/{$absensiId}/{$safeTipe}.{$decoded['extension']}";

        $stored = Storage::disk()->put($path, $decoded['binary'], [
            'ContentType' => $decoded['mime'],
        ]);

        if ($stored === false) {
            throw new RuntimeException('Gagal menyimpan foto selfie ke object storage.');
        }

        return $path;
    }

    /**
     * Validate and store a base64-encoded live selfie image on the configured storage disk.
     */
    public function storeBase64Selfie(string $base64Data, string $absensiId, CarbonInterface|string $tanggal, string $tipe): string
    {
        return $this->storeDecodedSelfie($this->decodeBase64Selfie($base64Data), $absensiId, $tanggal, $tipe);
    }
}
