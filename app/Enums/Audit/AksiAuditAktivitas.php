<?php

namespace App\Enums\Audit;

enum AksiAuditAktivitas: string
{
    case Login = 'login';
    case Logout = 'logout';
    case LoginGagal = 'login_gagal';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Import = 'import';
    case Export = 'export';
    case Approve = 'approve';
    case Reject = 'reject';
    case Lock = 'lock';
    case Unlock = 'unlock';
    case Upload = 'upload';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Login',
            self::Logout => 'Logout',
            self::LoginGagal => 'Login Gagal',
            self::Create => 'Tambah Data',
            self::Update => 'Ubah Data',
            self::Delete => 'Hapus Data',
            self::Import => 'Import Data',
            self::Export => 'Export / Unduh',
            self::Approve => 'Disetujui',
            self::Reject => 'Ditolak',
            self::Lock => 'Dikunci',
            self::Unlock => 'Dibuka',
            self::Upload => 'Unggah Berkas',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Login, self::Create, self::Approve, self::Unlock, self::Upload => 'bg-ttdk-success-100 text-ttdk-success-700',
            self::Update, self::Import, self::Export => 'bg-ttdk-info-100 text-ttdk-info-700',
            self::Lock => 'bg-ttdk-warning-100 text-ttdk-warning-700',
            self::Delete, self::Reject, self::LoginGagal => 'bg-ttdk-error-100 text-ttdk-error-700',
            self::Logout => 'bg-ttdk-neutral-100 text-ttdk-neutral-800',
        };
    }
}
