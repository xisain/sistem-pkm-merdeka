{{--
|=============================================================================
| TEMPLATE: CREATE VIEW (FORM TAMBAH) — STANDAR PKM MERDEKA (TTDK SATUSEHAT)
|=============================================================================
|
| CARA PAKAI:
|   1. Salin file ini ke folder modul tujuan (misal: resources/views/master/pegawai/create.blade.php)
|   2. Ganti seluruh placeholder [DALAM KURUNG] sesuai nama modul & field database
|   3. Pilih salah satu pola form:
|      - POLA A (Single Card)     : Form ringkas dalam satu kartu
|      - POLA B (Multi-Section)   : Form kompleks terbagi menjadi beberapa seksi/fieldset
|   4. Hapus pola dan contoh field yang tidak digunakan
|
| PANDUAN PLACEHOLDER:
|   - [NamaModul]      : Nama tampil modul, contoh: "Pegawai", "Indikator SPM"
|   - [namaModul]      : Nama entitas huruf kecil, contoh: "pegawai", "indikator"
|   - [route.prefix]   : Prefix named route, contoh: 'pegawai', 'spm.indikator'
|
|=============================================================================
--}}
@extends('layouts.app')

@section('title', 'Tambah [NamaModul] — PKM Merdeka')

@section('content')
    <div class="max-w-4xl mx-auto px-2 sm:px-4 py-4">

        {{-- ================================================================ --}}
        {{-- PAGE HEADER                                                      --}}
        {{-- Kiri: Tombol kembali + Judul & deskripsi                         --}}
        {{-- ================================================================ --}}
        <div class="flex items-center justify-between gap-4 mb-6">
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
                        Tambah [NamaModul] Baru
                    </h1>
                    <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                        Lengkapi formulir di bawah ini untuk menambahkan data [namaModul].
                    </p>
                </div>
            </div>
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
        {{-- POLA A: FORM SINGLE CARD (Gunakan untuk form standar)            --}}
        {{-- ================================================================ --}}
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            {{-- Card Header --}}
            <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center gap-2.5">
                <i class="fa-solid fa-file-circle-plus text-ttdk-brand-600 text-sm" aria-hidden="true"></i>
                <h2 class="text-xs font-bold text-ttdk-neutral-700 uppercase tracking-wider">
                    Informasi [NamaModul]
                </h2>
            </div>

            <form
                action="{{ route('[route.prefix].store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="divide-y divide-ttdk-neutral-100"
            >
                @csrf

                <div class="p-6 space-y-5">
                    {{-- ===== 1. Input Teks Wajib ===== --}}
                    <div>
                        <label for="[field_name]" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            [Label Field Utama]
                            <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="text"
                            id="[field_name]"
                            name="[field_name]"
                            value="{{ old('[field_name]') }}"
                            required
                            placeholder="Masukkan [nama field]..."
                            aria-invalid="{{ $errors->has('[field_name]') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('[field_name]') ? 'border-ttdk-error-500 bg-ttdk-error-100/30 text-ttdk-black' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}"
                        >
                        <p class="mt-1.5 text-xs text-ttdk-neutral-500">
                            Gunakan penamaan resmi sesuai standar Puskesmas.
                        </p>
                        @error('[field_name]')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- ===== 2. Grid 2 Kolom (Teks / Angka / Tanggal) ===== --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="[field_kode]" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                [Kode / Nomor] <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                id="[field_kode]"
                                name="[field_kode]"
                                value="{{ old('[field_kode]') }}"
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

                        <div>
                            <label for="[date_field]" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                [Tanggal Berlaku] <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="date"
                                id="[date_field]"
                                name="[date_field]"
                                value="{{ old('[date_field]') }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('[date_field]') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}"
                            >
                            @error('[date_field]')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    {{-- ===== 3. Select / Dropdown ===== --}}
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
                                <option value="" disabled {{ old('[select_field]') ? '' : 'selected' }}>
                                    -- Pilih [NamaOpsi] --
                                </option>
                                @foreach ($options ?? [] as $option)
                                    <option
                                        value="{{ $option->id }}"
                                        {{ (string) old('[select_field]') === (string) $option->id ? 'selected' : '' }}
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

                    {{-- ===== 4. Radio Card Pilihan Status ===== --}}
                    <div>
                        <span class="block text-sm font-semibold text-ttdk-neutral-800 mb-2">
                            Status <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-center gap-3 px-4 py-3 border border-ttdk-neutral-200 rounded-xl cursor-pointer transition-colors hover:border-ttdk-neutral-300 has-checked:border-ttdk-brand-strong has-checked:bg-ttdk-brand-subtle/40">
                                <input
                                    type="radio"
                                    name="is_active"
                                    value="1"
                                    {{ old('is_active', '1') === '1' ? 'checked' : '' }}
                                    class="w-4 h-4 accent-ttdk-brand-600 shrink-0"
                                >
                                <div>
                                    <p class="text-sm font-semibold text-ttdk-black">Aktif</p>
                                    <p class="text-xs text-ttdk-neutral-500">Data dapat digunakan pada transaksi layanan</p>
                                </div>
                            </label>

                            <label class="flex items-center gap-3 px-4 py-3 border border-ttdk-neutral-200 rounded-xl cursor-pointer transition-colors hover:border-ttdk-neutral-300 has-checked:border-ttdk-brand-strong has-checked:bg-ttdk-brand-subtle/40">
                                <input
                                    type="radio"
                                    name="is_active"
                                    value="0"
                                    {{ old('is_active') === '0' ? 'checked' : '' }}
                                    class="w-4 h-4 accent-ttdk-brand-600 shrink-0"
                                >
                                <div>
                                    <p class="text-sm font-semibold text-ttdk-black">Nonaktif</p>
                                    <p class="text-xs text-ttdk-neutral-500">Disimpan sebagai arsip dan tidak ditampilkan aktif</p>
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

                    {{-- ===== 5. Textarea ===== --}}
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
                        >{{ old('[textarea_field]') }}</textarea>
                        @error('[textarea_field]')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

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
                            <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i>
                            <span>Simpan [NamaModul]</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
        {{-- [/POLA A] --}}

        {{-- ================================================================ --}}
        {{-- [OPSIONAL] POLA B: MULTI-SECTION / MULTI-CARD FORM               --}}
        {{-- Gunakan untuk form panjang seperti Data Pegawai (Biodata, STR,   --}}
        {{-- SIP, Kepegawaian). Hapus jika sudah memakai Pola A di atas.      --}}
        {{-- ================================================================ --}}
        {{--
        <form action="{{ route('[route.prefix].store') }}" method="POST" class="space-y-6 mt-8">
            @csrf

            <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center gap-2.5">
                    <i class="fa-solid fa-user text-ttdk-brand-600 text-sm" aria-hidden="true"></i>
                    <h2 class="text-xs font-bold text-ttdk-neutral-700 uppercase tracking-wider">
                        Seksi 1 — Identitas Utama
                    </h2>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <!-- Field seksi 1 -->
                </div>
            </section>

            <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-certificate text-ttdk-brand-600 text-sm" aria-hidden="true"></i>
                        <h2 class="text-xs font-bold text-ttdk-neutral-700 uppercase tracking-wider">
                            Seksi 2 — Dokumen &amp; Legalitas
                        </h2>
                    </div>
                </div>
                <div class="p-6 space-y-5">
                    <!-- Field seksi 2 -->
                </div>
            </section>

            <div class="flex items-center justify-end gap-2.5">
                <a href="{{ route('[route.prefix].index') }}" class="px-4 py-2.5 text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer">
                    <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i>
                    <span>Simpan [NamaModul]</span>
                </button>
            </div>
        </form>
        --}}
    </div>
@endsection
