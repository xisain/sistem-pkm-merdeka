<?php

namespace Database\Factories;

use App\Models\Absensi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Absensi>
 */
class AbsensiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tanggal' => now('Asia/Jakarta')->toDateString(),
            'jam_masuk' => '07:25:00',
            'jam_keluar' => '15:35:00',
            'latitude_masuk' => -6.5901240,
            'longitude_masuk' => 106.7889410,
            'akurasi_masuk' => 12.5,
            'jarak_masuk_meter' => 8,
            'latitude_keluar' => -6.5901310,
            'longitude_keluar' => 106.7889520,
            'akurasi_keluar' => 14.0,
            'jarak_keluar_meter' => 10,
            'status' => 'Hadir',
        ];
    }
}
