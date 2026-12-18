<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateShiftSchedulesRequest extends FormRequest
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
            'schedules' => ['required', 'array'],
            'schedules.*' => ['required', 'array'],
            'schedules.*.*' => ['nullable', 'uuid', 'exists:shifts,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'bulan' => 'periode bulan',
            'schedules' => 'jadwal shift bulanan',
        ];
    }
}
