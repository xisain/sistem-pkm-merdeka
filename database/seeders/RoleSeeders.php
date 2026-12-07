<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeders extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'nama' => 'administrator',
                'slug' => 'admin',
                'tugas' => 'melakukan pengubahan, penambahan dan penghapusan data tertentu',
            ],
            [
                'nama' => 'Kepala Puskesmas',
                'slug' => 'kapus',
                'tugas' => 'melakukan pengawasan, persetujuan, dan pemantauan capaian layanan Puskesmas',
            ],
            [
                'nama' => 'Kepala TU',
                'slug' => 'kepala_tu',
                'tugas' => 'mengelola administrasi kepegawaian, inventaris, dan operasional tata usaha',
            ],
            [
                'nama' => 'Programmer',
                'slug' => 'programmer',
                'tugas' => 'mengelola dan memantau data Standar Pelayanan Minimal (SPM) Puskesmas',
            ],
            [
                'nama' => 'Pegawai',
                'slug' => 'pegawai',
                'tugas' => 'menjalankan pelayanan kesehatan dan pelaporan operasional unit',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                [
                    'nama' => $role['nama'],
                    'tugas' => $role['tugas'],
                ]
            );
        }
    }
}
