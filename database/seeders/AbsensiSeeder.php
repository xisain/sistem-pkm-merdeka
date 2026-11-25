<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use Illuminate\Database\Seeder;

class AbsensiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Lokasi::query()->doesntExist()) {
            $this->call(LokasiSeeders::class);
        }

        if (Pegawai::query()->doesntExist()) {
            $this->call(PegawaiSeeders::class);
        }

        $lokasiUtama = Lokasi::query()->where('nama_lokasi', 'Merdeka Bogor')->first()
            ?? Lokasi::query()->first();

        $pegawaiList = Pegawai::query()->whereNotNull('user_id')->get();
        $yesterday = now('Asia/Jakarta')->subDay()->toDateString();

        foreach ($pegawaiList as $index => $pegawai) {
            $minuteOffset = ($index * 3) % 25;

            $payload = [
                'pegawai_id' => $pegawai->id,
                'lokasi_masuk_id' => $lokasiUtama?->id,
                'lokasi_keluar_id' => $lokasiUtama?->id,
                'jam_masuk' => sprintf('07:%02d:00', 15 + $minuteOffset),
                'jam_keluar' => sprintf('15:%02d:00', 30 + ($minuteOffset % 20)),
                'latitude_masuk' => $lokasiUtama?->latitude ?? -6.5901240,
                'longitude_masuk' => $lokasiUtama?->longitude ?? 106.7889410,
                'akurasi_masuk' => 15.0,
                'jarak_masuk_meter' => 12,
                'latitude_keluar' => $lokasiUtama?->latitude ?? -6.5901240,
                'longitude_keluar' => $lokasiUtama?->longitude ?? 106.7889410,
                'akurasi_keluar' => 16.5,
                'jarak_keluar_meter' => 14,
                'status' => 'Hadir',
            ];

            $existing = Absensi::query()
                ->where('user_id', $pegawai->user_id)
                ->whereDate('tanggal', $yesterday)
                ->first();

            if ($existing !== null) {
                $existing->update($payload);
            } else {
                Absensi::create(array_merge([
                    'user_id' => $pegawai->user_id,
                    'tanggal' => $yesterday,
                ], $payload));
            }
        }
    }
}
