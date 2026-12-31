<?php

return [
    'kop' => [
        'pemerintah' => env('ADMINISTRASI_KOP_PEMERINTAH', 'PEMERINTAH KOTA BOGOR'),
        'dinas' => env('ADMINISTRASI_KOP_DINAS', 'DINAS KESEHATAN'),
        'nama_instansi' => env('ADMINISTRASI_KOP_INSTANSI', 'UPTD PUSKESMAS MERDEKA'),
        'alamat' => env('ADMINISTRASI_KOP_ALAMAT', 'Jl. Merdeka No. 119, Kel. Ciwaringin, Kec. Bogor Tengah, Kota Bogor 16124'),
        'telepon' => env('ADMINISTRASI_KOP_TELEPON', '(0251) 8324041'),
        'email' => env('ADMINISTRASI_KOP_EMAIL', 'pkm.merdeka@kotabogor.go.id'),
        'kota' => env('ADMINISTRASI_KOP_KOTA', 'Bogor'),
    ],

    'penomoran' => [
        'kode_instansi' => env('ADMINISTRASI_KODE_INSTANSI', 'PKM-MDK'),
        'kode_klasifikasi_sehat' => env('ADMINISTRASI_KODE_SEHAT', '440'),
        'kode_klasifikasi_sakit' => env('ADMINISTRASI_KODE_SAKIT', '440'),
        'kode_jenis_sehat' => env('ADMINISTRASI_PREFIX_SEHAT', 'SKS'),
        'kode_jenis_sakit' => env('ADMINISTRASI_PREFIX_SAKIT', 'SKT'),
    ],
];
