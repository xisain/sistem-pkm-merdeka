@extends('layouts.app')

@section('title', 'Tambah Evaluasi & RTL SPM — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $spmPrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route($spmPrefix . '.evaluasi.index') }}"
                aria-label="Kembali ke daftar evaluasi SPM"
                class="w-10 h-10 rounded-xl border border-ttdk-neutral-200 bg-white flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-brand-700 hover:border-ttdk-brand-200 hover:bg-ttdk-brand-subtle/40 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong shrink-0">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>

            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Tambah Evaluasi &amp; Rencana Tindak Lanjut
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Catat analisis masalah, akar penyebab, dan rencana tindak lanjut untuk perbaikan capaian SPM.
                </p>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert"
                aria-labelledby="error-summary-title"
                class="mb-6 flex gap-3 px-4 py-3.5 bg-ttdk-error-100 border border-(--ttdk-stroke-status-error)/30 rounded-xl text-sm">
                <div class="shrink-0 pt-0.5">
                    <i class="fa-solid fa-circle-exclamation text-ttdk-error-500 text-base" aria-hidden="true"></i>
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

        <div class="bg-white border border-ttdk-neutral-200 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center gap-2.5">
                <i class="fa-solid fa-clipboard-list text-ttdk-brand-600 text-sm" aria-hidden="true"></i>
                <div>
                    <h2 class="text-sm font-bold text-ttdk-neutral-700">
                        Formulir Evaluasi &amp; RTL
                    </h2>
                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                        Mendukung periode evaluasi bulanan, triwulan, semester, maupun tahunan.
                    </p>
                </div>
            </div>

            <form
                action="{{ route($spmPrefix . '.evaluasi.store') }}"
                method="POST"
                x-data="{ periodeTipe: @js(old('periode_tipe', 'bulanan')) }"
                class="divide-y divide-ttdk-neutral-100">
                @csrf

                <div class="p-6 space-y-5">
                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-bullseye text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Indikator &amp; Periode Evaluasi
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="target_id"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Target Indikator SPM
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <div class="relative">
                                <select id="target_id"
                                    name="target_id"
                                    required
                                    aria-invalid="{{ $errors->has('target_id') ? 'true' : 'false' }}"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('target_id') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                    <option value="">-- Pilih Target Indikator --</option>
                                    @foreach ($targets as $target)
                                        <option value="{{ $target->id }}" {{ (string) old('target_id', $selectedTargetId) === (string) $target->id ? 'selected' : '' }}>
                                            [{{ $target->tahun }}] {{ $target->indikator?->kode_indikator }} — {{ $target->indikator?->nama_indikator }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-400">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>
                            @error('target_id')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="data_bulanan_id"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Data Bulanan Terkait (Opsional)
                            </label>
                            <div class="relative">
                                <select id="data_bulanan_id"
                                    name="data_bulanan_id"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('data_bulanan_id') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                    <option value="">-- Tidak Terkait Bulan Spesifik --</option>
                                    @foreach ($dataBulananList as $item)
                                        <option value="{{ $item->id }}" {{ (string) old('data_bulanan_id', $selectedDataBulananId) === (string) $item->id ? 'selected' : '' }}>
                                            {{ $item->target?->indikator?->kode_indikator }} — Bulan {{ $item->bulan }} ({{ $item->capaian_persentase }}%)
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-400">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>
                            @error('data_bulanan_id')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="periode_tipe"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tipe Periode
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <div class="relative">
                                <select id="periode_tipe"
                                    name="periode_tipe"
                                    x-model="periodeTipe"
                                    required
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('periode_tipe') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                    @foreach ($periodeOptions as $option)
                                        <option value="{{ $option->value }}" {{ old('periode_tipe', 'bulanan') === $option->value ? 'selected' : '' }}>
                                            {{ $option->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-400">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>
                            @error('periode_tipe')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div x-show="periodeTipe !== 'tahunan'">
                            <label for="periode_nilai"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Nilai Periode (Bulan 1–12 / Triwulan 1–4 / Semester 1–2)
                            </label>
                            <input type="number"
                                id="periode_nilai"
                                name="periode_nilai"
                                min="1"
                                max="12"
                                value="{{ old('periode_nilai', now()->month) }}"
                                placeholder="Contoh: 1"
                                aria-invalid="{{ $errors->has('periode_nilai') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('periode_nilai') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">
                            @error('periode_nilai')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-magnifying-glass-chart text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Analisis &amp; Rencana Tindak Lanjut (RTL)
                        </h3>
                    </div>

                    <div>
                        <label for="analisis_masalah"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Analisis Masalah
                            <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="analisis_masalah"
                            name="analisis_masalah"
                            rows="3"
                            required
                            placeholder="Uraikan kesenjangan antara capaian aktual dan target SPM"
                            aria-invalid="{{ $errors->has('analisis_masalah') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('analisis_masalah') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">{{ old('analisis_masalah') }}</textarea>
                        @error('analisis_masalah')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="akar_penyebab"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Akar Penyebab
                        </label>
                        <textarea
                            id="akar_penyebab"
                            name="akar_penyebab"
                            rows="3"
                            placeholder="Identifikasi faktor utama penyebab belum tercapainya target"
                            aria-invalid="{{ $errors->has('akar_penyebab') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('akar_penyebab') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">{{ old('akar_penyebab') }}</textarea>
                        @error('akar_penyebab')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="rencana_tindak_lanjut"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Rencana Tindak Lanjut (RTL)
                            <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="rencana_tindak_lanjut"
                            name="rencana_tindak_lanjut"
                            rows="3"
                            required
                            placeholder="Tuliskan langkah intervensi atau perbaikan yang akan dilakukan"
                            aria-invalid="{{ $errors->has('rencana_tindak_lanjut') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('rencana_tindak_lanjut') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">{{ old('rencana_tindak_lanjut') }}</textarea>
                        @error('rencana_tindak_lanjut')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="pic_pegawai_id"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Penanggung Jawab (PIC) RTL
                            </label>
                            <div class="relative">
                                <select id="pic_pegawai_id"
                                    name="pic_pegawai_id"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('pic_pegawai_id') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                    <option value="">-- Pilih PIC Pegawai --</option>
                                    @foreach ($pegawai as $pg)
                                        <option value="{{ $pg->id }}" {{ (string) old('pic_pegawai_id') === (string) $pg->id ? 'selected' : '' }}>
                                            {{ $pg->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-400">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>
                            @error('pic_pegawai_id')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="tenggat_waktu"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tenggat Waktu Penyelesaian
                            </label>
                            <input type="date"
                                id="tenggat_waktu"
                                name="tenggat_waktu"
                                value="{{ old('tenggat_waktu') }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('tenggat_waktu') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300' }}">
                            @error('tenggat_waktu')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-ttdk-neutral-800 mb-2">
                            Status RTL
                            <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                        </label>
                        <div class="flex flex-wrap gap-3">
                            @foreach ($statusRtlOptions as $option)
                                <label class="flex items-center gap-3 px-4 py-3 border border-ttdk-neutral-200 rounded-xl cursor-pointer transition-colors hover:border-ttdk-neutral-300 has-checked:border-ttdk-brand-strong has-checked:bg-ttdk-brand-subtle/40">
                                    <input type="radio"
                                        name="status_rtl"
                                        value="{{ $option->value }}"
                                        {{ old('status_rtl', 'belum_mulai') === $option->value ? 'checked' : '' }}
                                        class="w-4 h-4 accent-ttdk-brand-600 shrink-0">
                                    <span class="text-sm font-medium text-ttdk-neutral-800">
                                        {{ $option->label() }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('status_rtl')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

                <div class="px-6 py-4 bg-ttdk-neutral-50/60 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                    <a href="{{ route($spmPrefix . '.evaluasi.index') }}"
                        class="px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition text-center">
                        <i class="fa-solid fa-xmark mr-1.5" aria-hidden="true"></i>
                        Batal
                    </a>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-ttdk-brand-600 text-white text-sm font-semibold hover:bg-ttdk-brand-700 transition focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong cursor-pointer">
                        <i class="fa-solid fa-save mr-1.5" aria-hidden="true"></i>
                        Simpan Evaluasi
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
