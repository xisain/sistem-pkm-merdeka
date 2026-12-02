<?php

namespace App\Enums\Absensi;

enum TingkatAnomali: string
{
    case Info = 'info';
    case Peringatan = 'peringatan';
    case Kritis = 'kritis';

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Info',
            self::Peringatan => 'Peringatan',
            self::Kritis => 'Kritis',
        };
    }
}
