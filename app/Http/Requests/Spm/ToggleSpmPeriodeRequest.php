<?php

namespace App\Http\Requests\Spm;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ToggleSpmPeriodeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'catatan_kunci' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tahun' => 'tahun periode',
            'bulan' => 'bulan periode',
            'catatan_kunci' => 'catatan penguncian',
        ];
    }
}
