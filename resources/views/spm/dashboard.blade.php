@extends('layouts.app')

@section('title', "Dashboard Monitoring SPM {$monthOptions[$bulan]} {$tahun} - PKM Merdeka")

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $namaBulan = $monthOptions[$bulan] ?? (string) $bulan;
        $user = auth()->user();
        $canOperateSpm = $user?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false;
        $canManageSpm = $user?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;
        $isPjIndikator = ! $canOperateSpm
            && $user !== null
            && \App\Models\Spm\SpmIndikator::query()
                ->where('is_active', true)
                ->where('pj_user_id', $user->id)
                ->exists();
        $canInputCapaian = $canOperateSpm || $isPjIndikator;
        $isLocked = $periode?->isLocked() ?? false;
        $dikunciPadaWib = $periode?->dikunci_pada?->timezone('Asia/Jakarta')->format('d M Y H:i');

        $prevMonthDate = \Illuminate\Support\Carbon::create((int) $tahun, (int) $bulan, 1)->subMonth();
        $nextMonthDate = \Illuminate\Support\Carbon::create((int) $tahun, (int) $bulan, 1)->addMonth();

        $formatPersen = static function (?float $value): string {
            if ($value === null) {
                return '—';
            }

            if (abs($value - round($value)) < 0.001) {
                return number_format($value, 0, ',', '.') . '%';
            }

            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '%';
        };

        $proporsionalFormatted = number_format($kpi['target_proporsional_persen'], 1, ',', '.') . '%';
        $markerPosition = min(100, max(0, (float) $kpi['target_proporsional_persen']));
        $avgBarWidth = $kpi['rata_rata_persen_ytd'] === null
            ? 0
            : min(100, max(0, (float) $kpi['rata_rata_persen_ytd']));

        $filterRowsMeta = $groupedIndikators->flatMap(function ($rowsInKlaster, string $klasterNama) {
            return $rowsInKlaster->map(fn (array $row): array => [
                'klaster' => $klasterNama,
                'kategori' => $row['kategori']->value,
                'search' => strtolower($row['kode'] . ' ' . $row['nama_indikator'] . ' ' . ($row['pj_nama'] ?? '') . ' ' . $klasterNama),
            ]);
        })->values()->all();
    @endphp

    <div
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-6"
        x-data="{
            rowsMeta: @js($filterRowsMeta),
            kategoriFilter: 'all',
            searchQuery: '',
            matchesMeta(item) {
                if (this.kategoriFilter !== 'all' && this.kategoriFilter !== item.kategori) return false;
                const q = this.searchQuery.trim().toLowerCase();
                if (q === '') return true;
                return item.search.includes(q);
            },
            matchesRow(kategori, text) {
                if (this.kategoriFilter !== 'all' && this.kategoriFilter !== kategori) return false;
                const q = this.searchQuery.trim().toLowerCase();
                if (q === '') return true;
                return text.toLowerCase().includes(q);
            },
            visibleInKlaster(klasterNama) {
                return this.rowsMeta.filter((item) => item.klaster === klasterNama && this.matchesMeta(item)).length;
            },
            get totalVisibleRows() {
                return this.rowsMeta.filter((item) => this.matchesMeta(item)).length;
            },
            resetFilters() {
                this.kategoriFilter = 'all';
                this.searchQuery = '';
            }
        }"
    >
        {{-- Navigasi Modul SPM --}}
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'dashboard'])

        {{-- Executive Hero Band (SATUSEHAT Deep Teal) --}}
        <section class="spm-hero space-y-6" aria-label="Ringkasan Eksekutif Monitoring SPM">
            {{-- Baris Atas: Kontrol Periode Cepat & CTA Utama --}}
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-white/15">
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route("{$routePrefix}.dashboard", ['tahun' => $prevMonthDate->year, 'bulan' => $prevMonthDate->month]) }}"
                        aria-label="Bulan sebelumnya"
                        class="spm-hero-control min-w-11 inline-flex items-center justify-center px-3"
                    >
                        <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                    </a>

                    <form
                        method="GET"
                        action="{{ route("{$routePrefix}.dashboard") }}"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <label for="dashboard_bulan" class="sr-only">Bulan Acuan</label>
                        <select id="dashboard_bulan" name="bulan" class="spm-hero-select">
                            @foreach ($monthOptions as $monthNumber => $monthLabel)
                                <option value="{{ $monthNumber }}" @selected((int) $monthNumber === (int) $bulan)>
                                    {{ $monthLabel }}
                                </option>
                            @endforeach
                        </select>

                        <label for="dashboard_tahun" class="sr-only">Tahun</label>
                        <select id="dashboard_tahun" name="tahun" class="spm-hero-select tabular-nums">
                            @foreach ($yearOptions as $yearOption)
                                <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>
                                    {{ $yearOption }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="spm-hero-control">
                            Tampilkan
                        </button>
                    </form>

                    <a
                        href="{{ route("{$routePrefix}.dashboard", ['tahun' => $nextMonthDate->year, 'bulan' => $nextMonthDate->month]) }}"
                        aria-label="Bulan berikutnya"
                        class="spm-hero-control min-w-11 inline-flex items-center justify-center px-3"
                    >
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($canInputCapaian)
                        <a
                            href="{{ route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                            class="min-h-11 px-5 py-2.5 rounded-xl bg-white text-ttdk-brand-900 hover:bg-ttdk-brand-100 text-sm font-bold inline-flex items-center justify-center gap-2 transition-colors"
                        >
                            <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                            <span>Isi Capaian {{ $namaBulan }}</span>
                        </a>
                    @endif
                    <a
                        href="{{ route("{$routePrefix}.laporan.index", ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                        class="spm-hero-control inline-flex items-center justify-center gap-2"
                    >
                        <i class="fa-solid fa-file-lines text-xs" aria-hidden="true"></i>
                        <span>Buka Laporan</span>
                    </a>
                </div>
            </div>

            {{-- Baris Tengah: Narasi Ramah Awam + Skor Cincin Fokus --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <div class="space-y-2">
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight leading-tight">
                            Dashboard Monitoring SPM
                        </h1>
                        <p class="text-sm sm:text-base text-ttdk-brand-100 leading-relaxed max-w-2xl">
                            Ringkasan pencapaian 12 indikator pelayanan dasar Puskesmas Merdeka dari Januari s.d. <strong class="text-white">{{ $namaBulan }} {{ $tahun }}</strong>. Patokan capaian wajar bulan ini adalah <strong class="text-white tabular-nums">{{ $proporsionalFormatted }}</strong>.
                        </p>
                    </div>

                    {{-- 3 Metrik Kunci Terpadu --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="rounded-2xl bg-white/10 border border-white/15 p-4 space-y-1">
                            <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-200">Sesuai Target</p>
                            <p class="text-2xl font-extrabold text-white tabular-nums">
                                {{ $kpi['tercapai_count'] }}
                                <span class="text-sm font-semibold text-ttdk-brand-200">/ {{ $kpi['total_indikator'] }}</span>
                            </p>
                            <p class="text-xs text-ttdk-brand-100 tabular-nums">
                                @if ($kpi['melebihi_target_count'] > 0)
                                    {{ $kpi['melebihi_target_count'] }} melampaui 100%
                                @else
                                    Hampir tercapai: {{ $kpi['hampir_tercapai_count'] }}
                                @endif
                            </p>
                        </div>

                        <div class="rounded-2xl bg-white/10 border border-white/15 p-4 space-y-1">
                            <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-200">Perlu Perhatian</p>
                            <p class="text-2xl font-extrabold text-white tabular-nums">
                                {{ $kpi['perlu_perhatian_count'] }}
                                <span class="text-sm font-semibold text-ttdk-brand-200">indikator</span>
                            </p>
                            <p class="text-xs text-ttdk-brand-100 tabular-nums">
                                Sisa sasaran: {{ number_format($kpi['total_gap_sasaran'], 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-white/10 border border-white/15 p-4 space-y-1.5">
                            <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-200">Status Periode Aktif</p>
                            <div>
                                @if ($isLocked)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-warning-100 px-2.5 py-0.5 text-xs font-bold text-ttdk-warning-700">
                                        <i class="fa-solid fa-lock text-[10px]" aria-hidden="true"></i>
                                        <span>Periode Terkunci</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 py-0.5 text-xs font-bold text-ttdk-success-700">
                                        <i class="fa-solid fa-lock-open text-[10px]" aria-hidden="true"></i>
                                        <span>Periode Terbuka</span>
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-ttdk-brand-100">
                                @if ($isLocked && $dikunciPadaWib)
                                    {{ $dikunciPadaWib }} WIB
                                @elseif ($canOperateSpm)
                                    <a href="{{ route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="underline font-semibold text-white hover:text-ttdk-brand-100">
                                        Kelola di Input Capaian
                                    </a>
                                @else
                                    Akses baca saja
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Fokus Utama: Panel Skor Rata-rata YTD + Patokan Proporsional --}}
                <div class="lg:col-span-5 rounded-2xl bg-ttdk-brand-900/55 border border-white/15 p-5 sm:p-6 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-100">
                                Capaian Rata-rata SPM YTD
                            </p>
                            <p class="text-xs text-ttdk-brand-100/90 mt-0.5 tabular-nums">
                                {{ $kpi['indikator_bertarget'] }} dari {{ $kpi['total_indikator'] }} indikator sudah bertarget
                            </p>
                        </div>
                        <span class="inline-flex items-center rounded-lg bg-white/15 px-2.5 py-1 text-xs font-bold text-white tabular-nums shrink-0">
                            Patokan {{ $proporsionalFormatted }}
                        </span>
                    </div>

                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-4xl font-extrabold text-white tracking-tight tabular-nums leading-none">
                            {{ $formatPersen($kpi['rata_rata_persen_ytd']) }}
                        </p>
                        <span class="text-xs font-semibold text-ttdk-brand-100">
                            Jan s.d. {{ $namaBulan }} {{ $tahun }}
                        </span>
                    </div>

                    <div class="space-y-1.5">
                        <div class="relative h-3 w-full rounded-full bg-white/20">
                            <div class="h-full rounded-full bg-ttdk-brand-300" style="width: {{ $avgBarWidth }}%"></div>
                            <div
                                class="absolute -top-1 w-0.5 h-5 bg-white rounded-full"
                                style="left: {{ $markerPosition }}%"
                                aria-hidden="true"
                            ></div>
                        </div>
                        <p class="text-[11px] text-ttdk-brand-100 tabular-nums">
                            Garis putih tegak menandai patokan wajar bulan {{ $namaBulan }} ({{ $proporsionalFormatted }}).
                        </p>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 pt-3 border-t border-white/15 tabular-nums">
                        <div>
                            <dt class="text-[11px] text-ttdk-brand-100">Dilayani s.d. {{ $namaBulan }}</dt>
                            <dd class="text-base font-extrabold text-white mt-0.5">
                                {{ number_format($kpi['total_capaian_ytd'], 0, ',', '.') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11px] text-ttdk-brand-100">Target Setahun</dt>
                            <dd class="text-base font-extrabold text-white mt-0.5">
                                {{ number_format($kpi['total_sasaran'], 0, ',', '.') }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>

        @include('components.flash-alerts')

        {{-- Peringatan Jika Target Belum Lengkap --}}
        @if ($kpi['total_indikator'] > 0 && $kpi['indikator_bertarget'] === 0)
            <section
                role="status"
                class="rounded-2xl border border-ttdk-stroke-warning bg-ttdk-warning-100 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-ttdk-warning-700 text-lg mt-0.5 shrink-0" aria-hidden="true"></i>
                    <div>
                        <h2 class="text-sm font-bold text-ttdk-warning-700">
                            Target sasaran tahun {{ $tahun }} belum ditetapkan
                        </h2>
                        <p class="text-sm text-ttdk-neutral-800 mt-0.5">
                            Belum ada target sasaran tahun {{ $tahun }} untuk Puskesmas Merdeka. Tetapkan jumlah sasaran tiap indikator agar persentase capaian dapat dihitung.
                        </p>
                    </div>
                </div>
                @if ($canManageSpm)
                    <a
                        href="{{ route("{$routePrefix}.target.index", ['tahun' => $tahun]) }}"
                        class="min-h-11 px-4 py-2.5 rounded-xl bg-ttdk-warning-700 hover:bg-ttdk-warning-800 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 shrink-0 transition-colors"
                    >
                        <i class="fa-solid fa-bullseye text-xs" aria-hidden="true"></i>
                        <span>Atur Target {{ $tahun }}</span>
                    </a>
                @endif
            </section>
        @elseif ($kpi['indikator_belum_ada_target'] > 0)
            <section
                role="status"
                class="rounded-2xl border border-ttdk-neutral-200 bg-white px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <p class="text-xs sm:text-sm text-ttdk-neutral-800">
                    <i class="fa-solid fa-circle-info text-ttdk-brand-700 mr-1.5" aria-hidden="true"></i>
                    Ada <strong class="tabular-nums">{{ $kpi['indikator_belum_ada_target'] }}</strong> indikator yang belum memiliki target sasaran tahun {{ $tahun }} (<strong class="text-ttdk-black">Belum Ada Target</strong>).
                </p>
                @if ($canManageSpm)
                    <a
                        href="{{ route("{$routePrefix}.target.index", ['tahun' => $tahun]) }}"
                        class="min-h-11 px-3.5 py-2 rounded-xl border border-ttdk-brand-700 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center justify-center shrink-0 transition-colors"
                    >
                        Lengkapi Target Tahunan
                    </a>
                @endif
            </section>
        @endif

        @if ($groupedIndikators->isEmpty())
            <section class="spm-surface px-6 py-14 text-center">
                <div class="max-w-lg mx-auto space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-chart-column text-xl" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-base font-bold text-ttdk-black">
                        Belum ada indikator SPM aktif
                    </h2>
                    <p class="text-sm text-ttdk-neutral-600">
                        Saat ini belum tersedia indikator SPM aktif untuk periode {{ $namaBulan }} {{ $tahun }}. Aktifkan indikator melalui menu Master Indikator terlebih dahulu.
                    </p>
                </div>
            </section>
        @else
            {{-- Band 2: Prioritas Tindak Lanjut & Ringkasan Klaster ILP (Langsung Terlihat di Atas Daftar Panjang) --}}
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
                {{-- Top-3 Gap Prioritas --}}
                <section class="xl:col-span-7 spm-surface overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-bold text-ttdk-black">
                                    Top-3 Gap Indikator &amp; Tindak Lanjut
                                </h2>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    Fokus utama bulan {{ $namaBulan }}: 3 indikator dengan kekurangan sasaran terbesar.
                                </p>
                            </div>
                            @if ($canOperateSpm)
                                <a
                                    href="{{ route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                                    class="min-h-11 px-3.5 py-2 rounded-xl border border-ttdk-brand-700 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 shrink-0 transition-colors"
                                >
                                    <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                                    <span>Tindak Lanjuti di Input Capaian</span>
                                </a>
                            @endif
                        </div>

                        @if (empty($topGaps))
                            <div class="px-6 py-10 text-center space-y-2">
                                <div class="w-12 h-12 rounded-2xl bg-ttdk-success-100 text-ttdk-success-700 flex items-center justify-center mx-auto">
                                    <i class="fa-solid fa-circle-check text-lg" aria-hidden="true"></i>
                                </div>
                                <p class="text-sm font-bold text-ttdk-black">
                                    Semua indikator bertarget berjalan sesuai jalur
                                </p>
                                <p class="text-xs text-ttdk-neutral-600 max-w-md mx-auto">
                                    Tidak ada indikator prioritas yang tertinggal di bawah patokan {{ $proporsionalFormatted }} pada {{ $namaBulan }} {{ $tahun }}.
                                </p>
                            </div>
                        @else
                            <div class="divide-y divide-ttdk-neutral-100">
                                @foreach ($topGaps as $gap)
                                    @php
                                        $gapKategori = $gap['kategori'];
                                    @endphp
                                    <article class="p-5 space-y-3 hover:bg-ttdk-neutral-50/50 transition-colors">
                                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                            <div class="space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-xs font-bold text-ttdk-brand-800 tabular-nums">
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
                                            </div>
                                            <div class="sm:text-right shrink-0 tabular-nums bg-ttdk-error-50 border border-ttdk-error-200 rounded-xl px-3 py-1.5">
                                                <p class="text-sm font-extrabold text-ttdk-error-700">
                                                    Kurang {{ number_format($gap['gap_sasaran'], 0, ',', '.') }}
                                                </p>
                                                <p class="text-[11px] font-semibold text-ttdk-neutral-700">
                                                    Baru {{ $formatPersen($gap['persen_ytd']) }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-3">
                                                <p class="font-bold text-ttdk-neutral-800 mb-1">
                                                    Kendala Bulan {{ $namaBulan }}
                                                </p>
                                                <p class="text-ttdk-neutral-700 leading-relaxed">
                                                    {{ filled($gap['kendala']) ? $gap['kendala'] : 'Kendala lapangan belum dicatat.' }}
                                                </p>
                                            </div>
                                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-3">
                                                <p class="font-bold text-ttdk-neutral-800 mb-1">
                                                    Rencana Tindak Lanjut (RTL)
                                                </p>
                                                <p class="text-ttdk-neutral-700 leading-relaxed">
                                                    {{ filled($gap['rencana_tindak_lanjut']) ? $gap['rencana_tindak_lanjut'] : 'Rencana perbaikan belum dicatat.' }}
                                                </p>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Ringkasan Klaster ILP dengan Bilah Progres --}}
                <section class="xl:col-span-5 spm-surface overflow-hidden">
                    <div class="px-5 py-4 border-b border-ttdk-neutral-100">
                        <h2 class="text-base font-bold text-ttdk-black">
                            Ringkasan Klaster ILP
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Perbandingan rata-rata capaian YTD antar klaster pengampu.
                        </p>
                    </div>

                    <div class="divide-y divide-ttdk-neutral-100">
                        @foreach ($klasterSummary as $klaster)
                            @php
                                $klasterBar = $klaster['rata_rata_persen_ytd'] === null ? 0 : min(100, max(0, (float) $klaster['rata_rata_persen_ytd']));
                            @endphp
                            <article class="p-5 space-y-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-bold text-ttdk-black leading-snug">
                                            {{ $klaster['nama_klaster'] }}
                                        </h3>
                                        <p class="text-xs text-ttdk-neutral-600 mt-0.5 tabular-nums">
                                            {{ $klaster['total_indikator'] }} indikator, sisa {{ number_format($klaster['total_gap_sasaran'], 0, ',', '.') }} sasaran
                                        </p>
                                    </div>
                                    <span class="text-xl font-extrabold text-ttdk-brand-700 tabular-nums shrink-0">
                                        {{ $formatPersen($klaster['rata_rata_persen_ytd']) }}
                                    </span>
                                </div>

                                <div class="relative h-2.5 w-full rounded-full bg-ttdk-neutral-100">
                                    <div class="h-full rounded-full bg-ttdk-brand-700" style="width: {{ $klasterBar }}%"></div>
                                    <div class="absolute -top-0.75 w-0.5 h-4 bg-ttdk-black rounded-full" style="left: {{ $markerPosition }}%" aria-hidden="true"></div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-xs tabular-nums">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-success-100 px-2.5 py-0.5 font-semibold text-ttdk-success-700">
                                        <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                        <span>Tercapai: {{ $klaster['tercapai_count'] }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-warning-100 px-2.5 py-0.5 font-semibold text-ttdk-warning-700">
                                        <i class="fa-solid fa-triangle-exclamation text-[10px]" aria-hidden="true"></i>
                                        <span>Hampir: {{ $klaster['hampir_tercapai_count'] }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-error-100 px-2.5 py-0.5 font-semibold text-ttdk-error-700">
                                        <i class="fa-solid fa-circle-xmark text-[10px]" aria-hidden="true"></i>
                                        <span>Perlu Perhatian: {{ $klaster['perlu_perhatian_count'] }}</span>
                                    </span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Band 3: Visual Progress Explorer 12 Indikator per Klaster ILP --}}
            <section class="spm-surface overflow-hidden">
                <div class="px-5 py-5 border-b border-ttdk-neutral-200 bg-ttdk-neutral-50/70 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-ttdk-black">
                                Daftar Progres 12 Indikator SPM per Klaster ILP
                            </h2>
                            <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-0.5">
                                Garis hitam tegak pada setiap bilah menandai patokan bulan {{ $namaBulan }} ({{ $proporsionalFormatted }}). Klik indikator untuk melihat detail bulanan.
                            </p>
                        </div>
                        <div class="inline-flex items-center gap-2 self-start sm:self-center text-xs font-bold text-ttdk-neutral-800 bg-white border border-ttdk-neutral-200 rounded-xl px-3.5 py-2 shrink-0">
                            <span class="inline-block w-0.5 h-4 bg-ttdk-black rounded-full" aria-hidden="true"></span>
                            <span class="tabular-nums">Patokan {{ $namaBulan }}: {{ $proporsionalFormatted }}</span>
                        </div>
                    </div>

                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="relative flex-1 max-w-md">
                            <label for="dashboard_indikator_search" class="sr-only">Cari indikator atau nama penanggung jawab</label>
                            <i class="fa-solid fa-magnifying-glass text-xs text-ttdk-neutral-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                            <input
                                id="dashboard_indikator_search"
                                type="search"
                                x-model="searchQuery"
                                placeholder="Cari indikator, kode SPM, atau nama PJ..."
                                class="spm-input pl-9 py-2 text-sm"
                            >
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Saring status capaian indikator">
                            @foreach ([
                                ['key' => 'all', 'label' => 'Semua (' . $kpi['total_indikator'] . ')'],
                                ['key' => 'perlu_perhatian', 'label' => 'Perlu Perhatian (' . $kpi['perlu_perhatian_count'] . ')'],
                                ['key' => 'hampir_tercapai', 'label' => 'Hampir Tercapai (' . $kpi['hampir_tercapai_count'] . ')'],
                                ['key' => 'tercapai', 'label' => 'Tercapai (' . $kpi['tercapai_count'] . ')'],
                            ] as $chip)
                                <button
                                    type="button"
                                    @click="kategoriFilter = @js($chip['key'])"
                                    :aria-pressed="(kategoriFilter === @js($chip['key'])).toString()"
                                    :class="kategoriFilter === @js($chip['key']) ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                                    class="min-h-11 px-3.5 py-2 rounded-xl border text-xs font-bold transition-colors tabular-nums"
                                >
                                    {{ $chip['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div x-show="totalVisibleRows === 0" x-cloak class="px-6 py-12 text-center space-y-3">
                    <p class="text-sm font-bold text-ttdk-black">Tidak ada indikator yang cocok dengan filter Anda</p>
                    <p class="text-xs text-ttdk-neutral-600">Coba ubah kata kunci pencarian atau pilih kategori status lain.</p>
                    <button type="button" @click="resetFilters()" class="spm-btn-secondary text-xs">
                        Tampilkan Semua Indikator
                    </button>
                </div>

                <div x-show="totalVisibleRows > 0" class="divide-y divide-ttdk-neutral-200">
                    @foreach ($groupedIndikators as $klasterNama => $rowsInKlaster)
                        <div x-show="visibleInKlaster(@js($klasterNama)) > 0">
                            <div class="px-5 py-3 bg-ttdk-brand-subtle/40 border-b border-ttdk-neutral-100 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-sitemap text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                                    <h3 class="text-sm font-bold text-ttdk-brand-900">
                                        {{ $klasterNama }}
                                    </h3>
                                </div>
                                <span
                                    class="text-xs font-bold text-ttdk-brand-800 tabular-nums"
                                    x-text="visibleInKlaster(@js($klasterNama)) + ' indikator'"
                                >
                                    {{ $rowsInKlaster->count() }} indikator
                                </span>
                            </div>

                            <div class="divide-y divide-ttdk-neutral-100">
                                @foreach ($rowsInKlaster as $row)
                                    @php
                                        $kategori = $row['kategori'];
                                        $barColorClass = match ($kategori) {
                                            \App\Enums\Spm\KategoriCapaianSpm::Tercapai => 'bg-ttdk-brand-700',
                                            \App\Enums\Spm\KategoriCapaianSpm::HampirTercapai => 'bg-ttdk-warning-500',
                                            \App\Enums\Spm\KategoriCapaianSpm::PerluPerhatian => 'bg-ttdk-error-500',
                                            \App\Enums\Spm\KategoriCapaianSpm::BelumAdaTarget => 'bg-ttdk-neutral-300',
                                        };
                                        $rowSearchText = $row['kode'] . ' ' . $row['nama_indikator'] . ' ' . ($row['pj_nama'] ?? '') . ' ' . $klasterNama;
                                        $pjInitial = strtoupper(substr((string) ($row['pj_nama'] ?? '?'), 0, 1));
                                    @endphp
                                    <article
                                        x-show="matchesRow(@js($kategori->value), @js($rowSearchText))"
                                        class="p-4 sm:px-6 sm:py-5 hover:bg-ttdk-neutral-50/70 transition-colors"
                                    >
                                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                                            {{-- Info Indikator --}}
                                            <div class="lg:col-span-6 space-y-1.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-xs font-bold text-ttdk-brand-800 tabular-nums">
                                                        {{ $row['kode'] }}
                                                    </span>
                                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $kategori->badgeClasses() }}">
                                                        <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                                        <span>{{ $kategori->label() }}</span>
                                                    </span>
                                                    @if ($row['melebihi_target'])
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-info-100 px-2 py-0.5 text-[11px] font-bold text-ttdk-info-700">
                                                            <i class="fa-solid fa-arrow-trend-up text-[10px]" aria-hidden="true"></i>
                                                            <span>&gt; 100%</span>
                                                        </span>
                                                    @endif
                                                </div>

                                                <a
                                                    href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $row['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                                    class="block text-sm sm:text-base font-bold text-ttdk-black hover:text-ttdk-brand-700 hover:underline leading-snug"
                                                >
                                                    {{ $row['nama_indikator'] }}
                                                </a>

                                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ttdk-neutral-600">
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <span class="w-5 h-5 rounded-full bg-ttdk-brand-subtle text-ttdk-brand-800 font-bold text-[10px] inline-flex items-center justify-center shrink-0" aria-hidden="true">{{ $pjInitial }}</span>
                                                        <span>PJ: <strong class="text-ttdk-neutral-800">{{ $row['pj_nama'] ?? 'Belum ditentukan' }}</strong></span>
                                                    </span>
                                                    <span>Satuan: {{ $row['satuan_sasaran'] }}</span>
                                                    <span class="inline-flex items-center gap-1 font-semibold {{ ($row['bukti_count'] ?? 0) > 0 ? 'text-ttdk-info-700' : 'text-ttdk-neutral-600' }} tabular-nums">
                                                        <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                                        <span>{{ ($row['bukti_count'] ?? 0) > 0 ? $row['bukti_count'] . ' Bukti' : '0 Bukti' }}</span>
                                                    </span>
                                                </div>
                                            </div>

                                            {{-- Visual Progress Bar + Angka Ramah Awam --}}
                                            <div class="lg:col-span-5 space-y-2">
                                                <div class="flex items-baseline justify-between gap-2 tabular-nums">
                                                    <span class="text-lg sm:text-xl font-extrabold text-ttdk-black">
                                                        {{ $formatPersen($row['persen_ytd']) }}
                                                    </span>
                                                    <span class="text-xs font-semibold text-ttdk-neutral-700">
                                                        <strong class="text-ttdk-black">{{ number_format($row['capaian_ytd'], 0, ',', '.') }}</strong>
                                                        dari
                                                        <strong class="text-ttdk-black">{{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '—' }}</strong>
                                                    </span>
                                                </div>

                                                <div
                                                    class="relative h-3 w-full rounded-full bg-ttdk-neutral-100"
                                                    role="progressbar"
                                                    aria-valuemin="0"
                                                    aria-valuemax="100"
                                                    aria-valuenow="{{ (int) round($row['progress_bar_width']) }}"
                                                    aria-label="Progres {{ $row['kode'] }}"
                                                >
                                                    <div class="h-full rounded-full {{ $barColorClass }}" style="width: {{ $row['progress_bar_width'] }}%"></div>
                                                    <div class="absolute -top-1 w-0.5 h-5 bg-ttdk-black rounded-full" style="left: {{ $markerPosition }}%" aria-hidden="true"></div>
                                                </div>

                                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ttdk-neutral-600 tabular-nums">
                                                    <span>Bulan {{ $namaBulan }}: <strong class="text-ttdk-neutral-800">+{{ number_format($row['capaian_bulan'], 0, ',', '.') }}</strong></span>
                                                    <span>Sisa target: <strong class="text-ttdk-neutral-800">{{ $row['target_tahunan'] > 0 ? number_format($row['gap_sasaran'], 0, ',', '.') : '—' }}</strong></span>
                                                </div>
                                            </div>

                                            {{-- Tombol Detail --}}
                                            <div class="lg:col-span-1 flex lg:justify-end">
                                                <a
                                                    href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $row['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                                    class="w-full lg:w-auto min-h-11 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 text-xs font-bold text-ttdk-neutral-800 inline-flex items-center justify-center gap-1.5 transition-colors"
                                                >
                                                    <span>Detail</span>
                                                    <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
