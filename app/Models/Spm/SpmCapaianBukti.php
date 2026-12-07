<?php

namespace App\Models\Spm;

use App\Models\User;
use Database\Factories\Spm\SpmCapaianBuktiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'capaian_id',
    'file_path',
    'nama_file_asli',
    'mime_type',
    'ukuran_byte',
    'keterangan',
    'diunggah_oleh',
])]
class SpmCapaianBukti extends Model
{
    /** @use HasFactory<SpmCapaianBuktiFactory> */
    use HasFactory, HasUuids;

    protected $table = 'spm_capaian_bukti';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ukuran_byte' => 'integer',
        ];
    }

    public function capaian(): BelongsTo
    {
        return $this->belongsTo(SpmCapaianBulanan::class, 'capaian_id');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    public function isPreviewable(): bool
    {
        return $this->mime_type === 'application/pdf'
            || str_starts_with($this->mime_type, 'image/');
    }

    public function formattedSize(): string
    {
        $bytes = max(0, (int) $this->ukuran_byte);

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
