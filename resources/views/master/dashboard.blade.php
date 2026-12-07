@extends('layouts.app')

@section('title', 'Dashboard — PKM Merdeka')

@section('content')
    @php
        $roleSlug = auth()->user()?->role?->slug;
        $absensiRouteName = match ($roleSlug) {
            'admin' => 'admin.absensi.dashboard',
            'programmer' => 'programmer.absensi.dashboard',
            'kapus' => 'kepala-puskesmas.absensi.dashboard',
            'kepala_tu' => 'kepala-tu.absensi.dashboard',
            'pegawai' => 'pegawai.absensi.dashboard',
            default => 'absensi.dashboard',
        };
        $absensiUrl = Route::has($absensiRouteName) ? route($absensiRouteName) : route('absensi.dashboard');
    @endphp

    <div class="px-2 sm:px-4 py-4">
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-semibold text-ttdk-brand-700 mb-3">
                        <span class="w-1.5 h-1.5 rounded-full bg-ttdk-brand-600" aria-hidden="true"></span>
                        {{ auth()->user()?->role?->nama ?? 'Pengguna Aktif' }}
                    </span>
                    <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                        Selamat Datang, {{ auth()->user()?->name ?? 'Pengguna' }}
                    </h1>
                    <p class="text-sm text-ttdk-neutral-600 mt-1">
                        Sistem Informasi Terpadu Puskesmas Merdeka Kota Bogor.
                    </p>
                </div>

                <a
                    href="{{ $absensiUrl }}"
                    class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 active:scale-[0.99] text-white text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong shrink-0"
                >
                    <i class="fa-solid fa-fingerprint" aria-hidden="true"></i>
                    <span>Presensi Sekarang</span>
                </a>
            </div>
        </div>
    </div>
@endsection
