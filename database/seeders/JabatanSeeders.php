<?php

namespace Database\Seeders;

use App\Models\Master\Jabatan;
use Illuminate\Database\Seeder;

class JabatanSeeders extends Seeder
{
    public function run(): void
    {
        $jabatans = [
            ['nama_jabatan' => 'Dokter Gigi Ahli Utama', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Kasubag Tata Usaha', 'jenis_jabatan' => 'Struktural'],
            ['nama_jabatan' => 'Dokter Ahli Madya', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Dokter Gigi Ahli Madya', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Asisten Apoteker Penyelia', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Bidan Penyelia', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Perawat Ahli Muda', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Dokter Ahli Muda', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Sanitarian Ahli Muda', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Perawat Gigi Penyelia', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Pranata Laboratorium Kesehatan Penyelia', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Dokter Ahli Pertama', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Apoteker Ahli Pertama', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Promosi Kesehatan dan Ilmu Perilaku', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Nutrisionis Pelaksana', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Perawat Terampil', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Bidan Terampil', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Asisten Apoteker Terampil', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Sanitarian Pelaksana', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Pranata Laboratorium Pelaksana', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Tenaga Promosi Kesehatan dan Ilmu Perilaku Ahli Pertama', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Perekam Medis Terampil', 'jenis_jabatan' => 'Fungsional'],
            ['nama_jabatan' => 'Operator Layanan Operasional', 'jenis_jabatan' => 'Pelaksana'],
            ['nama_jabatan' => 'Penata Layanan Operasional', 'jenis_jabatan' => 'Pelaksana'],
            ['nama_jabatan' => 'Petugas Keamanan', 'jenis_jabatan' => 'Pelaksana'],
            ['nama_jabatan' => 'Tenaga Administrasi Keuangan', 'jenis_jabatan' => 'Pelaksana'],
            ['nama_jabatan' => 'Petugas Gizi', 'jenis_jabatan' => 'Pelaksana'],
            ['nama_jabatan' => 'Pengadministrasian Umum', 'jenis_jabatan' => 'Pelaksana'],
            ['nama_jabatan' => 'Administrasi Umum', 'jenis_jabatan' => 'Pelaksana'],
            ['nama_jabatan' => 'Petugas Kebersihan', 'jenis_jabatan' => 'Pelaksana'],
        ];

        foreach ($jabatans as $jabatan) {
            Jabatan::updateOrCreate(
                ['nama_jabatan' => $jabatan['nama_jabatan']],
                ['jenis_jabatan' => $jabatan['jenis_jabatan']]
            );
        }
    }
}
