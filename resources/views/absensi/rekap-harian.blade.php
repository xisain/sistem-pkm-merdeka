@extends('layouts.app')

@section('title', 'Rekap Absensi & Kinerja Harian — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';

        $days = $personalRecap['days'];
        $summary = $personalRecap['summary'];
        $totalIzinSakitCuti = $summary['izin'] + $summary['sakit'] + $summary['cuti'];
        $displayName = $pegawai?->nama ?? $user->name;
    @endphp

    <div
        class="max-w-full mx-auto px-0 sm:px-2 lg:px-4 py-2 sm:py-4 pb-24 md:pb-6 space-y-4 sm:space-y-6"
        x-data="{
            viewFilter: 'semua',
            detailModalOpen: false,
            detailData: {
                nama: '',
                tanggal: '',
                unit: '',
                status: '',
                jamMasuk: '',
                jamKeluar: '',
                durasi: '',
                lokasi: '',
                kegiatan: '',
                keterangan: '',
                catatanAnomali: '',
                fotoMasukUrl: '',
                fotoKeluarUrl: '',
            },
            openDetail(data) {
                this.detailData = { ...this.detailData, ...data };
                this.detailModalOpen = true;
            },
            closeDetail() {
                this.detailModalOpen = false;
            }
        }"
    >
        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Rekap Absensi &amp; Kinerja Harian — {{ $periodeLabel }}
                </h1>
                <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-0.5 sm:mt-1">
                    {{ $displayName }}
                    @if ($pegawai?->jabatan?->nama_jabatan)
                        &middot; {{ $pegawai->jabatan->nama_jabatan }}
                    @endif
                    @if ($pegawai?->unit?->nama_unit)
                        &middot; {{ $pegawai->unit->nama_unit }}
                    @endif
                    @if ($pegawai?->shift_tim)
                        <span class="ml-1 inline-flex items-center rounded-md bg-ttdk-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-ttdk-blue-700 align-middle">
                            {{ $pegawai->shiftTimLabel() }}
                        </span>
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <button
                    type="button"
                    onclick="window.print()"
                    class="flex-1 sm:flex-initial min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors cursor-pointer shrink-0"
                >
                    <i class="fa-solid fa-print text-sm" aria-hidden="true"></i>
                    <span>Cetak</span>
                </button>
                <a
                    href="{{ route("{$routePrefix}.rekap.export", ['bulan' => $bulanInput]) }}"
                    class="flex-1 sm:flex-initial min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold text-ttdk-brand-700 bg-white border border-ttdk-brand-200 rounded-xl hover:bg-ttdk-brand-subtle transition-colors shrink-0"
                >
                    <i class="fa-solid fa-file-excel text-sm" aria-hidden="true"></i>
                    <span>Unduh Excel (.xlsx)</span>
                </a>
            </div>
        </div>

        {{-- Ringkasan Jam Kerja & Minus Waktu --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
            <div class="rounded-2xl bg-white border border-ttdk-brand-200/80 shadow-ttdk-sm p-4 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-ttdk-brand-700 uppercase tracking-wide">Total Jam Kerja</p>
                    <p class="text-2xl font-extrabold text-ttdk-brand-800 tabular-nums mt-1">{{ $summary['total_kerja_label'] }}</p>
                    <p class="text-xs text-ttdk-neutral-600 tabular-nums mt-0.5">
                        Target hari hadir: <span class="font-semibold text-ttdk-neutral-800">{{ $summary['total_target_label'] }}</span>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-clock text-lg" aria-hidden="true"></i>
                </div>
            </div>

            <div class="rounded-2xl border shadow-ttdk-sm p-4 flex items-center justify-between gap-3 {{ $summary['total_minus_menit'] > 0 ? 'bg-ttdk-error-100/35 border-ttdk-error-500/30' : 'bg-white border-ttdk-neutral-100' }}">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wide {{ $summary['total_minus_menit'] > 0 ? 'text-ttdk-error-700' : 'text-ttdk-neutral-600' }}">
                        Total Minus Waktu (Harus Diganti)
                    </p>
                    <p class="text-2xl font-extrabold tabular-nums mt-1 {{ $summary['total_minus_menit'] > 0 ? 'text-ttdk-error-700' : 'text-ttdk-neutral-700' }}">
                        {{ $summary['total_minus_label'] }}
                    </p>
                    <p class="text-xs tabular-nums mt-0.5 {{ $summary['total_minus_menit'] > 0 ? 'text-ttdk-error-700/90' : 'text-ttdk-neutral-600' }}">
                        Telat masuk: <span class="font-semibold">{{ $summary['total_terlambat_label'] }}</span>
                        &middot; Pulang cepat: <span class="font-semibold">{{ $summary['total_pulang_cepat_label'] }}</span>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 {{ $summary['total_minus_menit'] > 0 ? 'bg-ttdk-error-100 text-ttdk-error-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600' }}">
                    <i class="fa-solid fa-hourglass-half text-lg" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        {{-- Ringkasan Bulanan --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5 sm:gap-3">
            <div class="rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-3.5">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Hadir</p>
                <p class="text-xl font-extrabold text-ttdk-brand-700 tabular-nums mt-1">{{ $summary['hadir'] }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-3.5">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Kinerja Terisi</p>
                <p class="text-xl font-extrabold text-ttdk-success-700 tabular-nums mt-1">{{ $summary['kinerja_terisi'] }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-3.5">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Dinas Luar</p>
                <p class="text-xl font-extrabold text-ttdk-blue-700 tabular-nums mt-1">{{ $summary['dinas_luar'] }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-3.5">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Terlambat</p>
                <p class="text-xl font-extrabold {{ $summary['terlambat'] > 0 ? 'text-ttdk-error-700' : 'text-ttdk-neutral-600' }} tabular-nums mt-1">{{ $summary['terlambat'] }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-3.5">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Belum Pulang</p>
                <p class="text-xl font-extrabold {{ $summary['belum_pulang'] > 0 ? 'text-ttdk-neutral-800' : 'text-ttdk-neutral-600' }} tabular-nums mt-1">{{ $summary['belum_pulang'] }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-3.5">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Izin / S / C</p>
                <p class="text-xl font-extrabold {{ $totalIzinSakitCuti > 0 ? 'text-ttdk-blue-700' : 'text-ttdk-neutral-600' }} tabular-nums mt-1">{{ $totalIzinSakitCuti }}</p>
            </div>
            <div class="col-span-2 sm:col-span-1 rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-3.5">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Tidak Hadir</p>
                <p class="text-xl font-extrabold {{ $summary['tidak_hadir'] > 0 ? 'text-ttdk-error-700' : 'text-ttdk-neutral-600' }} tabular-nums mt-1">{{ $summary['tidak_hadir'] }}</p>
            </div>
        </div>

        {{-- Filter & Daftar Harian --}}
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col lg:flex-row lg:items-end justify-between gap-3 print:hidden">
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.rekap") }}"
                    class="flex flex-wrap items-end gap-3"
                >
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

                    <button
                        type="submit"
                        class="min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                        <span>Tampilkan</span>
                    </button>
                </form>

                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter tampilan hari">
                    <button
                        type="button"
                        @click="viewFilter = 'semua'"
                        :aria-pressed="(viewFilter === 'semua').toString()"
                        :class="viewFilter === 'semua' ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700' : 'bg-white text-ttdk-neutral-700 border-ttdk-neutral-200 hover:bg-ttdk-neutral-50'"
                        class="min-h-11 px-3 py-2 text-xs font-semibold rounded-xl border transition-colors cursor-pointer"
                    >
                        Semua Hari ({{ count($days) }})
                    </button>
                    <button
                        type="button"
                        @click="viewFilter = 'terisi'"
                        :aria-pressed="(viewFilter === 'terisi').toString()"
                        :class="viewFilter === 'terisi' ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700' : 'bg-white text-ttdk-neutral-700 border-ttdk-neutral-200 hover:bg-ttdk-neutral-50'"
                        class="min-h-11 px-3 py-2 text-xs font-semibold rounded-xl border transition-colors cursor-pointer"
                    >
                        Ada Presensi / Pengajuan
                    </button>
                    <button
                        type="button"
                        @click="viewFilter = 'kinerja'"
                        :aria-pressed="(viewFilter === 'kinerja').toString()"
                        :class="viewFilter === 'kinerja' ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700' : 'bg-white text-ttdk-neutral-700 border-ttdk-neutral-200 hover:bg-ttdk-neutral-50'"
                        class="min-h-11 px-3 py-2 text-xs font-semibold rounded-xl border transition-colors cursor-pointer"
                    >
                        Ada Kinerja Harian ({{ $summary['kinerja_terisi'] }})
                    </button>
                </div>
            </div>

            {{-- Tampilan Kartu Mobile --}}
            <div class="md:hidden divide-y divide-ttdk-neutral-100">
                @foreach ($days as $day)
                    @php
                        $badgeClasses = match ($day['status_tone']) {
                            'brand' => 'bg-ttdk-brand-subtle text-ttdk-brand-800 border-ttdk-brand-200',
                            'blue' => 'bg-ttdk-blue-100 text-ttdk-blue-700 border-ttdk-blue-500/30',
                            'warning' => 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong) border-ttdk-warning-500/30',
                            'error' => 'bg-ttdk-error-100 text-ttdk-error-700 border-ttdk-error-500/30',
                            'neutral' => 'bg-ttdk-neutral-100 text-ttdk-neutral-800 border-ttdk-neutral-200',
                            default => 'bg-ttdk-neutral-100/80 text-ttdk-neutral-600 border-ttdk-neutral-200',
                        };
                        $hasKinerja = filled($day['kegiatan_harian']);
                        $hasRecord = $day['has_record'];
                    @endphp
                    <div
                        x-show="viewFilter === 'semua' || (viewFilter === 'terisi' && {{ $hasRecord ? 'true' : 'false' }}) || (viewFilter === 'kinerja' && {{ $hasKinerja ? 'true' : 'false' }})"
                        class="p-4 space-y-2.5 {{ ! $day['is_working_day'] && ! $hasRecord ? 'bg-ttdk-neutral-50/70' : 'bg-white' }}"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ttdk-black">
                                    {{ $day['day_name'] }}, {{ $day['date_label'] }}
                                </p>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    {{ $day['schedule_label'] }}
                                </p>
                            </div>
                            <span class="shrink-0 inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $badgeClasses }}">
                                {{ $day['status_label'] }}
                            </span>
                        </div>

                        @if ($day['masuk'] !== null || $day['keluar'] !== null || $day['kode_status'] !== null)
                            <div class="grid grid-cols-3 gap-2 text-center">
                                <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 px-2 py-1.5">
                                    <p class="text-xs font-semibold text-ttdk-neutral-600">Masuk</p>
                                    <p class="text-xs font-bold font-mono tabular-nums text-ttdk-black mt-0.5">
                                        {{ $day['masuk'] ?? ($day['kode_status'] ?? '-') }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 px-2 py-1.5">
                                    <p class="text-xs font-semibold text-ttdk-neutral-600">Keluar</p>
                                    <p class="text-xs font-bold font-mono tabular-nums text-ttdk-black mt-0.5">
                                        @if ($day['masuk'] !== null && $day['kode_status'] !== null)
                                            {{ $day['keluar'] !== null ? "{$day['keluar']} ({$day['kode_status']})" : $day['kode_status'] }}
                                        @else
                                            {{ $day['keluar'] ?? '-' }}
                                        @endif
                                    </p>
                                </div>
                                <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 px-2 py-1.5">
                                    <p class="text-xs font-semibold text-ttdk-neutral-600">Durasi</p>
                                    <p class="text-xs font-bold tabular-nums text-ttdk-neutral-700 mt-0.5">
                                        {{ $day['durasi'] ?? '-' }}
                                    </p>
                                </div>
                            </div>
                            @if ($day['minus_menit'] > 0)
                                <div class="rounded-xl bg-ttdk-error-100/60 border border-ttdk-error-500/30 px-3 py-1.5 flex flex-wrap items-center justify-between gap-2 text-xs text-ttdk-error-700 tabular-nums">
                                    <span class="font-bold">Minus {{ $day['minus_label'] }}</span>
                                    <span class="text-[11px]">
                                        @if ($day['menit_terlambat'] > 0)
                                            Telat {{ $day['menit_terlambat'] }}m
                                        @endif
                                        @if ($day['menit_terlambat'] > 0 && $day['menit_pulang_cepat'] > 0)
                                            &middot;
                                        @endif
                                        @if ($day['menit_pulang_cepat'] > 0)
                                            Pulang cepat {{ $day['menit_pulang_cepat'] }}m
                                        @endif
                                    </span>
                                </div>
                            @endif
                        @endif

                        @if ($hasKinerja)
                            <div class="rounded-xl bg-ttdk-brand-subtle/35 border border-ttdk-brand-200/60 p-3 space-y-1">
                                <p class="text-xs font-bold text-ttdk-brand-800 flex items-center gap-1.5">
                                    <i class="fa-solid fa-clipboard-check text-xs" aria-hidden="true"></i>
                                    <span>Kegiatan / Kinerja Harian</span>
                                </p>
                                <p class="text-xs text-ttdk-black whitespace-pre-line leading-relaxed">{{ $day['kegiatan_harian'] }}</p>
                            </div>
                        @endif

                        @if (filled($day['keterangan']))
                            <p class="text-xs text-ttdk-neutral-600 bg-ttdk-neutral-50 border border-ttdk-neutral-200/70 rounded-lg px-2.5 py-1.5">
                                <span class="font-semibold text-ttdk-neutral-700">Keterangan:</span> {{ $day['keterangan'] }}
                            </p>
                        @endif

                        @if ($hasRecord)
                            @php
                                $rekapMobileDetailPayload = [
                                    'nama' => $displayName,
                                    'tanggal' => $day['day_name'].', '.$day['date_label'],
                                    'unit' => $pegawai?->unit?->nama_unit ?? ($pegawai?->jabatan?->nama_jabatan ?? ''),
                                    'status' => $day['status_label'],
                                    'jamMasuk' => $day['masuk'] ? $day['masuk'].' WIB' : '--:--',
                                    'jamKeluar' => $day['keluar'] ? $day['keluar'].' WIB' : '--:--',
                                    'durasi' => $day['durasi'] ?? '-',
                                    'lokasi' => $day['lokasi_masuk'] ?? 'Area Fleksibel',
                                    'kegiatan' => $day['kegiatan_harian'] ?? '',
                                    'keterangan' => $day['keterangan'] ?? '',
                                    'catatanAnomali' => '',
                                    'fotoMasukUrl' => ! empty($day['absensi_id']) && ! empty($day['has_foto_masuk']) ? route("{$routePrefix}.foto", [$day['absensi_id'], 'masuk']) : '',
                                    'fotoKeluarUrl' => ! empty($day['absensi_id']) && ! empty($day['has_foto_keluar']) ? route("{$routePrefix}.foto", [$day['absensi_id'], 'keluar']) : '',
                                ];
                            @endphp
                            <div class="pt-1 print:hidden">
                                <button
                                    type="button"
                                    @click="openDetail(@js($rekapMobileDetailPayload))"
                                    class="w-full min-h-11 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-100 transition-colors cursor-pointer"
                                >
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                    <span>Lihat Detail &amp; Foto</span>
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Tampilan Tabel Desktop --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-ttdk-neutral-50 border-b border-ttdk-neutral-200 text-xs font-bold uppercase text-ttdk-neutral-600">
                            <th scope="col" class="px-4 py-3 text-left w-48">Tanggal &amp; Hari</th>
                            <th scope="col" class="px-4 py-3 text-center w-44">Masuk / Keluar</th>
                            <th scope="col" class="px-4 py-3 text-center w-40">Status</th>
                            <th scope="col" class="px-4 py-3 text-left">Kegiatan / Kinerja Harian</th>
                            <th scope="col" class="px-4 py-3 text-right w-36 print:hidden">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @foreach ($days as $day)
                            @php
                                $badgeClasses = match ($day['status_tone']) {
                                    'brand' => 'bg-ttdk-brand-subtle text-ttdk-brand-800 border-ttdk-brand-200',
                                    'blue' => 'bg-ttdk-blue-100 text-ttdk-blue-700 border-ttdk-blue-500/30',
                                    'warning' => 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong) border-ttdk-warning-500/30',
                                    'error' => 'bg-ttdk-error-100 text-ttdk-error-700 border-ttdk-error-500/30',
                                    'neutral' => 'bg-ttdk-neutral-100 text-ttdk-neutral-800 border-ttdk-neutral-200',
                                    default => 'bg-ttdk-neutral-100/80 text-ttdk-neutral-600 border-ttdk-neutral-200',
                                };
                                $hasKinerja = filled($day['kegiatan_harian']);
                                $hasRecord = $day['has_record'];
                                $rowBg = ! $day['is_working_day'] && ! $hasRecord
                                    ? 'bg-ttdk-neutral-50/75 text-ttdk-neutral-600'
                                    : 'bg-white hover:bg-ttdk-neutral-50/50';
                            @endphp
                            <tr
                                x-show="viewFilter === 'semua' || (viewFilter === 'terisi' && {{ $hasRecord ? 'true' : 'false' }}) || (viewFilter === 'kinerja' && {{ $hasKinerja ? 'true' : 'false' }})"
                                class="align-top transition-colors {{ $rowBg }}"
                            >
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-ttdk-black {{ $day['is_sunday'] ? 'text-ttdk-error-700' : '' }}">
                                        {{ $day['day_name'] }}, {{ $day['date_label'] }}
                                    </p>
                                    <p class="text-[11px] text-ttdk-neutral-600 mt-0.5">
                                        {{ $day['schedule_label'] }}
                                    </p>
                                </td>

                                <td class="px-4 py-3 text-center">
                                    @if ($day['masuk'] !== null || $day['keluar'] !== null || $day['kode_status'] !== null)
                                        <div class="inline-flex items-center gap-1.5 font-mono text-xs font-semibold tabular-nums">
                                            <span class="rounded-md px-2 py-0.5 {{ $day['terlambat'] ? 'bg-ttdk-error-100 text-ttdk-error-700' : ($day['kode_status'] !== null ? 'bg-ttdk-blue-100/70 text-ttdk-blue-700' : 'bg-ttdk-brand-subtle/60 text-ttdk-brand-800') }}">
                                                {{ $day['masuk'] ?? ($day['kode_status'] ?? '-') }}
                                            </span>
                                            <span class="text-ttdk-neutral-600">&ndash;</span>
                                            <span class="rounded-md px-2 py-0.5 {{ $day['pulang_cepat'] ? 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)' : ($day['masuk'] !== null && $day['kode_status'] !== null ? 'bg-ttdk-blue-100 text-ttdk-blue-700 font-bold' : ($day['keluar'] !== null ? 'bg-ttdk-brand-subtle/60 text-ttdk-brand-800' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600')) }}">
                                                @if ($day['masuk'] !== null && $day['kode_status'] !== null)
                                                    {{ $day['keluar'] !== null ? "{$day['keluar']} ({$day['kode_status']})" : $day['kode_status'] }}
                                                @else
                                                    {{ $day['keluar'] ?? '-' }}
                                                @endif
                                            </span>
                                        </div>
                                        @if ($day['durasi'] !== null)
                                            <p class="text-[11px] text-ttdk-neutral-600 mt-1 tabular-nums">
                                                Durasi: {{ $day['durasi'] }}
                                            </p>
                                        @endif
                                        @if ($day['minus_menit'] > 0)
                                            @php
                                                $minusDetailParts = [];
                                                if ($day['menit_terlambat'] > 0) {
                                                    $minusDetailParts[] = 'T '.$day['menit_terlambat'].'m';
                                                }
                                                if ($day['menit_pulang_cepat'] > 0) {
                                                    $minusDetailParts[] = 'C '.$day['menit_pulang_cepat'].'m';
                                                }
                                            @endphp
                                            <p class="mt-1 inline-flex items-center gap-1 rounded-md bg-ttdk-error-100/80 border border-ttdk-error-500/30 px-1.5 py-0.5 text-[11px] font-bold text-ttdk-error-700 tabular-nums">
                                                <span>Minus {{ $day['minus_label'] }}</span>
                                                <span class="font-medium opacity-90">({{ implode(' / ', $minusDetailParts) }})</span>
                                            </p>
                                        @endif
                                    @else
                                        <span class="text-xs text-ttdk-neutral-600">-</span>
                                    @endif
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $badgeClasses }}">
                                        {{ $day['status_label'] }}
                                    </span>
                                </td>

                                <td class="px-4 py-3">
                                    @if ($hasKinerja)
                                        <p class="text-sm text-ttdk-black whitespace-pre-line leading-relaxed">{{ $day['kegiatan_harian'] }}</p>
                                    @elseif (filled($day['keterangan']))
                                        <p class="text-xs text-ttdk-neutral-600 italic">Belum ada catatan kegiatan harian.</p>
                                    @else
                                        <span class="text-xs text-ttdk-neutral-600">-</span>
                                    @endif

                                    @if (filled($day['keterangan']))
                                        <p class="text-xs text-ttdk-neutral-600 mt-1.5">
                                            <span class="font-semibold text-ttdk-neutral-700">Keterangan:</span> {{ $day['keterangan'] }}
                                        </p>
                                    @endif
                                </td>

                                <td class="px-4 py-3 text-right print:hidden">
                                    @if ($hasRecord)
                                        @php
                                            $rekapDesktopDetailPayload = [
                                                'nama' => $displayName,
                                                'tanggal' => $day['day_name'].', '.$day['date_label'],
                                                'unit' => $pegawai?->unit?->nama_unit ?? ($pegawai?->jabatan?->nama_jabatan ?? ''),
                                                'status' => $day['status_label'],
                                                'jamMasuk' => $day['masuk'] ? $day['masuk'].' WIB' : '--:--',
                                                'jamKeluar' => $day['keluar'] ? $day['keluar'].' WIB' : '--:--',
                                                'durasi' => $day['durasi'] ?? '-',
                                                'lokasi' => $day['lokasi_masuk'] ?? 'Area Fleksibel',
                                                'kegiatan' => $day['kegiatan_harian'] ?? '',
                                                'keterangan' => $day['keterangan'] ?? '',
                                                'catatanAnomali' => '',
                                                'fotoMasukUrl' => ! empty($day['absensi_id']) && ! empty($day['has_foto_masuk']) ? route("{$routePrefix}.foto", [$day['absensi_id'], 'masuk']) : '',
                                                'fotoKeluarUrl' => ! empty($day['absensi_id']) && ! empty($day['has_foto_keluar']) ? route("{$routePrefix}.foto", [$day['absensi_id'], 'keluar']) : '',
                                            ];
                                        @endphp
                                        <button
                                            type="button"
                                            @click="openDetail(@js($rekapDesktopDetailPayload))"
                                            class="min-h-9 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-100 transition-colors cursor-pointer whitespace-nowrap"
                                        >
                                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            <span>Lihat Detail</span>
                                        </button>
                                    @else
                                        <span class="text-xs text-ttdk-neutral-600">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @include('absensi.partials.detail-modal')
    </div>

    @include('absensi.partials.nav', ['active' => 'rekap', 'routePrefix' => $routePrefix])
@endsection
