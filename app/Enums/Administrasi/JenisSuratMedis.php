<?php

namespace App\Enums\Administrasi;

enum JenisSuratMedis: string
{
    case Sehat = 'sehat';
    case Sakit = 'sakit';

    public function label(): string
    {
        return match ($this) {
            self::Sehat => 'Surat Keterangan Sehat',
            self::Sakit => 'Surat Keterangan Sakit',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Sehat => 'Surat Sehat',
            self::Sakit => 'Surat Sakit',
        };
    }

    public function judulDokumen(): string
    {
        return match ($this) {
            self::Sehat => 'SURAT KETERANGAN SEHAT',
            self::Sakit => 'SURAT KETERANGAN SAKIT',
        };
    }

    public function kodeKlasifikasi(): string
    {
        return match ($this) {
            self::Sehat => (string) config('administrasi.penomoran.kode_klasifikasi_sehat', '440'),
            self::Sakit => (string) config('administrasi.penomoran.kode_klasifikasi_sakit', '440'),
        };
    }

    public function kodeJenis(): string
    {
        return match ($this) {
            self::Sehat => (string) config('administrasi.penomoran.kode_jenis_sehat', 'SKS'),
            self::Sakit => (string) config('administrasi.penomoran.kode_jenis_sakit', 'SKT'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Sehat => 'bg-ttdk-success-100 text-ttdk-success-700',
            self::Sakit => 'bg-ttdk-warning-100 text-ttdk-warning-700',
        };
    }
}
