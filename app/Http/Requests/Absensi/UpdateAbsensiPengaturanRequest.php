<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAbsensiPengaturanRequest extends FormRequest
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
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang_senin_kamis' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'jam_pulang_jumat_sabtu_masuk' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'jam_pulang_jumat_sabtu_libur' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'jam_pulang_sabtu' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'toleransi_terlambat_menit' => ['required', 'integer', 'min:0', 'max:240'],
            'batas_awal_masuk' => ['nullable', 'date_format:H:i', 'before_or_equal:jam_masuk'],
            'batas_akhir_pulang' => ['nullable', 'date_format:H:i', 'after_or_equal:jam_pulang_senin_kamis'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jam_masuk' => 'jam masuk',
            'jam_pulang_senin_kamis' => 'jam pulang Senin–Kamis',
            'jam_pulang_jumat_sabtu_masuk' => 'jam pulang Jumat (Sabtu masuk)',
            'jam_pulang_jumat_sabtu_libur' => 'jam pulang Jumat (Sabtu libur)',
            'jam_pulang_sabtu' => 'jam pulang Sabtu',
            'toleransi_terlambat_menit' => 'toleransi keterlambatan',
            'batas_awal_masuk' => 'batas awal masuk',
            'batas_akhir_pulang' => 'batas akhir pulang',
        ];
    }
}
