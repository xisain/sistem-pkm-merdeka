<?php

namespace App\Http\Requests\Master;

use App\Models\Master\Pegawai;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PegawaiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $pegawai = $this->route('pegawai');
        $pegawaiId = $pegawai instanceof Pegawai ? $pegawai->id : $pegawai;
        $userId = $pegawai instanceof Pegawai ? $pegawai->user_id : null;

        return [
            'nama' => ['required', 'string', 'max:255'],

            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'role_id' => ['nullable', 'uuid', 'exists:role,id'],
            'jabatan_id' => ['nullable', 'uuid', 'exists:master_jabatan,id'],
            'unit_id' => ['nullable', 'uuid', 'exists:master_unit,id'],

            'jenis_kelamin' => ['nullable', 'boolean'],
            'nip' => ['nullable', 'string', 'max:255', Rule::unique('master_pegawai', 'nip')->ignore($pegawaiId)],
            'nik' => ['nullable', 'string', 'size:16', Rule::unique('master_pegawai', 'nik')->ignore($pegawaiId)],

            'tempat' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
            'status_perkawinan' => ['nullable', 'string', 'max:255'],
            'agama' => ['nullable', 'string', 'max:255'],

            'status_kepegawaian' => ['nullable', 'string', 'max:255'],
            'golongan_ruang' => ['nullable', 'string', 'max:255'],
            'tmt_golongan' => ['nullable', 'date'],

            'masa_kerja_tahun' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'masa_kerja_bulan' => ['nullable', 'integer', 'min:0', 'max:11'],

            'pendidikan' => ['nullable', 'string', 'max:255'],
            'nama_sekolah' => ['nullable', 'string', 'max:255'],
            'tahun_lulus' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'nomor_ijazah' => ['nullable', 'string', 'max:255'],

            'wajib_str' => ['nullable', 'boolean'],
            'str_nomor' => ['nullable', 'string', 'max:255'],
            'str_seumur_hidup' => ['nullable', 'boolean'],
            'str_periode' => ['nullable', 'date'],
            'str_kadaluarsa' => ['nullable', 'date'],

            'sip_nomor' => ['nullable', 'string', 'max:255'],
            'sip_periode' => ['nullable', 'date'],
            'sip_kadaluarsa' => ['nullable', 'date'],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('master_pegawai', 'email')->ignore($pegawaiId),
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'username' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'nomor_hp' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama lengkap',
            'role_id' => 'role akun',
            'jabatan_id' => 'jabatan',
            'unit_id' => 'unit',
            'jenis_kelamin' => 'jenis kelamin',
            'nip' => 'NIP',
            'nik' => 'NIK',
            'tempat' => 'tempat lahir',
            'tanggal_lahir' => 'tanggal lahir',
            'status_perkawinan' => 'status perkawinan',
            'agama' => 'agama',
            'status_kepegawaian' => 'status kepegawaian',
            'golongan_ruang' => 'golongan / ruang',
            'tmt_golongan' => 'TMT golongan',
            'masa_kerja_tahun' => 'masa kerja (tahun)',
            'masa_kerja_bulan' => 'masa kerja (bulan)',
            'pendidikan' => 'pendidikan terakhir',
            'nama_sekolah' => 'nama sekolah / perguruan tinggi',
            'tahun_lulus' => 'tahun lulus',
            'nomor_ijazah' => 'nomor ijazah',
            'wajib_str' => 'wajib STR',
            'str_nomor' => 'nomor STR',
            'str_seumur_hidup' => 'STR seumur hidup',
            'str_periode' => 'tanggal STR',
            'str_kadaluarsa' => 'tanggal kadaluarsa STR',
            'sip_nomor' => 'nomor SIP',
            'sip_periode' => 'tanggal SIP',
            'sip_kadaluarsa' => 'tanggal kadaluarsa SIP',
            'email' => 'email',
            'username' => 'username',
            'nomor_hp' => 'nomor HP',
        ];
    }
}
