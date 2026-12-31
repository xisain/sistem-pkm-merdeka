@extends('layouts.app')

@section('title', "Visualisasi Data SPM {$monthOptions[$bulan]} {$tahun} - PKM Merdeka")
@section('skeleton', 'chart')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $namaBulan = $monthOptions[$bulan] ?? (string) $bulan;
        $isLocked = $periode?->isLocked() ?? false;
        $prevMonthDate = \Illuminate\Support\Carbon::create((int) $tahun, (int) $bulan, 1)->subMonth();
        $nextMonthDate = \Illuminate\Support\Carbon::create((int) $tahun, (int) $bulan, 1)->addMonth();
        $avgPersen = $kpi['rata_rata_persen_ytd'] === null
            ? 'Belum ada target'
            : rtrim(rtrim(number_format((float) $kpi['rata_rata_persen_ytd'], 2, ',', '.'), '0'), ',') . '%';

        $chartPayload = [
            'indikator_chart' => $visualisasi['indikator_chart'],
            'trend_chart' => $visualisasi['trend_chart'],
            'status_donut' => $visualisasi['status_donut'],
            'klaster_chart' => $visualisasi['klaster_chart'],
            'gap_chart' => $visualisasi['gap_chart'],
        ];
    @endphp

    <div
        x-ref="presentationRoot"
        x-data="spmVisualisasi(@js($chartPayload))"
        @keydown.escape.window="if (presentationMode) exitPresentationMode()"
        @keydown.arrow-right.window="nextSlide()"
        @keydown.arrow-left.window="prevSlide()"
        :class="presentationMode ? 'fixed inset-0 z-50 flex flex-col gap-5 overflow-y-auto bg-ttdk-bg-page p-4 font-sans text-ttdk-text-primary sm:p-8' : 'flex flex-col gap-6 px-2 py-4 font-sans text-ttdk-text-primary sm:px-4'"
    >
        <div x-show="!presentationMode" class="print:hidden">
            @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'visualisasi'])
        </div>

        <div x-show="!presentationMode">
            @include('components.flash-alerts')
        </div>

        {{-- Header & Kontrol Visualisasi (SATUSEHAT Card Surface) --}}
        <header class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-ttdk-24 leading-ttdk-heading font-extrabold tracking-tight text-ttdk-text-primary">
                            Visualisasi Data SPM: {{ $namaBulan }} {{ $tahun }}
                        </h1>
                        <span
                            class="inline-flex items-center rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1 text-ttdk-12 font-semibold text-ttdk-brand-700 tabular-nums">
                            {{ $namaBulan }} {{ $tahun }}
                        </span>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-ttdk-full border px-3 py-1 text-ttdk-12 font-semibold {{ $isLocked ? 'border-ttdk-warning-200 bg-ttdk-warning-100 text-ttdk-text-warning-strong' : 'border-ttdk-success-200 bg-ttdk-success-100 text-ttdk-text-success-strong' }}">
                            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                            <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                        </span>
                    </div>
                    <p class="mt-1 text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                        Grafik siap paparan rapat bulanan. Setiap grafik dapat diunduh sebagai gambar PNG.
                    </p>
                </div>

                <div x-show="!presentationMode" class="flex flex-wrap items-center gap-2 print:hidden">
                    <div role="group" aria-label="Pilih satuan visualisasi grafik" class="inline-flex items-center rounded-ttdk-full border border-ttdk-stroke-subtle bg-ttdk-bg-page p-1">
                        <button
                            type="button"
                            @click="setDisplayMode('persen')"
                            :aria-pressed="(displayMode === 'persen').toString()"
                            :class="displayMode === 'persen' ? 'border-ttdk-brand-700 bg-ttdk-brand-700 text-white shadow-ttdk-xs' : 'border-transparent text-ttdk-text-secondary hover:text-ttdk-brand-700'"
                            class="min-h-11 rounded-ttdk-full border px-3.5 py-1.5 text-ttdk-12 font-semibold transition-colors"
                        >
                            Persentase (%)
                        </button>
                        <button
                            type="button"
                            @click="setDisplayMode('angka')"
                            :aria-pressed="(displayMode === 'angka').toString()"
                            :class="displayMode === 'angka' ? 'border-ttdk-brand-700 bg-ttdk-brand-700 text-white shadow-ttdk-xs' : 'border-transparent text-ttdk-text-secondary hover:text-ttdk-brand-700'"
                            class="min-h-11 rounded-ttdk-full border px-3.5 py-1.5 text-ttdk-12 font-semibold transition-colors"
                        >
                            Angka (Jumlah)
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="enterPresentationMode()"
                        class="spm-btn-primary text-ttdk-14"
                    >
                        <i class="fa-solid fa-display text-xs" aria-hidden="true"></i>
                        <span>Mode Presentasi</span>
                    </button>

                    <button type="button" onclick="window.print()" class="spm-btn-secondary text-ttdk-14">
                        <i class="fa-solid fa-print text-xs" aria-hidden="true"></i>
                        <span>Cetak</span>
                    </button>
                </div>
            </div>

            <div x-show="!presentationMode" class="mt-5 flex flex-wrap items-center gap-2 border-t border-ttdk-stroke-subtle pt-4 print:hidden">
                <a
                    href="{{ route("{$routePrefix}.visualisasi.index", ['tahun' => $prevMonthDate->year, 'bulan' => $prevMonthDate->month]) }}"
                    aria-label="Bulan sebelumnya"
                    class="spm-btn-secondary min-w-11 px-3"
                >
                    <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                </a>

                <form method="GET" action="{{ route("{$routePrefix}.visualisasi.index") }}" class="flex flex-wrap items-center gap-2">
                    <label for="vis_bulan" class="sr-only">Bulan</label>
                    <select id="vis_bulan" name="bulan" class="spm-select">
                        @foreach ($monthOptions as $monthNumber => $monthLabel)
                            <option value="{{ $monthNumber }}" @selected((int) $monthNumber === (int) $bulan)>{{ $monthLabel }}</option>
                        @endforeach
                    </select>

                    <label for="vis_tahun" class="sr-only">Tahun</label>
                    <select id="vis_tahun" name="tahun" class="spm-select tabular-nums">
                        @foreach ($yearOptions as $yearOption)
                            <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>{{ $yearOption }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="spm-btn-secondary text-ttdk-14">Tampilkan</button>
                </form>

                <a
                    href="{{ route("{$routePrefix}.visualisasi.index", ['tahun' => $nextMonthDate->year, 'bulan' => $nextMonthDate->month]) }}"
                    aria-label="Bulan berikutnya"
                    class="spm-btn-secondary min-w-11 px-3"
                >
                    <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                </a>
            </div>

            {{-- Kontrol Slide Presentasi --}}
            <div x-show="presentationMode" x-cloak class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-ttdk-stroke-subtle pt-4 print:hidden">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="prevSlide()" class="spm-btn-secondary text-ttdk-12">
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                        <span>Sebelumnya</span>
                    </button>
                    @foreach ([1 => '1. 12 Indikator', 2 => '2. Tren Tahunan', 3 => '3. Status & Klaster', 4 => '4. Prioritas Gap', 'all' => 'Semua'] as $slideKey => $slideLabel)
                        <button
                            type="button"
                            @click="setSlide(@js($slideKey))"
                            :aria-pressed="(activeSlide === @js($slideKey)).toString()"
                            :class="activeSlide === @js($slideKey) ? 'border-ttdk-brand-700 bg-ttdk-brand-700 text-white' : 'border-ttdk-stroke-divider bg-ttdk-bg-card text-ttdk-text-secondary hover:border-ttdk-brand-700 hover:text-ttdk-brand-700'"
                            class="min-h-11 rounded-ttdk-full border px-4 py-2 text-ttdk-12 font-semibold transition-colors"
                        >
                            {{ $slideLabel }}
                        </button>
                    @endforeach
                    <button type="button" @click="nextSlide()" class="spm-btn-secondary text-ttdk-12">
                        <span>Berikutnya</span>
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <div role="group" aria-label="Pilih satuan grafik presentasi" class="inline-flex items-center rounded-ttdk-full border border-ttdk-stroke-subtle bg-ttdk-bg-page p-1">
                        <button
                            type="button"
                            @click="setDisplayMode('persen')"
                            :aria-pressed="(displayMode === 'persen').toString()"
                            :class="displayMode === 'persen' ? 'border-ttdk-brand-700 bg-ttdk-brand-700 text-white' : 'border-transparent text-ttdk-text-secondary hover:text-ttdk-brand-700'"
                            class="min-h-11 rounded-ttdk-full border px-3.5 py-1 text-ttdk-12 font-semibold transition-colors"
                        >
                            %
                        </button>
                        <button
                            type="button"
                            @click="setDisplayMode('angka')"
                            :aria-pressed="(displayMode === 'angka').toString()"
                            :class="displayMode === 'angka' ? 'border-ttdk-brand-700 bg-ttdk-brand-700 text-white' : 'border-transparent text-ttdk-text-secondary hover:text-ttdk-brand-700'"
                            class="min-h-11 rounded-ttdk-full border px-3.5 py-1 text-ttdk-12 font-semibold transition-colors"
                        >
                            Angka
                        </button>
                    </div>
                    <button
                        type="button"
                        @click="exitPresentationMode()"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-ttdk-full border border-ttdk-error-200 bg-ttdk-error-100 px-4 py-2 text-ttdk-12 font-semibold text-ttdk-text-error transition-colors hover:bg-ttdk-error-200"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Keluar</span>
                    </button>
                </div>
            </div>
        </header>

        {{-- Ringkasan KPI (4 Kartu SATUSEHAT) --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan KPI Visualisasi SPM">
            <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                    Rata-rata YTD
                </p>
                <p class="mt-2 leading-ttdk-heading font-extrabold tabular-nums {{ $kpi['rata_rata_persen_ytd'] === null ? 'text-ttdk-20 text-ttdk-text-secondary' : 'text-ttdk-32 text-ttdk-brand-700' }}">
                    {{ $avgPersen }}
                </p>
                <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                    Patokan <strong class="text-ttdk-text-primary">{{ number_format($kpi['target_proporsional_persen'], 1, ',', '.') }}%</strong>
                </p>
            </article>

            <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                    Sesuai Target
                </p>
                <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-success-strong tabular-nums">
                    {{ $kpi['tercapai_count'] }}
                    <span class="text-ttdk-16 font-semibold text-ttdk-text-disabled">/ {{ $kpi['total_indikator'] }}</span>
                </p>
                <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                    Hampir: <strong class="text-ttdk-text-primary">{{ $kpi['hampir_tercapai_count'] }}</strong>
                </p>
            </article>

            <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                    Perlu Perhatian
                </p>
                <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold tabular-nums {{ $kpi['perlu_perhatian_count'] > 0 ? 'text-ttdk-text-error' : 'text-ttdk-text-primary' }}">
                    {{ $kpi['perlu_perhatian_count'] }}
                </p>
                <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                    Tanpa target: <strong class="text-ttdk-text-primary">{{ $kpi['indikator_belum_ada_target'] }}</strong>
                </p>
            </article>

            <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                    Dilayani YTD
                </p>
                <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-primary tabular-nums">
                    {{ number_format($kpi['total_capaian_ytd'], 0, ',', '.') }}
                </p>
                <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                    Sasaran <strong class="text-ttdk-text-primary">{{ number_format($kpi['total_sasaran'], 0, ',', '.') }}</strong>
                </p>
            </article>
        </section>

        {{-- Tab Fokus Grafik (Memudahkan Navigasi Tanpa Scroll Panjang) --}}
        <div
            x-show="!presentationMode"
            class="flex flex-wrap items-center gap-2 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-3 shadow-ttdk-sm print:hidden"
            role="group"
            aria-label="Pilih grafik yang ditampilkan"
        >
            @foreach (['all' => 'Semua Grafik', 1 => '1. 12 Indikator', 2 => '2. Tren Tahunan', 3 => '3. Status & Klaster', 4 => '4. Prioritas Gap'] as $tabKey => $tabLabel)
                <button
                    type="button"
                    @click="setSlide(@js($tabKey))"
                    :aria-pressed="(activeSlide === @js($tabKey)).toString()"
                    :class="activeSlide === @js($tabKey) ? 'border-ttdk-brand-700 bg-ttdk-brand-700 text-white' : 'border-ttdk-stroke-divider bg-ttdk-bg-card text-ttdk-text-secondary hover:border-ttdk-brand-700 hover:text-ttdk-brand-700'"
                    class="min-h-11 rounded-ttdk-full border px-4 py-2 text-ttdk-12 font-semibold transition-colors"
                >
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>

        {{-- Slide 1 --}}
        <section x-show="isSlideVisible(1)" class="overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-sm">
            <div class="flex flex-col justify-between gap-3 border-b border-ttdk-stroke-subtle px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary" x-text="displayMode === 'angka' ? '1. Jumlah Dilayani YTD vs Target Sasaran 12 Indikator SPM' : '1. Capaian YTD 12 Indikator SPM vs Patokan Proporsional'">
                        1. Capaian YTD 12 Indikator SPM vs Patokan Proporsional
                    </h2>
                    <p x-show="displayMode === 'persen'" class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                        Garis hitam putus-putus menandai patokan wajar bulan {{ $namaBulan }} ({{ number_format($kpi['target_proporsional_persen'], 1, ',', '.') }}%).
                    </p>
                    <p x-show="displayMode === 'angka'" x-cloak class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                        Perbandingan jumlah sasaran yang sudah dilayani (Jan s.d. {{ $namaBulan }}) terhadap target setahun {{ $tahun }}.
                    </p>
                </div>
                <button type="button" @click="exportChart('indikator', 'spm-12-indikator-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')" class="spm-btn-subtle shrink-0 text-ttdk-12 print:hidden">
                    <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                    <span>Unduh PNG</span>
                </button>
            </div>
            <div class="p-ttdk-md sm:p-ttdk-lg">
                @if (empty($visualisasi['indikator_chart']['labels']))
                    <div class="py-10 text-center text-ttdk-14 text-ttdk-text-secondary">
                        Belum ada indikator SPM aktif untuk divisualisasikan.
                    </div>
                @else
                    <div class="relative h-[460px] w-full">
                        <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card">
                            <x-skeleton.chart type="horizontal-bar" height="h-[460px]" />
                        </div>
                        <canvas x-ref="indikatorCanvas" role="img" aria-label="Grafik batang horizontal capaian 12 indikator SPM"></canvas>
                    </div>
                @endif
            </div>
        </section>

        {{-- Slide 2 --}}
        <section x-show="isSlideVisible(2)" class="overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-sm">
            <div class="flex flex-col justify-between gap-3 border-b border-ttdk-stroke-subtle px-5 py-4 lg:flex-row lg:items-center sm:px-6">
                <div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary" x-text="displayMode === 'angka' ? '2. Tren Jumlah Dilayani Kumulatif (Jan-Des {{ $tahun }}) vs Target Linier' : '2. Tren Kumulatif Bulanan (Jan-Des {{ $tahun }}) vs Garis Target Linier'">
                        2. Tren Kumulatif Bulanan (Jan-Des {{ $tahun }}) vs Garis Target Linier
                    </h2>
                    <p x-show="displayMode === 'persen'" class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                        Bandingkan laju capaian bulanan Puskesmas atau pilih satu indikator tertentu.
                    </p>
                    <p x-show="displayMode === 'angka'" x-cloak class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                        Bandingkan akumulasi jumlah sasaran yang dilayani setiap bulan terhadap target linier {{ $tahun }}.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 print:hidden">
                    <label for="trend_indikator_select" class="sr-only">Pilih indikator tren</label>
                    <select id="trend_indikator_select" x-model="selectedTrendIndikator" @change="updateTrendChart()" class="spm-select max-w-xs text-ttdk-12">
                        <option value="all" x-text="displayMode === 'angka' ? 'Total Semua Indikator' : 'Rata-rata Semua Indikator Bertarget'">Rata-rata Semua Indikator Bertarget</option>
                        @foreach ($visualisasi['trend_chart']['indikator_options'] as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                    <button type="button" @click="exportChart('trend', 'spm-tren-tahunan-{{ $tahun }}')" class="spm-btn-subtle shrink-0 text-ttdk-12">
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                </div>
            </div>
            <div class="p-ttdk-md sm:p-ttdk-lg">
                <div class="relative h-[340px] w-full">
                    <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card">
                        <x-skeleton.chart type="bar" height="h-[340px]" />
                    </div>
                    <canvas x-ref="trendCanvas" role="img" aria-label="Grafik garis tren kumulatif bulanan SPM"></canvas>
                </div>
            </div>
        </section>

        {{-- Slide 3 --}}
        <div x-show="isSlideVisible(3)" class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <section class="overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-sm lg:col-span-5">
                <div class="flex items-center justify-between gap-2 border-b border-ttdk-stroke-subtle px-5 py-4 sm:px-6">
                    <div>
                        <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                            3A. Distribusi Status Indikator
                        </h2>
                        <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                            Sebaran status capaian bulan {{ $namaBulan }}.
                        </p>
                    </div>
                    <button type="button" @click="exportChart('status', 'spm-distribusi-status-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')" class="spm-btn-subtle shrink-0 text-ttdk-12 print:hidden">
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                </div>
                <div class="p-ttdk-md sm:p-ttdk-lg">
                    <div class="relative h-[300px] w-full">
                        <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card">
                            <x-skeleton.chart type="donut" height="h-[300px]" />
                        </div>
                        <canvas x-ref="statusCanvas" role="img" aria-label="Grafik donat distribusi status indikator SPM"></canvas>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-sm lg:col-span-7">
                <div class="flex items-center justify-between gap-2 border-b border-ttdk-stroke-subtle px-5 py-4 sm:px-6">
                    <div>
                        <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary" x-text="displayMode === 'angka' ? '3B. Perbandingan Jumlah Dilayani Antar Klaster ILP' : '3B. Perbandingan Capaian Antar Klaster ILP'">
                            3B. Perbandingan Capaian Antar Klaster ILP
                        </h2>
                        <p x-show="displayMode === 'persen'" class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                            Rata-rata persentase YTD tiap klaster pengampu.
                        </p>
                        <p x-show="displayMode === 'angka'" x-cloak class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                            Total jumlah dilayani YTD dibandingkan total sasaran tahunan tiap klaster.
                        </p>
                    </div>
                    <button type="button" @click="exportChart('klaster', 'spm-klaster-ilp-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')" class="spm-btn-subtle shrink-0 text-ttdk-12 print:hidden">
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                </div>
                <div class="p-ttdk-md sm:p-ttdk-lg">
                    @if (empty($visualisasi['klaster_chart']['labels']))
                        <div class="py-10 text-center text-ttdk-14 text-ttdk-text-secondary">
                            Belum ada klaster ILP aktif untuk dibandingkan.
                        </div>
                    @else
                        <div class="relative h-[300px] w-full">
                            <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card">
                                <x-skeleton.chart type="bar" height="h-[300px]" />
                            </div>
                            <canvas x-ref="klasterCanvas" role="img" aria-label="Grafik batang capaian antar Klaster ILP"></canvas>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Slide 4 --}}
        <section x-show="isSlideVisible(4)" class="overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-sm">
            <div class="flex flex-col justify-between gap-3 border-b border-ttdk-stroke-subtle px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                        4. Prioritas Sisa Sasaran (Gap) &amp; Tindak Lanjut
                    </h2>
                    <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                        Jumlah sasaran yang masih perlu dilayani hingga akhir tahun {{ $tahun }}.
                    </p>
                </div>
                @if (! empty($visualisasi['gap_chart']['labels']))
                    <button type="button" @click="exportChart('gap', 'spm-prioritas-gap-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')" class="spm-btn-subtle shrink-0 text-ttdk-12 print:hidden">
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                @endif
            </div>
            <div class="p-ttdk-md sm:p-ttdk-lg">
                @if (empty($visualisasi['gap_chart']['labels']))
                    <div class="flex flex-col items-center gap-2 py-10 text-center">
                        <div class="flex h-12 w-12 items-center justify-center rounded-ttdk-md bg-ttdk-success-100 text-ttdk-text-success-strong">
                            <i class="fa-solid fa-circle-check text-lg" aria-hidden="true"></i>
                        </div>
                        <p class="text-ttdk-14 font-bold text-ttdk-text-primary">
                            Tidak ada sisa gap sasaran pada periode ini
                        </p>
                        <p class="text-ttdk-12 text-ttdk-text-secondary">
                            Seluruh indikator bertarget telah mencapai 100% sasaran tahunan atau target tahun {{ $tahun }} belum diisi.
                        </p>
                    </div>
                @else
                    <div class="relative h-[340px] w-full">
                        <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card">
                            <x-skeleton.chart type="horizontal-bar" height="h-[340px]" />
                        </div>
                        <canvas x-ref="gapCanvas" role="img" aria-label="Grafik prioritas gap sasaran indikator SPM"></canvas>
                    </div>
                @endif
            </div>
        </section>

        {{-- Ringkasan Data Aksesibel untuk Pembaca Layar --}}
        <section aria-label="Ringkasan data grafik SPM" class="sr-only">
            <h2>Ringkasan Data Visualisasi SPM {{ $namaBulan }} {{ $tahun }}</h2>
            @if (! empty($visualisasi['indikator_chart']['labels']))
                <table>
                    <caption>Capaian 12 Indikator SPM</caption>
                    <thead><tr><th scope="col">Indikator</th><th scope="col">Capaian Persentase</th><th scope="col">Jumlah Dilayani</th><th scope="col">Target Tahunan</th></tr></thead>
                    <tbody>
                        @foreach ($visualisasi['indikator_chart']['labels'] as $idx => $label)
                            <tr>
                                <td>{{ $visualisasi['indikator_chart']['full_labels'][$idx] ?? $label }}</td>
                                <td>{{ $visualisasi['indikator_chart']['values'][$idx] ?? 0 }}%</td>
                                <td>{{ $visualisasi['indikator_chart']['capaian_ytd'][$idx] ?? 0 }}</td>
                                <td>{{ $visualisasi['indikator_chart']['target_tahunan'][$idx] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    @vite(['resources/js/spm-charts.js'])
@endpush
