<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Absensi;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin Absensi
 */
class AbsensiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $tanggal = $this->tanggal instanceof Carbon
            ? $this->tanggal->toDateString()
            : (string) $this->tanggal;

        return [
            'id' => $this->id,
            'tanggal' => $tanggal,
            'jam_masuk' => $this->jam_masuk ? substr((string) $this->jam_masuk, 0, 5) : null,
            'jam_keluar' => $this->jam_keluar ? substr((string) $this->jam_keluar, 0, 5) : null,
            'durasi' => $this->durasiKerja(),
            'status' => $this->status,
            'keterangan' => $this->keterangan,
            'kegiatan_harian' => $this->kegiatan_harian,
            'jarak_masuk_meter' => $this->jarak_masuk_meter,
            'jarak_keluar_meter' => $this->jarak_keluar_meter,
            'is_anomali' => (bool) $this->is_anomali,
            'lokasi_masuk' => $this->whenLoaded('lokasiMasuk', fn (): ?string => $this->lokasiMasuk?->nama_lokasi),
            'lokasi_keluar' => $this->whenLoaded('lokasiKeluar', fn (): ?string => $this->lokasiKeluar?->nama_lokasi),
            'foto_masuk_url' => $this->foto_masuk_path !== null
                ? route('api.v1.absensi.foto', ['absensi' => $this->id, 'tipe' => 'masuk'])
                : null,
            'foto_keluar_url' => $this->foto_keluar_path !== null
                ? route('api.v1.absensi.foto', ['absensi' => $this->id, 'tipe' => 'keluar'])
                : null,
        ];
    }
}
