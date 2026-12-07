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

        $spmWorkflows = [
            [
                'title' => 'Dashboard SPM',
                'description' => 'Pantau capaian YTD 12 indikator per klaster ILP dan progres target proporsional.',
                'route' => route('programmer.spm.dashboard'),
                'icon' => 'fa-gauge-high',
                'badge' => 'Monitoring',
            ],
            [
                'title' => 'Input Capaian Bulanan',
                'description' => 'Catat jumlah sasaran dilayani, kendala, RTL, serta kelola kunci periode bulanan.',
                'route' => route('programmer.spm.capaian.index', ['tahun' => $tahun, 'bulan' => $bulan]),
                'icon' => 'fa-pen-to-square',
                'badge' => 'Operasional',
            ],
            [
                'title' => 'Target Sasaran Tahunan',
                'description' => 'Tetapkan atau salin target sasaran tahunan untuk seluruh indikator SPM.',
                'route' => route('programmer.spm.target.index', ['tahun' => $tahun]),
                'icon' => 'fa-bullseye',
                'badge' => 'Perencanaan',
            ],
            [
                'title' => 'Laporan Bulanan & Bukti',
                'description' => 'Tinjau laporan capaian per indikator beserta kelengkapan dokumen bukti dukung.',
                'route' => route('programmer.spm.laporan.index', ['tahun' => $tahun, 'bulan' => $bulan]),
                'icon' => 'fa-file-lines',
                'badge' => 'Pelaporan',
            ],
            [
                'title' => 'Rekap Matriks 12 Bulan',
                'description' => 'Evaluasi tren capaian Januari hingga Desember dan ekspor rekap tahunan.',
                'route' => route('programmer.spm.rekap.index', ['tahun' => $tahun]),
                'icon' => 'fa-table-cells',
                'badge' => 'Evaluasi',
            ],
            [
                'title' => 'Master Indikator & PJ',
                'description' => 'Atur penanggung jawab (PJ) indikator dan pemetaan klaster ILP.',
                'route' => route('programmer.spm.master.index'),
                'icon' => 'fa-sliders',
                'badge' => 'Konfigurasi',
            ],
        ];
    @endphp

    <div class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5">
        {{-- Header --}}
        <header class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-5 sm:p-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-bold text-ttdk-brand-700">
                            <i class="fa-solid fa-user-gear text-[11px]" aria-hidden="true"></i>
                            <span>Programmer · Pengelola SPM</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-ttdk-neutral-700">
                            <i class="fa-regular fa-calendar text-ttdk-brand-700" aria-hidden="true"></i>
                            <span>{{ $tanggal_hari_ini }}</span>
                        </span>
                    </div>

                    <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                        Selamat Datang, {{ $user?->name ?? 'Pengguna' }}
                    </h1>
                    <p class="text-sm text-ttdk-neutral-600 max-w-2xl">
                        Pusat kendali pengelolaan Standar Pelayanan Minimal (SPM) Puskesmas Merdeka periode
                        <span class="font-semibold text-ttdk-black">{{ $nama_bulan }} {{ $tahun }}</span>
                        serta layanan presensi mandiri Anda.
                    </p>
                </div>

                <div class="shrink-0">
                    <a
                        href="{{ route('programmer.spm.dashboard') }}"
                        class="w-full sm:w-auto min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <i class="fa-solid fa-chart-line text-xs" aria-hidden="true"></i>
                        <span>Buka Dashboard SPM</span>
                    </a>
                </div>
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
                            title="Target Proporsional {{ $proporsionalFormatted }}"
                        ></div>
                    </div>
                    <div class="flex items-center justify-between gap-3 pt-1">
                        <span class="text-xs text-ttdk-neutral-600 tabular-nums">
                            Tercapai: <strong class="text-ttdk-black">{{ $kpi['tercapai_count'] }}</strong> · Perhatian: <strong class="text-ttdk-error-700">{{ $kpi['perlu_perhatian_count'] }}</strong>
                        </span>
                        <a
                            href="{{ route('programmer.spm.dashboard') }}"
                            class="inline-flex items-center gap-1.5 min-h-11 sm:min-h-10 px-2.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-subtle transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 shrink-0"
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
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-700">
                            Indikator Memiliki PJ
                        </span>
                        <span class="w-8 h-8 rounded-lg bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-user-check text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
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
                        class="inline-flex items-center justify-between gap-2 min-h-11 sm:min-h-10 px-3 py-1.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Atur Master PJ</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                {{-- Lampiran Bukti Bulan Ini --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-700">
                            Lampiran Bukti {{ $nama_bulan }}
                        </span>
                        <span class="w-8 h-8 rounded-lg bg-ttdk-info-100 text-ttdk-info-700 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-paperclip text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($total_bukti_bulan_ini, 0, ',', '.') }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">berkas</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Dokumen pendukung periode {{ $nama_bulan }} {{ $tahun }}
                        </p>
                    </div>
                    <a
                        href="{{ route('programmer.spm.laporan.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                        class="inline-flex items-center justify-between gap-2 min-h-11 sm:min-h-10 px-3 py-1.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Periksa Laporan</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                {{-- Status Periode Bulan Ini --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-700">
                            Status Periode {{ $nama_bulan }}
                        </span>
                        <span class="w-8 h-8 rounded-lg {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }} flex items-center justify-center shrink-0">
                            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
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
                                Pelaporan {{ $nama_bulan }} {{ $tahun }} aktif untuk pemutakhiran
                            </p>
                        @endif
                    </div>
                    <a
                        href="{{ route('programmer.spm.capaian.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                        class="inline-flex items-center justify-between gap-2 min-h-11 sm:min-h-10 px-3 py-1.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Kelola Input Capaian</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>
            </div>
        </section>

        {{-- Main Workspace: Pusat Pengelolaan SPM (Kiri) + Presensi Mandiri Saya (Kanan) --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            {{-- Main Panel: Pusat Pengelolaan SPM --}}
            <section class="xl:col-span-8 space-y-5">
                <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-ttdk-black">
                                Pusat Pengelolaan SPM
                            </h2>
                            <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                Akses langsung ke 6 alur kerja pengelolaan Standar Pelayanan Minimal Puskesmas Merdeka.
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 self-start sm:self-center rounded-full bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-bold text-ttdk-brand-700 tabular-nums">
                            <i class="fa-solid fa-layer-group text-[10px]" aria-hidden="true"></i>
                            <span>6 Alur Kerja</span>
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:gap-px bg-ttdk-neutral-100">
                        @foreach ($spmWorkflows as $workflow)
                            <a
                                href="{{ $workflow['route'] }}"
                                class="group bg-white p-4 sm:p-5 flex items-start justify-between gap-3 min-h-11 sm:min-h-10 hover:bg-ttdk-neutral-50 transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ttdk-brand-600"
                            >
                                <div class="flex items-start gap-3.5 min-w-0">
                                    <span class="w-10 h-10 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid {{ $workflow['icon'] }} text-sm" aria-hidden="true"></i>
                                    </span>
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-bold text-ttdk-black group-hover:text-ttdk-brand-700 transition-colors">
                                                {{ $workflow['title'] }}
                                            </h3>
                                            <span class="inline-flex items-center gap-1 rounded-md bg-ttdk-neutral-100 px-2 py-0.5 text-[11px] font-semibold text-ttdk-neutral-700">
                                                <i class="fa-solid fa-tag text-[9px]" aria-hidden="true"></i>
                                                <span>{{ $workflow['badge'] }}</span>
                                            </span>
                                        </div>
                                        <p class="text-xs text-ttdk-neutral-600 leading-relaxed">
                                            {{ $workflow['description'] }}
                                        </p>
                                    </div>
                                </div>
                                <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-600 group-hover:text-ttdk-brand-700 mt-1 shrink-0" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Top-3 Gap SPM --}}
                <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-ttdk-black">
                                Top-3 Gap SPM ({{ $nama_bulan }} {{ $tahun }})
                            </h2>
                            <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                Indikator dengan selisih sasaran terbesar yang memerlukan pemantauan dan tindak lanjut.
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
                        <div class="px-6 py-10 text-center space-y-2">
                            <div class="w-10 h-10 rounded-xl bg-ttdk-success-100 text-ttdk-success-700 flex items-center justify-center mx-auto">
                                <i class="fa-solid fa-circle-check text-base" aria-hidden="true"></i>
                            </div>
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
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                                <i class="fa-solid fa-hashtag text-[10px]" aria-hidden="true"></i>
                                                <span>{{ $gap['kode'] }}</span>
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
                </div>
            </section>

            {{-- Secondary Compact Panel: Presensi Mandiri Saya --}}
            <aside aria-label="Presensi Mandiri Saya" class="xl:col-span-4 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Presensi Mandiri Saya
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Status kehadiran pribadi hari ini
                        </p>
                    </div>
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
                    <div class="grid grid-cols-2 gap-3 tabular-nums">
                        <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-3">
                            <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Masuk</p>
                            <p class="text-lg font-extrabold text-ttdk-black mt-0.5">
                                {{ $jamMasuk ?? '--:--' }}
                            </p>
                        </div>
                        <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-3">
                            <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Keluar</p>
                            <p class="text-lg font-extrabold text-ttdk-black mt-0.5">
                                {{ $jamKeluar ?? '--:--' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border border-ttdk-neutral-100 text-xs">
                        <span class="font-semibold text-ttdk-neutral-700">
                            Kehadiran {{ $nama_bulan }}
                        </span>
                        <span class="font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($hadir_bulan_ini, 0, ',', '.') }} hari
                            @if ($durasiKerja)
                                · Durasi hari ini {{ $durasiKerja }}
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

                    <nav aria-label="Tautan presensi mandiri" class="divide-y divide-ttdk-neutral-100 border-t border-ttdk-neutral-100 pt-1">
                        <a
                            href="{{ route('programmer.absensi.index') }}"
                            class="flex items-center justify-between gap-2 min-h-11 sm:min-h-10 px-2 py-2 text-xs font-semibold text-ttdk-neutral-800 hover:text-ttdk-brand-700 hover:bg-ttdk-neutral-50 rounded-lg transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-clock-rotate-left text-ttdk-brand-700 w-4 text-center" aria-hidden="true"></i>
                                <span>Data Absensi Saya</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-[10px] text-ttdk-neutral-600" aria-hidden="true"></i>
                        </a>
                        <a
                            href="{{ route('programmer.absensi.rekap') }}"
                            class="flex items-center justify-between gap-2 min-h-11 sm:min-h-10 px-2 py-2 text-xs font-semibold text-ttdk-neutral-800 hover:text-ttdk-brand-700 hover:bg-ttdk-neutral-50 rounded-lg transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-calendar-check text-ttdk-brand-700 w-4 text-center" aria-hidden="true"></i>
                                <span>Rekap Saya</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-[10px] text-ttdk-neutral-600" aria-hidden="true"></i>
                        </a>
                        <a
                            href="{{ route('programmer.absensi.pengajuan.index') }}"
                            class="flex items-center justify-between gap-2 min-h-11 sm:min-h-10 px-2 py-2 text-xs font-semibold text-ttdk-neutral-800 hover:text-ttdk-brand-700 hover:bg-ttdk-neutral-50 rounded-lg transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-envelope-open-text text-ttdk-brand-700 w-4 text-center" aria-hidden="true"></i>
                                <span>Pengajuan Izin/Cuti</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-[10px] text-ttdk-neutral-600" aria-hidden="true"></i>
                        </a>
                    </nav>
                </div>
            </aside>
        </div>
    </div>
@endsection
