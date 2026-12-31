<?php

namespace Database\Factories\Administrasi;

use App\Enums\Administrasi\JenisSuratMedis;
use App\Models\Administrasi\SuratMedis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SuratMedis>
 */
class SuratMedisFactory extends Factory
{
    protected $model = SuratMedis::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggalSurat = now();
        $urut = fake()->unique()->numberBetween(1, 999);

        return [
            'jenis' => JenisSuratMedis::Sehat,
            'nomor_surat' => sprintf('440/%03d/SKS/PKM-MDK/XII/%d', $urut, $tanggalSurat->year),
            'nomor_urut' => $urut,
            'tahun' => $tanggalSurat->year,
            'bulan' => $tanggalSurat->month,
            'tanggal_surat' => $tanggalSurat->toDateString(),
            'nama_pasien' => fake()->name(),
            'nik' => fake()->numerify('3271############'),
            'tempat_lahir' => 'Bogor',
            'tanggal_lahir' => '1998-05-14',
            'umur' => 28,
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'pekerjaan' => 'Karyawan Swasta',
            'alamat' => 'Jl. Merdeka No. 45, Kota Bogor',
            'tinggi_badan' => 168,
            'berat_badan' => 62.50,
            'tekanan_darah' => '120/80 mmHg',
            'nadi' => 76,
            'suhu_tubuh' => 36.5,
            'golongan_darah' => 'O',
            'buta_warna' => 'Tidak Buta Warna',
            'keperluan' => 'Melamar Pekerjaan',
            'hasil_pemeriksaan' => 'SEHAT',
            'lama_istirahat_hari' => null,
            'tanggal_mulai_istirahat' => null,
            'tanggal_selesai_istirahat' => null,
            'diagnosis' => null,
            'catatan' => null,
            'dokter_pegawai_id' => null,
            'nama_dokter' => 'dr. Siti Rahmawati',
            'nip_dokter' => '198804122015032001',
            'sip_dokter' => '446/123/SIP-DU/Dinkes/2025',
            'jabatan_dokter' => 'Dokter Umum',
        ];
    }

    public function sehat(): static
    {
        return $this->state(fn (): array => [
            'jenis' => JenisSuratMedis::Sehat,
            'hasil_pemeriksaan' => 'SEHAT',
            'keperluan' => 'Melamar Pekerjaan',
            'lama_istirahat_hari' => null,
            'tanggal_mulai_istirahat' => null,
            'tanggal_selesai_istirahat' => null,
            'diagnosis' => null,
        ]);
    }

    public function sakit(): static
    {
        $mulai = now()->toDateString();
        $selesai = now()->addDays(2)->toDateString();

        return $this->state(fn (array $attributes): array => [
            'jenis' => JenisSuratMedis::Sakit,
            'nomor_surat' => str_replace('/SKS/', '/SKT/', (string) ($attributes['nomor_surat'] ?? '440/001/SKT/PKM-MDK/XII/2026')),
            'tinggi_badan' => null,
            'berat_badan' => null,
            'tekanan_darah' => null,
            'nadi' => null,
            'suhu_tubuh' => null,
            'golongan_darah' => null,
            'buta_warna' => null,
            'keperluan' => null,
            'hasil_pemeriksaan' => null,
            'lama_istirahat_hari' => 3,
            'tanggal_mulai_istirahat' => $mulai,
            'tanggal_selesai_istirahat' => $selesai,
            'diagnosis' => 'ISPA / Demam',
            'catatan' => 'Disarankan istirahat cukup dan minum obat teratur.',
        ]);
    }
}
