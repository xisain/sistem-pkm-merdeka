@extends('layouts.app')

@section('title', 'Rekap Absensi — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4 space-y-6">
        {{-- Page Header & Sub-Navigation --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Rekap Absensi — {{ $periodeLabel }}
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Rekapitulasi jumlah kehadiran bulanan pegawai Puskesmas Merdeka Bogor.
                </p>
            </div>

            <div class="inline-flex items-center rounded-xl bg-white border border-ttdk-neutral-100 p-1 shadow-ttdk-sm self-start md:self-auto">
                <a
                    href="{{ route("{$routePrefix}.dashboard") }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold text-ttdk-neutral-600 hover:text-ttdk-black hover:bg-ttdk-neutral-50 transition-colors"
                >
                    <i class="fa-solid fa-fingerprint" aria-hidden="true"></i>
                    <span>Presensi</span>
                </a>
                <a
                    href="{{ route("{$routePrefix}.index") }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold text-ttdk-neutral-600 hover:text-ttdk-black hover:bg-ttdk-neutral-50 transition-colors"
                >
                    <i class="fa-solid fa-clipboard-user" aria-hidden="true"></i>
                    <span>Data Absensi</span>
                </a>
                <a
                    href="{{ route("{$routePrefix}.rekap") }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold bg-ttdk-brand-700 text-white transition-colors"
                >
                    <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                    <span>Rekap Bulanan</span>
                </a>
            </div>
        </div>

        {{-- Table Card --}}
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            {{-- Filter Periode & Klaster --}}
            <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.rekap") }}"
                    class="flex flex-col lg:flex-row lg:items-end justify-between gap-3"
                >
                    @if ($canViewAll)
                        <div class="w-full lg:max-w-xs">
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
                                    class="w-full pl-9 pr-4 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                                >
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label for="bulan" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Periode Bulan
                            </label>
                            <input
                                type="month"
                                id="bulan"
                                name="bulan"
                                value="{{ $bulanInput }}"
                                class="py-2 px-3 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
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
                        @endif

                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                            <span>Tampilkan</span>
                        </button>

                        @if (request()->hasAny(['search', 'unit_id', 'bulan']))
                            <a
                                href="{{ route("{$routePrefix}.rekap") }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200 transition-colors"
                            >
                                <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Summary Table --}}
            <div class="overflow-x-auto">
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
                                    <span class="inline-flex items-center rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-bold text-ttdk-brand-700">
                                        {{ $item->total_hadir }} Hari
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center rounded-full bg-ttdk-success-100 px-3 py-1 text-xs font-bold text-(--ttdk-text-icon-status-success-strong)">
                                        {{ $item->total_lengkap }} Hari
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-center">
                                    @if ($item->total_belum_pulang > 0)
                                        <span class="inline-flex items-center rounded-full bg-ttdk-warning-100 px-3 py-1 text-xs font-bold text-(--ttdk-text-icon-status-warning-strong)">
                                            {{ $item->total_belum_pulang }} Hari
                                        </span>
                                    @else
                                        <span class="text-xs text-ttdk-neutral-400">0 Hari</span>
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
    </div>
@endsection
