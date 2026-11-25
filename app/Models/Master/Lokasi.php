<?php

namespace App\Models\Master;

use App\Models\Absensi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nama_lokasi',
    'alamat',
    'latitude',
    'longitude',
    'radius_meter',
])]
class Lokasi extends Model
{
    use HasUuids;

    protected $table = 'master_lokasi';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meter' => 'integer',
        ];
    }

    public function absensiMasuk(): HasMany
    {
        return $this->hasMany(Absensi::class, 'lokasi_masuk_id');
    }

    public function absensiKeluar(): HasMany
    {
        return $this->hasMany(Absensi::class, 'lokasi_keluar_id');
    }

    /**
     * Compute Haversine distance in meters from given coordinates.
     */
    public function distanceInMetersFrom(float $latitude, float $longitude): ?int
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        $earthRadius = 6371000.0;
        $latFrom = deg2rad($this->latitude);
        $lonFrom = deg2rad($this->longitude);
        $latTo = deg2rad($latitude);
        $lonTo = deg2rad($longitude);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return (int) round($angle * $earthRadius);
    }
}
