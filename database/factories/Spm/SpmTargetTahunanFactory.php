<?php

namespace Database\Factories\Spm;

use App\Models\Spm\SpmIndikator;
use App\Models\Spm\SpmTargetTahunan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpmTargetTahunan>
 */
class SpmTargetTahunanFactory extends Factory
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
            'jumlah_sasaran' => fake()->numberBetween(100, 1000),
            'catatan' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }
}
