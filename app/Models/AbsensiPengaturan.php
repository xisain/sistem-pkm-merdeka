<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[Fillable([
    'jam_masuk',
    'jam_pulang_senin_kamis',
    'jam_pulang_jumat_sabtu_masuk',
    'jam_pulang_jumat_sabtu_libur',
    'jam_pulang_sabtu',
    'jam_masuk_kader_pustu',
    'jam_pulang_kader_pustu',
    'toleransi_terlambat_menit',
    'batas_awal_masuk',
    'batas_akhir_pulang',
    'wajib_selfie',
    'maks_akurasi_gps_meter',
    'blokir_multi_akun_perangkat',
    'wajib_wifi_kantor',
    'daftar_ip_kantor',
])]
class AbsensiPengaturan extends Model
{
    use HasUuids;

    protected $table = 'absensi_pengaturan';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'toleransi_terlambat_menit' => 'integer',
            'wajib_selfie' => 'boolean',
            'maks_akurasi_gps_meter' => 'integer',
            'blokir_multi_akun_perangkat' => 'boolean',
            'wajib_wifi_kantor' => 'boolean',
        ];
    }

    /**
     * Parse allowed office IP addresses or CIDR ranges into a normalized list.
     *
     * @return list<string>
     */
    public function parsedAllowedIps(): array
    {
        if (! filled($this->daftar_ip_kantor)) {
            return [];
        }

        $entries = preg_split('/[\s,;]+/', (string) $this->daftar_ip_kantor) ?: [];

        return array_values(array_filter(array_map('trim', $entries), static fn (string $ip): bool => $ip !== ''));
    }

    /**
     * Retrieve the active attendance schedule configuration, creating defaults if absent.
     */
    public static function current(): self
    {
        $existing = self::query()->first();

        if ($existing !== null) {
            return $existing;
        }

        return self::create([
            'jam_masuk' => '07:30:00',
            'jam_pulang_senin_kamis' => '16:00:00',
            'jam_pulang_jumat_sabtu_masuk' => '11:30:00',
            'jam_pulang_jumat_sabtu_libur' => '16:30:00',
            'jam_pulang_sabtu' => '11:30:00',
            'jam_masuk_kader_pustu' => '07:30:00',
            'jam_pulang_kader_pustu' => '12:00:00',
            'toleransi_terlambat_menit' => 15,
            'batas_awal_masuk' => null,
            'batas_akhir_pulang' => null,
        ]);
    }

    /**
     * Determine which shift team ('A' for odd Saturdays, 'B' for even Saturdays) works on a Saturday.
     */
    public static function saturdayShiftTeam(Carbon $date): ?string
    {
        if (! $date->isSaturday()) {
            return null;
        }

        $saturdayOrdinal = intdiv($date->day - 1, 7) + 1;

        return $saturdayOrdinal % 2 === 1 ? 'A' : 'B';
    }

    /**
     * Resolve effective working hours for a specific date and employee shift team ('A', 'B', or null).
     *
     * @return array{
     *     is_working_day: bool,
     *     jam_masuk: ?string,
     *     jam_pulang: ?string,
     *     batas_terlambat: ?string,
     *     keterangan: string
     * }
     */
    public function resolveScheduleForDate(Carbon $date, ?string $shiftTim = null): array
    {
        $normalizedShift = $shiftTim !== null ? strtoupper(trim($shiftTim)) : null;

        $hariLibur = AbsensiHariLibur::findActiveOnDate($date);
        if ($hariLibur !== null) {
            return [
                'is_working_day' => false,
                'is_holiday' => true,
                'blokir_presensi' => (bool) $hariLibur->blokir_presensi,
                'jam_masuk' => null,
                'jam_pulang' => null,
                'batas_terlambat' => null,
                'keterangan' => "{$hariLibur->kategori->label()}: {$hariLibur->nama}",
            ];
        }

        if ($date->isSunday()) {
            return [
                'is_working_day' => false,
                'jam_masuk' => null,
                'jam_pulang' => null,
                'batas_terlambat' => null,
                'keterangan' => 'Libur (Minggu)',
            ];
        }

        if ($normalizedShift === 'KADER_PUSTU') {
            $jamMasukKader = $this->normalizeTime((string) ($this->jam_masuk_kader_pustu ?? ''), '07:30:00');
            $jamPulangKader = $this->normalizeTime((string) ($this->jam_pulang_kader_pustu ?? ''), '12:00:00');

            return [
                'is_working_day' => true,
                'jam_masuk' => $jamMasukKader,
                'jam_pulang' => $jamPulangKader,
                'batas_terlambat' => $this->computeBatasTerlambat($jamMasukKader),
                'keterangan' => 'Shift Kader Pustu (Senin – Sabtu)',
            ];
        }

        $jamMasuk = $this->normalizeTime((string) $this->jam_masuk, '07:30:00');
        $batasTerlambat = $this->computeBatasTerlambat($jamMasuk);

        if ($date->isSaturday()) {
            $activeTeam = self::saturdayShiftTeam($date);

            if ($normalizedShift !== null && $normalizedShift === $activeTeam) {
                return [
                    'is_working_day' => true,
                    'jam_masuk' => $jamMasuk,
                    'jam_pulang' => $this->normalizeTime((string) $this->jam_pulang_sabtu, '11:30:00'),
                    'batas_terlambat' => $batasTerlambat,
                    'keterangan' => "Sabtu Shift Tim {$activeTeam}",
                ];
            }

            return [
                'is_working_day' => false,
                'jam_masuk' => null,
                'jam_pulang' => null,
                'batas_terlambat' => null,
                'keterangan' => "Libur (Sabtu Shift Tim {$activeTeam})",
            ];
        }

        if ($date->isFriday()) {
            $tomorrow = $date->copy()->addDay();
            $tomorrowTeam = self::saturdayShiftTeam($tomorrow);
            $worksTomorrow = $normalizedShift !== null && $normalizedShift === $tomorrowTeam;

            if ($worksTomorrow) {
                return [
                    'is_working_day' => true,
                    'jam_masuk' => $jamMasuk,
                    'jam_pulang' => $this->normalizeTime((string) $this->jam_pulang_jumat_sabtu_masuk, '11:30:00'),
                    'batas_terlambat' => $batasTerlambat,
                    'keterangan' => "Jumat (Tim {$normalizedShift} Masuk Sabtu)",
                ];
            }

            return [
                'is_working_day' => true,
                'jam_masuk' => $jamMasuk,
                'jam_pulang' => $this->normalizeTime((string) $this->jam_pulang_jumat_sabtu_libur, '16:30:00'),
                'batas_terlambat' => $batasTerlambat,
                'keterangan' => 'Jumat (Sabtu Libur)',
            ];
        }

        return [
            'is_working_day' => true,
            'jam_masuk' => $jamMasuk,
            'jam_pulang' => $this->normalizeTime((string) $this->jam_pulang_senin_kamis, '16:00:00'),
            'batas_terlambat' => $batasTerlambat,
            'keterangan' => 'Senin – Kamis',
        ];
    }

    public function formatShortTime(?string $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }

        return substr($time, 0, 5);
    }

    private function normalizeTime(string $time, string $fallback): string
    {
        $trimmed = trim($time);

        if ($trimmed === '') {
            return $fallback;
        }

        if (strlen($trimmed) === 5) {
            return "{$trimmed}:00";
        }

        return substr($trimmed, 0, 8);
    }

    private function computeBatasTerlambat(string $jamMasuk): string
    {
        $toleransi = max(0, (int) $this->toleransi_terlambat_menit);

        return Carbon::createFromFormat('H:i:s', $jamMasuk)
            ->addMinutes($toleransi)
            ->format('H:i:s');
    }
}
