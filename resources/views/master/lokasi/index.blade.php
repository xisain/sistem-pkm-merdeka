@extends('layouts.app')

@section('title', 'Data Lokasi — PKM Merdeka')

@section('content')
    @php
        $routePrefix = Route::has('lokasi.index') ? 'lokasi' : 'admin.lokasi';
    @endphp
    <div
        class="max-w-7xl mx-auto px-2 sm:px-4 py-4"
        x-data="{
            deleteModalOpen: false,
            deleteAction: '',
            deleteLabel: '',
            confirmDelete(action, label = 'lokasi ini') {
                this.deleteAction = action;
                this.deleteLabel = label;
                this.deleteModalOpen = true;
            }
        }"
        @keydown.escape.window="deleteModalOpen = false"
    >
        @if ($errors->any())
            <div
                role="alert"
                class="mb-5 flex gap-3 px-4 py-3.5 bg-ttdk-error-100 border border-(--ttdk-stroke-status-error)/30 rounded-xl text-sm"
            >
                <div class="shrink-0 pt-0.5">
                    <i class="fa-solid fa-circle-exclamation text-ttdk-error-600 text-base" aria-hidden="true"></i>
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

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Data Lokasi Layanan
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Kelola daftar lokasi Puskesmas Induk, Puskesmas Pembantu (Pustu), dan Poskeskel.
                </p>
            </div>

            <a
                href="{{ route($routePrefix.'.create') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong shrink-0"
            >
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                <span>Tambah Lokasi</span>
            </a>
        </div>

        {{-- Table Card --}}
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            {{-- Toolbar Pencarian --}}
            <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                <form
                    method="GET"
                    action="{{ route($routePrefix.'.index') }}"
                    class="flex flex-col sm:flex-row sm:items-end justify-between gap-3"
                >
                    <div class="w-full sm:max-w-sm">
                        <label for="search" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Pencarian Lokasi
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none text-ttdk-neutral-600">
                                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                            </span>
                            <input
                                type="text"
                                id="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari nama lokasi atau alamat..."
                                class="w-full pl-9 pr-8 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                            >
                            @if (request()->filled('search'))
                                <a
                                    href="{{ route($routePrefix.'.index') }}"
                                    aria-label="Bersihkan pencarian"
                                    class="absolute inset-y-0 right-1 min-w-11 inline-flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-neutral-700 transition-colors"
                                >
                                    <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-end gap-2">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                            <span>Cari</span>
                        </button>

                        @if (request()->filled('search'))
                            <a
                                href="{{ route($routePrefix.'.index') }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200 transition-colors"
                            >
                                <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Tabel Data Lokasi --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider w-12">
                                #
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Nama Lokasi
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Alamat Lengkap
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center w-28">
                                Aksi
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($data as $index => $item)
                            <tr class="hover:bg-ttdk-brand-subtle/35 transition-colors group">
                                <td class="px-5 py-4 text-xs font-medium text-ttdk-neutral-600">
                                    {{ $data->firstItem() + $index }}
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-8 h-8 rounded-lg bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-700 shrink-0">
                                            <i class="fa-solid fa-location-dot text-xs" aria-hidden="true"></i>
                                        </span>
                                        <span class="font-semibold text-ttdk-black">{{ $item->nama_lokasi }}</span>
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-ttdk-neutral-700 max-w-xl">
                                    {{ $item->alamat ?? '-' }}
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
                                        <a
                                            href="{{ route($routePrefix.'.edit', $item) }}"
                                            title="Ubah lokasi"
                                            aria-label="Ubah {{ $item->nama_lokasi }}"
                                            class="min-h-11 min-w-11 sm:min-h-9 sm:min-w-9 inline-flex items-center justify-center rounded-lg text-ttdk-neutral-600 hover:text-(--ttdk-text-icon-status-warning-strong) hover:bg-ttdk-warning-100 transition-colors"
                                        >
                                            <i class="fa-solid fa-pen text-xs" aria-hidden="true"></i>
                                        </a>

                                        <button
                                            type="button"
                                            @click="confirmDelete('{{ route($routePrefix.'.destroy', $item) }}', @js($item->nama_lokasi))"
                                            title="Hapus lokasi"
                                            aria-label="Hapus {{ $item->nama_lokasi }}"
                                            class="min-h-11 min-w-11 sm:min-h-9 sm:min-w-9 inline-flex items-center justify-center rounded-lg text-ttdk-neutral-600 hover:text-ttdk-error-600 hover:bg-ttdk-error-100 transition-colors cursor-pointer"
                                        >
                                            <i class="fa-solid fa-trash text-xs" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center gap-3">
                                        <div class="w-14 h-14 rounded-full bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-600">
                                            <i class="fa-solid fa-location-dot text-xl" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-ttdk-neutral-800">
                                                @if (request()->filled('search'))
                                                    Tidak ada lokasi yang cocok dengan kata kunci "{{ request('search') }}"
                                                @else
                                                    Belum ada data lokasi layanan
                                                @endif
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-600 mt-1">
                                                @if (request()->filled('search'))
                                                    Coba gunakan kata kunci lain atau klik tombol Reset.
                                                @else
                                                    Klik tombol "Tambah Lokasi" di kanan atas untuk mulai menambahkan data.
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

            @if ($data->hasPages())
                <div class="px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-ttdk-neutral-600">
                        Menampilkan <span class="font-semibold text-ttdk-neutral-800">{{ $data->firstItem() }}–{{ $data->lastItem() }}</span>
                        dari <span class="font-semibold text-ttdk-neutral-800">{{ $data->total() }}</span> lokasi
                    </p>
                    <div>
                        {{ $data->withQueryString()->links() }}
                    </div>
                </div>
            @endif
        </div>

        {{-- Modal Konfirmasi Hapus --}}
        <div
            x-show="deleteModalOpen"
            x-modal-trap="deleteModalOpen"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/45"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-lokasi-title"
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
                    <div class="w-11 h-11 rounded-full bg-ttdk-error-100 flex items-center justify-center shrink-0 text-ttdk-error-600">
                        <i class="fa-solid fa-triangle-exclamation text-lg" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 id="delete-lokasi-title" class="text-base font-bold text-ttdk-black">
                            Hapus Lokasi Layanan?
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
                        class="min-h-11 px-4 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="min-h-11 px-4 py-2 text-sm font-semibold text-white bg-ttdk-error-600 rounded-xl hover:bg-ttdk-error-700 transition-colors cursor-pointer"
                    >
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
