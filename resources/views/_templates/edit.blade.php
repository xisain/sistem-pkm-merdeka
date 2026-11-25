{{--
|=============================================================================
| TEMPLATE: EDIT VIEW (FORM UBAH) — STANDAR PKM MERDEKA (TTDK SATUSEHAT)
|=============================================================================
|
| CARA PAKAI:
|   1. Salin file ini ke folder modul tujuan (misal: resources/views/master/pegawai/edit.blade.php)
|   2. Ganti seluruh placeholder [DALAM KURUNG] dan variabel `$item` sesuai model modul
|   3. Pastikan setiap input menggunakan `old('nama_field', $item->nama_field)`
|      agar input tidak hilang ketika validasi gagal
|   4. Hapus seksi atau field opsional yang tidak diperlukan
|
| PANDUAN PLACEHOLDER:
|   - [NamaModul]      : Nama tampil modul, contoh: "Pegawai", "Pemeriksaan Lab"
|   - [namaModul]      : Nama entitas huruf kecil, contoh: "pegawai", "pemeriksaan"
|   - [route.prefix]   : Prefix named route, contoh: 'pegawai', 'lab.pemeriksaan'
|   - $item            : Instance Eloquent model yang sedang diedit
|
|=============================================================================
--}}
@extends('layouts.app')

@section('title', 'Ubah [NamaModul] — PKM Merdeka')

