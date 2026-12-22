<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class GenerateAbsensiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'target_mode' => ['required', 'in:diri_sendiri,terpilih,unit'],
            'user_ids' => ['required_if:target_mode,terpilih', 'array'],
            'user_ids.*' => ['uuid', 'exists:users,id'],
            'unit_id' => ['required_if:target_mode,unit', 'nullable', 'uuid', 'exists:master_unit,id'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', 'in:Hadir,Izin,Sakit,Cuti,Dinas Luar'],
            'mode_waktu' => ['required', 'in:manual,sesuai_jadwal'],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'jam_keluar' => ['nullable', 'date_format:H:i'],
            'include_keluar' => ['sometimes', 'boolean'],
            'variasi_menit' => ['nullable', 'integer', 'min:0', 'max:30'],
            'lokasi_id' => ['nullable', 'uuid', 'exists:master_lokasi,id'],
            'kegiatan_harian' => ['nullable', 'string', 'max:2000'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'skip_hari_libur' => ['sometimes', 'boolean'],
            'timpa_existing' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Configure cross-field validation rules for date range and manual timestamps.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $mulai = Carbon::createFromFormat('Y-m-d', (string) $this->input('tanggal_mulai'), 'Asia/Jakarta');
            $selesai = Carbon::createFromFormat('Y-m-d', (string) $this->input('tanggal_selesai'), 'Asia/Jakarta');

            if ($mulai->diffInDays($selesai) > 62) {
                $validator->errors()->add('tanggal_selesai', 'Rentang tanggal maksimal 62 hari per proses generate.');
            }

            $status = (string) $this->input('status');
            $modeWaktu = (string) $this->input('mode_waktu');
            $jamMasuk = trim((string) $this->input('jam_masuk', ''));
            $jamKeluar = trim((string) $this->input('jam_keluar', ''));

            if ($modeWaktu === 'manual' && in_array($status, ['Hadir', 'Dinas Luar'], true)) {
                if ($status === 'Hadir' && $jamMasuk === '') {
                    $validator->errors()->add('jam_masuk', 'Jam masuk wajib diisi untuk status Hadir pada mode waktu manual.');
                }

                if ($jamKeluar !== '' && $jamMasuk === '') {
                    $validator->errors()->add('jam_masuk', 'Jam masuk wajib diisi jika jam keluar diisi.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'target_mode' => 'target presensi',
            'user_ids' => 'daftar pegawai terpilih',
            'user_ids.*' => 'pegawai terpilih',
            'unit_id' => 'klaster / unit',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'status' => 'status kehadiran',
            'mode_waktu' => 'mode jam presensi',
            'jam_masuk' => 'jam masuk',
            'jam_keluar' => 'jam keluar',
            'variasi_menit' => 'variasi acak menit',
            'lokasi_id' => 'lokasi presensi',
            'kegiatan_harian' => 'kegiatan harian',
            'keterangan' => 'keterangan',
        ];
    }
}
