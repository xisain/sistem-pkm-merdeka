<?php

namespace Database\Factories\Spm;

use App\Enums\Spm\StatusPeriodeSpm;
use App\Models\Spm\SpmPeriode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpmPeriode>
 */
class SpmPeriodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tahun' => (int) now('Asia/Jakarta')->year,
            'bulan' => fake()->numberBetween(1, 12),
            'status' => StatusPeriodeSpm::Terbuka,
            'dikunci_oleh' => null,
            'dikunci_pada' => null,
            'catatan_kunci' => null,
        ];
    }
}
