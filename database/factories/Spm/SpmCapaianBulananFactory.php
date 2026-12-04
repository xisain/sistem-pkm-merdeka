<?php

namespace Database\Factories\Spm;

use App\Models\Spm\SpmCapaianBulanan;
use App\Models\Spm\SpmIndikator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpmCapaianBulanan>
 */
class SpmCapaianBulananFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'indikator_id' => SpmIndikator::factory(),
            'tahun' => (int) now('Asia/Jakarta')->year,
            'bulan' => fake()->numberBetween(1, 12),
            'jumlah_dilayani' => fake()->numberBetween(10, 200),
            'kendala' => null,
            'rencana_tindak_lanjut' => null,
            'diinput_oleh' => null,
            'diubah_oleh' => null,
        ];
    }
}
