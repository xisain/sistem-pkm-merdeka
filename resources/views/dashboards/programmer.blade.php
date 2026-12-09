@extends('layouts.app')

@section('title', 'Dashboard Programmer SPM - PKM Merdeka')

@section('content')
    @php
        $user = auth()->user();
        $kpi = $spm_summary['kpi'];
        $periode = $spm_summary['periode'] ?? null;
        $topGaps = $spm_summary['top_gaps'] ?? [];

        $isLocked = $periode?->isLocked() ?? false;
        $dikunciPadaWib = $periode?->dikunci_pada?->timezone('Asia/Jakarta')->format('d M Y H:i');

        $formatPersen = static function (?float $value): string {
            if ($value === null) {
                return '—';
            }

            if (abs($value - round($value)) < 0.001) {
                return number_format($value, 0, ',', '.') . '%';
            }

            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '%';
        };

        $proporsionalFormatted = number_format((float) $kpi['target_proporsional_persen'], 1, ',', '.') . '%';
        $markerPosition = min(100, max(0, (float) $kpi['target_proporsional_persen']));
        $avgBarWidth = $kpi['rata_rata_persen_ytd'] === null
            ? 0
            : min(100, max(0, (float) $kpi['rata_rata_persen_ytd']));

        $jamMasuk = $absensi_hari_ini?->jam_masuk ? substr((string) $absensi_hari_ini->jam_masuk, 0, 5) : null;
        $jamKeluar = $absensi_hari_ini?->jam_keluar ? substr((string) $absensi_hari_ini->jam_keluar, 0, 5) : null;
        $durasiKerja = $absensi_hari_ini?->durasiKerja();
        $sudahMasuk = $jamMasuk !== null;
        $sudahKeluar = $jamKeluar !== null;
    @endphp

    <div class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5">
        {{-- Header --}}
        <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-ttdk-neutral-600">
                    <span class="font-bold text-ttdk-brand-700">Programmer &middot; Pengelola SPM</span>
                    <span class="mx-1.5" aria-hidden="true">&middot;</span>
                    <span>{{ $tanggal_hari_ini }}</span>
                </p>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Selamat Datang, {{ $user?->name ?? 'Pengguna' }}
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    href="{{ route('programmer.spm.target.index', ['tahun' => $tahun]) }}"
                    class="min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 text-ttdk-neutral-800 hover:text-ttdk-brand-700 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                >
                    <span>Target {{ $tahun }}</span>
                </a>
                <a
                    href="{{ route('programmer.spm.rekap.index', ['tahun' => $tahun]) }}"
                    class="min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 text-ttdk-neutral-800 hover:text-ttdk-brand-700 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                >
                    <span>Rekap {{ $tahun }}</span>
                </a>
                <a
                    href="{{ route('programmer.spm.dashboard') }}"
                    class="min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                >
                    <i class="fa-solid fa-chart-line text-xs" aria-hidden="true"></i>
                    <span>Buka Dashboard SPM</span>
                </a>
            </div>
        </header>

        {{-- Flash & Validation Alerts --}}
        @include('components.flash-alerts')

        {{-- Asymmetric KPI Strip Focused on SPM --}}
        <section aria-label="Ringkasan KPI Pengelolaan SPM" class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            {{-- Kartu Primer Dominan: Capaian Rata-rata SPM YTD --}}
            <article class="lg:col-span-5 bg-white border border-ttdk-brand-200 rounded-2xl shadow-ttdk-sm p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-700">
                            Capaian Rata-rata SPM YTD
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Akumulasi Jan s.d. {{ $nama_bulan }} {{ $tahun }}
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-bold text-ttdk-brand-700 tabular-nums shrink-0">
                        <i class="fa-solid fa-bullseye text-[11px]" aria-hidden="true"></i>
                        <span>Acuan {{ $proporsionalFormatted }}</span>
                    </span>
                </div>

                <div class="flex items-baseline justify-between gap-4">
                    <p class="text-3xl sm:text-4xl font-extrabold text-ttdk-black tracking-tight tabular-nums">
                        {{ $formatPersen($kpi['rata_rata_persen_ytd']) }}
                    </p>
                    <p class="text-xs font-semibold text-ttdk-neutral-700 text-right tabular-nums">
                        {{ $kpi['indikator_bertarget'] }} / {{ $kpi['total_indikator'] }} indikator bertarget
                    </p>
                </div>

                <div class="space-y-2">
                    <div
                        class="relative h-2.5 w-full rounded-full bg-ttdk-neutral-100"
                        role="progressbar"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="{{ (int) round($avgBarWidth) }}"
                        aria-label="Capaian rata-rata SPM YTD"
                    >
                        <div class="h-2.5 rounded-full bg-ttdk-brand-600" style="width: {{ $avgBarWidth }}%"></div>
                        <div
                            class="absolute -top-0.75 w-0.5 h-4 bg-ttdk-black rounded-full"
                            style="left: {{ $markerPosition }}%"
                            aria-hidden="true"
                        ></div>
                    </div>
                    <div class="flex items-center justify-between gap-3 pt-1">
                        <span class="text-xs text-ttdk-neutral-600 tabular-nums">
                            Tercapai: <strong class="text-ttdk-black">{{ $kpi['tercapai_count'] }}</strong> · Perhatian: <strong class="text-ttdk-error-700">{{ $kpi['perlu_perhatian_count'] }}</strong>
                        </span>
                        <a
                            href="{{ route('programmer.spm.dashboard') }}"
                            class="inline-flex items-center gap-1.5 min-h-11 sm:min-h-10 px-2 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 shrink-0"
                        >
                            <span>Lihat Detail</span>
                            <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </article>

            {{-- 3 Kartu Pendukung Kompak --}}
            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
                {{-- Indikator Memiliki PJ --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Indikator Memiliki PJ
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ $indikator_ber_pj_count }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">/ {{ $kpi['total_indikator'] }}</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Penanggung jawab indikator aktif
                        </p>
                    </div>
                    <a
                        href="{{ route('programmer.spm.master.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Lihat Master Indikator</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                {{-- Lampiran Bukti Bulan Ini --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Lampiran Bukti {{ $nama_bulan }}
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($total_bukti_bulan_ini, 0, ',', '.') }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">berkas</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Dokumen periode {{ $nama_bulan }} {{ $tahun }}
                        </p>
                    </div>
                    <a
                        href="{{ route('programmer.spm.laporan.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Periksa Laporan</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                {{-- Status Periode Bulan Ini --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Status Periode {{ $nama_bulan }}
                    </span>
                    <div class="space-y-1.5">
                        @if ($isLocked)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-warning-100 px-2.5 py-1 text-xs font-bold text-ttdk-warning-700">
                                <i class="fa-solid fa-lock text-[10px]" aria-hidden="true"></i>
                                <span>Periode Terkunci</span>
                            </span>
                            <p class="text-xs text-ttdk-neutral-700 tabular-nums">
                                {{ $nama_bulan }} {{ $tahun }}@if ($dikunciPadaWib) · {{ $dikunciPadaWib }} WIB @endif
                            </p>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 py-1 text-xs font-bold text-ttdk-success-700">
                                <i class="fa-solid fa-lock-open text-[10px]" aria-hidden="true"></i>
                                <span>Periode Terbuka</span>
                            </span>
                            <p class="text-xs text-ttdk-neutral-700">
                                Pelaporan {{ $nama_bulan }} {{ $tahun }} aktif
                            </p>
                        @endif
                    </div>
                    <a
                        href="{{ route('programmer.spm.capaian.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Kelola Input Capaian</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>
            </div>
        </section>

        {{-- Main Workspace: Top-3 Gap SPM (Kiri) + Presensi Mandiri Saya (Kanan) --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            {{-- Top-3 Gap SPM --}}
            <section aria-label="Top-3 Gap SPM" class="xl:col-span-8 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Top-3 Gap SPM ({{ $nama_bulan }} {{ $tahun }})
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Indikator dengan selisih sasaran terbesar pada periode aktif.
                        </p>
                    </div>
                    <a
                        href="{{ route('programmer.spm.capaian.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                        <span>Perbarui Capaian</span>
                    </a>
                </div>

                @if (empty($topGaps))
                    <div class="px-6 py-10 text-center space-y-1.5">
                        <p class="text-sm font-bold text-ttdk-black">
                            Tidak ada gap indikator prioritas
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 max-w-md mx-auto">
                            Seluruh indikator bertarget telah memenuhi acuan proporsional {{ $proporsionalFormatted }}, atau target sasaran tahun {{ $tahun }} belum ditetapkan.
                        </p>
                    </div>
                @else
                    <div class="divide-y divide-ttdk-neutral-100">
                        @foreach ($topGaps as $gap)
                            @php
                                $gapKategori = $gap['kategori'];
                            @endphp
                            <article class="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-ttdk-neutral-50 transition-colors">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                            {{ $gap['kode'] }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $gapKategori->badgeClasses() }}">
                                            <i class="{{ $gapKategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                            <span>{{ $gapKategori->label() }}</span>
                                        </span>
                                    </div>
                                    <h3 class="text-sm font-bold text-ttdk-black">
                                        {{ $gap['nama_indikator'] }}
                                    </h3>
                                    <p class="text-xs text-ttdk-neutral-600">
                                        {{ filled($gap['kendala']) ? $gap['kendala'] : 'Kendala lapangan periode ini belum dicatat.' }}
                                    </p>
                                </div>

                                <div class="flex sm:flex-col items-center sm:items-end justify-between gap-3 shrink-0">
                                    <div class="sm:text-right tabular-nums">
                                        <p class="text-sm font-extrabold text-ttdk-error-700">
                                            Gap {{ number_format($gap['gap_sasaran'], 0, ',', '.') }}
                                        </p>
                                        <p class="text-xs text-ttdk-neutral-600">
                                            Capaian {{ $formatPersen($gap['persen_ytd']) }}
                                        </p>
                                    </div>
                                    <a
                                        href="{{ route('programmer.spm.laporan.show', ['indikator' => $gap['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                        class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 inline-flex items-center gap-1.5 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                                    >
                                        <span>Detail Indikator</span>
                                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Secondary Compact Panel: Presensi Mandiri Saya --}}
            <aside aria-label="Presensi Mandiri Saya" class="xl:col-span-4 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-ttdk-black">
                        Presensi Mandiri Saya
                    </h2>
                    @if ($sudahMasuk && $sudahKeluar)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 py-1 text-xs font-bold text-ttdk-success-700 shrink-0">
                            <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                            <span>Selesai</span>
                        </span>
                    @elseif ($sudahMasuk)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-bold text-ttdk-brand-700 shrink-0">
                            <i class="fa-solid fa-clock text-[10px]" aria-hidden="true"></i>
                            <span>Bertugas</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-2.5 py-1 text-xs font-bold text-ttdk-neutral-700 shrink-0">
                            <i class="fa-solid fa-circle-minus text-[10px]" aria-hidden="true"></i>
                            <span>Belum Presensi</span>
                        </span>
                    @endif
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    <div class="grid grid-cols-2 gap-4 tabular-nums">
                        <div>
                            <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Masuk</p>
                            <p class="text-lg font-extrabold text-ttdk-black mt-0.5">
                                {{ $jamMasuk ?? '--:--' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Keluar</p>
                            <p class="text-lg font-extrabold text-ttdk-black mt-0.5">
                                {{ $jamKeluar ?? '--:--' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-3 border-t border-ttdk-neutral-100 text-xs">
                        <span class="font-semibold text-ttdk-neutral-700">
                            Kehadiran {{ $nama_bulan }}
                        </span>
                        <span class="font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($hadir_bulan_ini, 0, ',', '.') }} hari
                            @if ($durasiKerja)
                                · {{ $durasiKerja }}
                            @endif
                        </span>
                    </div>

                    <a
                        href="{{ route('programmer.absensi.dashboard') }}"
                        class="w-full min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <i class="fa-solid fa-fingerprint text-xs" aria-hidden="true"></i>
                        <span>Presensi Sekarang</span>
                    </a>
                </div>
            </aside>
        </div>
    </div>
@endsection
