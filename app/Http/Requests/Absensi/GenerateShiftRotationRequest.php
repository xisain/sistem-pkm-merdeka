<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GenerateShiftRotationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bulan' => ['required', 'date_format:Y-m'],
            'pegawai_id' => ['required', 'uuid', 'exists:master_pegawai,id'],
            'starting_kode' => ['required', 'in:OFF,PAGI,24JAM,MALAM'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'bulan' => 'periode bulan',
            'pegawai_id' => 'pegawai satpam',
            'starting_kode' => 'shift awal tanggal 1',
        ];
    }
}
