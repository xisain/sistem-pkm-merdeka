<?php

namespace App\Enums\Spm;

enum StatusPeriodeSpm: string
{
    case Terbuka = 'terbuka';
    case Terkunci = 'terkunci';

    public function label(): string
    {
        return match ($this) {
            self::Terbuka => 'Terbuka',
            self::Terkunci => 'Terkunci',
        };
    }

    public function isLocked(): bool
    {
        return $this === self::Terkunci;
    }
}
