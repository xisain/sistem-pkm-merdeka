<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMasterShiftRequest extends FormRequest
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
            'shifts' => ['required', 'array'],
            'shifts.*.nama' => ['required', 'string', 'max:100'],
            'shifts.*.jam_mulai' => ['nullable', 'date_format:H:i'],
            'shifts.*.jam_selesai' => ['nullable', 'date_format:H:i'],
            'shifts.*.durasi_jam' => ['required', 'integer', 'min:0', 'max:24'],
            'shifts.*.toleransi_terlambat_menit' => ['required', 'integer', 'min:0', 'max:240'],
            'shifts.*.batas_cutoff_pulang' => ['nullable', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'shifts.*.nama' => 'nama shift',
            'shifts.*.jam_mulai' => 'jam mulai shift',
            'shifts.*.jam_selesai' => 'jam selesai shift',
            'shifts.*.durasi_jam' => 'durasi jam',
            'shifts.*.toleransi_terlambat_menit' => 'toleransi terlambat',
            'shifts.*.batas_cutoff_pulang' => 'batas cutoff pulang',
        ];
    }
}
