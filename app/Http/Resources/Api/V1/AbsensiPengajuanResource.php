<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AbsensiPengajuan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin AbsensiPengajuan
 */
class AbsensiPengajuanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $tanggalMulai = $this->tanggal_mulai instanceof Carbon
            ? $this->tanggal_mulai->toDateString()
            : (string) $this->tanggal_mulai;

        $tanggalSelesai = $this->tanggal_selesai instanceof Carbon
            ? $this->tanggal_selesai->toDateString()
            : (string) $this->tanggal_selesai;

        return [
            'id' => $this->id,
            'jenis' => $this->jenis?->value,
            'jenis_label' => $this->jenis?->label(),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'jam_koreksi' => $this->jam_koreksi ? substr((string) $this->jam_koreksi, 0, 5) : null,
            'alasan' => $this->alasan,
            'has_lampiran' => $this->lampiran_path !== null,
            'lampiran_url' => $this->lampiran_path !== null
                ? route('api.v1.absensi.pengajuan.lampiran', ['pengajuan' => $this->id])
                : null,
            'catatan_penyetuju' => $this->catatan_penyetuju,
            'diproses_oleh' => $this->whenLoaded('pemroses', fn (): ?string => $this->pemroses?->name),
            'diproses_pada' => $this->diproses_pada?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
