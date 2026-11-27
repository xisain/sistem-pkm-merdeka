@extends('layouts.app')

@section('title', 'Rekap Absensi — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';
        $hasActiveFilter = request()->hasAny(['search', 'unit_id', 'bulan']);
    @endphp

    <div
        class="max-w-7xl mx-auto px-0 sm:px-2 lg:px-4 py-2 sm:py-4 pb-24 md:pb-6 space-y-4 sm:space-y-6"
        x-data="{ filterOpen: @js($hasActiveFilter) }"
    >
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                        Rekap Absensi — {{ $periodeLabel }}
                    </h1>
                    <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-0.5 sm:mt-1">
                        Rekapitulasi jumlah kehadiran bulanan pegawai Puskesmas Merdeka Bogor.
                    </p>
                </div>

                <button
                    type="button"
                    @click="filterOpen = !filterOpen"
                    :aria-expanded="filterOpen"
                    class="md:hidden min-h-11 px-3.5 inline-flex items-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 active:bg-ttdk-neutral-50 shrink-0 cursor-pointer"
                >
                    <i class="fa-solid fa-sliders text-xs text-ttdk-brand-600" aria-hidden="true"></i>
                    <span>Filter</span>
                </button>
            </div>

            @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'rekap', 'placement' => 'top'])
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div
                x-show="filterOpen"
                x-transition
                class="md:block! px-4 sm:px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50"
            >
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.rekap") }}"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3"
                >
                    @if ($canViewAll)
                        <div class="sm:col-span-2 lg:flex-1 lg:min-w-52 lg:max-w-xs">
                            <label for="search" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Cari Pegawai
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
                                    placeholder="Nama atau NIP pegawai..."
                                    class="w-full min-h-11 pl-9 pr-4 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                                >
                            </div>
                        </div>
                    @endif

                    <div>
                        <label for="bulan" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Periode Bulan
                        </label>
                        <input
                            type="month"
                            id="bulan"
                            name="bulan"
                            value="{{ $bulanInput }}"
                            class="w-full min-h-11 py-2 px-3 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                        >
                    </div>

                    @if ($canViewAll)
                        <div>
                            <label for="unit_id" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Klaster
                            </label>
                            <div class="relative">
                                <select
                                    id="unit_id"
                                    name="unit_id"
                                    class="w-full min-h-11 appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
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
                    @endif

                    <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-1">
                        <button
                            type="submit"
                            class="flex-1 lg:flex-initial min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                            <span>Tampilkan</span>
                        </button>

                        @if ($hasActiveFilter)
                            <a
                                href="{{ route("{$routePrefix}.rekap") }}"
                                class="min-h-11 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200 transition-colors"
                            >
                                <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="md:hidden divide-y divide-ttdk-neutral-100">
                @forelse ($data as $item)
                    <div class="p-4 space-y-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-ttdk-black truncate">{{ $item->nama }}</p>
                            <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                                {{ $item->jabatan?->nama_jabatan ?? '-' }}
                                @if ($item->unit?->nama_unit)
                                    &bull; {{ $item->unit->nama_unit }}
                                @endif
                            </p>
                            @if ($item->nip)
                                <p class="text-[11px] font-mono text-ttdk-neutral-500 mt-0.5">NIP {{ $item->nip }}</p>
                            @endif
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <div class="rounded-xl bg-ttdk-brand-subtle/60 p-2.5 text-center">
                                <p class="text-[10px] font-semibold uppercase text-ttdk-brand-700">Hadir</p>
                                <p class="text-sm font-bold text-ttdk-brand-700 tabular-nums mt-0.5">{{ $item->total_hadir }} Hr</p>
                            </div>
                            <div class="rounded-xl bg-ttdk-success-100 p-2.5 text-center">
                                <p class="text-[10px] font-semibold uppercase text-(--ttdk-text-icon-status-success-strong)">Lengkap</p>
                                <p class="text-sm font-bold text-(--ttdk-text-icon-status-success-strong) tabular-nums mt-0.5">{{ $item->total_lengkap }} Hr</p>
                            </div>
                            <div class="rounded-xl {{ $item->total_belum_pulang > 0 ? 'bg-ttdk-warning-100' : 'bg-ttdk-neutral-50' }} p-2.5 text-center">
                                <p class="text-[10px] font-semibold uppercase {{ $item->total_belum_pulang > 0 ? 'text-(--ttdk-text-icon-status-warning-strong)' : 'text-ttdk-neutral-500' }}">Blm Pulang</p>
                                <p class="text-sm font-bold tabular-nums mt-0.5 {{ $item->total_belum_pulang > 0 ? 'text-(--ttdk-text-icon-status-warning-strong)' : 'text-ttdk-neutral-500' }}">{{ $item->total_belum_pulang }} Hr</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center">
                        <div class="w-12 h-12 mx-auto rounded-full bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-600 mb-3">
                            <i class="fa-solid fa-file-lines text-lg" aria-hidden="true"></i>
                        </div>
                        <p class="text-sm font-semibold text-ttdk-neutral-800">Belum ada data pegawai untuk direkap</p>
                        <p class="text-xs text-ttdk-neutral-500 mt-1">Pastikan data pegawai sudah terdaftar pada Master Data.</p>
                    </div>
                @endforelse
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider w-12">#</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Pegawai</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Jabatan &amp; Klaster</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center">Total Hadir</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center">Masuk &amp; Pulang Lengkap</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center">Belum Presensi Keluar</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($data as $index => $item)
                            <tr class="hover:bg-ttdk-brand-subtle/35 transition-colors">
                                <td class="px-5 py-4 text-xs font-medium text-ttdk-neutral-500">
                                    {{ $data->firstItem() + $index }}
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-ttdk-black">{{ $item->nama }}</p>
                                    <p class="text-xs text-ttdk-neutral-500 font-mono mt-0.5">
                                        NIP: {{ $item->nip ?? '-' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-ttdk-neutral-900">{{ $item->jabatan?->nama_jabatan ?? '-' }}</p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">{{ $item->unit?->nama_unit ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                        {{ $item->total_hadir }} Hari
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center rounded-full bg-ttdk-success-100 px-3 py-1 text-xs font-bold text-(--ttdk-text-icon-status-success-strong) tabular-nums">
                                        {{ $item->total_lengkap }} Hari
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if ($item->total_belum_pulang > 0)
                                        <span class="inline-flex items-center rounded-full bg-ttdk-warning-100 px-3 py-1 text-xs font-bold text-(--ttdk-text-icon-status-warning-strong) tabular-nums">
                                            {{ $item->total_belum_pulang }} Hari
                                        </span>
                                    @else
                                        <span class="text-xs text-ttdk-neutral-400 tabular-nums">0 Hari</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center gap-3">
                                        <div class="w-14 h-14 rounded-full bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-600">
                                            <i class="fa-solid fa-file-lines text-xl" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-ttdk-neutral-800">
                                                Belum ada data pegawai untuk direkap
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-500 mt-1">
                                                Pastikan data pegawai sudah terdaftar pada Master Data.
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
                <div class="px-4 sm:px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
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
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'rekap', 'placement' => 'bottom'])
@endsection
