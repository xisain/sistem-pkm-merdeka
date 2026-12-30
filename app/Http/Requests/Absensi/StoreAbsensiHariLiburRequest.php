<?php

namespace App\Http\Requests\Absensi;

use App\Enums\Absensi\KategoriHariLibur;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAbsensiHariLiburRequest extends FormRequest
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
        return [
            'tanggal' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal'],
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
            'tanggal.required' => 'Tanggal mulai libur wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'nama.required' => 'Nama hari libur wajib diisi.',
            'kategori.required' => 'Kategori hari libur wajib dipilih.',
        ];
    }
}
