<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendAbsensiNotifikasiRequest extends FormRequest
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
            'target' => ['required', 'in:semua,belum_masuk,belum_pulang,terpilih'],
            'user_ids' => ['required_if:target,terpilih', 'array'],
            'user_ids.*' => ['uuid', 'exists:users,id'],
            'tipe' => ['required', 'in:presensi_masuk,presensi_keluar,riwayat,umum'],
            'judul' => ['nullable', 'string', 'max:120'],
            'pesan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'target' => 'target penerima',
            'user_ids' => 'daftar pegawai terpilih',
            'user_ids.*' => 'pegawai terpilih',
            'tipe' => 'tujuan notifikasi',
            'judul' => 'judul notifikasi',
            'pesan' => 'isi pesan notifikasi',
        ];
    }
}
