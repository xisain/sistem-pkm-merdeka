<?php

namespace Database\Factories\Spm;

use App\Models\Spm\SpmCapaianBukti;
use App\Models\Spm\SpmCapaianBulanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SpmCapaianBukti>
 */
class SpmCapaianBuktiFactory extends Factory
{
    protected $model = SpmCapaianBukti::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'capaian_id' => SpmCapaianBulanan::factory(),
            'file_path' => 'spm-bukti/2026/6/SPM-01/'.Str::uuid().'.pdf',
            'nama_file_asli' => 'rekap-bulanan-spm.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => fake()->numberBetween(12000, 1048576),
            'keterangan' => 'Bukti laporan bulanan SPM',
            'diunggah_oleh' => User::factory(),
        ];
    }
}
