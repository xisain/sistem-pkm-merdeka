<?php

namespace App\Http\Requests\Spm;

use App\Models\Spm\SpmIndikator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSpmCapaianBuktiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $indikator = $this->route('indikator');

        if ($user === null || ! $indikator instanceof SpmIndikator) {
            return false;
        }

        return $indikator->isHandledBy($user);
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
            'keterangan' => ['nullable', 'string', 'max:255'],
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['required', 'file', 'mimes:pdf,xlsx,xls,csv,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tahun' => 'tahun pelaporan',
            'bulan' => 'bulan pelaporan',
            'keterangan' => 'keterangan bukti',
            'files' => 'berkas bukti laporan',
            'files.*' => 'file bukti laporan',
        ];
    }
}
