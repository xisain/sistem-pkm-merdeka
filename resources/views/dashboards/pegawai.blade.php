@extends('layouts.app')

@section('title', 'Dashboard Pegawai - PKM Merdeka')

@section('content')
    @php
        $user = auth()->user();
        $kpi = $spm_summary['kpi'];

        $formatPersen = static function (?float $value): string {
            if ($value === null) {
                return '—';
            }

            if (abs($value - round($value)) < 0.001) {
                return number_format($value, 0, ',', '.') . '%';
            }

            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '%';
        };

        $jamMasuk = $absensi_hari_ini?->jam_masuk ? substr((string) $absensi_hari_ini->jam_masuk, 0, 5) : null;
        $jamKeluar = $absensi_hari_ini?->jam_keluar ? substr((string) $absensi_hari_ini->jam_keluar, 0, 5) : null;
        $durasiKerja = $absensi_hari_ini?->durasiKerja();
        $sudahMasuk = $jamMasuk !== null;
        $sudahKeluar = $jamKeluar !== null;

        $presensiTasks = [
            [
                'title' => 'Presensi Masuk / Keluar',
                'description' => 'Catat kehadiran harian berbasis lokasi GPS Puskesmas Merdeka.',
                'route' => route('pegawai.absensi.dashboard'),
                'icon' => 'fa-fingerprint',
            ],
            [
                'title' => 'Riwayat Absensi Saya',
                'description' => 'Lihat log jam masuk, jam keluar, dan lokasi presensi harian.',
                'route' => route('pegawai.absensi.index'),
                'icon' => 'fa-clock-rotate-left',
            ],
            [
                'title' => 'Rekap Bulanan Saya',
                'description' => 'Ringkasan total hari hadir dan ketepatan waktu bulanan Anda.',
                'route' => route('pegawai.absensi.rekap'),
                'icon' => 'fa-calendar-check',
            ],
            [
                'title' => 'Ajukan Izin / Sakit / Cuti',
                'description' => 'Kirim permohonan ketidakhadiran beserta dokumen pendukung.',
                'route' => route('pegawai.absensi.pengajuan.create'),
                'icon' => 'fa-file-circle-plus',
            ],
            [
                'title' => 'Daftar Pengajuan Saya',
                'description' => 'Pantau status persetujuan pengajuan izin, sakit, atau cuti.',
                'route' => route('pegawai.absensi.pengajuan.index'),
                'icon' => 'fa-envelope-open-text',
            ],
        ];

        $spmReadOnlyLinks = [
            [
                'title' => 'Dashboard Monitoring SPM',
                'description' => 'Pantau capaian YTD seluruh indikator SPM Puskesmas Merdeka per klaster ILP.',
                'route' => route('pegawai.spm.dashboard'),
                'icon' => 'fa-chart-column',
            ],
            [
                'title' => 'Laporan Bulanan SPM',
                'description' => 'Baca detail capaian bulanan, kendala lapangan, dan rencana tindak lanjut.',
                'route' => route('pegawai.spm.laporan.index'),
                'icon' => 'fa-file-lines',
            ],
            [
                'title' => 'Rekap Matriks 12 Bulan',
                'description' => 'Lihat perbandingan capaian indikator SPM Januari hingga Desember.',
                'route' => route('pegawai.spm.rekap.index'),
                'icon' => 'fa-table-cells',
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
                            <i class="fa-solid fa-id-badge text-[11px]" aria-hidden="true"></i>
                            <span>Pegawai</span>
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
                        Ringkasan presensi harian, pengajuan kepegawaian, serta pemantauan capaian SPM Puskesmas Merdeka periode
                        <span class="font-semibold text-ttdk-black">{{ $nama_bulan }} {{ $tahun }}</span>.
                    </p>
                </div>

                <div class="shrink-0">
                    <a
                        href="{{ route('pegawai.absensi.dashboard') }}"
                        class="w-full sm:w-auto min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <i class="fa-solid fa-fingerprint text-xs" aria-hidden="true"></i>
                        <span>Presensi Sekarang</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- Flash & Validation Alerts --}}
        @include('components.flash-alerts')

        {{-- Asymmetric KPI Strip --}}
        <section aria-label="Ringkasan Kehadiran dan SPM" class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            {{-- Kartu Primer Dominan: Status Presensi Hari Ini --}}
            <article class="lg:col-span-5 bg-white border border-ttdk-brand-200 rounded-2xl shadow-ttdk-sm p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-700">
                            Status Presensi Hari Ini
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            {{ $tanggal_hari_ini }}
                        </p>
                    </div>
                    @if ($sudahMasuk && $sudahKeluar)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 py-1 text-xs font-bold text-ttdk-success-700 shrink-0">
                            <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                            <span>Presensi Lengkap</span>
                        </span>
                    @elseif ($sudahMasuk)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-bold text-ttdk-brand-700 shrink-0">
                            <i class="fa-solid fa-clock text-[10px]" aria-hidden="true"></i>
                            <span>Sedang Bertugas</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-warning-100 px-2.5 py-1 text-xs font-bold text-ttdk-warning-700 shrink-0">
                            <i class="fa-solid fa-triangle-exclamation text-[10px]" aria-hidden="true"></i>
                            <span>Belum Presensi</span>
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3 tabular-nums">
                    <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-3">
                        <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Masuk</p>
                        <p class="text-2xl font-extrabold text-ttdk-black mt-0.5">
                            {{ $jamMasuk ?? '--:--' }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-3">
                        <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Keluar</p>
                        <p class="text-2xl font-extrabold text-ttdk-black mt-0.5">
                            {{ $jamKeluar ?? '--:--' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 pt-1">
                    <span class="text-xs text-ttdk-neutral-600 tabular-nums">
                        @if ($durasiKerja)
                            Durasi kerja hari ini: <strong class="text-ttdk-black">{{ $durasiKerja }}</strong>
                        @elseif ($sudahMasuk)
                            Jangan lupa mencatat presensi keluar saat pulang kerja.
                        @else
                            Silakan lakukan presensi masuk sesuai jadwal kerja Anda.
                        @endif
                    </span>
                    <a
                        href="{{ route('pegawai.absensi.dashboard') }}"
                        class="inline-flex items-center gap-1.5 min-h-11 sm:min-h-10 px-3 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-subtle transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 shrink-0"
                    >
                        <span>Buka Presensi</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </div>
            </article>

            {{-- 3 Kartu Pendukung Kompak --}}
            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
                {{-- Kehadiran Bulan Ini --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-700">
                            Kehadiran Bulan {{ $nama_bulan }}
                        </span>
                        <span class="w-8 h-8 rounded-lg bg-ttdk-success-100 text-ttdk-success-700 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-calendar-check text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($hadir_bulan_ini, 0, ',', '.') }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">hari</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Total hari hadir tercatat pada {{ $nama_bulan }} {{ $tahun }}
                        </p>
                    </div>
                    <a
                        href="{{ route('pegawai.absensi.rekap') }}"
                        class="inline-flex items-center justify-between gap-2 min-h-11 sm:min-h-10 px-3 py-1.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Lihat Rekap Saya</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                {{-- Pengajuan Menunggu Saya --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-700">
                            Pengajuan Menunggu Saya
                        </span>
                        <span class="w-8 h-8 rounded-lg {{ $pengajuan_menunggu_saya > 0 ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700' }} flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-hourglass-half text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($pengajuan_menunggu_saya, 0, ',', '.') }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">pengajuan</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Menunggu peninjauan pimpinan atau Tata Usaha
                        </p>
                    </div>
                    <a
                        href="{{ route('pegawai.absensi.pengajuan.index') }}"
                        class="inline-flex items-center justify-between gap-2 min-h-11 sm:min-h-10 px-3 py-1.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Pantau Pengajuan</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                {{-- Capaian SPM YTD Puskesmas --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-700">
                            Capaian SPM YTD Puskesmas
                        </span>
                        <span class="w-8 h-8 rounded-lg bg-ttdk-info-100 text-ttdk-info-700 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-chart-pie text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ $formatPersen($kpi['rata_rata_persen_ytd']) }}
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1 tabular-nums">
                            {{ $kpi['tercapai_count'] }} / {{ $kpi['total_indikator'] }} indikator sesuai target {{ $nama_bulan }}
                        </p>
                    </div>
                    <a
                        href="{{ route('pegawai.spm.dashboard') }}"
                        class="inline-flex items-center justify-between gap-2 min-h-11 sm:min-h-10 px-3 py-1.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Monitoring SPM</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>
            </div>
        </section>

        {{-- Conditional PJ Indikator SPM Panel --}}
        @if (! empty($assigned_indikators))
            <section aria-label="Tugas PJ Indikator SPM Anda" class="bg-white border border-ttdk-brand-200 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-brand-subtle/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-ttdk-black">
                                Tugas PJ Indikator SPM Anda ({{ $nama_bulan }} {{ $tahun }})
                            </h2>
                            <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-brand-subtle px-2.5 py-0.5 text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                <i class="fa-solid fa-clipboard-check text-[10px]" aria-hidden="true"></i>
                                <span>{{ count($assigned_indikators) }} Indikator</span>
                            </span>
                        </div>
                        <p class="text-xs text-ttdk-neutral-700">
                            Anda ditunjuk sebagai Penanggung Jawab (PJ) untuk indikator berikut. Lengkapi jumlah sasaran dilayani dan lampirkan dokumen bukti bulanan.
                        </p>
                    </div>

                    <a
                        href="{{ route('pegawai.spm.capaian.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                        class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-xs font-semibold inline-flex items-center justify-center gap-2 shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                        <span>Isi Capaian &amp; Unggah Bukti</span>
                    </a>
                </div>

                <div class="divide-y divide-ttdk-neutral-100">
                    @foreach ($assigned_indikators as $item)
                        @php
                            $itemKategori = $item['kategori'];
                        @endphp
                        <article class="p-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 hover:bg-ttdk-neutral-50 transition-colors">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                        <i class="fa-solid fa-hashtag text-[10px]" aria-hidden="true"></i>
                                        <span>{{ $item['kode'] }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-neutral-100 px-2.5 py-0.5 text-[11px] font-semibold text-ttdk-neutral-700">
                                        <i class="fa-solid fa-sitemap text-[10px]" aria-hidden="true"></i>
                                        <span>{{ $item['klaster_nama'] }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $itemKategori->badgeClasses() }}">
                                        <i class="{{ $itemKategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                        <span>{{ $itemKategori->label() }}</span>
                                    </span>
                                </div>
                                <h3 class="text-sm font-bold text-ttdk-black">
                                    {{ $item['nama_indikator'] }}
                                </h3>
                            </div>

                            <div class="flex flex-wrap sm:flex-nowrap items-center justify-between lg:justify-end gap-4 sm:gap-6 shrink-0">
                                <dl class="grid grid-cols-4 gap-3 sm:gap-5 text-left sm:text-right tabular-nums">
                                    <div>
                                        <dt class="text-[11px] font-semibold text-ttdk-neutral-600">Target</dt>
                                        <dd class="text-sm font-bold text-ttdk-black">
                                            {{ $item['target_tahunan'] > 0 ? number_format($item['target_tahunan'], 0, ',', '.') : '—' }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] font-semibold text-ttdk-neutral-600">{{ $nama_bulan }}</dt>
                                        <dd class="text-sm font-bold text-ttdk-black">
                                            {{ number_format($item['jumlah_dilayani'], 0, ',', '.') }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] font-semibold text-ttdk-neutral-600">YTD</dt>
                                        <dd class="text-sm font-extrabold text-ttdk-brand-700">
                                            {{ $formatPersen($item['persen_ytd']) }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] font-semibold text-ttdk-neutral-600">Bukti</dt>
                                        <dd class="mt-0.5">
                                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $item['bukti_count'] > 0 ? 'bg-ttdk-info-100 text-ttdk-info-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700' }}">
                                                <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                                <span>{{ $item['bukti_count'] }}</span>
                                            </span>
                                        </dd>
                                    </div>
                                </dl>

                                <div class="flex items-center gap-2">
                                    <a
                                        href="{{ route('pegawai.spm.laporan.show', ['indikator' => $item['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                        class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 inline-flex items-center gap-1.5 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                                    >
                                        <span>Detail</span>
                                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Two Clean Task Panels --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Panel 1: Presensi & Kepegawaian Mandiri --}}
            <section class="lg:col-span-7 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Presensi &amp; Kepegawaian Mandiri
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Layanan kehadiran harian, riwayat, rekap pribadi, dan pengajuan izin/cuti.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-bold text-ttdk-brand-700 shrink-0 tabular-nums">
                        <i class="fa-solid fa-user-check text-[10px]" aria-hidden="true"></i>
                        <span>5 Layanan</span>
                    </span>
                </div>

                <nav aria-label="Menu presensi dan kepegawaian mandiri" class="divide-y divide-ttdk-neutral-100">
                    @foreach ($presensiTasks as $task)
                        <a
                            href="{{ $task['route'] }}"
                            class="group flex items-center justify-between gap-4 min-h-11 sm:min-h-10 px-4 sm:px-6 py-3.5 hover:bg-ttdk-neutral-50 transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ttdk-brand-600"
                        >
                            <div class="flex items-start gap-3.5 min-w-0">
                                <span class="w-9 h-9 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fa-solid {{ $task['icon'] }} text-sm" aria-hidden="true"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-ttdk-black group-hover:text-ttdk-brand-700 transition-colors">
                                        {{ $task['title'] }}
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                        {{ $task['description'] }}
                                    </p>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-600 group-hover:text-ttdk-brand-700 shrink-0" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </nav>
            </section>

            {{-- Panel 2: Pemantauan SPM Puskesmas (Read-Only) --}}
            <section class="lg:col-span-5 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Pemantauan SPM Puskesmas
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Akses baca untuk memantau capaian indikator SPM Puskesmas.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-info-100 px-2.5 py-1 text-xs font-bold text-ttdk-info-700 shrink-0">
                        <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i>
                        <span>Read-Only</span>
                    </span>
                </div>

                <nav aria-label="Menu pemantauan SPM Puskesmas" class="divide-y divide-ttdk-neutral-100">
                    @foreach ($spmReadOnlyLinks as $link)
                        <a
                            href="{{ $link['route'] }}"
                            class="group flex items-center justify-between gap-4 min-h-11 sm:min-h-10 px-4 sm:px-6 py-3.5 hover:bg-ttdk-neutral-50 transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ttdk-brand-600"
                        >
                            <div class="flex items-start gap-3.5 min-w-0">
                                <span class="w-9 h-9 rounded-xl bg-ttdk-info-100 text-ttdk-info-700 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fa-solid {{ $link['icon'] }} text-sm" aria-hidden="true"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-ttdk-black group-hover:text-ttdk-brand-700 transition-colors">
                                        {{ $link['title'] }}
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                        {{ $link['description'] }}
                                    </p>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-xs text-ttdk-neutral-600 group-hover:text-ttdk-brand-700 shrink-0" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </nav>
            </section>
        </div>
    </div>
@endsection
