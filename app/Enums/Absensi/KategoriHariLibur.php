<?php

namespace App\Enums\Absensi;

enum KategoriHariLibur: string
{
    case LiburNasional = 'libur_nasional';
    case CutiBersama = 'cuti_bersama';
    case LiburInstansi = 'libur_instansi';

    public function label(): string
    {
        return match ($this) {
            self::LiburNasional => 'Libur Nasional',
            self::CutiBersama => 'Cuti Bersama',
            self::LiburInstansi => 'Libur Instansi',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::LiburNasional => 'bg-ttdk-error-100 text-ttdk-error-700',
            self::CutiBersama => 'bg-ttdk-warning-100 text-ttdk-warning-700',
            self::LiburInstansi => 'bg-ttdk-info-100 text-ttdk-info-700',
        };
    }
}
