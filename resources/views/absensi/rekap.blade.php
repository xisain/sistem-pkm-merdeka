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
        class="max-w-full mx-auto px-0 sm:px-2 lg:px-4 py-2 sm:py-4 pb-24 md:pb-6 space-y-4 sm:space-y-6"
        x-data="{ filterOpen: @js($hasActiveFilter) }"
    >
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                        Rekap Absensi — {{ $periodeLabel }}
                    </h1>
                    <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-0.5 sm:mt-1">
                        Matriks jam masuk dan keluar harian tiap pegawai Puskesmas Merdeka Bogor.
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

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route("{$routePrefix}.rekap.export", request()->only(['bulan', 'unit_id', 'search'])) }}"
                    class="w-full sm:w-auto min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold text-ttdk-brand-700 bg-white border border-ttdk-brand-200 rounded-xl hover:bg-ttdk-brand-subtle transition-colors shrink-0"
                >
                    <i class="fa-solid fa-file-excel text-sm" aria-hidden="true"></i>
                    <span>Unduh Excel (.xlsx)</span>
                </a>
            </div>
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
                                    class="w-full min-h-11 pl-9 pr-4 py-2 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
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
                            class="w-full min-h-11 py-2 px-3 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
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
                                    class="w-full min-h-11 appearance-none py-2 pl-3 pr-8 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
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

            {{-- Legenda Matriks --}}
            <div class="px-4 sm:px-5 py-2.5 border-b border-ttdk-neutral-100 bg-white flex flex-wrap items-center gap-x-5 gap-y-1.5 text-[11px] text-ttdk-neutral-600">
                <span class="font-semibold text-ttdk-neutral-700">Keterangan:</span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="font-mono font-bold text-ttdk-neutral-800">M / K</span>
                    <span>= Jam Masuk / Jam Keluar</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm bg-ttdk-brand-subtle border border-ttdk-brand-200"></span>
                    <span>Tepat Waktu</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm bg-ttdk-error-100 border border-ttdk-error-500/30"></span>
                    <span>Terlambat</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm bg-ttdk-warning-100 border border-ttdk-warning-500/30"></span>
                    <span>Pulang Cepat</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-sm bg-ttdk-neutral-100 border border-ttdk-neutral-200"></span>
                    <span>Libur / Non-Shift</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="font-mono font-bold text-ttdk-blue-700">I / S / C / DL</span>
                    <span>= Izin / Sakit / Cuti / Dinas Luar</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="font-mono font-bold text-ttdk-error-700">Minus Waktu</span>
                    <span>= Telat masuk (tanpa toleransi) + Pulang cepat</span>
                </span>
            </div>

            {{-- Tampilan Kartu Mobile --}}
            <div class="md:hidden divide-y divide-ttdk-neutral-100">
                @forelse ($matrixRows as $row)
                    @php
                        $item = $row['pegawai'];
                        $summary = $row['summary'];
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2 min-w-0">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ttdk-black truncate">{{ $item->nama }}</p>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    {{ $item->jabatan?->nama_jabatan ?? '-' }}
                                    @if ($item->unit?->nama_unit)
                                        &bull; {{ $item->unit->nama_unit }}
                                    @endif
                                </p>
                                @if ($item->nip)
                                    <p class="text-xs font-mono text-ttdk-neutral-600 mt-0.5">NIP {{ $item->nip }}</p>
                                @endif
                            </div>

                            @if ($item->shift_tim)
                                <span class="shrink-0 inline-flex items-center rounded-full bg-ttdk-blue-100 px-2.5 py-0.5 text-xs font-bold text-ttdk-blue-700">
                                    {{ $item->shiftTimLabel() }}
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-4 gap-1.5">
                            <div class="rounded-lg bg-ttdk-brand-subtle/60 px-1.5 py-1.5 text-center">
                                <p class="text-xs font-semibold text-ttdk-brand-700">Hadir</p>
                                <p class="text-xs font-bold text-ttdk-brand-700 tabular-nums">{{ $summary['hadir'] }}</p>
                            </div>
                            <div class="rounded-lg bg-ttdk-error-100/70 px-1.5 py-1.5 text-center">
                                <p class="text-xs font-semibold text-ttdk-error-700">Telat</p>
                                <p class="text-xs font-bold text-ttdk-error-700 tabular-nums">{{ $summary['terlambat'] }}</p>
                            </div>
                            <div class="rounded-lg bg-ttdk-warning-100 px-1.5 py-1.5 text-center">
                                <p class="text-xs font-semibold text-(--ttdk-text-icon-status-warning-strong)">Cepat</p>
                                <p class="text-xs font-bold text-(--ttdk-text-icon-status-warning-strong) tabular-nums">{{ $summary['pulang_cepat'] }}</p>
                            </div>
                            <div class="rounded-lg bg-ttdk-neutral-100 px-1.5 py-1.5 text-center">
                                <p class="text-xs font-semibold text-ttdk-neutral-700">Blm Plg</p>
                                <p class="text-xs font-bold text-ttdk-neutral-800 tabular-nums">{{ $summary['belum_pulang'] }}</p>
                            </div>
                            <div class="rounded-lg bg-ttdk-blue-100/60 px-1.5 py-1.5 text-center">
                                <p class="text-xs font-semibold text-ttdk-blue-700">Izin</p>
                                <p class="text-xs font-bold text-ttdk-blue-700 tabular-nums">{{ $summary['izin'] }}</p>
                            </div>
                            <div class="rounded-lg bg-ttdk-blue-100/60 px-1.5 py-1.5 text-center">
                                <p class="text-xs font-semibold text-ttdk-blue-700">Sakit</p>
                                <p class="text-xs font-bold text-ttdk-blue-700 tabular-nums">{{ $summary['sakit'] }}</p>
                            </div>
                            <div class="rounded-lg bg-ttdk-blue-100/60 px-1.5 py-1.5 text-center">
                                <p class="text-xs font-semibold text-ttdk-blue-700">Cuti</p>
                                <p class="text-xs font-bold text-ttdk-blue-700 tabular-nums">{{ $summary['cuti'] }}</p>
                            </div>
                            <div class="rounded-lg bg-ttdk-blue-100/60 px-1.5 py-1.5 text-center">
                                <p class="text-xs font-semibold text-ttdk-blue-700">DL</p>
                                <p class="text-xs font-bold text-ttdk-blue-700 tabular-nums">{{ $summary['dinas_luar'] }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-ttdk-brand-200/70 bg-ttdk-brand-subtle/40 px-2.5 py-2">
                                <p class="text-[11px] font-semibold text-ttdk-brand-700">Jam Kerja</p>
                                <p class="text-sm font-bold text-ttdk-brand-800 tabular-nums mt-0.5">{{ $summary['total_kerja_label'] }}</p>
                                @if ($summary['total_target_menit'] > 0)
                                    <p class="text-[11px] text-ttdk-neutral-600 tabular-nums">Target {{ $summary['total_target_label'] }}</p>
                                @endif
                            </div>
                            <div class="rounded-lg border px-2.5 py-2 {{ $summary['total_minus_menit'] > 0 ? 'border-ttdk-error-500/30 bg-ttdk-error-100/70' : 'border-ttdk-neutral-200 bg-ttdk-neutral-50' }}">
                                <p class="text-[11px] font-semibold {{ $summary['total_minus_menit'] > 0 ? 'text-ttdk-error-700' : 'text-ttdk-neutral-600' }}">Minus Waktu</p>
                                <p class="text-sm font-bold tabular-nums mt-0.5 {{ $summary['total_minus_menit'] > 0 ? 'text-ttdk-error-700' : 'text-ttdk-neutral-700' }}">
                                    {{ $summary['total_minus_label'] }}
                                </p>
                                @if ($summary['total_minus_menit'] > 0)
                                    <p class="text-[11px] text-ttdk-error-700/90 tabular-nums">
                                        Telat {{ $summary['total_terlambat_label'] }} &middot; Cepat {{ $summary['total_pulang_cepat_label'] }}
                                    </p>
                                @else
                                    <p class="text-[11px] text-ttdk-neutral-600">Tidak ada minus</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center">
                        <div class="w-12 h-12 mx-auto rounded-full bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-600 mb-3">
                            <i class="fa-solid fa-file-lines text-lg" aria-hidden="true"></i>
                        </div>
                        <p class="text-sm font-semibold text-ttdk-neutral-800">Belum ada data pegawai untuk direkap</p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">Pastikan data pegawai sudah terdaftar pada Master Data.</p>
                    </div>
                @endforelse
            </div>

            {{-- Matriks Ala Excel (Desktop / Tablet) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-max w-full border-collapse text-xs">
                    <thead>
                        <tr class="bg-ttdk-neutral-50 border-b border-ttdk-neutral-200">
                            <th
                                rowspan="2"
                                scope="col"
                                class="sticky left-0 z-20 bg-ttdk-neutral-50 px-3 py-2.5 text-center font-bold text-ttdk-neutral-600 uppercase border-r border-ttdk-neutral-200 w-10"
                            >
                                #
                            </th>
                            <th
                                rowspan="2"
                                scope="col"
                                class="sticky left-10 z-20 bg-ttdk-neutral-50 px-3.5 py-2.5 text-left font-bold text-ttdk-neutral-700 uppercase border-r border-ttdk-neutral-200 min-w-56 shadow-[2px_0_4px_-2px_rgba(0,0,0,0.08)]"
                            >
                                Pegawai &amp; Tim Shift
                            </th>

                            @foreach ($days as $dayInfo)
                                @php
                                    $isRedDay = $dayInfo['is_sunday'] || ($dayInfo['is_holiday'] ?? false);
                                @endphp
                                <th
                                    colspan="2"
                                    scope="colgroup"
                                    @if (! empty($dayInfo['holiday_name'])) title="{{ $dayInfo['holiday_name'] }}" @endif
                                    class="px-1.5 py-1.5 text-center font-bold border-r border-ttdk-neutral-200 {{ $isRedDay ? 'bg-ttdk-error-100/50 text-ttdk-error-700' : ($dayInfo['is_saturday'] ? 'bg-ttdk-blue-100/50 text-ttdk-blue-700' : 'text-ttdk-neutral-700') }}"
                                >
                                    <div class="leading-tight">{{ $dayInfo['day_padded'] }}</div>
                                    <div class="text-[10px] font-medium opacity-80">
                                        {{ $dayInfo['day_short'] }}
                                        @if ($dayInfo['is_holiday'] ?? false)
                                            &bull; Libur
                                        @elseif ($dayInfo['saturday_shift'])
                                            &bull; {{ $dayInfo['saturday_shift'] }}
                                        @endif
                                    </div>
                                </th>
                            @endforeach

                            <th rowspan="2" scope="col" class="px-2.5 py-2 text-center font-bold text-ttdk-brand-700 uppercase border-r border-ttdk-neutral-200 bg-ttdk-brand-subtle/40">
                                Hadir
                            </th>
                            <th rowspan="2" scope="col" class="px-2.5 py-2 text-center font-bold text-ttdk-error-700 uppercase border-r border-ttdk-neutral-200 bg-ttdk-error-100/40">
                                Telat
                            </th>
                            <th rowspan="2" scope="col" class="px-2.5 py-2 text-center font-bold text-(--ttdk-text-icon-status-warning-strong) uppercase border-r border-ttdk-neutral-200 bg-ttdk-warning-100/50">
                                Pulang Cepat
                            </th>
                            <th rowspan="2" scope="col" class="px-2.5 py-2 text-center font-bold text-ttdk-neutral-600 uppercase border-r border-ttdk-neutral-200 bg-ttdk-neutral-100/60">
                                Blm Plg
                            </th>
                            <th rowspan="2" scope="col" class="px-2 py-2 text-center font-bold text-ttdk-blue-700 uppercase border-r border-ttdk-neutral-200 bg-ttdk-blue-100/40" title="Izin">
                                I
                            </th>
                            <th rowspan="2" scope="col" class="px-2 py-2 text-center font-bold text-ttdk-blue-700 uppercase border-r border-ttdk-neutral-200 bg-ttdk-blue-100/40" title="Sakit">
                                S
                            </th>
                            <th rowspan="2" scope="col" class="px-2 py-2 text-center font-bold text-ttdk-blue-700 uppercase border-r border-ttdk-neutral-200 bg-ttdk-blue-100/40" title="Cuti">
                                C
                            </th>
                            <th rowspan="2" scope="col" class="px-2 py-2 text-center font-bold text-ttdk-blue-700 uppercase border-r border-ttdk-neutral-200 bg-ttdk-blue-100/40" title="Dinas Luar">
                                DL
                            </th>
                            <th rowspan="2" scope="col" class="px-2.5 py-2 text-center font-bold text-ttdk-brand-800 uppercase border-r border-ttdk-neutral-200 bg-ttdk-brand-subtle/50 whitespace-nowrap">
                                Jam Kerja
                            </th>
                            <th rowspan="2" scope="col" class="px-2.5 py-2 text-center font-bold text-ttdk-error-700 uppercase bg-ttdk-error-100/50 whitespace-nowrap" title="Akumulasi telat masuk (tanpa toleransi) + pulang cepat yang harus diganti">
                                Minus Waktu
                            </th>
                        </tr>

                        <tr class="bg-ttdk-neutral-50/90 border-b border-ttdk-neutral-200 text-[10px] font-bold text-ttdk-neutral-600">
                            @foreach ($days as $dayInfo)
                                @php
                                    $isRedDay = $dayInfo['is_sunday'] || ($dayInfo['is_holiday'] ?? false);
                                @endphp
                                <th scope="col" class="px-1.5 py-1 text-center border-r border-ttdk-neutral-100 w-12 {{ $isRedDay ? 'bg-ttdk-error-100/30' : ($dayInfo['is_saturday'] ? 'bg-ttdk-blue-100/30' : '') }}">
                                    M
                                </th>
                                <th scope="col" class="px-1.5 py-1 text-center border-r border-ttdk-neutral-200 w-12 {{ $isRedDay ? 'bg-ttdk-error-100/30' : ($dayInfo['is_saturday'] ? 'bg-ttdk-blue-100/30' : '') }}">
                                    K
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-ttdk-neutral-200">
                        @forelse ($matrixRows as $index => $row)
                            @php
                                $item = $row['pegawai'];
                                $summary = $row['summary'];
                            @endphp
                            <tr class="hover:bg-ttdk-brand-subtle/20 transition-colors group">
                                <td class="sticky left-0 z-10 bg-white group-hover:bg-ttdk-brand-subtle/20 px-3 py-2.5 text-center font-medium text-ttdk-neutral-600 border-r border-ttdk-neutral-200">
                                    {{ $data->firstItem() + $index }}
                                </td>
                                <td class="sticky left-10 z-10 bg-white group-hover:bg-ttdk-brand-subtle/20 px-3.5 py-2.5 border-r border-ttdk-neutral-200 shadow-[2px_0_4px_-2px_rgba(0,0,0,0.08)]">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="font-semibold text-ttdk-black truncate max-w-40" title="{{ $item->nama }}">
                                            {{ $item->nama }}
                                        </p>
                                        @if ($item->shift_tim)
                                            <span class="shrink-0 inline-flex items-center rounded-md bg-ttdk-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-ttdk-blue-700">
                                                {{ $item->shiftTimLabel() }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-ttdk-neutral-600 truncate max-w-52">
                                        {{ $item->jabatan?->nama_jabatan ?? '-' }}
                                    </p>
                                </td>

                                @foreach ($days as $dayInfo)
                                    @php
                                        $cell = $row['cells'][$dayInfo['day']];
                                        $kodeStatus = $cell['kode_status'] ?? null;
                                        $offBg = ! $cell['is_working_day'] ? 'bg-ttdk-neutral-100/75 text-ttdk-neutral-400' : '';
                                        $hasMasukWithStatus = $cell['masuk'] !== null && $kodeStatus !== null;
                                        $masukDisplay = $cell['masuk'] ?? ($kodeStatus ?? '-');
                                        $keluarDisplay = $hasMasukWithStatus
                                            ? ($cell['keluar'] !== null ? "{$cell['keluar']} ({$kodeStatus})" : $kodeStatus)
                                            : ($cell['keluar'] ?? '-');
                                        $masukClass = $hasMasukWithStatus
                                            ? 'bg-ttdk-blue-100/50 text-ttdk-blue-700 font-semibold'
                                            : ($cell['masuk'] !== null
                                                ? ($cell['terlambat']
                                                    ? 'bg-ttdk-error-100/70 text-ttdk-error-700 font-bold'
                                                    : 'bg-ttdk-brand-subtle/40 text-ttdk-brand-800 font-semibold')
                                                : ($kodeStatus !== null
                                                    ? 'bg-ttdk-blue-100/70 text-ttdk-blue-700 font-bold'
                                                    : $offBg));
                                        $keluarClass = $hasMasukWithStatus
                                            ? 'bg-ttdk-blue-100/70 text-ttdk-blue-700 font-bold'
                                            : ($cell['keluar'] !== null
                                                ? ($cell['pulang_cepat']
                                                    ? 'bg-ttdk-warning-100/80 text-(--ttdk-text-icon-status-warning-strong) font-bold'
                                                    : 'bg-ttdk-brand-subtle/40 text-ttdk-brand-800 font-semibold')
                                                : ($kodeStatus !== null
                                                    ? 'bg-ttdk-blue-100/40 text-ttdk-blue-700'
                                                    : $offBg));
                                        $tooltipParts = [];
                                        if ($cell['durasi'] !== null) {
                                            $tooltipParts[] = 'Durasi: '.$cell['durasi'];
                                        }
                                        if ($cell['menit_terlambat'] > 0) {
                                            $tooltipParts[] = 'Telat: '.$cell['menit_terlambat'].'m';
                                        }
                                        if ($cell['menit_pulang_cepat'] > 0) {
                                            $tooltipParts[] = 'Pulang cepat: '.$cell['menit_pulang_cepat'].'m';
                                        }
                                        if ($cell['minus_label'] !== null) {
                                            $tooltipParts[] = 'Minus: '.$cell['minus_label'];
                                        }
                                        $cellTooltip = implode(' | ', $tooltipParts);
                                    @endphp
                                    <td
                                        class="px-1.5 py-2 text-center font-mono tabular-nums border-r border-ttdk-neutral-100 {{ $masukClass }}"
                                        @if ($cellTooltip !== '') title="{{ $cellTooltip }}" @endif
                                    >
                                        {{ $masukDisplay }}
                                    </td>
                                    <td
                                        class="px-1.5 py-2 text-center font-mono tabular-nums border-r border-ttdk-neutral-200 {{ $keluarClass }}"
                                        @if ($cellTooltip !== '') title="{{ $cellTooltip }}" @endif
                                    >
                                        {{ $keluarDisplay }}
                                    </td>
                                @endforeach

                                <td class="px-2.5 py-2 text-center font-bold tabular-nums text-ttdk-brand-700 border-r border-ttdk-neutral-200 bg-ttdk-brand-subtle/20">
                                    {{ $summary['hadir'] }}
                                </td>
                                <td class="px-2.5 py-2 text-center font-bold tabular-nums border-r border-ttdk-neutral-200 {{ $summary['terlambat'] > 0 ? 'text-ttdk-error-700 bg-ttdk-error-100/30' : 'text-ttdk-neutral-400' }}">
                                    {{ $summary['terlambat'] }}
                                </td>
                                <td class="px-2.5 py-2 text-center font-bold tabular-nums border-r border-ttdk-neutral-200 {{ $summary['pulang_cepat'] > 0 ? 'text-(--ttdk-text-icon-status-warning-strong) bg-ttdk-warning-100/40' : 'text-ttdk-neutral-400' }}">
                                    {{ $summary['pulang_cepat'] }}
                                </td>
                                <td class="px-2.5 py-2 text-center font-bold tabular-nums border-r border-ttdk-neutral-200 {{ $summary['belum_pulang'] > 0 ? 'text-ttdk-neutral-800 bg-ttdk-neutral-100' : 'text-ttdk-neutral-400' }}">
                                    {{ $summary['belum_pulang'] }}
                                </td>
                                <td class="px-2 py-2 text-center font-bold tabular-nums border-r border-ttdk-neutral-200 {{ $summary['izin'] > 0 ? 'text-ttdk-blue-700 bg-ttdk-blue-100/30' : 'text-ttdk-neutral-400' }}">
                                    {{ $summary['izin'] }}
                                </td>
                                <td class="px-2 py-2 text-center font-bold tabular-nums border-r border-ttdk-neutral-200 {{ $summary['sakit'] > 0 ? 'text-ttdk-blue-700 bg-ttdk-blue-100/30' : 'text-ttdk-neutral-400' }}">
                                    {{ $summary['sakit'] }}
                                </td>
                                <td class="px-2 py-2 text-center font-bold tabular-nums border-r border-ttdk-neutral-200 {{ $summary['cuti'] > 0 ? 'text-ttdk-blue-700 bg-ttdk-blue-100/30' : 'text-ttdk-neutral-400' }}">
                                    {{ $summary['cuti'] }}
                                </td>
                                <td class="px-2 py-2 text-center font-bold tabular-nums border-r border-ttdk-neutral-200 {{ $summary['dinas_luar'] > 0 ? 'text-ttdk-blue-700 bg-ttdk-blue-100/30' : 'text-ttdk-neutral-400' }}">
                                    {{ $summary['dinas_luar'] }}
                                </td>
                                <td
                                    class="px-2.5 py-2 text-center border-r border-ttdk-neutral-200 bg-ttdk-brand-subtle/20 whitespace-nowrap"
                                    @if ($summary['total_target_menit'] > 0) title="Target hari hadir: {{ $summary['total_target_label'] }}" @endif
                                >
                                    <div class="font-bold tabular-nums text-ttdk-brand-800">{{ $summary['total_kerja_label'] }}</div>
                                    @if ($summary['total_target_menit'] > 0)
                                        <div class="text-[10px] font-medium text-ttdk-neutral-600 tabular-nums">Target {{ $summary['total_target_label'] }}</div>
                                    @endif
                                </td>
                                <td class="px-2.5 py-2 text-center whitespace-nowrap {{ $summary['total_minus_menit'] > 0 ? 'text-ttdk-error-700 bg-ttdk-error-100/40' : 'text-ttdk-neutral-400' }}">
                                    <div class="font-bold tabular-nums">{{ $summary['total_minus_label'] }}</div>
                                    @if ($summary['total_minus_menit'] > 0)
                                        <div class="text-[10px] font-medium text-ttdk-error-700/90 tabular-nums">
                                            T {{ $summary['total_terlambat_label'] }} &middot; C {{ $summary['total_pulang_cepat_label'] }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 12 + (count($days) * 2) }}" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center gap-3">
                                        <div class="w-14 h-14 rounded-full bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-600">
                                            <i class="fa-solid fa-file-lines text-xl" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-ttdk-neutral-800">
                                                Belum ada data pegawai untuk direkap
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-600 mt-1">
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
                    <p class="text-xs text-ttdk-neutral-600">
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
