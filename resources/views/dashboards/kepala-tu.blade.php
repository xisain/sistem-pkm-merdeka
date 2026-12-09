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
        <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="min-w-0 space-y-1">
                <p class="text-xs font-semibold text-ttdk-neutral-600">
                    <span class="font-bold text-ttdk-brand-700">Kepala Tata Usaha</span>
                    <span class="mx-1.5" aria-hidden="true">&middot;</span>
                    <span>{{ $tanggal_hari_ini }}</span>
                </p>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight break-words">
                    Selamat Datang, {{ $user?->name ?? 'Kepala Tata Usaha' }}
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold tabular-nums {{ $presensiBadgeClass }}">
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
        </header>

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
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        STR Belum Lengkap
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold {{ $counts['str_belum_lengkap'] > 0 ? 'text-ttdk-warning-700' : 'text-ttdk-black' }} tabular-nums">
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
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Pengajuan Menunggu
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold {{ $counts['pengajuan_menunggu'] > 0 ? 'text-ttdk-warning-700' : 'text-ttdk-black' }} tabular-nums">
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
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Anomali Belum Ditinjau
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold {{ $counts['anomali_belum_ditinjau'] > 0 ? 'text-ttdk-error-700' : 'text-ttdk-black' }} tabular-nums">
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

        {{-- 2 Panel Operasional Kepala Tata Usaha --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            {{-- Panel 1: Antrean Tindak Lanjut Absensi --}}
            <section aria-label="Antrean Tindak Lanjut Absensi" class="xl:col-span-7 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-ttdk-black">
                        Antrean Tindak Lanjut Absensi
                    </h2>
                    <a
                        href="{{ route('kepala-tu.pegawai.create') }}"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-xs font-semibold inline-flex items-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600 shrink-0"
                    >
                        <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                        <span>Tambah Pegawai Baru</span>
                    </a>
                </div>

                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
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
            </section>

            {{-- Panel 2: Ringkasan Pelaporan SPM --}}
            <section aria-label="Operasional Pelaporan SPM" class="xl:col-span-5 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Pelaporan SPM {{ $nama_bulan }} {{ $tahun }}
                        </h2>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold shrink-0 {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                        <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Terkunci' : 'Terbuka' }}</span>
                    </span>
                </div>

                <div class="p-5 space-y-4">
                    <div class="flex items-baseline justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                                Rata-rata Capaian YTD
                            </p>
                            <p class="text-xs text-ttdk-neutral-600 mt-1 tabular-nums">
                                {{ $tercapaiCount }} / {{ $totalIndikator }} indikator memenuhi target {{ $proporsionalFormatted }}
                            </p>
                        </div>
                        <p class="text-2xl font-extrabold text-ttdk-brand-700 tabular-nums shrink-0">
                            {{ $formatPersen($rataRataYtd) }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-ttdk-neutral-100">
                        <a
                            href="{{ route('kepala-tu.spm.capaian.index') }}"
                            class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-xs font-semibold inline-flex items-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                            <span>Input Capaian &amp; Kunci Periode</span>
                        </a>
                        <a
                            href="{{ route('kepala-tu.spm.dashboard') }}"
                            class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 text-xs font-semibold text-ttdk-neutral-800 hover:text-ttdk-brand-700 inline-flex items-center gap-1.5 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span>Dashboard SPM</span>
                            <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
