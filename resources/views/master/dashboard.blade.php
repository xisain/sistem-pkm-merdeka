@extends('layouts.app')

@section('title', 'Dashboard — PKM Merdeka')

@section('content')
    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">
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
            </div>
        </div>
    </div>
@endsection
