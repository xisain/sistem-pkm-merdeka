<?php

namespace Database\Seeders;

use App\Models\Master\Lokasi;
use Illuminate\Database\Seeder;

class LokasiSeeders extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $lokasis = [
            [
                'nama_lokasi' => 'Merdeka Bogor',
                'alamat' => 'Jl. Merdeka, Kec. Bogor Tengah, Kota Bogor',
                'latitude' => -6.5901240,
                'longitude' => 106.7889410,
                'radius_meter' => null,
            ],
            [
                'nama_lokasi' => 'Cimanggu Kecil',
                'alamat' => 'Cimanggu Kecil, Kec. Bogor Tengah, Kota Bogor',
                'latitude' => -6.5786100,
                'longitude' => 106.7872500,
                'radius_meter' => null,
            ],
            [
                'nama_lokasi' => 'Sindang Sari',
                'alamat' => 'Sindang Sari, Kota Bogor',
                'latitude' => -6.6391500,
                'longitude' => 106.8264200,
                'radius_meter' => null,
            ],
            [
                'nama_lokasi' => 'Panaragan',
                'alamat' => 'Kel. Panaragan, Kec. Bogor Tengah, Kota Bogor',
                'latitude' => -6.5968400,
                'longitude' => 106.7851200,
                'radius_meter' => null,
            ],
        ];

        foreach ($lokasis as $lokasi) {
            Lokasi::updateOrCreate(
                ['nama_lokasi' => $lokasi['nama_lokasi']],
                [
                    'alamat' => $lokasi['alamat'],
                    'latitude' => $lokasi['latitude'],
                    'longitude' => $lokasi['longitude'],
                    'radius_meter' => $lokasi['radius_meter'],
                ]
            );
        }
    }
}
