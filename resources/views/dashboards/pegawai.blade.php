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
    @endphp

    <div class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5">
        {{-- Header --}}
        <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-ttdk-neutral-600">
                    <span class="font-bold text-ttdk-brand-700">Pegawai</span>
                    <span class="mx-1.5" aria-hidden="true">&middot;</span>
                    <span>{{ $tanggal_hari_ini }}</span>
                </p>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Selamat Datang, {{ $user?->name ?? 'Pengguna' }}
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a
                    href="{{ route('pegawai.absensi.pengajuan.create') }}"
                    class="min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 text-ttdk-neutral-800 hover:text-ttdk-brand-700 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                >
                    <i class="fa-solid fa-file-circle-plus text-xs" aria-hidden="true"></i>
                    <span>Ajukan Izin / Cuti</span>
                </a>
                <a
                    href="{{ route('pegawai.absensi.dashboard') }}"
                    class="min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-2 px-5 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-600"
                >
                    <i class="fa-solid fa-fingerprint text-xs" aria-hidden="true"></i>
                    <span>Presensi Sekarang</span>
                </a>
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

                <div class="grid grid-cols-2 gap-4 pt-1 tabular-nums">
                    <div>
                        <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Masuk</p>
                        <p class="text-2xl font-extrabold text-ttdk-black mt-0.5">
                            {{ $jamMasuk ?? '--:--' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Keluar</p>
                        <p class="text-2xl font-extrabold text-ttdk-black mt-0.5">
                            {{ $jamKeluar ?? '--:--' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 pt-2 border-t border-ttdk-neutral-100">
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
                        class="inline-flex items-center gap-1.5 min-h-11 sm:min-h-10 px-2 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 shrink-0"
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
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Kehadiran {{ $nama_bulan }}
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ number_format($hadir_bulan_ini, 0, ',', '.') }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">hari</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Tercatat pada {{ $nama_bulan }} {{ $tahun }}
                        </p>
                    </div>
                    <a
                        href="{{ route('pegawai.absensi.rekap') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Lihat Rekap Saya</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                {{-- Pengajuan Menunggu Saya --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Pengajuan Menunggu
                    </span>
                    <div>
                        <p class="text-2xl font-extrabold {{ $pengajuan_menunggu_saya > 0 ? 'text-ttdk-warning-700' : 'text-ttdk-black' }} tabular-nums">
                            {{ number_format($pengajuan_menunggu_saya, 0, ',', '.') }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">pengajuan</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Menunggu peninjauan pimpinan
                        </p>
                    </div>
                    <a
                        href="{{ route('pegawai.absensi.pengajuan.index') }}"
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <span>Pantau Pengajuan</span>
                        <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </article>

                {{-- Capaian SPM YTD Puskesmas --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Capaian SPM YTD
                    </span>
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
                        class="min-h-11 sm:min-h-10 px-2 -mx-2 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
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
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Tugas PJ Indikator SPM Anda ({{ $nama_bulan }} {{ $tahun }})
                        </h2>
                        <p class="text-xs text-ttdk-neutral-700 mt-0.5 tabular-nums">
                            {{ count($assigned_indikators) }} indikator ditugaskan. Lengkapi capaian dan lampirkan dokumen bukti bulanan.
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
                                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                        {{ $item['kode'] }}
                                    </span>
                                    <span class="text-xs font-medium text-ttdk-neutral-600">
                                        {{ $item['klaster_nama'] }}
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
                                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-5 text-left sm:text-right tabular-nums">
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
                                        <dd class="text-sm font-bold text-ttdk-black">
                                            {{ $item['bukti_count'] }}
                                        </dd>
                                    </div>
                                </dl>

                                <a
                                    href="{{ route('pegawai.spm.laporan.show', ['indikator' => $item['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                    class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 inline-flex items-center gap-1.5 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                                >
                                    <span>Detail</span>
                                    <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
