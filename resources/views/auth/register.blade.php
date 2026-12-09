@extends('layouts.auth')

@section('title', 'Daftar Akun — PKM Merdeka')
@section('image_title', 'Bergabung Bersama Kami')
@section('image_subtitle', 'Daftarkan akun untuk mengelola layanan dan data Puskesmas dalam satu sistem terpadu.')
@section('page_title', 'Buat Akun Baru')
@section('page_subtitle', 'Lengkapi data berikut untuk memulai.')

@section('content')
    <form class="flex flex-col gap-5" method="POST" action="{{ route('register') }}">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 gap-x-5">
            <div class="flex flex-col gap-2">
                <label for="name" class="form-label">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Masukkan nama lengkap" class="form-input" />
                @error('name')
                    <span class="text-sm text-ttdk-error-600">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="username" class="form-label">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" class="form-input" />
                @error('username')
                    <span class="text-sm text-ttdk-error-600">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="email" class="form-label">Alamat Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com" class="form-input" />
                @error('email')
                    <span class="text-sm text-ttdk-error-600">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="password" class="form-label">Kata Sandi</label>
                <input id="password" name="password" type="password" placeholder="Buat kata sandi" class="form-input" />
                @error('password')
                    <span class="text-sm text-ttdk-error-600">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" class="form-input" />
            </div>
        </div>

        <button type="submit" class="btn-primary">
            Daftar
        </button>

        @if (Route::has('login'))
            <p class="text-center text-sm text-ttdk-neutral-600">
                Sudah punya akun?
                <a
                    href="{{ route('login') }}"
                    class="font-semibold text-ttdk-brand-700 hover:underline"
                >
                    Masuk
                </a>
            </p>
        @endif
    </form>
@endsection
