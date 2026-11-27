<?php

namespace App\Enums\SPM;

enum StatusRtl: string
{
    case BelumMulai = 'belum_mulai';
    case Berjalan = 'berjalan';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::BelumMulai => 'Belum Mulai',
            self::Berjalan => 'Berjalan',
            self::Selesai => 'Selesai',
        };
    }
}
