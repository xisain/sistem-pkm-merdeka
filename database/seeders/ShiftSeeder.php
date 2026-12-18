<?php

namespace Database\Seeders;

use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    /**
     * Seed the master shift definitions for security (Satpam) and rotating schedules.
     */
    public function run(): void
    {
        $shifts = [
            [
                'kode' => 'PAGI',
                'nama' => 'Shift Pagi',
                'jam_mulai' => '07:00:00',
                'jam_selesai' => '19:00:00',
                'durasi_jam' => 12,
                'is_cross_day' => false,
                'is_off' => false,
                'toleransi_terlambat_menit' => 15,
                'batas_cutoff_pulang' => null,
            ],
            [
                'kode' => 'MALAM',
                'nama' => 'Shift Malam',
                'jam_mulai' => '19:00:00',
                'jam_selesai' => '07:00:00',
                'durasi_jam' => 12,
                'is_cross_day' => true,
                'is_off' => false,
                'toleransi_terlambat_menit' => 15,
                'batas_cutoff_pulang' => '12:00:00',
            ],
            [
                'kode' => '24JAM',
                'nama' => 'Shift 24 Jam',
                'jam_mulai' => '07:00:00',
                'jam_selesai' => '07:00:00',
                'durasi_jam' => 24,
                'is_cross_day' => true,
                'is_off' => false,
                'toleransi_terlambat_menit' => 15,
                'batas_cutoff_pulang' => '12:00:00',
            ],
            [
                'kode' => 'OFF',
                'nama' => 'Libur (OFF)',
                'jam_mulai' => null,
                'jam_selesai' => null,
                'durasi_jam' => 0,
                'is_cross_day' => false,
                'is_off' => true,
                'toleransi_terlambat_menit' => 0,
                'batas_cutoff_pulang' => null,
            ],
        ];

        foreach ($shifts as $shift) {
            Shift::query()->updateOrCreate(
                ['kode' => $shift['kode']],
                $shift,
            );
        }
    }
}
