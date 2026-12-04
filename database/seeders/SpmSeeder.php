<?php

namespace Database\Seeders;

use App\Models\Master\Unit;
use App\Models\Spm\SpmIndikator;
use Illuminate\Database\Seeder;

class SpmSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $unitIdsByName = Unit::query()->pluck('id', 'nama_unit');

        $klaster2 = 'Klaster 2 - Ibu dan Anak';
        $klaster3 = 'Klaster 3 - Usia Dewasa dan Lansia';
        $klaster4 = 'Klaster 4 - Penanggulangan Penyakit Menular';

        $indicators = [
            [
                'kode' => 'SPM-01',
                'nama_indikator' => 'Pelayanan Kesehatan Ibu Hamil',
                'klaster' => $klaster2,
                'satuan_sasaran' => 'Ibu Hamil',
                'definisi_operasional' => 'Ibu hamil memperoleh pelayanan antenatal sesuai standar (K4/K6) di Puskesmas Merdeka dalam 1 tahun.',
                'urutan' => 1,
            ],
            [
                'kode' => 'SPM-02',
                'nama_indikator' => 'Pelayanan Kesehatan Ibu Bersalin',
                'klaster' => $klaster2,
                'satuan_sasaran' => 'Ibu Bersalin',
                'definisi_operasional' => 'Ibu bersalin mendapatkan pertolongan persalinan sesuai standar di fasyankes.',
                'urutan' => 2,
            ],
            [
                'kode' => 'SPM-03',
                'nama_indikator' => 'Pelayanan Kesehatan Bayi Baru Lahir',
                'klaster' => $klaster2,
                'satuan_sasaran' => 'Bayi Baru Lahir',
                'definisi_operasional' => 'Bayi usia 0–28 hari mendapatkan kunjungan neonatal (KN lengkap) sesuai standar.',
                'urutan' => 3,
            ],
            [
                'kode' => 'SPM-04',
                'nama_indikator' => 'Pelayanan Kesehatan Balita',
                'klaster' => $klaster2,
                'satuan_sasaran' => 'Balita',
                'definisi_operasional' => 'Balita usia 0–59 bulan memperoleh pemantauan pertumbuhan, perkembangan, dan imunisasi/vitamin A.',
                'urutan' => 4,
            ],
            [
                'kode' => 'SPM-05',
                'nama_indikator' => 'Pelayanan Kesehatan Usia Pendidikan Dasar',
                'klaster' => $klaster2,
                'satuan_sasaran' => 'Anak Usia Pendidikan Dasar',
                'definisi_operasional' => 'Anak kelas 1–9 (usia 7–15 tahun) mendapat skrining kesehatan berkala sesuai standar.',
                'urutan' => 5,
            ],
            [
                'kode' => 'SPM-06',
                'nama_indikator' => 'Pelayanan Kesehatan Usia Produktif',
                'klaster' => $klaster3,
                'satuan_sasaran' => 'Penduduk Usia 15–59 Tahun',
                'definisi_operasional' => 'Penduduk usia 15–59 tahun mendapat skrining PTM & kesehatan sesuai standar minimal 1 kali/tahun.',
                'urutan' => 6,
            ],
            [
                'kode' => 'SPM-07',
                'nama_indikator' => 'Pelayanan Kesehatan Usia Lanjut',
                'klaster' => $klaster3,
                'satuan_sasaran' => 'Penduduk Usia ≥ 60 Tahun',
                'definisi_operasional' => 'Penduduk usia ≥ 60 tahun mendapat skrining geriatri/kesehatan sesuai standar.',
                'urutan' => 7,
            ],
            [
                'kode' => 'SPM-08',
                'nama_indikator' => 'Pelayanan Kesehatan Penderita Hipertensi',
                'klaster' => $klaster3,
                'satuan_sasaran' => 'Penderita Hipertensi',
                'definisi_operasional' => 'Estimasi penderita hipertensi ≥ 15 tahun mendapat pelayanan kesehatan & pemantauan tekanan darah berkala.',
                'urutan' => 8,
            ],
            [
                'kode' => 'SPM-09',
                'nama_indikator' => 'Pelayanan Kesehatan Penderita Diabetes Melitus',
                'klaster' => $klaster3,
                'satuan_sasaran' => 'Penderita Diabetes Melitus',
                'definisi_operasional' => 'Estimasi penderita DM mendapat pemeriksaan gula darah dan tata laksana sesuai standar.',
                'urutan' => 9,
            ],
            [
                'kode' => 'SPM-10',
                'nama_indikator' => 'Pelayanan Kesehatan Orang dengan Gangguan Jiwa (ODGJ) Berat',
                'klaster' => $klaster3,
                'satuan_sasaran' => 'ODGJ Berat',
                'definisi_operasional' => 'ODGJ berat memperoleh layanan kesehatan jiwa sesuai standar oleh tenaga terlatih.',
                'urutan' => 10,
            ],
            [
                'kode' => 'SPM-11',
                'nama_indikator' => 'Pelayanan Kesehatan Orang Terduga Tuberkulosis (TB)',
                'klaster' => $klaster4,
                'satuan_sasaran' => 'Orang Terduga TB',
                'definisi_operasional' => 'Orang terduga TB mendapat pemeriksaan klinis & bakteriologis/mikroskopis/TCM sesuai standar.',
                'urutan' => 11,
            ],
            [
                'kode' => 'SPM-12',
                'nama_indikator' => 'Pelayanan Kesehatan Orang dengan Risiko Terinfeksi Virus HIV',
                'klaster' => $klaster4,
                'satuan_sasaran' => 'Orang Berisiko Terinfeksi HIV',
                'definisi_operasional' => 'Kelompok berisiko (ibu hamil, pasien TB/IMS, populasi kunci) mendapat tes cepat/konseling HIV sesuai standar.',
                'urutan' => 12,
            ],
        ];

        foreach ($indicators as $indicator) {
            SpmIndikator::updateOrCreate(
                ['kode' => $indicator['kode']],
                [
                    'unit_id' => $unitIdsByName->get($indicator['klaster']),
                    'nama_indikator' => $indicator['nama_indikator'],
                    'satuan_sasaran' => $indicator['satuan_sasaran'],
                    'definisi_operasional' => $indicator['definisi_operasional'],
                    'urutan' => $indicator['urutan'],
                    'is_active' => true,
                ]
            );
        }
    }
}
