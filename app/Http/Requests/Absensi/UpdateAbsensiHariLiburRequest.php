<?php

namespace App\Http\Requests\Absensi;

use App\Enums\Absensi\KategoriHariLibur;
use App\Models\AbsensiHariLibur;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAbsensiHariLiburRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var AbsensiHariLibur|null $hariLibur */
        $hariLibur = $this->route('hariLibur');

        return [
            'tanggal' => [
                'required',
                'date',
                Rule::unique('absensi_hari_libur', 'tanggal')->ignore($hariLibur?->id),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::enum(KategoriHariLibur::class)],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'blokir_presensi' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal libur wajib diisi.',
            'tanggal.unique' => 'Tanggal tersebut sudah terdaftar sebagai hari libur lain.',
            'nama.required' => 'Nama hari libur wajib diisi.',
            'kategori.required' => 'Kategori hari libur wajib dipilih.',
        ];
    }
}
