<?php

namespace App\Enums\Absensi;

enum TipeEventAudit: string
{
    case GagalRadius = 'gagal_radius';
    case GagalAkurasiGps = 'gagal_akurasi_gps';
    case GagalIpKantor = 'gagal_ip_kantor';
    case MultiAkunPerangkat = 'multi_akun_perangkat';
    case GagalBatasWaktu = 'gagal_batas_waktu';
    case GagalSelfie = 'gagal_selfie';
    case PengajuanDisetujui = 'pengajuan_disetujui';
    case PengajuanDitolak = 'pengajuan_ditolak';

    public function label(): string
    {
        return match ($this) {
            self::GagalRadius => 'Di Luar Radius GPS',
            self::GagalAkurasiGps => 'Akurasi GPS Tidak Valid',
            self::GagalIpKantor => 'IP Bukan WiFi Kantor',
            self::MultiAkunPerangkat => 'Multi-Akun 1 Perangkat',
            self::GagalBatasWaktu => 'Di Luar Batas Waktu',
            self::GagalSelfie => 'Foto Selfie Tidak Valid',
            self::PengajuanDisetujui => 'Pengajuan Disetujui',
            self::PengajuanDitolak => 'Pengajuan Ditolak',
        };
    }
}
