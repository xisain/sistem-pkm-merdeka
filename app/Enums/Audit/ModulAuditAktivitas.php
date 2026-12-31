<?php

namespace App\Enums\Audit;

enum ModulAuditAktivitas: string
{
    case Auth = 'auth';
    case Master = 'master';
    case Absensi = 'absensi';
    case Spm = 'spm';
    case Sistem = 'sistem';
    case Administrasi = 'administrasi';

    public function label(): string
    {
        return match ($this) {
            self::Auth => 'Autentikasi',
            self::Master => 'Master Data',
            self::Absensi => 'Absensi',
            self::Spm => 'SPM Kesehatan',
            self::Sistem => 'Sistem',
            self::Administrasi => 'Administrasi',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Auth => 'bg-ttdk-neutral-100 text-ttdk-neutral-800',
            self::Master => 'bg-ttdk-info-100 text-ttdk-info-700',
            self::Absensi => 'bg-ttdk-warning-100 text-ttdk-warning-700',
            self::Spm => 'bg-ttdk-brand-subtle text-ttdk-brand-700',
            self::Sistem => 'bg-ttdk-success-100 text-ttdk-success-700',
            self::Administrasi => 'bg-ttdk-turquoise-100 text-ttdk-turquoise-700',
        };
    }
}
