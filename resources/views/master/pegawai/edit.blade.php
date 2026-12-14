@extends('layouts.app')

@section('title', 'Ubah Pegawai — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.pegawai.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.pegawai.').'.pegawai'
            : 'admin.pegawai';

        $selectedJenisKelamin = (string) old(
            'jenis_kelamin',
            $pegawai->jenis_kelamin === null ? '' : ($pegawai->jenis_kelamin ? '1' : '0')
        );
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">

        {{-- Header Halaman --}}
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route($routePrefix . '.index') }}"
                aria-label="Kembali ke daftar pegawai"
                class="min-h-11 min-w-11 rounded-xl border border-ttdk-neutral-200 bg-white flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-brand-700 hover:border-ttdk-brand-200 hover:bg-ttdk-brand-subtle/40 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong shrink-0">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>

            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Ubah Data Pegawai
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Perbarui informasi pegawai <span class="font-semibold text-ttdk-neutral-800">{{ $pegawai->nama }}</span>.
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
                <i class="fa-solid fa-user-pen text-ttdk-brand-600 text-sm" aria-hidden="true"></i>

                <div>
                    <h2 class="text-sm font-bold text-ttdk-neutral-700">
                        Formulir Data Pegawai
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Identitas, kepegawaian, pendidikan, dan informasi izin praktik.
                    </p>
                </div>
            </div>

            {{-- Form --}}
            <form
                action="{{ route($routePrefix . '.update', $pegawai) }}"
                method="POST"
                class="divide-y divide-ttdk-neutral-100">

                @csrf
                @method('PUT')

                {{-- ================================================= --}}
                {{-- 1. IDENTITAS PEGAWAI --}}
                {{-- ================================================= --}}
                <div class="p-6 space-y-5">

                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-id-card text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Identitas Pegawai
                        </h3>
                    </div>

                    {{-- Nama --}}
                    <div>
                        <label for="nama"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Nama Lengkap
                            <span class="text-ttdk-error-600 ml-0.5" aria-hidden="true">*</span>
                        </label>

                        <input type="text"
                            id="nama"
                            name="nama"
                            value="{{ old('nama', $pegawai->nama) }}"
                            required
                            maxlength="255"
                            placeholder="Masukkan nama lengkap"
                            aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nama') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                        @error('nama')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- NIP dan NIK --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- NIP --}}
                        <div>
                            <label for="nip"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                NIP
                            </label>

                            <input type="text"
                                id="nip"
                                name="nip"
                                value="{{ old('nip', $pegawai->nip) }}"
                                maxlength="255"
                                placeholder="Masukkan NIP"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nip') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            @error('nip')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- NIK --}}
                        <div>
                            <label for="nik"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                NIK
                            </label>

                            <input type="text"
                                id="nik"
                                name="nik"
                                value="{{ old('nik', $pegawai->nik) }}"
                                maxlength="16"
                                inputmode="numeric"
                                placeholder="Masukkan NIK 16 digit"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nik') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            @error('nik')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    {{-- Jenis Kelamin --}}
                    <div>
                        <label for="jenis_kelamin"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Jenis Kelamin
                        </label>

                        <div class="relative">
                            <select id="jenis_kelamin"
                                name="jenis_kelamin"
                                class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('jenis_kelamin') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                                <option value="">-- Pilih Jenis Kelamin --</option>

                                <option value="1" {{ $selectedJenisKelamin === '1' ? 'selected' : '' }}>
                                    Laki-laki
                                </option>

                                <option value="0" {{ $selectedJenisKelamin === '0' ? 'selected' : '' }}>
                                    Perempuan
                                </option>
                            </select>

                            <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-600">
                                <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                            </span>
                        </div>

                        @error('jenis_kelamin')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Tempat dan Tanggal Lahir --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Tempat --}}
                        <div>
                            <label for="tempat"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tempat Lahir
                            </label>

                            <input type="text"
                                id="tempat"
                                name="tempat"
                                value="{{ old('tempat', $pegawai->tempat) }}"
                                maxlength="255"
                                placeholder="Masukkan tempat lahir"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('tempat') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            @error('tempat')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Tanggal Lahir --}}
                        <div>
                            <label for="tanggal_lahir"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tanggal Lahir
                            </label>

                            <input type="date"
                                id="tanggal_lahir"
                                name="tanggal_lahir"
                                value="{{ old('tanggal_lahir', $pegawai->tanggal_lahir?->format('Y-m-d')) }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('tanggal_lahir') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                            @error('tanggal_lahir')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    {{-- Agama dan Status Perkawinan --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Agama --}}
                        <div>
                            <label for="agama"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Agama
                            </label>

                            <div class="relative">
                                <select id="agama"
                                    name="agama"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('agama') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                                    <option value="">-- Pilih Agama --</option>

                                    @foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'] as $agama)
                                        <option value="{{ $agama }}" {{ old('agama', $pegawai->agama) === $agama ? 'selected' : '' }}>
                                            {{ $agama }}
                                        </option>
                                    @endforeach
                                </select>

                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-600">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>

                            @error('agama')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Status Perkawinan --}}
                        <div>
                            <label for="status_perkawinan"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Status Perkawinan
                            </label>

                            <div class="relative">
                                <select id="status_perkawinan"
                                    name="status_perkawinan"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('status_perkawinan') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                                    <option value="">-- Pilih Status --</option>

                                    @foreach (['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'] as $status)
                                        <option value="{{ $status }}" {{ old('status_perkawinan', $pegawai->status_perkawinan) === $status ? 'selected' : '' }}>
                                            {{ $status }}
                                        </option>
                                    @endforeach
                                </select>

                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-600">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>

                            @error('status_perkawinan')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                </div>

                {{-- ================================================= --}}
                {{-- 2. DATA KEPEGAWAIAN --}}
                {{-- ================================================= --}}
                <div class="p-6 space-y-5">

                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-briefcase text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Data Kepegawaian
                        </h3>
                    </div>

                    {{-- Jabatan dan Unit --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Jabatan --}}
                        <div>
                            <label for="jabatan_id"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Jabatan
                            </label>

                            <div class="relative">
                                <select id="jabatan_id"
                                    name="jabatan_id"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('jabatan_id') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                                    <option value="">-- Pilih Jabatan --</option>

                                    @foreach ($jabatan as $jb)
                                        <option value="{{ $jb->id }}"
                                            {{ (string) old('jabatan_id', $pegawai->jabatan_id) === (string) $jb->id ? 'selected' : '' }}>
                                            {{ $jb->nama_jabatan }}
                                        </option>
                                    @endforeach
                                </select>

                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-600">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>

                            @error('jabatan_id')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Unit --}}
                        <div>
                            <label for="unit_id"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Unit
                            </label>

                            <div class="relative">
                                <select id="unit_id"
                                    name="unit_id"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('unit_id') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                                    <option value="">-- Pilih Unit --</option>

                                    @foreach ($unit as $ut)
                                        <option value="{{ $ut->id }}"
                                            {{ (string) old('unit_id', $pegawai->unit_id) === (string) $ut->id ? 'selected' : '' }}>
                                            {{ $ut->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>

                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-600">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>

                            @error('unit_id')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    {{-- Status Kepegawaian --}}
                    <div>
                        <label for="status_kepegawaian"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Status Kepegawaian
                        </label>

                        <input type="text"
                            id="status_kepegawaian"
                            name="status_kepegawaian"
                            value="{{ old('status_kepegawaian', $pegawai->status_kepegawaian) }}"
                            maxlength="255"
                            placeholder="Contoh: PNS, PPPK, Honorer"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('status_kepegawaian') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                        @error('status_kepegawaian')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Golongan dan TMT --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Golongan --}}
                        <div>
                            <label for="golongan_ruang"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Golongan / Ruang
                            </label>

                            <input type="text"
                                id="golongan_ruang"
                                name="golongan_ruang"
                                value="{{ old('golongan_ruang', $pegawai->golongan_ruang) }}"
                                maxlength="255"
                                placeholder="Contoh: III/a"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('golongan_ruang') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            @error('golongan_ruang')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- TMT --}}
                        <div>
                            <label for="tmt_golongan"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                TMT Golongan
                            </label>

                            <input type="date"
                                id="tmt_golongan"
                                name="tmt_golongan"
                                value="{{ old('tmt_golongan', $pegawai->tmt_golongan?->format('Y-m-d')) }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('tmt_golongan') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                            @error('tmt_golongan')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    {{-- Masa Kerja --}}
                    <fieldset>
                        <legend class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Masa Kerja
                        </legend>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                            {{-- Tahun --}}
                            <div>
                                <div class="relative">
                                    <label for="masa_kerja_tahun" class="sr-only">Masa Kerja (Tahun)</label>
                                    <input type="number"
                                        id="masa_kerja_tahun"
                                        name="masa_kerja_tahun"
                                        min="0"
                                        max="65535"
                                        value="{{ old('masa_kerja_tahun', $pegawai->masa_kerja_tahun) }}"
                                        placeholder="0"
                                        aria-invalid="{{ $errors->has('masa_kerja_tahun') ? 'true' : 'false' }}"
                                        @error('masa_kerja_tahun') aria-describedby="masa_kerja_tahun_error" @enderror
                                        class="w-full px-3.5 py-2.5 pr-16 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('masa_kerja_tahun') ? 'border-ttdk-error-600 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">

                                    <span class="absolute right-3 inset-y-0 flex items-center text-xs text-ttdk-neutral-600" aria-hidden="true">
                                        Tahun
                                    </span>
                                </div>

                                @error('masa_kerja_tahun')
                                    <p id="masa_kerja_tahun_error" role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>

                            {{-- Bulan --}}
                            <div>
                                <div class="relative">
                                    <label for="masa_kerja_bulan" class="sr-only">Masa Kerja (Bulan)</label>
                                    <input type="number"
                                        id="masa_kerja_bulan"
                                        name="masa_kerja_bulan"
                                        min="0"
                                        max="11"
                                        value="{{ old('masa_kerja_bulan', $pegawai->masa_kerja_bulan) }}"
                                        placeholder="0"
                                        aria-invalid="{{ $errors->has('masa_kerja_bulan') ? 'true' : 'false' }}"
                                        @error('masa_kerja_bulan') aria-describedby="masa_kerja_bulan_error" @enderror
                                        class="w-full px-3.5 py-2.5 pr-16 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('masa_kerja_bulan') ? 'border-ttdk-error-600 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">

                                    <span class="absolute right-3 inset-y-0 flex items-center text-xs text-ttdk-neutral-600" aria-hidden="true">
                                        Bulan
                                    </span>
                                </div>

                                @error('masa_kerja_bulan')
                                    <p id="masa_kerja_bulan_error" role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            </div>
                        </div>
                    </fieldset>

                </div>

                {{-- ================================================= --}}
                {{-- 3. DATA PENDIDIKAN --}}
                {{-- ================================================= --}}
                <div class="p-6 space-y-5">

                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-graduation-cap text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Data Pendidikan
                        </h3>
                    </div>

                    {{-- Pendidikan --}}
                    <div>
                        <label for="pendidikan"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Pendidikan Terakhir
                        </label>

                        <input type="text"
                            id="pendidikan"
                            name="pendidikan"
                            value="{{ old('pendidikan', $pegawai->pendidikan) }}"
                            maxlength="255"
                            placeholder="Contoh: S1 Keperawatan"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('pendidikan') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                        @error('pendidikan')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Nama Sekolah dan Tahun Lulus --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Nama Sekolah --}}
                        <div>
                            <label for="nama_sekolah"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Nama Sekolah / Perguruan Tinggi
                            </label>

                            <input type="text"
                                id="nama_sekolah"
                                name="nama_sekolah"
                                value="{{ old('nama_sekolah', $pegawai->nama_sekolah) }}"
                                maxlength="255"
                                placeholder="Masukkan nama institusi"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nama_sekolah') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            @error('nama_sekolah')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Tahun Lulus --}}
                        <div>
                            <label for="tahun_lulus"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tahun Lulus
                            </label>

                            <input type="number"
                                id="tahun_lulus"
                                name="tahun_lulus"
                                min="0"
                                max="65535"
                                value="{{ old('tahun_lulus', $pegawai->tahun_lulus) }}"
                                placeholder="Contoh: 2020"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('tahun_lulus') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                            @error('tahun_lulus')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    {{-- Nomor Ijazah --}}
                    <div>
                        <label for="nomor_ijazah"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Nomor Ijazah
                        </label>

                        <input type="text"
                            id="nomor_ijazah"
                            name="nomor_ijazah"
                            value="{{ old('nomor_ijazah', $pegawai->nomor_ijazah) }}"
                            maxlength="255"
                            placeholder="Masukkan nomor ijazah"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nomor_ijazah') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                        @error('nomor_ijazah')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                </div>

                {{-- ================================================= --}}
                {{-- 4. DATA STR --}}
                {{-- ================================================= --}}
                <div class="p-6 space-y-5">

                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-certificate text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Surat Tanda Registrasi (STR)
                        </h3>
                    </div>

                    {{-- Wajib STR --}}
                    <fieldset>
                        <legend class="block text-sm font-semibold text-ttdk-neutral-800 mb-2">
                            Wajib STR
                        </legend>

                        <div class="flex flex-wrap gap-3">
                            @foreach ([1 => 'Ya', 0 => 'Tidak'] as $value => $label)
                                <label class="flex items-center gap-3 px-4 py-3 border border-ttdk-neutral-200 rounded-xl cursor-pointer transition-colors hover:border-ttdk-neutral-300 has-checked:border-ttdk-brand-strong has-checked:bg-ttdk-brand-subtle/40">

                                    <input type="radio"
                                        name="wajib_str"
                                        value="{{ $value }}"
                                        {{ (string) old('wajib_str', $pegawai->wajib_str ? '1' : '0') === (string) $value ? 'checked' : '' }}
                                        class="w-4 h-4 accent-ttdk-brand-600 shrink-0">

                                    <span class="text-sm font-medium text-ttdk-neutral-800">
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        @error('wajib_str')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </fieldset>

                    {{-- Nomor STR --}}
                    <div>
                        <label for="str_nomor"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Nomor STR
                        </label>

                        <input type="text"
                            id="str_nomor"
                            name="str_nomor"
                            value="{{ old('str_nomor', $pegawai->str_nomor) }}"
                            maxlength="255"
                            placeholder="Masukkan nomor STR"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('str_nomor') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                        @error('str_nomor')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- STR Seumur Hidup --}}
                    <fieldset>
                        <legend class="block text-sm font-semibold text-ttdk-neutral-800 mb-2">
                            STR Seumur Hidup
                        </legend>

                        <div class="flex flex-wrap gap-3">
                            @foreach ([1 => 'Ya', 0 => 'Tidak'] as $value => $label)
                                <label class="flex items-center gap-3 px-4 py-3 border border-ttdk-neutral-200 rounded-xl cursor-pointer transition-colors hover:border-ttdk-neutral-300 has-checked:border-ttdk-brand-strong has-checked:bg-ttdk-brand-subtle/40">

                                    <input type="radio"
                                        name="str_seumur_hidup"
                                        value="{{ $value }}"
                                        {{ (string) old('str_seumur_hidup', $pegawai->str_seumur_hidup ? '1' : '0') === (string) $value ? 'checked' : '' }}
                                        class="w-4 h-4 accent-ttdk-brand-600 shrink-0">

                                    <span class="text-sm font-medium text-ttdk-neutral-800">
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        @error('str_seumur_hidup')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </fieldset>

                    {{-- Tanggal STR --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Periode --}}
                        <div>
                            <label for="str_periode"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tanggal STR
                            </label>

                            <input type="date"
                                id="str_periode"
                                name="str_periode"
                                value="{{ old('str_periode', $pegawai->str_periode?->format('Y-m-d')) }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('str_periode') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                            @error('str_periode')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Kadaluarsa --}}
                        <div>
                            <label for="str_kadaluarsa"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tanggal Kadaluarsa STR
                            </label>

                            <input type="date"
                                id="str_kadaluarsa"
                                name="str_kadaluarsa"
                                value="{{ old('str_kadaluarsa', $pegawai->str_kadaluarsa?->format('Y-m-d')) }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('str_kadaluarsa') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                            @error('str_kadaluarsa')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                </div>

                {{-- ================================================= --}}
                {{-- 5. DATA SIP --}}
                {{-- ================================================= --}}
                <div class="p-6 space-y-5">

                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-file-medical text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Surat Izin Praktik (SIP)
                        </h3>
                    </div>

                    {{-- Nomor SIP --}}
                    <div>
                        <label for="sip_nomor"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Nomor SIP
                        </label>

                        <input type="text"
                            id="sip_nomor"
                            name="sip_nomor"
                            value="{{ old('sip_nomor', $pegawai->sip_nomor) }}"
                            maxlength="255"
                            placeholder="Masukkan nomor SIP"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('sip_nomor') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                        @error('sip_nomor')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Periode dan Kadaluarsa --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Periode --}}
                        <div>
                            <label for="sip_periode"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tanggal SIP
                            </label>

                            <input type="date"
                                id="sip_periode"
                                name="sip_periode"
                                value="{{ old('sip_periode', $pegawai->sip_periode?->format('Y-m-d')) }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('sip_periode') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                            @error('sip_periode')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Kadaluarsa --}}
                        <div>
                            <label for="sip_kadaluarsa"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tanggal Kadaluarsa SIP
                            </label>

                            <input type="date"
                                id="sip_kadaluarsa"
                                name="sip_kadaluarsa"
                                value="{{ old('sip_kadaluarsa', $pegawai->sip_kadaluarsa?->format('Y-m-d')) }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('sip_kadaluarsa') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">

                            @error('sip_kadaluarsa')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                </div>

                {{-- ================================================= --}}
                {{-- 6. INFORMASI KONTAK --}}
                {{-- ================================================= --}}
                <div class="p-6 space-y-5">

                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-address-book text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Informasi Kontak
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Email --}}
                        <div>
                            <label for="email"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Email
                                <span class="text-ttdk-error-600 ml-0.5" aria-hidden="true">*</span>
                            </label>

                            <input type="email"
                                id="email"
                                name="email"
                                value="{{ old('email', $pegawai->email) }}"
                                maxlength="255"
                                placeholder="nama@email.com"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('email') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}" required>

                            @error('email')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Nomor HP --}}
                        <div>
                            <label for="nomor_hp"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Nomor HP
                            </label>

                            <input type="tel"
                                id="nomor_hp"
                                name="nomor_hp"
                                value="{{ old('nomor_hp', $pegawai->nomor_hp) }}"
                                maxlength="20"
                                placeholder="Contoh: 081234567890"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nomor_hp') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            @error('nomor_hp')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Username --}}
                        <div>
                            <label for="username"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Username Login
                            </label>

                            <input type="text"
                                id="username"
                                name="username"
                                value="{{ old('username', $pegawai->user?->username) }}"
                                maxlength="255"
                                placeholder="Masukkan username login"
                                autocomplete="username"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('username') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            @error('username')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Role Akun --}}
                        <div>
                            <label for="role_id"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Role Akun
                            </label>

                            @if ($pegawai->user === null)
                                <input
                                    id="role_id"
                                    type="text"
                                    value="Pegawai belum memiliki akun login"
                                    readonly
                                    disabled
                                    class="w-full px-3.5 py-2.5 text-sm border border-ttdk-neutral-200 rounded-xl bg-ttdk-neutral-50 text-ttdk-neutral-600 cursor-not-allowed"
                                >
                            @elseif ($canAssignRole ?? false)
                                <div class="relative">
                                    <select id="role_id"
                                        name="role_id"
                                        class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('role_id') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                        @foreach ($roles ?? [] as $roleOption)
                                            <option value="{{ $roleOption->id }}" @selected((string) old('role_id', $pegawai->user->role_id) === (string) $roleOption->id)>
                                                {{ $roleOption->nama }} ({{ $roleOption->slug }})
                                            </option>
                                        @endforeach
                                    </select>

                                    <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-600">
                                        <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-ttdk-neutral-600">
                                    Mengubah role akan langsung memengaruhi hak akses akun pegawai ini.
                                </p>
                                @error('role_id')
                                    <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                        <span>{{ $message }}</span>
                                    </p>
                                @enderror
                            @else
                                <input
                                    id="role_id"
                                    type="text"
                                    value="{{ $pegawai->user->role?->nama ?? 'Belum ditetapkan' }}"
                                    readonly
                                    disabled
                                    aria-describedby="role_id_help"
                                    class="w-full px-3.5 py-2.5 text-sm border border-ttdk-neutral-200 rounded-xl bg-ttdk-neutral-50 text-ttdk-neutral-600 cursor-not-allowed"
                                >
                                <p id="role_id_help" class="mt-1 text-xs text-ttdk-neutral-600">
                                    Pengubahan role akun hanya dapat dilakukan oleh Admin atau Programmer.
                                </p>
                            @endif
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
                        Perbarui Pegawai
                    </button>
                </div>

            </form>
        </div>
    </div>
@endsection
