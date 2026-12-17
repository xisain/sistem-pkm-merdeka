<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'role' => $this->whenLoaded('role', fn (): ?array => $this->role === null ? null : [
                'id' => $this->role->id,
                'nama' => $this->role->nama,
                'slug' => $this->role->slug,
            ]),
            'pegawai' => $this->whenLoaded('pegawai', fn (): ?array => $this->pegawai === null ? null : [
                'id' => $this->pegawai->id,
                'nama' => $this->pegawai->nama,
                'nip' => $this->pegawai->nip,
                'shift_tim' => $this->pegawai->shift_tim,
                'shift_tim_label' => $this->pegawai->shiftTimLabel(),
                'jabatan' => $this->pegawai->relationLoaded('jabatan') && $this->pegawai->jabatan !== null
                    ? [
                        'id' => $this->pegawai->jabatan->id,
                        'nama_jabatan' => $this->pegawai->jabatan->nama_jabatan,
                    ]
                    : null,
                'unit' => $this->pegawai->relationLoaded('unit') && $this->pegawai->unit !== null
                    ? [
                        'id' => $this->pegawai->unit->id,
                        'nama_unit' => $this->pegawai->unit->nama_unit,
                    ]
                    : null,
            ]),
        ];
    }
}
