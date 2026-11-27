<?php

namespace App\Enums\SPM;

enum AksiRiwayatData: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Submitted = 'submitted';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Dibuat',
            self::Updated => 'Diperbarui',
            self::Submitted => 'Diajukan',
            self::Verified => 'Diverifikasi',
            self::Rejected => 'Ditolak',
        };
    }
}
