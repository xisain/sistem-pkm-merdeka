@extends('layouts.app')

@section('title', 'Ubah Lokasi — PKM Merdeka')

@section('content')
    @php
        $routePrefix = Route::has('lokasi.index') ? 'lokasi' : 'admin.lokasi';
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">

        {{-- Header Halaman --}}
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route($routePrefix . '.index') }}"
                aria-label="Kembali ke daftar lokasi"
                class="min-h-11 min-w-11 rounded-xl border border-ttdk-neutral-200 bg-white flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-brand-700 hover:border-ttdk-brand-200 hover:bg-ttdk-brand-subtle/40 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong shrink-0">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>

            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Ubah Lokasi
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Perbarui informasi lokasi <span class="font-semibold text-ttdk-neutral-800">{{ $lokasi->nama_lokasi }}</span>.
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
                <i class="fa-solid fa-location-dot text-ttdk-brand-600 text-sm" aria-hidden="true"></i>

                <div>
                    <h2 class="text-sm font-bold text-ttdk-neutral-700">
                        Formulir Data Lokasi Layanan
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Nama lokasi, alamat lengkap, serta koordinat geografis dan radius geofencing absensi.
                    </p>
                </div>
            </div>

            {{-- Form --}}
            <form
                action="{{ route($routePrefix . '.update', $lokasi) }}"
                method="POST"
                class="divide-y divide-ttdk-neutral-100">

                @csrf
                @method('PUT')

                {{-- ================================================= --}}
                {{-- 1. INFORMASI LOKASI --}}
                {{-- ================================================= --}}
                <div class="p-6 space-y-5">

                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-map-pin text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Informasi Lokasi
                        </h3>
                    </div>

                    {{-- Nama Lokasi --}}
                    <div>
                        <label for="nama_lokasi"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Nama Lokasi
                            <span class="text-ttdk-error-600 ml-0.5" aria-hidden="true">*</span>
                        </label>

                        <input type="text"
                            id="nama_lokasi"
                            name="nama_lokasi"
                            value="{{ old('nama_lokasi', $lokasi->nama_lokasi) }}"
                            required
                            maxlength="255"
                            placeholder="Contoh: Puskesmas Merdeka Bogor"
                            aria-invalid="{{ $errors->has('nama_lokasi') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nama_lokasi') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                        @error('nama_lokasi')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Alamat --}}
                    <div>
                        <label for="alamat"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Alamat Lengkap
                        </label>

                        <textarea
                            id="alamat"
                            name="alamat"
                            rows="3"
                            maxlength="1000"
                            placeholder="Masukkan alamat lengkap lokasi layanan"
                            aria-invalid="{{ $errors->has('alamat') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('alamat') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">{{ old('alamat', $lokasi->alamat) }}</textarea>

                        @error('alamat')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                </div>

                {{-- ================================================= --}}
                {{-- 2. KOORDINAT & RADIUS ABSENSI --}}
                {{-- ================================================= --}}
                <div class="p-6 space-y-5">

                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-map-location-dot text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Koordinat &amp; Radius Absensi
                        </h3>
                    </div>

                    {{-- Latitude dan Longitude --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Latitude --}}
                        <div>
                            <label for="latitude"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Latitude
                            </label>

                            <input type="number"
                                id="latitude"
                                name="latitude"
                                step="any"
                                min="-90"
                                max="90"
                                value="{{ old('latitude', $lokasi->latitude) }}"
                                placeholder="Contoh: -6.5971469"
                                aria-invalid="{{ $errors->has('latitude') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('latitude') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            @error('latitude')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Longitude --}}
                        <div>
                            <label for="longitude"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Longitude
                            </label>

                            <input type="number"
                                id="longitude"
                                name="longitude"
                                step="any"
                                min="-180"
                                max="180"
                                value="{{ old('longitude', $lokasi->longitude) }}"
                                placeholder="Contoh: 106.7949125"
                                aria-invalid="{{ $errors->has('longitude') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('longitude') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            @error('longitude')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    {{-- Radius Absensi --}}
                    <div class="max-w-md">
                        <label for="radius_meter"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Radius Absensi
                        </label>

                        <div class="relative">
                            <input type="number"
                                id="radius_meter"
                                name="radius_meter"
                                min="1"
                                max="100000"
                                value="{{ old('radius_meter', $lokasi->radius_meter) }}"
                                placeholder="Contoh: 100"
                                aria-invalid="{{ $errors->has('radius_meter') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 pr-16 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('radius_meter') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 hover:border-ttdk-neutral-300' }}">

                            <span class="absolute right-3 inset-y-0 flex items-center text-xs text-ttdk-neutral-600">
                                Meter
                            </span>
                        </div>

                        @error('radius_meter')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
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
                        Perbarui Lokasi
                    </button>
                </div>

            </form>
        </div>
    </div>
@endsection
