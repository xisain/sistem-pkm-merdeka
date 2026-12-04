{{--
|=============================================================================
| TEMPLATE: INDEX VIEW (TABLE) — STANDAR PKM MERDEKA (TTDK SATUSEHAT)
|=============================================================================
|
| CARA PAKAI:
|   1. Salin file ini ke folder modul tujuan (misal: resources/views/master/unit/index.blade.php)
|   2. Ganti seluruh placeholder [DALAM KURUNG] sesuai nama modul & variabel controller
|   3. Hapus blok [OPSIONAL] (search bar / filter tanggal / badge) yang tidak dibutuhkan
|   4. Hapus komentar panduan ini setelah selesai disesuaikan
|
| PANDUAN PLACEHOLDER:
|   - [NamaModul]      : Nama tampil modul, contoh: "Data Pegawai", "Pemeriksaan Lab"
|   - [namaModul]      : Nama entitas huruf kecil, contoh: "pegawai", "pemeriksaan"
|   - [route.prefix]   : Prefix named route, contoh: 'pegawai', 'lab.pemeriksaan'
|   - [fa-icon]        : Ikon FontAwesome untuk empty state, contoh: 'fa-id-card', 'fa-flask-vial'
|   - [N]              : Total kolom <th> pada tabel (untuk atribut colspan empty state)
|
|=============================================================================
--}}
@extends('layouts.app')

@section('title', '[NamaModul] — PKM Merdeka')

