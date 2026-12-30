<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Foundation\Http\FormRequest;

class SyncSkbHariLiburRequest extends FormRequest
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
            'tahun' => ['required', 'integer', 'min:2024', 'max:2035'],
            'overwrite' => ['nullable', 'boolean'],
            'blokir_presensi' => ['nullable', 'boolean'],
        ];
    }
}
