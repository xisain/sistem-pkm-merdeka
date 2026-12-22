
@extends('layouts.auth')

@section('title', 'Masuk — PKM Merdeka')
@section('image_title', 'Selamat Datang')
@section('image_subtitle', 'Masuk untuk mengakses dashboard dan layanan terpadu PKM Merdeka.')
@section('page_title', 'Masuk ke Akun')
@section('page_subtitle', 'Masukkan kredensial Anda untuk melanjutkan.')

@section('content')
    {{-- Error Alert --}}
    @if ($errors->any())
        <div class="mb-4">
            @include('components.flash-alerts')
        </div>
    @endif

    {{-- Login Form --}}
    <form
        method="POST"
        action="{{ route('login') }}"
        class="flex flex-col gap-5"
    >
        @csrf

        <div class="flex flex-col gap-4">

            {{-- Username --}}
            <div class="flex flex-col gap-2">
                <label for="username" class="form-label">
                    Username
                </label>

                <input
                    id="username"
                    name="username"
                    type="text"
                    value="{{ old('username') }}"
                    placeholder="Masukkan username"
                    autocomplete="username"
                    class="form-input"
                >

                @error('username')
                    <span class="text-sm text-ttdk-error-600">{{ $message }}</span>
                @enderror
            </div>

            {{-- Kata Sandi --}}
            <div class="flex flex-col gap-2">
                <label for="password" class="form-label">
                    Kata Sandi
                </label>

                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Masukkan kata sandi"
                    autocomplete="current-password"
                    class="form-input"
                >

                @error('password')
                    <span class="text-sm text-ttdk-error-600">{{ $message }}</span>
                @enderror
            </div>

            {{-- Ingat Saya --}}
            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        class="accent-ttdk-brand-600"
                    >

                    <span class="text-sm text-ttdk-neutral-700">
                        Ingat saya
                    </span>
                </label>
            </div>

        </div>

        {{-- Submit --}}
        <button
            type="submit"
            class="btn-primary"
        >
            Masuk
        </button>

        @if (Route::has('download-presensi.index'))
            <div class="pt-1 border-t border-ttdk-neutral-100 text-center">
                <a
                    href="{{ route('download-presensi.index') }}"
                    class="inline-flex items-center justify-center gap-2 min-h-11 px-3 py-2 rounded-xl text-sm font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-100/40 transition"
                >
                    <i class="fa-brands fa-android" aria-hidden="true"></i>
                    <span>Unduh Aplikasi Presensi (Android)</span>
                </a>
            </div>
        @endif

        @if (Route::has('register'))
            <p class="text-center text-sm text-ttdk-neutral-600">
                Belum punya akun?
                <a
                    href="{{ route('register') }}"
                    class="font-semibold text-ttdk-brand-700 hover:underline"
                >
                    Daftar sekarang
                </a>
            </p>
        @endif
    </form>
@endsection
