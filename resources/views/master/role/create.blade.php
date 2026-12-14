@extends('layouts.app')

@section('title', 'Tambah Role — PKM Merdeka')

@section('content')
    @php
        $routePrefix = Route::has('role.index') ? 'role' : 'admin.role';
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">
        {{-- Header Halaman --}}
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route($routePrefix . '.index') }}"
                aria-label="Kembali ke daftar role"
                class="min-h-11 min-w-11 rounded-xl border border-ttdk-neutral-200 bg-white flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-brand-700 hover:border-ttdk-brand-200 hover:bg-ttdk-brand-subtle/40 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong shrink-0">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>

            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Tambah Role Baru
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Lengkapi formulir di bawah ini untuk menambahkan role akses pengguna.
                </p>
            </div>
        </div>

        @include('components.flash-alerts')

        {{-- Card Pembungkus Form --}}
        <div class="bg-white border border-ttdk-neutral-200 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center gap-2.5">
                <i class="fa-solid fa-user-shield text-ttdk-brand-600 text-sm" aria-hidden="true"></i>
                <div>
                    <h2 class="text-sm font-bold text-ttdk-neutral-700">
                        Formulir Data Role
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Nama tampilan role, slug pengenal unik, dan deskripsi tugas utama.
                    </p>
                </div>
            </div>

            <form
                action="{{ route($routePrefix . '.store') }}"
                method="POST"
                class="divide-y divide-ttdk-neutral-100"
            >
                @csrf

                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        {{-- Nama Role --}}
                        <div>
                            <label for="nama" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Nama Role
                                <span class="text-ttdk-error-600 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                id="nama"
                                name="nama"
                                value="{{ old('nama') }}"
                                required
                                maxlength="100"
                                placeholder="Contoh: Koordinator Klaster"
                                aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                                class="w-full min-h-11 px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nama') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}"
                            >
                            @error('nama')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Slug --}}
                        <div>
                            <label for="slug" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Slug Role
                                <span class="text-ttdk-error-600 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                id="slug"
                                name="slug"
                                value="{{ old('slug') }}"
                                required
                                maxlength="60"
                                pattern="[a-z0-9_-]+"
                                placeholder="Contoh: koordinator_klaster"
                                aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}"
                                class="w-full min-h-11 px-3.5 py-2.5 text-sm font-mono border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('slug') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}"
                            >
                            <p class="mt-1 text-xs text-ttdk-neutral-600">
                                Gunakan huruf kecil, angka, garis bawah (_), atau tanda hubung (-).
                            </p>
                            @error('slug')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    {{-- Deskripsi Tugas --}}
                    <div>
                        <label for="tugas" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Deskripsi Tugas
                            <span class="text-ttdk-error-600 ml-0.5" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="tugas"
                            name="tugas"
                            rows="3"
                            required
                            maxlength="255"
                            placeholder="Jelaskan tanggung jawab utama pengguna dengan role ini..."
                            aria-invalid="{{ $errors->has('tugas') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('tugas') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}"
                        >{{ old('tugas') }}</textarea>
                        @error('tugas')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

                {{-- Footer Form --}}
                <div class="px-6 py-4 bg-ttdk-neutral-50/60 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                    <a href="{{ route($routePrefix . '.index') }}"
                        class="min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition text-center inline-flex items-center justify-center">
                        <i class="fa-solid fa-xmark mr-1.5" aria-hidden="true"></i>
                        Batal
                    </a>
                    <button type="submit"
                        class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 text-white text-sm font-semibold hover:bg-ttdk-brand-800 transition focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong cursor-pointer inline-flex items-center justify-center">
                        <i class="fa-solid fa-save mr-1.5" aria-hidden="true"></i>
                        Simpan Role
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
