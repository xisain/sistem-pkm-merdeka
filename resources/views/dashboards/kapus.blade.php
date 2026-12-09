@extends('layouts.app')

@section('title', 'Dashboard Kepala Puskesmas - PKM Merdeka')

@section('content')
    @php
        $user = auth()->user();
        $kpi = $spm_summary['kpi'] ?? [];
        $periode = $spm_summary['periode'] ?? null;
        $topGaps = $spm_summary['top_gaps'] ?? [];
        $isLocked = $periode?->isLocked() ?? false;

        $rataRataYtd = $kpi['rata_rata_persen_ytd'] ?? null;
        $targetProporsional = (float) ($kpi['target_proporsional_persen'] ?? 0);
        $totalIndikator = (int) ($kpi['total_indikator'] ?? 0);
        $tercapaiCount = (int) ($kpi['tercapai_count'] ?? 0);
        $perluPerhatianCount = (int) ($kpi['perlu_perhatian_count'] ?? 0);

        $formatPersen = static function (?float $value): string {
            if ($value === null) {
                return 'Belum ada';
            }

            if (abs($value - round($value)) < 0.001) {
                return number_format($value, 0, ',', '.') . '%';
            }

            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '%';
        };

        $proporsionalFormatted = number_format($targetProporsional, 1, ',', '.') . '%';
        $markerPosition = min(100, max(0, $targetProporsional));
        $avgBarWidth = $rataRataYtd === null ? 0 : min(100, max(0, (float) $rataRataYtd));

        $jamMasuk = $absensi_hari_ini?->jam_masuk ? substr((string) $absensi_hari_ini->jam_masuk, 0, 5) : null;
        $jamKeluar = $absensi_hari_ini?->jam_keluar ? substr((string) $absensi_hari_ini->jam_keluar, 0, 5) : null;

        if ($jamMasuk !== null && $jamKeluar !== null) {
            $presensiBadgeClass = 'bg-ttdk-success-100 text-ttdk-success-700';
            $presensiIcon = 'fa-circle-check';
            $presensiStatusText = "Selesai ({$jamMasuk} - {$jamKeluar} WIB)";
        } elseif ($jamMasuk !== null) {
            $presensiBadgeClass = 'bg-ttdk-brand-subtle text-ttdk-brand-700';
            $presensiIcon = 'fa-clock';
            $presensiStatusText = "Masuk {$jamMasuk} WIB";
        } else {
            $presensiBadgeClass = 'bg-ttdk-neutral-100 text-ttdk-neutral-700';
            $presensiIcon = 'fa-fingerprint';
            $presensiStatusText = 'Belum presensi hari ini';
        }
    @endphp

    <div class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5">
        {{-- Header Pimpinan & Presensi Pribadi --}}
        <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="min-w-0 space-y-1">
                <p class="text-xs font-semibold text-ttdk-neutral-600">
                    <span class="font-bold text-ttdk-brand-700">Kepala Puskesmas</span>
                    <span class="mx-1.5" aria-hidden="true">&middot;</span>
                    <span>{{ $tanggal_hari_ini }}</span>
                </p>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight break-words">
                    Selamat Datang, {{ $user?->name ?? 'Kepala Puskesmas' }}
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold tabular-nums {{ $presensiBadgeClass }}">
                    <i class="fa-solid {{ $presensiIcon }} text-[11px]" aria-hidden="true"></i>
                    <span>{{ $presensiStatusText }}</span>
                </span>
                <a
                    href="{{ route('kepala-puskesmas.absensi.dashboard') }}"
                    class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                >
                    <i class="fa-solid fa-fingerprint text-sm" aria-hidden="true"></i>
                    <span>{{ $jamMasuk === null ? 'Presensi Sekarang' : 'Buka Presensi Saya' }}</span>
                </a>
            </div>
        </header>

        @include('components.flash-alerts')

        {{-- Strip KPI Eksekutif (Asimetris) --}}
        <section aria-label="Ringkasan eksekutif SPM dan SDM" class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <article class="lg:col-span-5 bg-white border border-ttdk-brand-200 rounded-2xl shadow-ttdk-sm p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-700">
                            Capaian SPM YTD
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Periode {{ $nama_bulan }} {{ $tahun }} (Target {{ $proporsionalFormatted }})
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold shrink-0 {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                        <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Terkunci' : 'Terbuka' }}</span>
                    </span>
                </div>

                <div class="flex items-baseline justify-between gap-4">
                    <p class="text-3xl sm:text-4xl font-extrabold text-ttdk-black tracking-tight tabular-nums">
                        {{ $formatPersen($rataRataYtd) }}
                    </p>
                    <p class="text-xs font-semibold text-ttdk-neutral-700 text-right tabular-nums">
                        {{ $tercapaiCount }} / {{ $totalIndikator }} tercapai · {{ $perluPerhatianCount }} perlu perhatian
                    </p>
                </div>

                <div class="space-y-2">
                    <div
                        class="relative h-2.5 w-full rounded-full bg-ttdk-neutral-100"
                        role="progressbar"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="{{ (int) round($avgBarWidth) }}"
                        aria-label="Progres capaian SPM YTD"
                    >
                        <div class="h-2.5 rounded-full bg-ttdk-brand-600" style="width: {{ $avgBarWidth }}%"></div>
                        <div
                            class="absolute -top-0.75 w-0.5 h-4 bg-ttdk-black rounded-full"
                            style="left: {{ $markerPosition }}%"
                            aria-hidden="true"
                        ></div>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-xs text-ttdk-neutral-600">
                        <span>Evaluasi 12 indikator ILP</span>
                        <a
                            href="{{ route('kepala-puskesmas.spm.dashboard') }}"
                            class="min-h-11 sm:min-h-10 px-2 inline-flex items-center gap-1.5 rounded-lg font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 shrink-0"
                        >
                            <span>Dashboard SPM</span>
                            <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </article>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Pegawai Hadir Hari Ini
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($counts['hadir_hari_ini'], 0, ',', '.') }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">/ {{ number_format($counts['pegawai'], 0, ',', '.') }}</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Kehadiran harian seluruh unit
                        </p>
                    </div>
                    <a
                        href="{{ route('kepala-puskesmas.absensi.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Pantau Kehadiran</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Pengajuan Perlu Keputusan
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold {{ $counts['pengajuan_menunggu'] > 0 ? 'text-ttdk-warning-700' : 'text-ttdk-black' }} tabular-nums">
                            {{ number_format($counts['pengajuan_menunggu'], 0, ',', '.') }}
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Menunggu persetujuan pimpinan
                        </p>
                    </div>
                    <a
                        href="{{ route('kepala-puskesmas.absensi.pengajuan.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Putuskan Pengajuan</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Anomali Belum Ditinjau
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold {{ $counts['anomali_belum_ditinjau'] > 0 ? 'text-ttdk-error-700' : 'text-ttdk-black' }} tabular-nums">
                            {{ number_format($counts['anomali_belum_ditinjau'], 0, ',', '.') }}
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Catatan audit presensi GPS
                        </p>
                    </div>
                    <a
                        href="{{ route('kepala-puskesmas.absensi.audit.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Tinjau Anomali</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>
            </div>
        </section>

        {{-- 2 Panel Operasional Kepala Puskesmas --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            {{-- Panel 1: Top-3 Gap SPM --}}
            <section aria-label="Top-3 Gap Indikator SPM" class="xl:col-span-7 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Top-3 Gap Indikator SPM ({{ $nama_bulan }} {{ $tahun }})
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5 tabular-nums">
                            {{ count($topGaps) }} indikator prioritas di bawah target proporsional
                        </p>
                    </div>
                    <a
                        href="{{ route('kepala-puskesmas.spm.capaian.index') }}"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <i class="fa-solid fa-lock text-xs" aria-hidden="true"></i>
                        <span>Input Capaian &amp; Kunci Periode</span>
                    </a>
                </div>

                @if (empty($topGaps))
                    <div class="px-5 py-8 text-center space-y-1.5">
                        <p class="text-sm font-bold text-ttdk-black">
                            Tidak ada gap indikator prioritas
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 max-w-md mx-auto">
                            Seluruh indikator bertarget telah memenuhi target proporsional {{ $proporsionalFormatted }}, atau target sasaran tahun {{ $tahun }} belum ditetapkan.
                        </p>
                    </div>
                @else
                    <div class="divide-y divide-ttdk-neutral-100">
                        @foreach ($topGaps as $gap)
                            @php
                                $gapKategori = $gap['kategori'];
                            @endphp
                            <a
                                href="{{ route('kepala-puskesmas.spm.laporan.show', ['indikator' => $gap['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                class="min-h-11 sm:min-h-10 px-5 py-3.5 block hover:bg-ttdk-neutral-50 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                                {{ $gap['kode'] }}
                                            </span>
                                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $gapKategori->badgeClasses() }}">
                                                <i class="{{ $gapKategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                                <span>{{ $gapKategori->label() }}</span>
                                            </span>
                                        </div>
                                        <p class="text-sm font-bold text-ttdk-black leading-snug">
                                            {{ $gap['nama_indikator'] }}
                                        </p>
                                        <p class="text-xs text-ttdk-neutral-600">
                                            {{ $gap['klaster_nama'] }} · PJ: {{ $gap['pj_nama'] ?? 'Belum ditentukan' }}
                                        </p>
                                    </div>

                                    <div class="sm:text-right shrink-0 tabular-nums">
                                        <p class="text-sm font-extrabold text-ttdk-error-700">
                                            Gap {{ number_format($gap['gap_sasaran'], 0, ',', '.') }}
                                        </p>
                                        <p class="text-xs text-ttdk-neutral-600">
                                            Capaian {{ $formatPersen($gap['persen_ytd']) }}
                                        </p>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Panel 2: Antrean Persetujuan & Pengawasan SDM --}}
            <section aria-label="Persetujuan dan Pengawasan SDM" class="xl:col-span-5 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50">
                    <h2 class="text-base font-bold text-ttdk-black">
                        Persetujuan &amp; Pengawasan SDM
                    </h2>
                </div>

                <div class="p-5 space-y-3">
                    <a
                        href="{{ route('kepala-puskesmas.absensi.pengajuan.index') }}"
                        class="min-h-11 sm:min-h-10 p-4 rounded-xl border {{ $counts['pengajuan_menunggu'] > 0 ? 'border-(--ttdk-stroke-status-warning)/50 bg-ttdk-warning-50' : 'border-ttdk-neutral-200 bg-ttdk-neutral-50' }} hover:border-ttdk-brand-600 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span class="min-w-0">
                            <span class="block text-sm font-bold text-ttdk-black truncate">Persetujuan Pengajuan Absensi</span>
                            <span class="block text-xs text-ttdk-neutral-600 truncate">Setujui atau tolak permohonan izin dan cuti</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold tabular-nums shrink-0 {{ $counts['pengajuan_menunggu'] > 0 ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-white text-ttdk-neutral-700 border border-ttdk-neutral-200' }}">
                            <i class="fa-solid {{ $counts['pengajuan_menunggu'] > 0 ? 'fa-hourglass-half' : 'fa-circle-check' }} text-[10px]" aria-hidden="true"></i>
                            <span>{{ number_format($counts['pengajuan_menunggu'], 0, ',', '.') }}</span>
                        </span>
                    </a>

                    <a
                        href="{{ route('kepala-puskesmas.absensi.audit.index') }}"
                        class="min-h-11 sm:min-h-10 p-4 rounded-xl border {{ $counts['anomali_belum_ditinjau'] > 0 ? 'border-(--ttdk-stroke-status-error)/40 bg-ttdk-error-50' : 'border-ttdk-neutral-200 bg-ttdk-neutral-50' }} hover:border-ttdk-brand-600 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span class="min-w-0">
                            <span class="block text-sm font-bold text-ttdk-black truncate">Audit &amp; Anomali Absensi</span>
                            <span class="block text-xs text-ttdk-neutral-600 truncate">Evaluasi deviasi lokasi GPS dan perangkat</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold tabular-nums shrink-0 {{ $counts['anomali_belum_ditinjau'] > 0 ? 'bg-ttdk-error-100 text-ttdk-error-700' : 'bg-white text-ttdk-neutral-700 border border-ttdk-neutral-200' }}">
                            <i class="fa-solid {{ $counts['anomali_belum_ditinjau'] > 0 ? 'fa-triangle-exclamation' : 'fa-circle-check' }} text-[10px]" aria-hidden="true"></i>
                            <span>{{ number_format($counts['anomali_belum_ditinjau'], 0, ',', '.') }}</span>
                        </span>
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
