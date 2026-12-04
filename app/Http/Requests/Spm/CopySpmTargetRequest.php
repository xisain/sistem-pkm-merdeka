<?php

namespace App\Http\Requests\Spm;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CopySpmTargetRequest extends FormRequest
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
            'source_tahun' => ['required', 'integer', 'between:2020,2100'],
            'target_tahun' => ['required', 'integer', 'between:2020,2100', 'different:source_tahun'],
            'overwrite_existing' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'source_tahun' => 'tahun sumber',
            'target_tahun' => 'tahun tujuan',
            'overwrite_existing' => 'timpa target yang sudah ada',
        ];
    }
}
