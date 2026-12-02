<?php

namespace App\Enums\Absensi;

enum StatusPengajuanAbsensi: string
{
    case Menunggu = 'Menunggu';
    case Disetujui = 'Disetujui';
    case Ditolak = 'Ditolak';

    public function label(): string
    {
        return $this->value;
    }
}
