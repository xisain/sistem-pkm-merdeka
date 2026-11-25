@extends('layouts.app')

@section('title', 'Data Absensi — PKM Merdeka')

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
                    Data Absensi
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    {{ $canViewAll ? 'Riwayat kehadiran seluruh pegawai Puskesmas Merdeka Bogor.' : 'Riwayat pencatatan kehadiran pribadi Anda.' }}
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
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold bg-ttdk-brand-700 text-white transition-colors"
                >
                    <i class="fa-solid fa-clipboard-user" aria-hidden="true"></i>
                    <span>Data Absensi</span>
                </a>
                <a
                    href="{{ route("{$routePrefix}.rekap") }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold text-ttdk-neutral-600 hover:text-ttdk-black hover:bg-ttdk-neutral-50 transition-colors"
                >
                    <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                    <span>Rekap Bulanan</span>
                </a>
            </div>
        </div>

        {{-- Table Card --}}
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            {{-- Filter Toolbar --}}
            <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.index") }}"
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

                        @if (request()->hasAny(['search', 'unit_id', 'tanggal_dari', 'tanggal_sampai']))
                            <a
                                href="{{ route("{$routePrefix}.index") }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200 transition-colors"
                            >
                                <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Attendance Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider w-12">#</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Tanggal</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Pegawai</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Jam Masuk</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Jam Keluar</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Durasi</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Lokasi</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($data as $index => $item)
                            <tr class="hover:bg-ttdk-brand-subtle/35 transition-colors">
                                <td class="px-5 py-4 text-xs font-medium text-ttdk-neutral-500">
                                    {{ $data->firstItem() + $index }}
                                </td>

                                <td class="px-5 py-4 font-semibold text-ttdk-black whitespace-nowrap">
                                    {{ $item->tanggal->locale('id')->translatedFormat('d M Y') }}
                                </td>

                                <td class="px-5 py-4">
                                    <p class="font-semibold text-ttdk-black">
                                        {{ $item->pegawai?->nama ?? $item->user?->name ?? '-' }}
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                                        {{ $item->pegawai?->unit?->nama_unit ?? ($item->pegawai?->jabatan?->nama_jabatan ?? '-') }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 font-semibold text-ttdk-brand-700 tabular-nums">
                                    {{ $item->jam_masuk ? substr((string) $item->jam_masuk, 0, 5).' WIB' : '--:--' }}
                                </td>

                                <td class="px-5 py-4 font-semibold text-ttdk-neutral-800 tabular-nums">
                                    {{ $item->jam_keluar ? substr((string) $item->jam_keluar, 0, 5).' WIB' : '--:--' }}
                                </td>

                                <td class="px-5 py-4 text-ttdk-neutral-700 tabular-nums">
                                    {{ $item->durasiKerja() ?? '-' }}
                                </td>

                                <td class="px-5 py-4 text-xs text-ttdk-neutral-600">
                                    {{ $item->lokasiMasuk?->nama_lokasi ?? 'Area Fleksibel' }}
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-semibold text-ttdk-brand-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-ttdk-brand-600" aria-hidden="true"></span>
                                        {{ $item->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center gap-3">
                                        <div class="w-14 h-14 rounded-full bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-600">
                                            <i class="fa-solid fa-clipboard-user text-xl" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-ttdk-neutral-800">
                                                Belum ada catatan kehadiran
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-500 mt-1">
                                                Silakan lakukan presensi masuk pada tab Presensi terlebih dahulu.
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
                        dari <span class="font-semibold text-ttdk-neutral-800">{{ $data->total() }}</span> catatan kehadiran
                    </p>
                    <div>
                        {{ $data->withQueryString()->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