@section('content')
    <div
        class="max-w-7xl mx-auto px-2 sm:px-4 py-4"
        x-data="{
            deleteModalOpen: false,
            deleteAction: '',
            deleteLabel: '',
            confirmDelete(action, label = 'data ini') {
                this.deleteAction = action;
                this.deleteLabel = label;
                this.deleteModalOpen = true;
            }
        }"
        @keydown.escape.window="deleteModalOpen = false"
    >
        {{-- ================================================================ --}}
        {{-- ALERT: ERROR VALIDASI                                            --}}
        {{-- ================================================================ --}}
        @if ($errors->any())
            <div
                role="alert"
                class="mb-5 flex gap-3 px-4 py-3.5 bg-ttdk-error-100 border border-(--ttdk-stroke-status-error)/30 rounded-xl text-sm"
            >
                <div class="shrink-0 pt-0.5">
                    <i class="fa-solid fa-circle-exclamation text-ttdk-error-500 text-base" aria-hidden="true"></i>
                </div>
                <div>
                    <p class="font-semibold text-ttdk-error-700 mb-1">
                        Terdapat {{ $errors->count() }} kesalahan yang perlu diperbaiki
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
        {{-- ALERT: FLASH SUKSES                                              --}}
        {{-- ================================================================ --}}
        @if (session('success'))
            <div
                role="status"
                class="mb-5 flex items-center gap-3 px-4 py-3.5 bg-ttdk-success-100 border border-(--ttdk-stroke-status-success)/30 rounded-xl text-sm"
            >
                <i class="fa-solid fa-circle-check text-ttdk-success-500 text-base shrink-0" aria-hidden="true"></i>
                <p class="font-semibold text-(--ttdk-text-icon-status-success-strong)">
                    {{ session('success') }}
                </p>
            </div>
        @endif

        {{-- ================================================================ --}}
        {{-- PAGE HEADER                                                      --}}
        {{-- Kiri: Judul & deskripsi | Kanan: Tombol Tambah                   --}}
        {{-- ================================================================ --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    [NamaModul]
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Kelola dan pantau daftar [namaModul] pada Sistem Informasi PKM Merdeka.
                </p>
            </div>

            <a
                href="{{ route('[route.prefix].create') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong shrink-0"
            >
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                <span>Tambah [NamaModul]</span>
            </a>
        </div>

        {{-- ================================================================ --}}
        {{-- TABLE CARD                                                       --}}
        {{-- ================================================================ --}}
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">

            {{-- ============================================================ --}}
            {{-- [OPSIONAL] TOOLBAR: PENCARIAN & FILTER TANGGAL               --}}
            {{-- Hapus atau sesuaikan parameter GET sesuai kebutuhan modul    --}}
            {{-- ============================================================ --}}
            <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                <form
                    method="GET"
                    action="{{ route('[route.prefix].index') }}"
                    class="flex flex-col lg:flex-row lg:items-end justify-between gap-3"
                >
                    {{-- Input Pencarian --}}
                    <div class="w-full lg:max-w-xs">
                        <label for="search" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Pencarian
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none text-ttdk-neutral-400">
                                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                            </span>
                            <input
                                type="text"
                                id="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari [namaModul]..."
                                class="w-full pl-9 pr-8 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                            >
                            @if (request()->filled('search'))
                                <a
                                    href="{{ route('[route.prefix].index') }}"
                                    aria-label="Bersihkan pencarian"
                                    class="absolute inset-y-0 right-3 flex items-center text-ttdk-neutral-400 hover:text-ttdk-neutral-700 transition-colors"
                                >
                                    <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- [OPSIONAL] Rentang Tanggal & Tombol Filter --}}
                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label for="tanggal_dari" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Dari Tanggal
                            </label>
                            <input
                                type="date"
                                id="tanggal_dari"
                                name="tanggal_dari"
                                value="{{ request('tanggal_dari') }}"
                                class="py-2 px-3 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                            >
                        </div>

                        <div>
                            <label for="tanggal_sampai" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Sampai Tanggal
                            </label>
                            <input
                                type="date"
                                id="tanggal_sampai"
                                name="tanggal_sampai"
                                value="{{ request('tanggal_sampai') }}"
                                class="py-2 px-3 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                            >
                        </div>

                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                            <span>Filter</span>
                        </button>

                        @if (request()->hasAny(['search', 'tanggal_dari', 'tanggal_sampai']))
                            <a
                                href="{{ route('[route.prefix].index') }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200 transition-colors"
                            >
                                <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- ============================================================ --}}
            {{-- TABEL DATA                                                   --}}
            {{-- ============================================================ --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider w-12">
                                #
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                [Kolom Utama]
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                [Kolom Keterangan]
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Status
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center w-32">
                                Aksi
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($data as $index => $item)
                            <tr class="hover:bg-ttdk-brand-subtle/35 transition-colors group">
                                {{-- Nomor Urut (mendukung Paginator maupun Collection biasa) --}}
                                <td class="px-5 py-4 text-xs font-medium text-ttdk-neutral-500">
                                    {{ method_exists($data, 'firstItem') ? $data->firstItem() + $index : $index + 1 }}
                                </td>

                                {{-- Kolom Utama + Sub-info --}}
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-ttdk-black">{{ $item->nama }}</p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">{{ $item->kode ?? '-' }}</p>
                                </td>

                                {{-- Kolom Keterangan --}}
                                <td class="px-5 py-4 text-ttdk-neutral-700">
                                    {{ $item->keterangan ?? '-' }}
                                </td>

                                {{-- Contoh Badge Status TTDK --}}
                                <td class="px-5 py-4">
                                    @if ($item->is_active ?? true)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-semibold text-ttdk-brand-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-ttdk-brand-600" aria-hidden="true"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-2.5 py-1 text-xs font-semibold text-ttdk-neutral-600">
                                            <span class="w-1.5 h-1.5 rounded-full bg-ttdk-neutral-400" aria-hidden="true"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                {{-- Kolom Aksi --}}
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
                                        {{-- Detail --}}
                                        <a
                                            href="{{ route('[route.prefix].show', $item->id) }}"
                                            title="Lihat detail"
                                            aria-label="Lihat detail {{ $item->nama }}"
                                            class="p-2 rounded-lg text-ttdk-neutral-500 hover:text-ttdk-brand-700 hover:bg-ttdk-brand-subtle transition-colors"
                                        >
                                            <i class="fa-solid fa-eye text-xs" aria-hidden="true"></i>
                                        </a>

                                        {{-- Edit --}}
                                        <a
                                            href="{{ route('[route.prefix].edit', $item->id) }}"
                                            title="Ubah data"
                                            aria-label="Ubah {{ $item->nama }}"
                                            class="p-2 rounded-lg text-ttdk-neutral-500 hover:text-(--ttdk-text-icon-status-warning-strong) hover:bg-ttdk-warning-100 transition-colors"
                                        >
                                            <i class="fa-solid fa-pen text-xs" aria-hidden="true"></i>
                                        </a>

                                        {{-- Hapus (membuka modal konfirmasi Alpine TTDK) --}}
                                        <button
                                            type="button"
                                            @click="confirmDelete('{{ route('[route.prefix].destroy', $item->id) }}', @js($item->nama))"
                                            title="Hapus data"
                                            aria-label="Hapus {{ $item->nama }}"
                                            class="p-2 rounded-lg text-ttdk-neutral-500 hover:text-ttdk-error-500 hover:bg-ttdk-error-100 transition-colors cursor-pointer"
                                        >
                                            <i class="fa-solid fa-trash text-xs" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="[N]" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center gap-3">
                                        <div class="w-14 h-14 rounded-full bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-600">
                                            <i class="fa-solid [fa-icon] text-xl" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-ttdk-neutral-800">
                                                @if (request()->hasAny(['search', 'tanggal_dari', 'tanggal_sampai']))
                                                    Tidak ada data yang cocok dengan filter pencarian
                                                @else
                                                    Belum ada data [NamaModul]
                                                @endif
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-500 mt-1">
                                                @if (request()->hasAny(['search', 'tanggal_dari', 'tanggal_sampai']))
                                                    Coba ubah kata kunci atau reset filter yang aktif.
                                                @else
                                                    Klik tombol "Tambah [NamaModul]" di kanan atas untuk mulai menambahkan data.
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- ============================================================ --}}
            {{-- PAGINATION FOOTER                                            --}}
            {{-- ============================================================ --}}
            @if (isset($data) && method_exists($data, 'hasPages') && $data->hasPages())
                <div class="px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-ttdk-neutral-500">
                        Menampilkan <span class="font-semibold text-ttdk-neutral-800">{{ $data->firstItem() }}–{{ $data->lastItem() }}</span>
                        dari <span class="font-semibold text-ttdk-neutral-800">{{ $data->total() }}</span> data
                    </p>
                    <div>
                        {{ $data->withQueryString()->links() }}
                    </div>
                </div>
            @endif
        </div>

        {{-- ================================================================ --}}
        {{-- MODAL KONFIRMASI HAPUS (ALPINE.JS + TTDK)                        --}}
        {{-- Tidak memerlukan pustaka eksternal tambahan                      --}}
        {{-- ================================================================ --}}
        <div
            x-show="deleteModalOpen"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/45"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-modal-title"
        >
            <div
                @click.outside="deleteModalOpen = false"
                x-show="deleteModalOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                class="w-full max-w-md rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-lg p-6"
            >
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 rounded-full bg-ttdk-error-100 flex items-center justify-center shrink-0 text-ttdk-error-500">
                        <i class="fa-solid fa-triangle-exclamation text-lg" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 id="delete-modal-title" class="text-base font-bold text-ttdk-black">
                            Hapus Data?
                        </h2>
                        <p class="text-sm text-ttdk-neutral-600 mt-1 leading-relaxed">
                            Anda yakin ingin menghapus <span class="font-semibold text-ttdk-black" x-text="deleteLabel"></span>? Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>
                </div>

                <form :action="deleteAction" method="POST" class="mt-6 flex items-center justify-end gap-2.5">
                    @csrf
                    @method('DELETE')
                    <button
                        type="button"
                        @click="deleteModalOpen = false"
                        class="px-4 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-4 py-2 text-sm font-semibold text-white bg-ttdk-error-500 rounded-xl hover:opacity-90 transition-opacity cursor-pointer"
                    >
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
