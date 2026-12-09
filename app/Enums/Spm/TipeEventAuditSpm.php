<?php

namespace App\Enums\Spm;

enum TipeEventAuditSpm: string
{
    case CapaianDisimpan = 'capaian_disimpan';
    case TargetDisimpan = 'target_disimpan';
    case TargetDisalin = 'target_disalin';
    case PeriodeDikunci = 'periode_dikunci';
    case PeriodeDibuka = 'periode_dibuka';
    case IndikatorDiubah = 'indikator_diubah';
    case BuktiDiunggah = 'bukti_diunggah';
    case BuktiDihapus = 'bukti_dihapus';

    public function label(): string
    {
        return match ($this) {
            self::CapaianDisimpan => 'Capaian Disimpan',
            self::TargetDisimpan => 'Target Tahunan Disimpan',
            self::TargetDisalin => 'Target Tahunan Disalin',
            self::PeriodeDikunci => 'Periode Dikunci',
            self::PeriodeDibuka => 'Periode Dibuka',
            self::IndikatorDiubah => 'Master Indikator Diubah',
            self::BuktiDiunggah => 'Bukti Diunggah',
            self::BuktiDihapus => 'Bukti Dihapus',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::CapaianDisimpan => 'bg-ttdk-brand-subtle text-ttdk-brand-700',
            self::TargetDisimpan, self::TargetDisalin => 'bg-ttdk-info-100 text-ttdk-info-700',
            self::PeriodeDikunci => 'bg-ttdk-warning-100 text-ttdk-warning-700',
            self::PeriodeDibuka => 'bg-ttdk-success-100 text-ttdk-success-700',
            self::IndikatorDiubah => 'bg-ttdk-neutral-100 text-ttdk-neutral-800',
            self::BuktiDiunggah => 'bg-ttdk-success-100 text-ttdk-success-700',
            self::BuktiDihapus => 'bg-ttdk-error-100 text-ttdk-error-700',
        };
    }
}
