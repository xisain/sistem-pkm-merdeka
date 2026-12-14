@extends('layouts.app')

@section('title', 'Ubah Jabatan — PKM Merdeka')

@section('content')
    @php
        $routePrefix = Route::has('jabatan.index') ? 'jabatan' : 'admin.jabatan';
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">

        {{-- Header Halaman --}}
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route($routePrefix . '.index') }}"
                aria-label="Kembali ke daftar jabatan"
                class="min-h-11 min-w-11 rounded-xl border border-ttdk-neutral-200 bg-white flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-brand-700 hover:border-ttdk-brand-200 hover:bg-ttdk-brand-subtle/40 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong shrink-0">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>

            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Ubah Jabatan
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Perbarui informasi jabatan <span class="font-semibold text-ttdk-neutral-800">{{ $jabatan->nama_jabatan }}</span>.
                </p>
            </div>
        </div>

        {{-- Error Summary --}}
        @if ($errors->any())
            <div role="alert"
                aria-labelledby="error-summary-title"
                class="mb-6 flex gap-3 px-4 py-3.5 bg-ttdk-error-100 border border-(--ttdk-stroke-status-error)/30 rounded-xl text-sm">

                <div class="shrink-0 pt-0.5">
                    <i class="fa-solid fa-circle-exclamation text-ttdk-error-600 text-base"
                        aria-hidden="true"></i>
                </div>

                <div>
                    <p id="error-summary-title" class="font-semibold text-ttdk-error-700 mb-1">
                        Terdapat {{ $errors->count() }} kesalahan yang perlu diperbaiki:
                    </p>

                    <ul class="list-disc list-inside space-y-0.5 text-ttdk-error-700/90">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- Card Pembungkus Form --}}
        <div class="bg-white border border-ttdk-neutral-200 rounded-2xl shadow-ttdk-sm overflow-hidden">

            {{-- Header Card --}}
            <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center gap-2.5">
                <i class="fa-solid fa-briefcase text-ttdk-brand-600 text-sm" aria-hidden="true"></i>

                <div>
                    <h2 class="text-sm font-bold text-ttdk-neutral-700">
                        Formulir Data Jabatan
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Nama jabatan dan klasifikasi jenis jabatan (struktural, fungsional, atau pelaksana).
                    </p>
                </div>
            </div>

            {{-- Form --}}
            <form
                action="{{ route($routePrefix . '.update', $jabatan) }}"
                method="POST"
                class="divide-y divide-ttdk-neutral-100">

                @csrf
                @method('PUT')

                {{-- ================================================= --}}
                {{-- 1. INFORMASI JABATAN --}}
                {{-- ================================================= --}}
                <div class="p-6 space-y-5">

                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-id-badge text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Informasi Jabatan
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Nama Jabatan --}}
                        <div>
                            <label for="nama_jabatan"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Nama Jabatan
                                <span class="text-ttdk-error-600 ml-0.5" aria-hidden="true">*</span>
                            </label>

                            <input type="text"
                                id="nama_jabatan"
                                name="nama_jabatan"
                                value="{{ old('nama_jabatan', $jabatan->nama_jabatan) }}"
                                required
                                maxlength="255"
                                placeholder="Contoh: Dokter Ahli Pertama"
                                aria-invalid="{{ $errors->has('nama_jabatan') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nama_jabatan') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            @error('nama_jabatan')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Jenis Jabatan --}}
                        <div>
                            <label for="jenis_jabatan"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Jenis Jabatan
                            </label>

                            <div class="relative">
                                <select id="jenis_jabatan"
                                    name="jenis_jabatan"
                                    aria-invalid="{{ $errors->has('jenis_jabatan') ? 'true' : 'false' }}"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('jenis_jabatan') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">

                                    <option value="">-- Pilih Jenis Jabatan --</option>

                                    @foreach (['Struktural', 'Fungsional', 'Pelaksana'] as $jenis)
                                        <option value="{{ $jenis }}" {{ old('jenis_jabatan', $jabatan->jenis_jabatan) === $jenis ? 'selected' : '' }}>
                                            {{ $jenis }}
                                        </option>
                                    @endforeach
                                </select>

                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-600">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>

                            @error('jenis_jabatan')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                </div>

                {{-- ================================================= --}}
                {{-- FOOTER FORM --}}
                {{-- ================================================= --}}
                <div class="px-6 py-4 bg-ttdk-neutral-50/60 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">

                    <a href="{{ route($routePrefix . '.index') }}"
                        class="px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition text-center">
                        <i class="fa-solid fa-xmark mr-1.5" aria-hidden="true"></i>
                        Batal
                    </a>

                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-ttdk-brand-700 text-white text-sm font-semibold hover:bg-ttdk-brand-800 transition focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong cursor-pointer">
                        <i class="fa-solid fa-save mr-1.5" aria-hidden="true"></i>
                        Perbarui Jabatan
                    </button>
                </div>

            </form>
        </div>
    </div>
@endsection
