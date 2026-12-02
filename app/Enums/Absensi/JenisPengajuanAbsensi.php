<?php

namespace App\Enums\Absensi;

enum JenisPengajuanAbsensi: string
{
    case Izin = 'Izin';
    case Sakit = 'Sakit';
    case Cuti = 'Cuti';
    case DinasLuar = 'Dinas Luar';
    case KoreksiMasuk = 'Koreksi Masuk';
    case KoreksiKeluar = 'Koreksi Keluar';

    public function label(): string
    {
        return $this->value;
    }

    public function isKoreksi(): bool
    {
        return match ($this) {
            self::KoreksiMasuk, self::KoreksiKeluar => true,
            default => false,
        };
    }

    public function kodeRekap(): ?string
    {
        return match ($this) {
            self::Izin => 'I',
            self::Sakit => 'S',
            self::Cuti => 'C',
            self::DinasLuar => 'DL',
            self::KoreksiMasuk, self::KoreksiKeluar => null,
        };
    }
}
