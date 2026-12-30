<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Disk & Direktori Penyimpanan Hasil Backup
    |--------------------------------------------------------------------------
    |
    | Hasil arsip backup (.zip) disimpan pada disk privat lokal secara default
    | agar tidak dapat diakses publik secara langsung dan cepat diunduh admin.
    |
    */

    'disk' => env('BACKUP_DISK', 'local'),

    'directory' => env('BACKUP_DIRECTORY', 'backups'),

    /*
    |--------------------------------------------------------------------------
    | Penjadwalan Otomatis & Retensi
    |--------------------------------------------------------------------------
    |
    | Backup otomatis berjalan harian sesuai waktu WIB yang dikonfigurasi.
    | File backup yang lebih lama dari retention_days akan dibersihkan otomatis
    | dengan tetap mempertahankan minimal min_keep arsip terbaru.
    |
    */

    'schedule_enabled' => filter_var(env('BACKUP_SCHEDULE_ENABLED', true), FILTER_VALIDATE_BOOL),

    'schedule_time' => env('BACKUP_SCHEDULE_TIME', '02:00'),

    'retention_days' => max(1, (int) env('BACKUP_RETENTION_DAYS', 7)),

    'min_keep' => max(1, (int) env('BACKUP_MIN_KEEP', 1)),

    /*
    |--------------------------------------------------------------------------
    | Pengaturan Dump Database & Pengecualian Storage
    |--------------------------------------------------------------------------
    */

    'process_timeout' => max(30, (int) env('BACKUP_PROCESS_TIMEOUT', 300)),

    'pg_dump_binary' => env('BACKUP_PG_DUMP_BINARY', 'pg_dump'),

    'mysqldump_binary' => env('BACKUP_MYSQLDUMP_BINARY', 'mysqldump'),

    'exclude_paths' => [
        '.gitignore',
        'livewire-tmp',
    ],

];
