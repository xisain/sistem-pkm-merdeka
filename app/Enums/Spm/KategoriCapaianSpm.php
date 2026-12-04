<?php

namespace App\Enums\Spm;

enum KategoriCapaianSpm: string
{
    case Tercapai = 'tercapai';
    case HampirTercapai = 'hampir_tercapai';
    case PerluPerhatian = 'perlu_perhatian';
    case BelumAdaTarget = 'belum_ada_target';

    public function label(): string
    {
        return match ($this) {
            self::Tercapai => 'Tercapai',
            self::HampirTercapai => 'Hampir Tercapai',
            self::PerluPerhatian => 'Perlu Perhatian',
            self::BelumAdaTarget => 'Belum Ada Target',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Tercapai => 'bg-ttdk-success-100 text-ttdk-success-700',
            self::HampirTercapai => 'bg-ttdk-warning-100 text-ttdk-warning-700',
            self::PerluPerhatian => 'bg-ttdk-error-100 text-ttdk-error-700',
            self::BelumAdaTarget => 'bg-ttdk-neutral-100 text-ttdk-neutral-700',
        };
    }

    public function iconClass(): string
    {
        return match ($this) {
            self::Tercapai => 'fa-solid fa-circle-check',
            self::HampirTercapai => 'fa-solid fa-triangle-exclamation',
            self::PerluPerhatian => 'fa-solid fa-circle-xmark',
            self::BelumAdaTarget => 'fa-solid fa-circle-minus',
        };
    }
}
