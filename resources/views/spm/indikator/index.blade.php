@extends('layouts.app')

@section('title', 'Indikator SPM — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $spmPrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    @endphp

    <div
        class="max-w-7xl mx-auto px-2 sm:px-4 py-4"
        x-data="{
            deleteModalOpen: false,
            deleteAction: '',
            deleteLabel: '',
            confirmDelete(action, label = 'indikator ini') {
                this.deleteAction = action;
                this.deleteLabel = label;
                this.deleteModalOpen = true;
            }
        }"
        @keydown.escape.window="deleteModalOpen = false"
    >
        @if (session('success'))
            <div role="status" class="mb-5 flex items-center gap-3 px-4 py-3.5 bg-ttdk-success-100 border border-(--ttdk-stroke-status-success)/30 rounded-xl text-sm">
                <i class="fa-solid fa-circle-check text-ttdk-success-500 text-base shrink-0" aria-hidden="true"></i>
                <p class="font-semibold text-(--ttdk-text-icon-status-success-strong)">{{ session('success') }}</p>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Master Indikator SPM
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Kelola indikator Standar Pelayanan Minimal, klaster pengampu, dan penanggung jawab program.
                </p>
            </div>

            <a
                href="{{ route($spmPrefix . '.indikator.create') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong shrink-0"
            >
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                <span>Tambah Indikator</span>
            </a>
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                <form method="GET" action="{{ route($spmPrefix . '.indikator.index') }}" class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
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
                                placeholder="Cari kode atau nama indikator..."
                                class="w-full pl-9 pr-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                            >
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label for="unit_id" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Klaster / Unit
                            </label>
                            <div class="relative">
                                <select
                                    id="unit_id"
                                    name="unit_id"
                                    class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                                >
                                    <option value="">Semua Klaster</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" {{ request('unit_id') === (string) $unit->id ? 'selected' : '' }}>
                                            {{ $unit->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                    <i class="fa-solid fa-chevron-down text-[11px]"></i>
                                </span>
                            </div>
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Status
                            </label>
                            <div class="relative">
                                <select
                                    id="status"
                                    name="status"
                                    class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                                >
                                    <option value="">Semua Status</option>
                                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
                                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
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

                        @if (request()->hasAny(['search', 'unit_id', 'status']))
                            <a
                                href="{{ route($spmPrefix . '.indikator.index') }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200 transition-colors"
                            >
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider w-24">
                                Kode
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Nama Indikator
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Klaster &amp; PJ Program
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Satuan
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center">
                                Status
                            </th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center w-28">
                                Aksi
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($indikator as $item)
                            <tr class="hover:bg-ttdk-brand-subtle/30 transition-colors group">
                                <td class="px-5 py-4 font-mono text-xs font-bold text-ttdk-brand-700">
                                    {{ $item->kode_indikator }}
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-ttdk-black">{{ $item->nama_indikator }}</p>
                                    @if ($item->definisi_operasional)
                                        <p class="text-xs text-ttdk-neutral-500 mt-0.5 line-clamp-1">{{ $item->definisi_operasional }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-xs font-semibold text-ttdk-neutral-800">{{ $item->unit?->nama_unit ?? '-' }}</p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">PJ: {{ $item->penanggungJawab?->nama ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-4 text-xs font-medium text-ttdk-neutral-700">
                                    {{ $item->satuan }}
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if ($item->is_active)
                                        <span class="inline-flex items-center rounded-full bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-semibold text-ttdk-brand-700">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-ttdk-neutral-100 px-2.5 py-1 text-xs font-semibold text-ttdk-neutral-600">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-1">
                                        <button
                                            type="button"
                                            @click="confirmDelete('{{ route($spmPrefix . '.indikator.destroy', $item) }}', @js($item->nama_indikator))"
                                            title="Hapus indikator"
                                            aria-label="Hapus {{ $item->nama_indikator }}"
                                            class="p-2 rounded-lg text-ttdk-neutral-500 hover:text-ttdk-error-500 hover:bg-ttdk-error-100 transition-colors cursor-pointer"
                                        >
                                            <i class="fa-solid fa-trash text-xs" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-16 text-center">
                                    <p class="text-sm font-semibold text-ttdk-neutral-800">
                                        Belum ada data indikator SPM
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-1">
                                        Klik tombol "Tambah Indikator" untuk mulai menambahkan indikator SPM Puskesmas.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($indikator->hasPages())
                <div class="px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-ttdk-neutral-500">
                        Menampilkan <span class="font-semibold text-ttdk-neutral-800">{{ $indikator->firstItem() }}–{{ $indikator->lastItem() }}</span>
                        dari <span class="font-semibold text-ttdk-neutral-800">{{ $indikator->total() }}</span> indikator
                    </p>
                    <div>{{ $indikator->withQueryString()->links() }}</div>
                </div>
            @endif
        </div>

        <div
            x-show="deleteModalOpen"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/45"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-indikator-title"
        >
            <div @click.outside="deleteModalOpen = false" class="w-full max-w-md rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-lg p-6">
                <h2 id="delete-indikator-title" class="text-base font-bold text-ttdk-black">Hapus Indikator SPM?</h2>
                <p class="text-sm text-ttdk-neutral-600 mt-1.5">
                    Anda yakin ingin menghapus <span class="font-semibold text-ttdk-black" x-text="deleteLabel"></span>? Seluruh target dan capaian terkait juga akan terhapus.
                </p>
                <form :action="deleteAction" method="POST" class="mt-6 flex items-center justify-end gap-2.5">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-ttdk-error-500 rounded-xl hover:opacity-90 cursor-pointer">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
