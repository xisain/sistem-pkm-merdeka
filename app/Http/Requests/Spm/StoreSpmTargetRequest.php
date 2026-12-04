<?php

namespace App\Http\Requests\Spm;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSpmTargetRequest extends FormRequest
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
            'targets' => ['required', 'array', 'min:1'],
            'targets.*.indikator_id' => ['required', 'uuid', 'exists:spm_indikator,id'],
            'targets.*.jumlah_sasaran' => ['required', 'integer', 'min:0'],
            'targets.*.catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tahun' => 'tahun sasaran',
            'targets' => 'daftar target indikator',
            'targets.*.indikator_id' => 'indikator SPM',
            'targets.*.jumlah_sasaran' => 'jumlah sasaran',
            'targets.*.catatan' => 'catatan target',
        ];
    }
}
