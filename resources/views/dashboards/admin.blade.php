@extends('layouts.app')

@section('title', 'Dashboard Administrator - PKM Merdeka')
@section('skeleton', 'dashboard')

@section('content')
    @php
        $user = auth()->user();
        $kpi = $spm_summary['kpi'] ?? [];
        $periode = $spm_summary['periode'] ?? null;
        $isLocked = $periode?->isLocked() ?? false;

        $rataRataYtd = $kpi['rata_rata_persen_ytd'] ?? null;
        $targetProporsional = (float) ($kpi['target_proporsional_persen'] ?? 0);
        $totalIndikator = (int) ($kpi['total_indikator'] ?? 0);
        $indikatorBertarget = (int) ($kpi['indikator_bertarget'] ?? 0);
        $tercapaiCount = (int) ($kpi['tercapai_count'] ?? 0);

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
        {{-- Header & Presensi Pribadi --}}
        <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="min-w-0 space-y-1">
                <p class="text-xs font-semibold text-ttdk-neutral-600">
                    <span class="font-bold text-ttdk-brand-700">Administrator</span>
                    <span class="mx-1.5" aria-hidden="true">&middot;</span>
                    <span>{{ $tanggal_hari_ini }}</span>
                </p>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight break-words">
                    Selamat Datang, {{ $user?->name ?? 'Administrator' }}
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold tabular-nums {{ $presensiBadgeClass }}">
                    <i class="fa-solid {{ $presensiIcon }} text-[11px]" aria-hidden="true"></i>
                    <span>{{ $presensiStatusText }}</span>
                </span>
                <a
                    href="{{ route('admin.absensi.dashboard') }}"
                    class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                >
                    <i class="fa-solid fa-fingerprint text-sm" aria-hidden="true"></i>
                    <span>{{ $jamMasuk === null ? 'Presensi Sekarang' : 'Buka Presensi Saya' }}</span>
                </a>
            </div>
        </header>

        @include('components.flash-alerts')

        {{-- Strip KPI Asimetris: 1 Kartu Primer Dominan + 3 Kartu Pendukung Kompak --}}
        <section aria-label="Indikator kinerja operasional utama" class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <article class="lg:col-span-5 bg-white border border-ttdk-brand-200 rounded-2xl shadow-ttdk-sm p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-700">
                            Capaian SPM YTD {{ $nama_bulan }}
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Akumulasi Jan s.d. {{ $nama_bulan }} {{ $tahun }}
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold shrink-0 {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                        <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                    </span>
                </div>

                <div class="flex items-baseline justify-between gap-4">
                    <p class="text-3xl sm:text-4xl font-extrabold text-ttdk-black tracking-tight tabular-nums">
                        {{ $formatPersen($rataRataYtd) }}
                    </p>
                    <p class="text-xs font-semibold text-ttdk-neutral-700 text-right tabular-nums">
                        {{ $tercapaiCount }} / {{ $totalIndikator }} indikator tercapai
                    </p>
                </div>

                <div class="space-y-2">
                    <div
                        class="relative h-2.5 w-full rounded-full bg-ttdk-neutral-100"
                        role="progressbar"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="{{ (int) round($avgBarWidth) }}"
                        aria-label="Progres capaian rata-rata SPM YTD"
                    >
                        <div class="h-2.5 rounded-full bg-ttdk-brand-600" style="width: {{ $avgBarWidth }}%"></div>
                        <div
                            class="absolute -top-0.75 w-0.5 h-4 bg-ttdk-black rounded-full"
                            style="left: {{ $markerPosition }}%"
                            aria-hidden="true"
                        ></div>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-xs text-ttdk-neutral-600 tabular-nums">
                        <span>Target proporsional: <strong class="text-ttdk-black">{{ $proporsionalFormatted }}</strong> ({{ $indikatorBertarget }} bertarget)</span>
                        <a
                            href="{{ route('admin.spm.dashboard') }}"
                            class="min-h-11 sm:min-h-10 px-2 inline-flex items-center gap-1.5 rounded-lg font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 shrink-0"
                        >
                            <span>Lihat SPM</span>
                            <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </article>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Total Pegawai
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($counts['pegawai'], 0, ',', '.') }}
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1 tabular-nums">
                            {{ number_format($counts['unit'], 0, ',', '.') }} unit / klaster aktif
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.pegawai.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Kelola Pegawai</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Hadir Hari Ini
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($counts['hadir_hari_ini'], 0, ',', '.') }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">/ {{ number_format($counts['pegawai'], 0, ',', '.') }}</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Pegawai tercatat presensi masuk
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.absensi.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Data Absensi</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Pengajuan Menunggu
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold {{ $counts['pengajuan_menunggu'] > 0 ? 'text-ttdk-warning-700' : 'text-ttdk-black' }} tabular-nums">
                            {{ number_format($counts['pengajuan_menunggu'], 0, ',', '.') }}
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1 tabular-nums">
                            {{ number_format($counts['anomali_belum_ditinjau'], 0, ',', '.') }} anomali belum ditinjau
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.absensi.pengajuan.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Tinjau Pengajuan</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>
            </div>
        </section>

        {{-- Panel Operasional: Antrean Tindak Lanjut & Ringkasan Master Data --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            {{-- Antrean Perlu Tindak Lanjut --}}
            <section aria-label="Antrean Tindak Lanjut Absensi" class="xl:col-span-7 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50">
                    <h2 class="text-base font-bold text-ttdk-black">
                        Antrean Tindak Lanjut Absensi
                    </h2>
                </div>

                <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-3 flex-1">
                    <a
                        href="{{ route('admin.absensi.pengajuan.index') }}"
                        class="min-h-11 sm:min-h-10 p-4 rounded-xl border {{ $counts['pengajuan_menunggu'] > 0 ? 'border-(--ttdk-stroke-status-warning)/50 bg-ttdk-warning-50' : 'border-ttdk-neutral-200 bg-ttdk-neutral-50' }} hover:border-ttdk-brand-600 transition-colors flex items-start justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <div class="min-w-0 space-y-1">
                            <p class="text-sm font-bold text-ttdk-black">
                                Persetujuan Pengajuan
                            </p>
                            <p class="text-xs text-ttdk-neutral-600">
                                Cuti, izin, dan dinas luar pegawai
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold tabular-nums shrink-0 {{ $counts['pengajuan_menunggu'] > 0 ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-white text-ttdk-neutral-700 border border-ttdk-neutral-200' }}">
                            <i class="fa-solid {{ $counts['pengajuan_menunggu'] > 0 ? 'fa-hourglass-half' : 'fa-circle-check' }} text-[10px]" aria-hidden="true"></i>
                            <span>{{ number_format($counts['pengajuan_menunggu'], 0, ',', '.') }}</span>
                        </span>
                    </a>

                    <a
                        href="{{ route('admin.absensi.audit.index') }}"
                        class="min-h-11 sm:min-h-10 p-4 rounded-xl border {{ $counts['anomali_belum_ditinjau'] > 0 ? 'border-(--ttdk-stroke-status-error)/40 bg-ttdk-error-50' : 'border-ttdk-neutral-200 bg-ttdk-neutral-50' }} hover:border-ttdk-brand-600 transition-colors flex items-start justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <div class="min-w-0 space-y-1">
                            <p class="text-sm font-bold text-ttdk-black">
                                Audit &amp; Anomali
                            </p>
                            <p class="text-xs text-ttdk-neutral-600">
                                Log anomali lokasi dan perangkat
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold tabular-nums shrink-0 {{ $counts['anomali_belum_ditinjau'] > 0 ? 'bg-ttdk-error-100 text-ttdk-error-700' : 'bg-white text-ttdk-neutral-700 border border-ttdk-neutral-200' }}">
                            <i class="fa-solid {{ $counts['anomali_belum_ditinjau'] > 0 ? 'fa-triangle-exclamation' : 'fa-shield-halved' }} text-[10px]" aria-hidden="true"></i>
                            <span>{{ number_format($counts['anomali_belum_ditinjau'], 0, ',', '.') }}</span>
                        </span>
                    </a>
                </div>
            </section>

            {{-- Ringkasan Master Data --}}
            <section aria-label="Ringkasan Master Data" class="xl:col-span-5 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-ttdk-black">
                        Ringkasan Master Data
                    </h2>
                    <a
                        href="{{ route('admin.pegawai.create') }}"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-xs font-semibold inline-flex items-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600 shrink-0"
                    >
                        <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                        <span>Tambah Pegawai</span>
                    </a>
                </div>

                <dl class="divide-y divide-ttdk-neutral-100 text-sm">
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <dt class="text-ttdk-neutral-700 font-medium">Pegawai Aktif</dt>
                        <dd class="font-bold text-ttdk-black tabular-nums">{{ number_format($counts['pegawai'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <dt class="text-ttdk-neutral-700 font-medium">Unit / Klaster ILP</dt>
                        <dd class="font-bold text-ttdk-black tabular-nums">{{ number_format($counts['unit'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <dt class="text-ttdk-neutral-700 font-medium">Jabatan</dt>
                        <dd class="font-bold text-ttdk-black tabular-nums">{{ number_format($counts['jabatan'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <dt class="text-ttdk-neutral-700 font-medium">Titik Lokasi GPS</dt>
                        <dd class="font-bold text-ttdk-black tabular-nums">{{ number_format($counts['lokasi'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <dt class="text-ttdk-neutral-700 font-medium">Role &amp; Hak Akses</dt>
                        <dd class="font-bold text-ttdk-black tabular-nums">{{ number_format($counts['role'], 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
@endsection
