<?php

namespace App\Http\Requests\Absensi;

use App\Enums\Absensi\JenisPengajuanAbsensi;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAbsensiPengajuanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Prepare input data before validation.
     */
    protected function prepareForValidation(): void
    {
        $jenis = (string) $this->input('jenis', '');
        $isKoreksi = in_array($jenis, [
            JenisPengajuanAbsensi::KoreksiMasuk->value,
            JenisPengajuanAbsensi::KoreksiKeluar->value,
        ], true);

        if ($isKoreksi && filled($this->input('tanggal_mulai')) && ! filled($this->input('tanggal_selesai'))) {
            $this->merge([
                'tanggal_selesai' => $this->input('tanggal_mulai'),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $koreksiValues = [
            JenisPengajuanAbsensi::KoreksiMasuk->value,
            JenisPengajuanAbsensi::KoreksiKeluar->value,
        ];

        return [
            'jenis' => ['required', Rule::enum(JenisPengajuanAbsensi::class)],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'jam_koreksi' => [
                'nullable',
                'date_format:H:i',
                Rule::requiredIf(fn (): bool => in_array((string) $this->input('jenis'), $koreksiValues, true)),
            ],
            'alasan' => ['required', 'string', 'max:1000'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jenis' => 'jenis pengajuan',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'jam_koreksi' => 'jam koreksi',
            'alasan' => 'alasan pengajuan',
            'lampiran' => 'lampiran pendukung',
        ];
    }
}
