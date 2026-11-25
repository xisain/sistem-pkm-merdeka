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
                <input id="name" name="name" type="text" placeholder="Enter your full name" class="form-input" />
            </div>

            <div class="flex flex-col gap-2">
                <label for="email" class="form-label">Email address</label>
                <input id="email" name="email" type="email" placeholder="you@example.com" class="form-input" />
            </div>

            <div class="flex flex-col gap-2">
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password" placeholder="Create a password" class="form-input" />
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
