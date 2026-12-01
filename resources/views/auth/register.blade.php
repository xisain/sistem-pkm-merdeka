@extends('layouts.auth')

@section('title', 'Register')
@section('image_title', 'Bergabung Bersama Kami')
@section('image_subtitle', 'Daftarkan akun untuk mengelola layanan dan data Puskesmas dalam satu sistem terpadu.')
@section('page_title', 'Buat Akun Baru')
@section('page_subtitle', 'Lengkapi data berikut untuk memulai.')

@section('content')
    <form class="flex flex-col gap-5" method="POST" action="{{ route('register') }}">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 gap-x-5">
            <div class="flex flex-col gap-2">
                <label for="name" class="form-label">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Enter your full name" class="form-input" />
                @error('name')
                    <span class="text-sm text-red-500">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="username" class="form-label">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" placeholder="Enter your username" autocomplete="username" class="form-input" />
                @error('username')
                    <span class="text-sm text-red-500">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="email" class="form-label">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" class="form-input" />
                @error('email')
                    <span class="text-sm text-red-500">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password" placeholder="Create a password" class="form-input" />
                @error('password')
                    <span class="text-sm text-red-500">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="password_confirmation" class="form-label">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Repeat your password" class="form-input" />
            </div>
        </div>

        <button type="submit" class="btn-primary">
            Register
        </button>
    </form>
@endsection
