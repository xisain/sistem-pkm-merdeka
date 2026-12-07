<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Contracts\Validation\ValidationRule;

class SubmitAbsensiKeluarRequest extends SubmitAbsensiRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'kegiatan_harian' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kegiatan_harian' => 'kegiatan hari ini',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kegiatan_harian.required' => 'Kegiatan hari ini wajib diisi sebelum melakukan presensi keluar.',
            'kegiatan_harian.min' => 'Kegiatan hari ini minimal :min karakter.',
        ];
    }
}
