<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\Administrasi\JenisSuratMedis;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSuratMedisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isSehat = $this->input('jenis') === JenisSuratMedis::Sehat->value;
        $isSakit = $this->input('jenis') === JenisSuratMedis::Sakit->value;

        return [
            'jenis' => ['required', Rule::enum(JenisSuratMedis::class)],
            'nomor_surat' => ['nullable', 'string', 'max:100', Rule::unique('surat_medis', 'nomor_surat')],
            'tanggal_surat' => ['required', 'date'],

            // Data Pasien
            'nama_pasien' => ['required', 'string', 'max:150'],
            'nik' => ['nullable', 'digits:16'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:tanggal_surat'],
            'umur' => ['nullable', 'integer', 'min:0', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'pekerjaan' => ['nullable', 'string', 'max:120'],
            'alamat' => ['required', 'string', 'max:500'],

            // Data Pemeriksaan (Surat Sehat)
            'tinggi_badan' => ['nullable', 'integer', 'min:30', 'max:250'],
            'berat_badan' => ['nullable', 'numeric', 'min:1', 'max:300'],
            'tekanan_darah' => ['nullable', 'string', 'max:20'],
            'nadi' => ['nullable', 'integer', 'min:30', 'max:250'],
            'suhu_tubuh' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'golongan_darah' => ['nullable', Rule::in(['A', 'B', 'AB', 'O', '-'])],
            'buta_warna' => ['nullable', Rule::in(['Tidak Buta Warna', 'Buta Warna Parsial', 'Buta Warna Total', 'Tidak Diperiksa'])],
            'keperluan' => [$isSehat ? 'required' : 'nullable', 'string', 'max:255'],
            'hasil_pemeriksaan' => ['nullable', 'string', 'max:100'],

            // Data Istirahat (Surat Sakit)
            'lama_istirahat_hari' => [$isSakit ? 'required' : 'nullable', 'integer', 'min:1', 'max:90'],
            'tanggal_mulai_istirahat' => [$isSakit ? 'required' : 'nullable', 'date'],
            'tanggal_selesai_istirahat' => ['nullable', 'date', 'after_or_equal:tanggal_mulai_istirahat'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:1000'],

            // Data Dokter / Pemeriksa
            'dokter_pegawai_id' => ['nullable', 'uuid', 'exists:master_pegawai,id'],
            'nama_dokter' => ['required_without:dokter_pegawai_id', 'nullable', 'string', 'max:150'],
            'nip_dokter' => ['nullable', 'string', 'max:50'],
            'sip_dokter' => ['nullable', 'string', 'max:80'],
            'jabatan_dokter' => ['nullable', 'string', 'max:120'],

            'action' => ['nullable', Rule::in(['save', 'save_and_print'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis.required' => 'Jenis surat wajib dipilih.',
            'nomor_surat.unique' => 'Nomor surat tersebut sudah digunakan pada arsip lain.',
            'tanggal_surat.required' => 'Tanggal surat wajib diisi.',
            'nama_pasien.required' => 'Nama pasien wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi tanggal surat.',
            'jenis_kelamin.required' => 'Jenis kelamin pasien wajib dipilih.',
            'alamat.required' => 'Alamat pasien wajib diisi.',
            'keperluan.required' => 'Keperluan surat sehat wajib diisi.',
            'lama_istirahat_hari.required' => 'Lama istirahat (hari) wajib diisi untuk surat sakit.',
            'tanggal_mulai_istirahat.required' => 'Tanggal mulai istirahat wajib diisi untuk surat sakit.',
            'tanggal_selesai_istirahat.after_or_equal' => 'Tanggal selesai istirahat tidak boleh sebelum tanggal mulai.',
            'nama_dokter.required_without' => 'Nama dokter pemeriksa wajib diisi atau pilih dari daftar pegawai.',
        ];
    }
}
