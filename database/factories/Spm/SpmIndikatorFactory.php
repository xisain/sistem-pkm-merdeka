<?php

namespace Database\Factories\Spm;

use App\Models\Spm\SpmIndikator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpmIndikator>
 */
class SpmIndikatorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => null,
            'kode' => 'SPM-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 2, '0', STR_PAD_LEFT),
            'nama_indikator' => 'Pelayanan Kesehatan '.fake()->words(3, true),
            'satuan_sasaran' => 'Penduduk',
            'definisi_operasional' => fake()->sentence(),
            'urutan' => fake()->numberBetween(1, 12),
            'is_active' => true,
        ];
    }
}
