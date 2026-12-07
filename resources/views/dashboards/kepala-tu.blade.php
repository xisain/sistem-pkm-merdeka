@extends('layouts.app')

@section('title', 'Dashboard Kepala Tata Usaha - PKM Merdeka')

@section('content')
    @php
        $user = auth()->user();
        $kpi = $spm_summary['kpi'] ?? [];
        $periode = $spm_summary['periode'] ?? null;
        $isLocked = $periode?->isLocked() ?? false;

        $rataRataYtd = $kpi['rata_rata_persen_ytd'] ?? null;
        $targetProporsional = (float) ($kpi['target_proporsional_persen'] ?? 0);
        $totalIndikator = (int) ($kpi['total_indikator'] ?? 0);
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
        $hadirPersen = $counts['pegawai'] > 0
            ? min(100, (int) round(($counts['hadir_hari_ini'] / $counts['pegawai']) * 100))
            : 0;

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
        <section
            aria-label="Ringkasan Kepala Tata Usaha dan status presensi pribadi"
            class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-5 sm:p-6"
        >
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-bold text-ttdk-brand-700">
                            <i class="fa-solid fa-clipboard-list text-[11px]" aria-hidden="true"></i>
                            <span>Kepala Tata Usaha</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-3 py-1 text-xs font-semibold text-ttdk-neutral-700">
                            <i class="fa-regular fa-calendar text-[11px]" aria-hidden="true"></i>
                            <span>{{ $tanggal_hari_ini }}</span>
                        </span>
                    </div>

                    <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight break-words">
                        Selamat Datang, {{ $user?->name ?? 'Kepala Tata Usaha' }}
                    </h1>
                    <p class="text-sm text-ttdk-neutral-600">
                        Pengelolaan administrasi kepegawaian, kelengkapan STR, verifikasi absensi, serta operasional pelaporan SPM Puskesmas Merdeka.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-2.5 shrink-0">
                    <span class="inline-flex items-center justify-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold tabular-nums {{ $presensiBadgeClass }}">
                        <i class="fa-solid {{ $presensiIcon }} text-[11px]" aria-hidden="true"></i>
                        <span>{{ $presensiStatusText }}</span>
                    </span>
                    <a
                        href="{{ route('kepala-tu.absensi.dashboard') }}"
                        class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <i class="fa-solid fa-fingerprint text-sm" aria-hidden="true"></i>
                        <span>{{ $jamMasuk === null ? 'Presensi Sekarang' : 'Buka Presensi Saya' }}</span>
                    </a>
                </div>
            </div>
        </section>

        @include('components.flash-alerts')

        {{-- Strip KPI Administrasi Kepegawaian (Asimetris) --}}
        <section aria-label="Indikator administrasi kepegawaian dan absensi" class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <article class="lg:col-span-5 bg-white border border-ttdk-brand-200 rounded-2xl shadow-ttdk-sm p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-700">
                            Total Pegawai
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Data SDM aktif Puskesmas Merdeka
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 py-1 text-xs font-bold text-ttdk-success-700 tabular-nums shrink-0">
                        <i class="fa-solid fa-user-check text-[10px]" aria-hidden="true"></i>
                        <span>{{ number_format($counts['hadir_hari_ini'], 0, ',', '.') }} Hadir Hari Ini</span>
                    </span>
                </div>

                <div class="flex items-baseline justify-between gap-4">
                    <p class="text-3xl sm:text-4xl font-extrabold text-ttdk-black tracking-tight tabular-nums">
                        {{ number_format($counts['pegawai'], 0, ',', '.') }}
                    </p>
                    <p class="text-xs font-semibold text-ttdk-neutral-700 text-right tabular-nums">
                        Tingkat kehadiran hari ini {{ $hadirPersen }}%
                    </p>
                </div>

                <div class="space-y-2">
                    <div
                        class="relative h-2.5 w-full rounded-full bg-ttdk-neutral-100"
                        role="progressbar"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="{{ $hadirPersen }}"
                        aria-label="Persentase kehadiran pegawai hari ini"
                    >
                        <div class="h-2.5 rounded-full bg-ttdk-brand-600" style="width: {{ $hadirPersen }}%"></div>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-xs text-ttdk-neutral-600">
                        <a
                            href="{{ route('kepala-tu.pegawai.create') }}"
                            class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <i class="fa-solid fa-user-plus text-[11px]" aria-hidden="true"></i>
                            <span>Tambah Pegawai</span>
                        </a>
                        <a
                            href="{{ route('kepala-tu.pegawai.index') }}"
                            class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span>Data Pegawai</span>
                            <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </article>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                            STR Belum Lengkap
                        </span>
                        <span class="w-8 h-8 rounded-lg {{ $counts['str_belum_lengkap'] > 0 ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }} flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-file-medical text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($counts['str_belum_lengkap'], 0, ',', '.') }}
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Pegawai wajib STR tanpa nomor STR
                        </p>
                    </div>
                    <a
                        href="{{ route('kepala-tu.pegawai.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Lengkapi Data STR</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                            Pengajuan Menunggu
                        </span>
                        <span class="w-8 h-8 rounded-lg {{ $counts['pengajuan_menunggu'] > 0 ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600' }} flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-file-signature text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($counts['pengajuan_menunggu'], 0, ',', '.') }}
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Permohonan cuti, izin, atau tugas
                        </p>
                    </div>
                    <a
                        href="{{ route('kepala-tu.absensi.pengajuan.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Verifikasi Pengajuan</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                            Anomali Belum Ditinjau
                        </span>
                        <span class="w-8 h-8 rounded-lg {{ $counts['anomali_belum_ditinjau'] > 0 ? 'bg-ttdk-error-100 text-ttdk-error-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600' }} flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-shield-halved text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($counts['anomali_belum_ditinjau'], 0, ',', '.') }}
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Catatan anomali absensi harian
                        </p>
                    </div>
                    <a
                        href="{{ route('kepala-tu.absensi.audit.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Periksa Anomali</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>
            </div>
        </section>

        {{-- 2 Panel Tugas Utama Kepala Tata Usaha --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            {{-- Panel 1: Administrasi Kepegawaian & Absensi --}}
            <section aria-label="Administrasi Kepegawaian dan Absensi" class="xl:col-span-7 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Administrasi Kepegawaian &amp; Absensi
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Pengelolaan data pegawai, rekapitulasi presensi bulanan, pengaturan shift, dan audit kehadiran.
                        </p>
                    </div>
                    <a
                        href="{{ route('kepala-tu.pegawai.create') }}"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-xs font-semibold inline-flex items-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600 shrink-0"
                    >
                        <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                        <span>Tambah Pegawai Baru</span>
                    </a>
                </div>

                <div class="p-5 space-y-4 flex-1">
                    {{-- Sorotan Tindak Lanjut --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <a
                            href="{{ route('kepala-tu.absensi.pengajuan.index') }}"
                            class="min-h-11 sm:min-h-10 p-4 rounded-xl border {{ $counts['pengajuan_menunggu'] > 0 ? 'border-(--ttdk-stroke-status-warning)/50 bg-ttdk-warning-50' : 'border-ttdk-neutral-200 bg-ttdk-neutral-50' }} hover:border-ttdk-brand-600 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="min-w-0">
                                <span class="block text-sm font-bold text-ttdk-black truncate">Persetujuan Pengajuan</span>
                                <span class="block text-xs text-ttdk-neutral-600 truncate">Proses izin, sakit, dan dinas</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold tabular-nums shrink-0 {{ $counts['pengajuan_menunggu'] > 0 ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-white text-ttdk-neutral-700 border border-ttdk-neutral-200' }}">
                                <i class="fa-solid {{ $counts['pengajuan_menunggu'] > 0 ? 'fa-hourglass-half' : 'fa-circle-check' }} text-[10px]" aria-hidden="true"></i>
                                <span>{{ number_format($counts['pengajuan_menunggu'], 0, ',', '.') }}</span>
                            </span>
                        </a>

                        <a
                            href="{{ route('kepala-tu.absensi.audit.index') }}"
                            class="min-h-11 sm:min-h-10 p-4 rounded-xl border {{ $counts['anomali_belum_ditinjau'] > 0 ? 'border-(--ttdk-stroke-status-error)/40 bg-ttdk-error-50' : 'border-ttdk-neutral-200 bg-ttdk-neutral-50' }} hover:border-ttdk-brand-600 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="min-w-0">
                                <span class="block text-sm font-bold text-ttdk-black truncate">Audit &amp; Anomali</span>
                                <span class="block text-xs text-ttdk-neutral-600 truncate">Verifikasi anomali presensi</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold tabular-nums shrink-0 {{ $counts['anomali_belum_ditinjau'] > 0 ? 'bg-ttdk-error-100 text-ttdk-error-700' : 'bg-white text-ttdk-neutral-700 border border-ttdk-neutral-200' }}">
                                <i class="fa-solid {{ $counts['anomali_belum_ditinjau'] > 0 ? 'fa-triangle-exclamation' : 'fa-shield-halved' }} text-[10px]" aria-hidden="true"></i>
                                <span>{{ number_format($counts['anomali_belum_ditinjau'], 0, ',', '.') }}</span>
                            </span>
                        </a>
                    </div>

                    {{-- Daftar Tugas Kepegawaian & Absensi --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <a
                            href="{{ route('kepala-tu.pegawai.index') }}"
                            class="min-h-11 sm:min-h-10 px-4 py-3 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-id-card text-ttdk-brand-700 text-sm shrink-0" aria-hidden="true"></i>
                                <span class="text-sm font-semibold text-ttdk-black truncate">Data Pegawai</span>
                            </span>
                            <span class="text-xs font-bold text-ttdk-neutral-600 tabular-nums shrink-0">{{ number_format($counts['pegawai'], 0, ',', '.') }}</span>
                        </a>

                        <a
                            href="{{ route('kepala-tu.absensi.index') }}"
                            class="min-h-11 sm:min-h-10 px-4 py-3 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-clipboard-user text-ttdk-brand-700 text-sm shrink-0" aria-hidden="true"></i>
                                <span class="text-sm font-semibold text-ttdk-black truncate">Data Absensi Harian</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-400 shrink-0" aria-hidden="true"></i>
                        </a>

                        <a
                            href="{{ route('kepala-tu.absensi.rekap') }}"
                            class="min-h-11 sm:min-h-10 px-4 py-3 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-file-lines text-ttdk-brand-700 text-sm shrink-0" aria-hidden="true"></i>
                                <span class="text-sm font-semibold text-ttdk-black truncate">Rekap Absensi Bulanan</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-400 shrink-0" aria-hidden="true"></i>
                        </a>

                        <a
                            href="{{ route('kepala-tu.absensi.pengaturan') }}"
                            class="min-h-11 sm:min-h-10 px-4 py-3 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-clock text-ttdk-brand-700 text-sm shrink-0" aria-hidden="true"></i>
                                <span class="text-sm font-semibold text-ttdk-black truncate">Pengaturan Jam &amp; Shift</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-400 shrink-0" aria-hidden="true"></i>
                        </a>

                        <a
                            href="{{ route('kepala-tu.absensi.dashboard') }}"
                            class="sm:col-span-2 min-h-11 sm:min-h-10 px-4 py-3 rounded-xl border border-ttdk-brand-200 bg-ttdk-brand-subtle/35 hover:bg-ttdk-brand-subtle transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-fingerprint text-ttdk-brand-700 text-sm shrink-0" aria-hidden="true"></i>
                                <span class="text-sm font-bold text-ttdk-black truncate">Presensi Saya</span>
                            </span>
                            <span class="text-xs font-semibold text-ttdk-brand-700 shrink-0">{{ $presensiStatusText }}</span>
                        </a>
                    </div>
                </div>
            </section>

            {{-- Panel 2: Operasional Pelaporan SPM --}}
            <section aria-label="Operasional Pelaporan SPM" class="xl:col-span-5 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Operasional Pelaporan SPM
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Koordinasi target tahunan, input capaian, bukti dukung, dan rekap periode {{ $nama_bulan }} {{ $tahun }}.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold shrink-0 {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                        <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Terkunci' : 'Terbuka' }}</span>
                    </span>
                </div>

                <div class="p-5 space-y-4 flex-1">
                    {{-- Ringkasan Kesiapan SPM Bulan Berjalan --}}
                    <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                                Rata-rata Capaian YTD
                            </p>
                            <p class="text-xs text-ttdk-neutral-600 mt-0.5 tabular-nums">
                                {{ $tercapaiCount }} / {{ $totalIndikator }} indikator memenuhi target {{ $proporsionalFormatted }}
                            </p>
                        </div>
                        <p class="text-2xl font-extrabold text-ttdk-brand-700 tabular-nums shrink-0">
                            {{ $formatPersen($rataRataYtd) }}
                        </p>
                    </div>

                    <div class="divide-y divide-ttdk-neutral-100 border border-ttdk-neutral-100 rounded-xl overflow-hidden">
                        <a
                            href="{{ route('kepala-tu.spm.dashboard') }}"
                            class="min-h-11 sm:min-h-10 px-4 py-3 bg-white hover:bg-ttdk-neutral-50 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-gauge-high text-ttdk-brand-700 text-sm w-4 text-center shrink-0" aria-hidden="true"></i>
                                <span class="text-sm font-semibold text-ttdk-black truncate">Dashboard SPM</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-400 shrink-0" aria-hidden="true"></i>
                        </a>

                        <a
                            href="{{ route('kepala-tu.spm.capaian.index') }}"
                            class="min-h-11 sm:min-h-10 px-4 py-3 bg-white hover:bg-ttdk-neutral-50 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-pen-to-square text-ttdk-brand-700 text-sm w-4 text-center shrink-0" aria-hidden="true"></i>
                                <span class="text-sm font-semibold text-ttdk-black truncate">Input Capaian &amp; Kunci Periode</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-400 shrink-0" aria-hidden="true"></i>
                        </a>

                        <a
                            href="{{ route('kepala-tu.spm.target.index') }}"
                            class="min-h-11 sm:min-h-10 px-4 py-3 bg-white hover:bg-ttdk-neutral-50 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-bullseye text-ttdk-brand-700 text-sm w-4 text-center shrink-0" aria-hidden="true"></i>
                                <span class="text-sm font-semibold text-ttdk-black truncate">Target Tahunan</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-400 shrink-0" aria-hidden="true"></i>
                        </a>

                        <a
                            href="{{ route('kepala-tu.spm.laporan.index') }}"
                            class="min-h-11 sm:min-h-10 px-4 py-3 bg-white hover:bg-ttdk-neutral-50 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-file-lines text-ttdk-brand-700 text-sm w-4 text-center shrink-0" aria-hidden="true"></i>
                                <span class="text-sm font-semibold text-ttdk-black truncate">Laporan Bulanan &amp; Bukti</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-400 shrink-0" aria-hidden="true"></i>
                        </a>

                        <a
                            href="{{ route('kepala-tu.spm.rekap.index') }}"
                            class="min-h-11 sm:min-h-10 px-4 py-3 bg-white hover:bg-ttdk-neutral-50 transition-colors flex items-center justify-between gap-3 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-table-cells text-ttdk-brand-700 text-sm w-4 text-center shrink-0" aria-hidden="true"></i>
                                <span class="text-sm font-semibold text-ttdk-black truncate">Rekap Matriks</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-400 shrink-0" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
