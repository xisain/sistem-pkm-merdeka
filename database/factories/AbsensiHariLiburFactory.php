<?php

namespace Database\Factories;

use App\Enums\Absensi\KategoriHariLibur;
use App\Models\AbsensiHariLibur;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AbsensiHariLibur>
 */
class AbsensiHariLiburFactory extends Factory
{
    protected $model = AbsensiHariLibur::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tanggal' => fake()->unique()->dateTimeBetween('2026-01-01', '2026-12-31')->format('Y-m-d'),
            'nama' => 'Hari Libur Nasional',
            'kategori' => KategoriHariLibur::LiburNasional,
            'sumber' => 'manual',
            'keterangan' => null,
            'is_active' => true,
            'blokir_presensi' => true,
        ];
    }

    public function cutiBersama(): static
    {
        return $this->state(fn (): array => [
            'nama' => 'Cuti Bersama',
            'kategori' => KategoriHariLibur::CutiBersama,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
