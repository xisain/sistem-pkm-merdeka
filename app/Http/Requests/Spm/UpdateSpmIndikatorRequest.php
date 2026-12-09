<?php

namespace App\Http\Requests\Spm;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSpmIndikatorRequest extends FormRequest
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
            'nama_indikator' => ['required', 'string', 'max:200'],
            'unit_id' => ['nullable', 'uuid', 'exists:master_unit,id'],
            'pj_user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'satuan_sasaran' => ['required', 'string', 'max:100'],
            'definisi_operasional' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_indikator' => 'nama indikator',
            'unit_id' => 'klaster ILP',
            'pj_user_id' => 'penanggung jawab indikator',
            'satuan_sasaran' => 'satuan sasaran',
            'definisi_operasional' => 'definisi operasional',
            'is_active' => 'status aktif indikator',
        ];
    }
}
