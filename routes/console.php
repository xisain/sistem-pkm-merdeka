<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat presensi masuk (Senin–Sabtu pukul 07:15 WIB untuk pegawai yang jadwalnya masuk dan belum absen)
Schedule::command('absensi:send-reminders presensi_masuk')
    ->days([1, 2, 3, 4, 5, 6])
    ->at('07:15')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// Pengingat presensi keluar untuk shift pulang siang (Jumat/Sabtu 11:30 & Kader Pustu 12:00)
Schedule::command('absensi:send-reminders presensi_keluar --pulang-before=12:00')
    ->days([1, 2, 3, 4, 5, 6])
    ->at('11:25')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// Pengingat presensi keluar standar (Senin–Jumat pukul 15:55 WIB untuk yang sudah masuk dan belum pulang)
Schedule::command('absensi:send-reminders presensi_keluar')
    ->weekdays()
    ->at('15:55')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// Backup harian otomatis database SQL & storage + pembersihan sesuai retensi
if (config('backup.schedule_enabled', true)) {
    Schedule::command('backup:run --type=full --prune')
        ->dailyAt((string) config('backup.schedule_time', '02:00'))
        ->timezone('Asia/Jakarta')
        ->withoutOverlapping(60)
        ->runInBackground();
}
