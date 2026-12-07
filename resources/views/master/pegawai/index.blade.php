@extends('layouts.app')

@section('title', 'Data Pegawai — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.pegawai.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.pegawai.').'.pegawai'
            : 'admin.pegawai';
    @endphp
    <div
        class="max-w-7xl mx-auto px-2 sm:px-4 py-4"
        x-data="{
            deleteModalOpen: false,
            deleteAction: '',
            deleteLabel: '',
            importModalOpen: false,
            confirmDelete(action, label = 'data pegawai ini') {
                this.deleteAction = action;
                this.deleteLabel = label;
                this.deleteModalOpen = true;
            }
        }"
        @keydown.escape.window="deleteModalOpen = false; importModalOpen = false"
    >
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
                    Data Pegawai
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Kelola data tenaga medis, paramedis, dan staf operasional PKM Merdeka.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    @click="importModalOpen = true"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-ttdk-brand-700 bg-white border border-ttdk-brand-200 rounded-xl hover:bg-ttdk-brand-subtle transition-colors cursor-pointer"
                >
                    <i class="fa-solid fa-file-csv text-sm" aria-hidden="true"></i>
                    <span>Import CSV</span>
                </button>

                <a
                    href="{{ route($routePrefix.'.create') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong shrink-0"
                >
                    <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                    <span>Tambah Pegawai</span>
                </a>
            </div>
        </div>

        {{-- Table Card --}}
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            {{-- Toolbar Pencarian & Filter --}}
            <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                <form
                    method="GET"
                    action="{{ route($routePrefix.'.index') }}"
                    class="flex flex-col lg:flex-row lg:items-end justify-between gap-3"
                >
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
                                placeholder="Cari nama, NIP, NIK, email..."
                                class="w-full pl-9 pr-8 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                            >
                            @if (request()->filled('search'))
                                <a
                                    href="{{ route($routePrefix.'.index', request()->except('search', 'page')) }}"
                                    aria-label="Bersihkan pencarian"
                                    class="absolute inset-y-0 right-3 flex items-center text-ttdk-neutral-400 hover:text-ttdk-neutral-700 transition-colors"
                                >
                                    <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label for="unit_id" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Unit / Klaster
                            </label>
                            <div class="relative">
                                <select
                                    id="unit_id"
                                    name="unit_id"
                                    class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                                >
                                    <option value="">Semua Klaster</option>
                                    @foreach ($units as $unitOption)
                                        <option
                                            value="{{ $unitOption->id }}"
                                            {{ request('unit_id') === $unitOption->id ? 'selected' : '' }}
                                        >
                                            {{ $unitOption->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                    <i class="fa-solid fa-chevron-down text-[11px]"></i>
                                </span>
                            </div>
                        </div>

                        <div>
                            <label for="status_kepegawaian" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Status Kepegawaian
                            </label>
                            <div class="relative">
                                <select
                                    id="status_kepegawaian"
                                    name="status_kepegawaian"
                                    class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                                >
                                    <option value="">Semua Status</option>
                                    @foreach (['PNS', 'PPPK', 'BLUD'] as $statusOption)
                                        <option
                                            value="{{ $statusOption }}"
                                            {{ request('status_kepegawaian') === $statusOption ? 'selected' : '' }}
                                        >
                                            {{ $statusOption }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                    <i class="fa-solid fa-chevron-down text-[11px]"></i>
                                </span>
                            </div>
                        </div>

                        <div>
                            <label for="role_id" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Role Akun
                            </label>
                            <div class="relative">
                                <select
                                    id="role_id"
                                    name="role_id"
                                    class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                                >
                                    <option value="">Semua Role</option>
                                    @foreach ($roles ?? [] as $roleOption)
                                        <option
                                            value="{{ $roleOption->id }}"
                                            {{ request('role_id') === $roleOption->id ? 'selected' : '' }}
                                        >
                                            {{ $roleOption->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                    <i class="fa-solid fa-chevron-down text-[11px]"></i>
                                </span>
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                            <span>Filter</span>
                        </button>

                        @if (request()->hasAny(['search', 'unit_id', 'status_kepegawaian', 'role_id']))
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

            {{-- Tabel Data Pegawai --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider w-12">
                                #
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Pegawai
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Jabatan &amp; Unit
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Kepegawaian
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                STR / SIP
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Kontak
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center w-32">
                                Aksi
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($data as $index => $item)
                            <tr class="hover:bg-ttdk-brand-subtle/35 transition-colors group">
                                <td class="px-5 py-4 text-xs font-medium text-ttdk-neutral-500">
                                    {{ $data->firstItem() + $index }}
                                </td>

                                <td class="px-5 py-4">
                                    <p class="font-semibold text-ttdk-black">{{ $item->nama }}</p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-0.5 font-mono">
                                        NIP: {{ $item->nip ?? '-' }}
                                    </p>
                                    @if ($item->user?->username)
                                        <p class="text-xs text-ttdk-brand-700 mt-0.5 font-mono">
                                            {{ '@' . $item->user->username }}
                                        </p>
                                    @endif
                                    @if ($item->user?->role)
                                        <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-ttdk-brand-subtle px-2 py-0.5 text-[11px] font-semibold text-ttdk-brand-700 capitalize">
                                            <i class="fa-solid fa-user-shield text-[10px]" aria-hidden="true"></i>
                                            <span>{{ $item->user->role->nama }}</span>
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <p class="font-medium text-ttdk-neutral-900">
                                        {{ $item->jabatan?->nama_jabatan ?? '-' }}
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                                        {{ $item->unit?->nama_unit ?? '-' }}
                                    </p>
                                </td>

                                <td class="px-5 py-4">
                                    @php
                                        $badgeClass = match ($item->status_kepegawaian) {
                                            'PNS' => 'bg-ttdk-brand-subtle text-ttdk-brand-700',
                                            'PPPK' => 'bg-ttdk-blue-100 text-ttdk-blue-700',
                                            default => 'bg-ttdk-neutral-100 text-ttdk-neutral-700',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                        {{ $item->status_kepegawaian ?? '-' }}
                                        @if ($item->golongan_ruang)
                                            &bull; {{ $item->golongan_ruang }}
                                        @endif
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    @if ($item->wajib_str)
                                        @if ($item->str_nomor)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 py-0.5 text-xs font-semibold text-(--ttdk-text-icon-status-success-strong)">
                                                <span class="w-1.5 h-1.5 rounded-full bg-ttdk-success-500" aria-hidden="true"></span>
                                                {{ $item->str_seumur_hidup ? 'STR Seumur Hidup' : 'STR Aktif' }}
                                            </span>
                                            <p class="text-[11px] text-ttdk-neutral-500 mt-0.5 font-mono">
                                                {{ $item->str_nomor }}
                                            </p>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-warning-100 px-2.5 py-0.5 text-xs font-semibold text-(--ttdk-text-icon-status-warning-strong)">
                                                Belum Input STR
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-xs text-ttdk-neutral-400">Non-Nakes</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <p class="text-xs text-ttdk-neutral-800">{{ $item->nomor_hp ?? '-' }}</p>
                                    <p class="text-xs text-ttdk-neutral-500 truncate max-w-44">{{ $item->email ?? '-' }}</p>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
                                        <a
                                            href="{{ route($routePrefix.'.show', $item) }}"
                                            title="Lihat detail"
                                            aria-label="Lihat detail {{ $item->nama }}"
                                            class="p-2 rounded-lg text-ttdk-neutral-500 hover:text-ttdk-brand-700 hover:bg-ttdk-brand-subtle transition-colors"
                                        >
                                            <i class="fa-solid fa-eye text-xs" aria-hidden="true"></i>
                                        </a>

                                        <a
                                            href="{{ route($routePrefix.'.edit', $item) }}"
                                            title="Ubah data"
                                            aria-label="Ubah {{ $item->nama }}"
                                            class="p-2 rounded-lg text-ttdk-neutral-500 hover:text-(--ttdk-text-icon-status-warning-strong) hover:bg-ttdk-warning-100 transition-colors"
                                        >
                                            <i class="fa-solid fa-pen text-xs" aria-hidden="true"></i>
                                        </a>

                                        <button
                                            type="button"
                                            @click="confirmDelete('{{ route($routePrefix.'.destroy', $item) }}', @js($item->nama))"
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
                                <td colspan="7" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center gap-3">
                                        <div class="w-14 h-14 rounded-full bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-600">
                                            <i class="fa-solid fa-id-card text-xl" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-ttdk-neutral-800">
                                                @if (request()->hasAny(['search', 'unit_id', 'status_kepegawaian', 'role_id']))
                                                    Tidak ada pegawai yang cocok dengan filter pencarian
                                                @else
                                                    Belum ada data pegawai
                                                @endif
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-500 mt-1">
                                                @if (request()->hasAny(['search', 'unit_id', 'status_kepegawaian', 'role_id']))
                                                    Coba ubah kata kunci atau reset filter yang aktif.
                                                @else
                                                    Klik tombol "Tambah Pegawai" di kanan atas untuk mulai menambahkan data.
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
                    <p class="text-xs text-ttdk-neutral-500">
                        Menampilkan <span class="font-semibold text-ttdk-neutral-800">{{ $data->firstItem() }}–{{ $data->lastItem() }}</span>
                        dari <span class="font-semibold text-ttdk-neutral-800">{{ $data->total() }}</span> pegawai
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
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/45"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-pegawai-title"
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
                        <h2 id="delete-pegawai-title" class="text-base font-bold text-ttdk-black">
                            Hapus Data Pegawai?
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

        {{-- Modal Import CSV Pegawai --}}
        <div
            x-show="importModalOpen"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/45"
            role="dialog"
            aria-modal="true"
            aria-labelledby="import-pegawai-title"
        >
            <div
                @click.outside="importModalOpen = false"
                x-show="importModalOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                class="w-full max-w-lg rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-lg p-6"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-full bg-ttdk-brand-subtle flex items-center justify-center shrink-0 text-ttdk-brand-700">
                            <i class="fa-solid fa-file-csv text-lg" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h2 id="import-pegawai-title" class="text-base font-bold text-ttdk-black">
                                Import Data Pegawai (CSV)
                            </h2>
                            <p class="text-xs text-ttdk-neutral-600 mt-1">
                                Unggah file CSV sesuai template untuk membuat data pegawai dan akun login secara otomatis.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="importModalOpen = false"
                        aria-label="Tutup modal"
                        class="p-1.5 rounded-lg text-ttdk-neutral-400 hover:text-ttdk-neutral-700 hover:bg-ttdk-neutral-100 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="mt-4 rounded-xl border border-ttdk-brand-100 bg-ttdk-brand-subtle/40 p-3.5 text-xs text-ttdk-neutral-700 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-ttdk-black">Template CSV Resmi</span>
                        <a
                            href="{{ route($routePrefix.'.import.template') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-ttdk-brand-700 bg-white border border-ttdk-brand-200 rounded-lg hover:bg-ttdk-brand-subtle transition-colors"
                        >
                            <i class="fa-solid fa-download text-[11px]" aria-hidden="true"></i>
                            <span>Unduh Template CSV</span>
                        </a>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-ttdk-neutral-600">
                        <li>Kolom mengikuti struktur data pegawai dan dapat dibuka di Excel (pemisah koma atau titik koma).</li>
                        <li>Password default adalah <span class="font-mono font-semibold text-ttdk-black">merdeka114</span> jika kolom password dikosongkan.</li>
                        <li>Username otomatis dibuat jika kosong, dan role default adalah <span class="font-mono font-semibold text-ttdk-black">pegawai</span>.</li>
                    </ul>
                </div>

                <form
                    action="{{ route($routePrefix.'.import') }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="mt-4 space-y-4"
                >
                    @csrf
                    <div>
                        <label for="import_csv_file" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Pilih File CSV
                        </label>
                        <input
                            id="import_csv_file"
                            type="file"
                            name="file"
                            accept=".csv,text/csv"
                            required
                            class="block w-full text-sm text-ttdk-neutral-700 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-ttdk-brand-subtle file:text-ttdk-brand-700 hover:file:bg-ttdk-brand-100 border border-ttdk-neutral-200 rounded-xl p-1.5 bg-white"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="importModalOpen = false"
                            class="px-4 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-upload text-xs" aria-hidden="true"></i>
                            <span>Import</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
