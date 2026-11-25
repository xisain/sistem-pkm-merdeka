<?php

namespace Database\Seeders;

use App\Models\Master\Unit;
use Illuminate\Database\Seeder;

class UnitSeeders extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            ['nama_unit' => 'Klaster 1 - Manajemen', 'is_active' => true],
            ['nama_unit' => 'Klaster 2 - Ibu dan Anak', 'is_active' => true],
            ['nama_unit' => 'Klaster 3 - Usia Dewasa dan Lansia', 'is_active' => true],
            ['nama_unit' => 'Klaster 4 - Penanggulangan Penyakit Menular', 'is_active' => true],
            ['nama_unit' => 'Klaster 5 - Lintas Bidang', 'is_active' => true],
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(
                ['nama_unit' => $unit['nama_unit']],
                ['is_active' => $unit['is_active']]
            );
        }
    }
}
