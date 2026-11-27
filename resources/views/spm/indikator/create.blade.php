@extends('layouts.app')

@section('title', 'Tambah Indikator SPM — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $spmPrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route($spmPrefix . '.indikator.index') }}"
                aria-label="Kembali ke daftar indikator SPM"
                class="w-10 h-10 rounded-xl border border-ttdk-neutral-200 bg-white flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-brand-700 hover:border-ttdk-brand-200 hover:bg-ttdk-brand-subtle/40 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong shrink-0">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>

            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Tambah Indikator SPM Baru
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Lengkapi formulir di bawah ini untuk menambahkan indikator Standar Pelayanan Minimal.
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
                <i class="fa-solid fa-list-check text-ttdk-brand-600 text-sm" aria-hidden="true"></i>
                <div>
                    <h2 class="text-sm font-bold text-ttdk-neutral-700">
                        Formulir Indikator SPM
                    </h2>
                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                        Identitas indikator, definisi operasional, klaster pengampu, dan penanggung jawab program.
                    </p>
                </div>
            </div>

            <form
                action="{{ route($spmPrefix . '.indikator.store') }}"
                method="POST"
                class="divide-y divide-ttdk-neutral-100">
                @csrf

                <div class="p-6 space-y-5">
                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-file-lines text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Identitas Indikator
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div>
                            <label for="kode_indikator"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Kode Indikator
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                id="kode_indikator"
                                name="kode_indikator"
                                value="{{ old('kode_indikator') }}"
                                required
                                maxlength="30"
                                placeholder="Contoh: SPM-01"
                                aria-invalid="{{ $errors->has('kode_indikator') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('kode_indikator') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">
                            @error('kode_indikator')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="nama_indikator"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Nama Indikator
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                id="nama_indikator"
                                name="nama_indikator"
                                value="{{ old('nama_indikator') }}"
                                required
                                maxlength="255"
                                placeholder="Contoh: Pelayanan Kesehatan Ibu Hamil"
                                aria-invalid="{{ $errors->has('nama_indikator') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nama_indikator') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">
                            @error('nama_indikator')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="definisi_operasional"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Definisi Operasional
                        </label>
                        <textarea
                            id="definisi_operasional"
                            name="definisi_operasional"
                            rows="3"
                            placeholder="Jelaskan kriteria pelayanan sesuai standar untuk indikator ini"
                            aria-invalid="{{ $errors->has('definisi_operasional') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('definisi_operasional') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">{{ old('definisi_operasional') }}</textarea>
                        @error('definisi_operasional')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="satuan"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Satuan Sasaran
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                id="satuan"
                                name="satuan"
                                value="{{ old('satuan', 'Orang') }}"
                                required
                                maxlength="50"
                                placeholder="Contoh: Ibu Hamil, Balita, Orang"
                                aria-invalid="{{ $errors->has('satuan') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('satuan') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">
                            @error('satuan')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="urutan"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Urutan Tampil
                            </label>
                            <input type="number"
                                id="urutan"
                                name="urutan"
                                min="0"
                                max="65535"
                                value="{{ old('urutan', 0) }}"
                                placeholder="0"
                                aria-invalid="{{ $errors->has('urutan') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('urutan') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">
                            @error('urutan')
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
                        <i class="fa-solid fa-user-shield text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Pengampu &amp; Status
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="unit_id"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Klaster / Unit Pengampu
                            </label>
                            <div class="relative">
                                <select id="unit_id"
                                    name="unit_id"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('unit_id') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                    <option value="">-- Pilih Klaster / Unit --</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" {{ (string) old('unit_id') === (string) $unit->id ? 'selected' : '' }}>
                                            {{ $unit->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-400">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>
                            @error('unit_id')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="penanggung_jawab_id"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Penanggung Jawab Program
                            </label>
                            <div class="relative">
                                <select id="penanggung_jawab_id"
                                    name="penanggung_jawab_id"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('penanggung_jawab_id') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                    <option value="">-- Pilih Penanggung Jawab --</option>
                                    @foreach ($pegawai as $pg)
                                        <option value="{{ $pg->id }}" {{ (string) old('penanggung_jawab_id') === (string) $pg->id ? 'selected' : '' }}>
                                            {{ $pg->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-400">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>
                            @error('penanggung_jawab_id')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-ttdk-neutral-800 mb-2">
                            Status Indikator
                            <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                        </label>
                        <div class="flex flex-wrap gap-3">
                            @foreach ([1 => 'Aktif', 0 => 'Nonaktif'] as $value => $label)
                                <label class="flex items-center gap-3 px-4 py-3 border border-ttdk-neutral-200 rounded-xl cursor-pointer transition-colors hover:border-ttdk-neutral-300 has-checked:border-ttdk-brand-strong has-checked:bg-ttdk-brand-subtle/40">
                                    <input type="radio"
                                        name="is_active"
                                        value="{{ $value }}"
                                        {{ (string) old('is_active', '1') === (string) $value ? 'checked' : '' }}
                                        class="w-4 h-4 accent-ttdk-brand-600 shrink-0">
                                    <span class="text-sm font-medium text-ttdk-neutral-800">
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('is_active')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

                <div class="px-6 py-4 bg-ttdk-neutral-50/60 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                    <a href="{{ route($spmPrefix . '.indikator.index') }}"
                        class="px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition text-center">
                        <i class="fa-solid fa-xmark mr-1.5" aria-hidden="true"></i>
                        Batal
                    </a>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-ttdk-brand-600 text-white text-sm font-semibold hover:bg-ttdk-brand-700 transition focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong cursor-pointer">
                        <i class="fa-solid fa-save mr-1.5" aria-hidden="true"></i>
                        Simpan Indikator
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
