<?php

namespace Database\Factories;

use App\Models\OrganizationChart;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationChart>
 */
class OrganizationChartFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Struktur Organisasi '.$this->faker->words(2, true),
            'subtitle' => 'UPTD Puskesmas Merdeka',
            'orientation' => 'vertical',
            'theme' => 'ttdk-teal',
            'nodes' => [
                [
                    'id' => 'node-root',
                    'parent_id' => null,
                    'title' => 'Kepala Puskesmas',
                    'name' => '[Nama Pejabat]',
                    'subtitle' => 'Pimpinan UPTD',
                    'badge' => 'Pimpinan',
                    'accent' => 'brand',
                    'collapsed' => false,
                    'order' => 0,
                ],
                [
                    'id' => 'node-tu',
                    'parent_id' => 'node-root',
                    'title' => 'Kasubbag Tata Usaha',
                    'name' => '[Nama Pejabat]',
                    'subtitle' => 'Administrasi & Kepegawaian',
                    'badge' => 'TU',
                    'accent' => 'blue',
                    'collapsed' => false,
                    'order' => 1,
                ],
            ],
        ];
    }
}