@section('content')
    @php
        $currentStatus = (string) old('is_active', ($item->is_active ?? true) ? '1' : '0');
    @endphp

    <div class="max-w-4xl mx-auto px-2 sm:px-4 py-4">

        {{-- ================================================================ --}}
        {{-- PAGE HEADER                                                      --}}
        {{-- ================================================================ --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('[route.prefix].index') }}"
                    aria-label="Kembali ke daftar [namaModul]"
                    class="w-10 h-10 rounded-xl border border-ttdk-neutral-200 bg-white flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-brand-700 hover:border-ttdk-brand-200 hover:bg-ttdk-brand-subtle/40 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong shrink-0"
                >
                    <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                        Ubah [NamaModul]
                    </h1>
                    <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                        Perbarui informasi untuk <span class="font-semibold text-ttdk-neutral-800">{{ $item->nama ?? '[Nama Data]' }}</span>.
                    </p>
                </div>
            </div>

            {{-- Metadata waktu pembaruan terakhir (jika model memakai timestamps) --}}
            @if (! empty($item->updated_at))
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-ttdk-neutral-100 text-xs text-ttdk-neutral-500 self-start sm:self-auto">
                    <i class="fa-regular fa-clock text-ttdk-brand-600" aria-hidden="true"></i>
                    <span>Diperbarui {{ $item->updated_at->diffForHumans() }}</span>
                </span>
            @endif
        </div>

        {{-- ================================================================ --}}
        {{-- GLOBAL ERROR SUMMARY                                             --}}
        {{-- ================================================================ --}}
        @if ($errors->any())
            <div
                role="alert"
                aria-labelledby="error-summary-title"
                class="mb-6 flex gap-3 px-4 py-3.5 bg-ttdk-error-100 border border-(--ttdk-stroke-status-error)/30 rounded-xl text-sm"
            >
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

        {{-- ================================================================ --}}
        {{-- FORM CARD (MULTI-FIELDSET DENGAN METHOD PUT)                     --}}
        {{-- ================================================================ --}}
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <form
                action="{{ route('[route.prefix].update', $item->id) }}"
                method="POST"
                enctype="multipart/form-data"
                class="divide-y divide-ttdk-neutral-100"
            >
                @csrf
                @method('PUT')

                {{-- ── Seksi 1: Informasi Utama ── --}}
                <fieldset class="p-6 space-y-5">
                    <legend class="w-full text-xs font-bold text-ttdk-neutral-700 uppercase tracking-wider pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square text-ttdk-brand-600 text-sm" aria-hidden="true"></i>
                        <span>Informasi Utama</span>
                    </legend>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        {{-- Field Nama (Full Width) --}}
                        <div class="sm:col-span-2">
                            <label for="[field_name]" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                [Label Field Utama]
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                id="[field_name]"
                                name="[field_name]"
                                value="{{ old('[field_name]', $item->nama) }}"
                                required
                                aria-invalid="{{ $errors->has('[field_name]') ? 'true' : 'false' }}"
                                placeholder="Masukkan [nama field]..."
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('[field_name]') ? 'border-ttdk-error-500 bg-ttdk-error-100/30 text-ttdk-black' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}"
                            >
                            @error('[field_name]')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Field Kode / NIP --}}
                        <div>
                            <label for="[field_kode]" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                [Kode / Nomor] <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                id="[field_kode]"
                                name="[field_kode]"
                                value="{{ old('[field_kode]', $item->kode) }}"
                                placeholder="Contoh: PKM-001"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('[field_kode]') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}"
                            >
                            @error('[field_kode]')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Field Tanggal (aman untuk Carbon cast maupun string) --}}
                        <div>
                            <label for="[date_field]" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                [Tanggal Berlaku]
                            </label>
                            <input
                                type="date"
                                id="[date_field]"
                                name="[date_field]"
                                value="{{ old('[date_field]', isset($item->tanggal) ? \Illuminate\Support\Carbon::parse($item->tanggal)->format('Y-m-d') : '') }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('[date_field]') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}"
                            >
                            @error('[date_field]')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Field Relasi Select --}}
                        <div>
                            <label for="[select_field]" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                [Pilih Unit / Kategori] <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <div class="relative">
                                <select
                                    id="[select_field]"
                                    name="[select_field]"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('[select_field]') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}"
                                >
                                    <option value="" disabled>-- Pilih [NamaOpsi] --</option>
                                    @foreach ($options ?? [] as $option)
                                        <option
                                            value="{{ $option->id }}"
                                            {{ (string) old('[select_field]', $item->unit_id ?? '') === (string) $option->id ? 'selected' : '' }}
                                        >
                                            {{ $option->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                    <i class="fa-solid fa-chevron-down text-xs"></i>
                                </span>
                            </div>
                            @error('[select_field]')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        {{-- Field Nomor Telepon dengan Prefix --}}
                        <div>
                            <label for="nomor_hp" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Nomor Telepon
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-3.5 flex items-center text-ttdk-neutral-400 text-sm pointer-events-none select-none" aria-hidden="true">
                                    +62
                                </span>
                                <input
                                    type="tel"
                                    id="nomor_hp"
                                    name="nomor_hp"
                                    value="{{ old('nomor_hp', $item->nomor_hp ?? '') }}"
                                    placeholder="812 3456 7890"
                                    class="w-full pl-12 pr-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('nomor_hp') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}"
                                >
                            </div>
                            @error('nomor_hp')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>
                </fieldset>

                {{-- ── Seksi 2: Status & Catatan ── --}}
                <fieldset class="p-6 space-y-5">
                    <legend class="w-full text-xs font-bold text-ttdk-neutral-700 uppercase tracking-wider pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-sliders text-ttdk-brand-600 text-sm" aria-hidden="true"></i>
                        <span>Status &amp; Keterangan</span>
                    </legend>

                    {{-- Radio Card Status --}}
                    <div>
                        <span class="block text-sm font-semibold text-ttdk-neutral-800 mb-2">
                            Status Data <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-center gap-3 px-4 py-3 border border-ttdk-neutral-200 rounded-xl cursor-pointer transition-colors hover:border-ttdk-neutral-300 has-checked:border-ttdk-brand-strong has-checked:bg-ttdk-brand-subtle/40">
                                <input
                                    type="radio"
                                    name="is_active"
                                    value="1"
                                    {{ $currentStatus === '1' ? 'checked' : '' }}
                                    class="w-4 h-4 accent-ttdk-brand-600 shrink-0"
                                >
                                <div>
                                    <p class="text-sm font-semibold text-ttdk-black">Aktif</p>
                                    <p class="text-xs text-ttdk-neutral-500">Data aktif digunakan dalam operasional</p>
                                </div>
                            </label>

                            <label class="flex items-center gap-3 px-4 py-3 border border-ttdk-neutral-200 rounded-xl cursor-pointer transition-colors hover:border-ttdk-neutral-300 has-checked:border-ttdk-brand-strong has-checked:bg-ttdk-brand-subtle/40">
                                <input
                                    type="radio"
                                    name="is_active"
                                    value="0"
                                    {{ $currentStatus === '0' ? 'checked' : '' }}
                                    class="w-4 h-4 accent-ttdk-brand-600 shrink-0"
                                >
                                <div>
                                    <p class="text-sm font-semibold text-ttdk-black">Nonaktif</p>
                                    <p class="text-xs text-ttdk-neutral-500">Dinonaktifkan tanpa menghapus riwayat</p>
                                </div>
                            </label>
                        </div>
                        @error('is_active')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Textarea --}}
                    <div>
                        <label for="[textarea_field]" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            [Keterangan / Catatan]
                        </label>
                        <textarea
                            id="[textarea_field]"
                            name="[textarea_field]"
                            rows="4"
                            placeholder="Tambahkan keterangan tambahan bila diperlukan..."
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl resize-y transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('[textarea_field]') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}"
                        >{{ old('[textarea_field]', $item->keterangan ?? '') }}</textarea>
                        @error('[textarea_field]')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Info Banner TTDK --}}
                    <div class="flex items-start gap-2.5 px-4 py-3 bg-ttdk-blue-100 border border-ttdk-blue-200 rounded-xl" role="note">
                        <i class="fa-solid fa-circle-info text-ttdk-blue-600 text-sm mt-0.5 shrink-0" aria-hidden="true"></i>
                        <p class="text-xs text-ttdk-blue-800 leading-relaxed">
                            Perubahan yang disimpan akan langsung diterapkan pada seluruh modul terkait di Sistem Informasi PKM Merdeka.
                        </p>
                    </div>
                </fieldset>

                {{-- ============================================================ --}}
                {{-- FORM FOOTER                                                  --}}
                {{-- ============================================================ --}}
                <div class="px-6 py-4 bg-ttdk-neutral-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-ttdk-neutral-500">
                        Kolom bertanda <span class="text-ttdk-error-500 font-semibold">*</span> wajib diisi.
                    </p>
                    <div class="flex items-center justify-end gap-2.5">
                        <a
                            href="{{ route('[route.prefix].index') }}"
                            class="px-4 py-2.5 text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors"
                        >
                            Batal
                        </a>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                        >
                            <i class="fa-solid fa-check text-xs" aria-hidden="true"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
