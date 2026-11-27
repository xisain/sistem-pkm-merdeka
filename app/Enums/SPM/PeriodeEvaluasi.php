<?php

namespace App\Enums\SPM;

enum PeriodeEvaluasi: string
{
    case Bulanan = 'bulanan';
    case Triwulan = 'triwulan';
    case Semester = 'semester';
    case Tahunan = 'tahunan';

    public function label(): string
    {
        return match ($this) {
            self::Bulanan => 'Bulanan',
            self::Triwulan => 'Triwulan',
            self::Semester => 'Semester',
            self::Tahunan => 'Tahunan',
        };
    }
}
