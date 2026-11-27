@extends('layouts.app')

@section('title', 'Tambah Target Tahunan SPM — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $spmPrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route($spmPrefix . '.target.index', ['tahun' => $tahunDefault]) }}"
                aria-label="Kembali ke daftar target SPM"
                class="w-10 h-10 rounded-xl border border-ttdk-neutral-200 bg-white flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-brand-700 hover:border-ttdk-brand-200 hover:bg-ttdk-brand-subtle/40 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong shrink-0">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>

            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Tambah Target Tahunan SPM
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Tetapkan jumlah sasaran dan persentase target capaian tahunan untuk indikator SPM.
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
                <i class="fa-solid fa-bullseye text-ttdk-brand-600 text-sm" aria-hidden="true"></i>
                <div>
                    <h2 class="text-sm font-bold text-ttdk-neutral-700">
                        Formulir Target Tahunan
                    </h2>
                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                        Setiap indikator hanya dapat memiliki satu target per tahun anggaran.
                    </p>
                </div>
            </div>

            <form
                action="{{ route($spmPrefix . '.target.store') }}"
                method="POST"
                class="divide-y divide-ttdk-neutral-100">
                @csrf

                <div class="p-6 space-y-5">
                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-calendar-check text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Informasi Target &amp; Sasaran
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div class="md:col-span-2">
                            <label for="indikator_id"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Indikator SPM
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <div class="relative">
                                <select id="indikator_id"
                                    name="indikator_id"
                                    required
                                    aria-invalid="{{ $errors->has('indikator_id') ? 'true' : 'false' }}"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('indikator_id') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                    <option value="">-- Pilih Indikator SPM --</option>
                                    @foreach ($indikators as $ind)
                                        <option value="{{ $ind->id }}" {{ (string) old('indikator_id') === (string) $ind->id ? 'selected' : '' }}>
                                            {{ $ind->kode_indikator }} — {{ $ind->nama_indikator }} ({{ $ind->satuan }})
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-400">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>
                            @error('indikator_id')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="tahun"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tahun Anggaran
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input type="number"
                                id="tahun"
                                name="tahun"
                                min="2020"
                                max="2100"
                                required
                                value="{{ old('tahun', $tahunDefault) }}"
                                aria-invalid="{{ $errors->has('tahun') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('tahun') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                            @error('tahun')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="jumlah_sasaran"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Jumlah Sasaran Tahunan
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input type="number"
                                id="jumlah_sasaran"
                                name="jumlah_sasaran"
                                min="0"
                                required
                                value="{{ old('jumlah_sasaran') }}"
                                placeholder="Contoh: 250"
                                aria-invalid="{{ $errors->has('jumlah_sasaran') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('jumlah_sasaran') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">
                            @error('jumlah_sasaran')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="target_persentase"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Target Persentase
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <div class="relative">
                                <input type="number"
                                    id="target_persentase"
                                    name="target_persentase"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    required
                                    value="{{ old('target_persentase', '100.00') }}"
                                    aria-invalid="{{ $errors->has('target_persentase') ? 'true' : 'false' }}"
                                    class="w-full px-3.5 py-2.5 pr-12 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('target_persentase') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                <span class="absolute right-3.5 inset-y-0 flex items-center text-xs font-semibold text-ttdk-neutral-500">
                                    %
                                </span>
                            </div>
                            @error('target_persentase')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="keterangan"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Keterangan / Sumber Proyeksi
                        </label>
                        <textarea
                            id="keterangan"
                            name="keterangan"
                            rows="3"
                            maxlength="1000"
                            placeholder="Contoh: Berdasarkan data proyeksi sasaran Dinas Kesehatan Kota Bogor"
                            aria-invalid="{{ $errors->has('keterangan') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('keterangan') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

                <div class="px-6 py-4 bg-ttdk-neutral-50/60 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                    <a href="{{ route($spmPrefix . '.target.index', ['tahun' => $tahunDefault]) }}"
                        class="px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition text-center">
                        <i class="fa-solid fa-xmark mr-1.5" aria-hidden="true"></i>
                        Batal
                    </a>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-ttdk-brand-600 text-white text-sm font-semibold hover:bg-ttdk-brand-700 transition focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong cursor-pointer">
                        <i class="fa-solid fa-save mr-1.5" aria-hidden="true"></i>
                        Simpan Target
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
