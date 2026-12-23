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
        :class="presentationMode ? 'fixed inset-0 z-50 overflow-y-auto bg-ttdk-bg-page p-4 sm:p-8 space-y-5' : 'px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-6'"
    >
        <div x-show="!presentationMode" class="print:hidden">
            @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'visualisasi'])
        </div>

        {{-- Executive Hero Band --}}
        <section class="spm-hero space-y-5">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-white/15 print:hidden">
                <div x-show="!presentationMode" class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route("{$routePrefix}.visualisasi.index", ['tahun' => $prevMonthDate->year, 'bulan' => $prevMonthDate->month]) }}"
                        aria-label="Bulan sebelumnya"
                        class="spm-hero-control min-w-11 inline-flex items-center justify-center px-3"
                    >
                        <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                    </a>

                    <form method="GET" action="{{ route("{$routePrefix}.visualisasi.index") }}" class="flex flex-wrap items-center gap-2">
                        <label for="vis_bulan" class="sr-only">Bulan</label>
                        <select id="vis_bulan" name="bulan" class="spm-hero-select">
                            @foreach ($monthOptions as $monthNumber => $monthLabel)
                                <option value="{{ $monthNumber }}" @selected((int) $monthNumber === (int) $bulan)>{{ $monthLabel }}</option>
                            @endforeach
                        </select>

                        <label for="vis_tahun" class="sr-only">Tahun</label>
                        <select id="vis_tahun" name="tahun" class="spm-hero-select tabular-nums">
                            @foreach ($yearOptions as $yearOption)
                                <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>{{ $yearOption }}</option>
                            @endforeach
                        </select>

                        <button type="submit" class="spm-hero-control">Tampilkan</button>
                    </form>

                    <a
                        href="{{ route("{$routePrefix}.visualisasi.index", ['tahun' => $nextMonthDate->year, 'bulan' => $nextMonthDate->month]) }}"
                        aria-label="Bulan berikutnya"
                        class="spm-hero-control min-w-11 inline-flex items-center justify-center px-3"
                    >
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>

                <div x-show="!presentationMode" class="flex flex-wrap items-center gap-2">
                    <div role="group" aria-label="Pilih satuan visualisasi grafik" class="inline-flex items-center rounded-xl bg-white/10 border border-white/20 p-1">
                        <button
                            type="button"
                            @click="setDisplayMode('persen')"
                            :aria-pressed="(displayMode === 'persen').toString()"
                            :class="displayMode === 'persen' ? 'bg-white text-ttdk-brand-900' : 'text-white hover:bg-white/15'"
                            class="min-h-10 px-3 py-1.5 rounded-lg text-xs font-bold transition-colors"
                        >
                            Persentase (%)
                        </button>
                        <button
                            type="button"
                            @click="setDisplayMode('angka')"
                            :aria-pressed="(displayMode === 'angka').toString()"
                            :class="displayMode === 'angka' ? 'bg-white text-ttdk-brand-900' : 'text-white hover:bg-white/15'"
                            class="min-h-10 px-3 py-1.5 rounded-lg text-xs font-bold transition-colors"
                        >
                            Angka (Jumlah)
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="enterPresentationMode()"
                        class="min-h-11 px-4 py-2 rounded-xl bg-white text-ttdk-brand-900 hover:bg-ttdk-brand-100 text-sm font-bold inline-flex items-center gap-2 transition-colors"
                    >
                        <i class="fa-solid fa-display text-xs" aria-hidden="true"></i>
                        <span>Mode Presentasi</span>
                    </button>

                    <button type="button" onclick="window.print()" class="spm-hero-control inline-flex items-center gap-2">
                        <i class="fa-solid fa-print text-xs" aria-hidden="true"></i>
                        <span>Cetak</span>
                    </button>
                </div>

                {{-- Kontrol Slide Presentasi --}}
                <div x-show="presentationMode" x-cloak class="flex flex-wrap items-center gap-2 w-full justify-between">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="prevSlide()" class="spm-hero-control text-xs">
                            <i class="fa-solid fa-chevron-left mr-1" aria-hidden="true"></i> Sebelumnya
                        </button>
                        @foreach ([1 => '1. 12 Indikator', 2 => '2. Tren Tahunan', 3 => '3. Status & Klaster', 4 => '4. Prioritas Gap', 'all' => 'Semua'] as $slideKey => $slideLabel)
                            <button
                                type="button"
                                @click="setSlide(@js($slideKey))"
                                :aria-pressed="(activeSlide === @js($slideKey)).toString()"
                                :class="activeSlide === @js($slideKey) ? 'bg-white text-ttdk-brand-900' : 'bg-white/10 text-white hover:bg-white/20'"
                                class="min-h-11 px-3 py-1.5 rounded-xl text-xs font-bold transition-colors"
                            >
                                {{ $slideLabel }}
                            </button>
                        @endforeach
                        <button type="button" @click="nextSlide()" class="spm-hero-control text-xs">
                            Berikutnya <i class="fa-solid fa-chevron-right ml-1" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <div role="group" aria-label="Pilih satuan grafik presentasi" class="inline-flex items-center rounded-xl bg-white/10 border border-white/20 p-0.5">
                            <button type="button" @click="setDisplayMode('persen')" :aria-pressed="(displayMode === 'persen').toString()" :class="displayMode === 'persen' ? 'bg-white text-ttdk-brand-900' : 'text-white'" class="min-h-10 px-2.5 py-1 rounded-lg text-xs font-bold">%</button>
                            <button type="button" @click="setDisplayMode('angka')" :aria-pressed="(displayMode === 'angka').toString()" :class="displayMode === 'angka' ? 'bg-white text-ttdk-brand-900' : 'text-white'" class="min-h-10 px-2.5 py-1 rounded-lg text-xs font-bold">Angka</button>
                        </div>
                        <button type="button" @click="exitPresentationMode()" class="min-h-11 px-3.5 py-1.5 rounded-xl bg-ttdk-error-100 text-ttdk-error-700 text-xs font-bold hover:bg-ttdk-error-200">
                            <i class="fa-solid fa-xmark mr-1" aria-hidden="true"></i> Keluar
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-end">
                <div class="lg:col-span-5 space-y-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-0.5 text-xs font-bold {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                        <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Visualisasi Data SPM: {{ $namaBulan }} {{ $tahun }}
                    </h1>
                    <p class="text-sm text-ttdk-brand-100">
                        Grafik siap paparan rapat bulanan. Setiap grafik bisa diunduh sebagai gambar PNG.
                    </p>
                </div>

                <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-4 gap-2.5 tabular-nums">
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Rata-rata YTD</p>
                        <p class="text-2xl font-extrabold text-white mt-0.5">{{ $avgPersen }}</p>
                        <p class="text-[11px] text-ttdk-brand-100 mt-0.5">Patokan {{ number_format($kpi['target_proporsional_persen'], 1, ',', '.') }}%</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Sesuai Target</p>
                        <p class="text-2xl font-extrabold text-white mt-0.5">{{ $kpi['tercapai_count'] }}/{{ $kpi['total_indikator'] }}</p>
                        <p class="text-[11px] text-ttdk-brand-100 mt-0.5">Hampir: {{ $kpi['hampir_tercapai_count'] }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Perlu Perhatian</p>
                        <p class="text-2xl font-extrabold text-white mt-0.5">{{ $kpi['perlu_perhatian_count'] }}</p>
                        <p class="text-[11px] text-ttdk-brand-100 mt-0.5">Tanpa target: {{ $kpi['indikator_belum_ada_target'] }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Dilayani YTD</p>
                        <p class="text-2xl font-extrabold text-white mt-0.5">{{ number_format($kpi['total_capaian_ytd'], 0, ',', '.') }}</p>
                        <p class="text-[11px] text-ttdk-brand-100 mt-0.5">Sasaran {{ number_format($kpi['total_sasaran'], 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Tab Fokus Grafik (Memudahkan Navigasi Tanpa Scroll Panjang) --}}
        <div x-show="!presentationMode" class="spm-surface p-2 flex flex-wrap items-center gap-1.5 print:hidden" role="group" aria-label="Pilih grafik yang ditampilkan">
            @foreach (['all' => 'Semua Grafik', 1 => '1. 12 Indikator', 2 => '2. Tren Tahunan', 3 => '3. Status & Klaster', 4 => '4. Prioritas Gap'] as $tabKey => $tabLabel)
                <button
                    type="button"
                    @click="setSlide(@js($tabKey))"
                    :aria-pressed="(activeSlide === @js($tabKey)).toString()"
                    :class="activeSlide === @js($tabKey) ? 'bg-ttdk-brand-800 text-white' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50'"
                    class="min-h-11 px-3.5 py-2 rounded-xl text-xs font-bold transition-colors"
                >
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>

        <div x-show="!presentationMode">
            @include('components.flash-alerts')
        </div>

        {{-- Slide 1 --}}
        <section x-show="isSlideVisible(1)" class="spm-surface overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black" x-text="displayMode === 'angka' ? '1. Jumlah Dilayani YTD vs Target Sasaran 12 Indikator SPM' : '1. Capaian YTD 12 Indikator SPM vs Patokan Proporsional'">
                        1. Capaian YTD 12 Indikator SPM vs Patokan Proporsional
                    </h2>
                    <p x-show="displayMode === 'persen'" class="text-xs text-ttdk-neutral-600 mt-0.5">Garis hitam putus-putus menandai patokan wajar bulan {{ $namaBulan }} ({{ number_format($kpi['target_proporsional_persen'], 1, ',', '.') }}%).</p>
                    <p x-show="displayMode === 'angka'" x-cloak class="text-xs text-ttdk-neutral-600 mt-0.5">Perbandingan jumlah sasaran yang sudah dilayani (Jan s.d. {{ $namaBulan }}) terhadap target setahun {{ $tahun }}.</p>
                </div>
                <button type="button" @click="exportChart('indikator', 'spm-12-indikator-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')" class="min-h-11 px-3.5 py-2 rounded-xl border border-ttdk-brand-700 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-800 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 shrink-0 print:hidden">
                    <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                    <span>Unduh PNG</span>
                </button>
            </div>
            <div class="p-4 sm:p-6">
                @if (empty($visualisasi['indikator_chart']['labels']))
                    <div class="py-10 text-center text-sm text-ttdk-neutral-600">Belum ada indikator SPM aktif untuk divisualisasikan.</div>
                @else
                    <div class="relative w-full h-[460px]">
                        <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card"><x-skeleton.chart type="horizontal-bar" height="h-[460px]" /></div>
                        <canvas x-ref="indikatorCanvas" role="img" aria-label="Grafik batang horizontal capaian 12 indikator SPM"></canvas>
                    </div>
                @endif
            </div>
        </section>

        {{-- Slide 2 --}}
        <section x-show="isSlideVisible(2)" class="spm-surface overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/70 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black" x-text="displayMode === 'angka' ? '2. Tren Jumlah Dilayani Kumulatif (Jan-Des {{ $tahun }}) vs Target Linier' : '2. Tren Kumulatif Bulanan (Jan-Des {{ $tahun }}) vs Garis Target Linier'">
                        2. Tren Kumulatif Bulanan (Jan-Des {{ $tahun }}) vs Garis Target Linier
                    </h2>
                    <p x-show="displayMode === 'persen'" class="text-xs text-ttdk-neutral-600 mt-0.5">Bandingkan laju capaian bulanan Puskesmas atau pilih satu indikator tertentu.</p>
                    <p x-show="displayMode === 'angka'" x-cloak class="text-xs text-ttdk-neutral-600 mt-0.5">Bandingkan akumulasi jumlah sasaran yang dilayani setiap bulan terhadap target linier {{ $tahun }}.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 print:hidden">
                    <label for="trend_indikator_select" class="sr-only">Pilih indikator tren</label>
                    <select id="trend_indikator_select" x-model="selectedTrendIndikator" @change="updateTrendChart()" class="spm-select max-w-xs text-xs">
                        <option value="all" x-text="displayMode === 'angka' ? 'Total Semua Indikator' : 'Rata-rata Semua Indikator Bertarget'">Rata-rata Semua Indikator Bertarget</option>
                        @foreach ($visualisasi['trend_chart']['indikator_options'] as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                    <button type="button" @click="exportChart('trend', 'spm-tren-tahunan-{{ $tahun }}')" class="min-h-11 px-3.5 py-2 rounded-xl border border-ttdk-brand-700 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-800 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 shrink-0">
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                </div>
            </div>
            <div class="p-4 sm:p-6">
                <div class="relative w-full h-[340px]">
                    <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card"><x-skeleton.chart type="bar" height="h-[340px]" /></div>
                    <canvas x-ref="trendCanvas" role="img" aria-label="Grafik garis tren kumulatif bulanan SPM"></canvas>
                </div>
            </div>
        </section>

        {{-- Slide 3 --}}
        <div x-show="isSlideVisible(3)" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <section class="lg:col-span-5 spm-surface overflow-hidden">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/70 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">3A. Distribusi Status Indikator</h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">Sebaran status capaian bulan {{ $namaBulan }}.</p>
                    </div>
                    <button type="button" @click="exportChart('status', 'spm-distribusi-status-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')" class="min-h-11 px-3 py-1.5 rounded-xl border border-ttdk-brand-700 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-800 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5 shrink-0 print:hidden">
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                </div>
                <div class="p-4 sm:p-6">
                    <div class="relative w-full h-[300px]">
                        <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card"><x-skeleton.chart type="donut" height="h-[300px]" /></div>
                        <canvas x-ref="statusCanvas" role="img" aria-label="Grafik donat distribusi status indikator SPM"></canvas>
                    </div>
                </div>
            </section>

            <section class="lg:col-span-7 spm-surface overflow-hidden">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/70 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black" x-text="displayMode === 'angka' ? '3B. Perbandingan Jumlah Dilayani Antar Klaster ILP' : '3B. Perbandingan Capaian Antar Klaster ILP'">3B. Perbandingan Capaian Antar Klaster ILP</h2>
                        <p x-show="displayMode === 'persen'" class="text-xs text-ttdk-neutral-600 mt-0.5">Rata-rata persentase YTD tiap klaster pengampu.</p>
                        <p x-show="displayMode === 'angka'" x-cloak class="text-xs text-ttdk-neutral-600 mt-0.5">Total jumlah dilayani YTD dibandingkan total sasaran tahunan tiap klaster.</p>
                    </div>
                    <button type="button" @click="exportChart('klaster', 'spm-klaster-ilp-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')" class="min-h-11 px-3 py-1.5 rounded-xl border border-ttdk-brand-700 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-800 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5 shrink-0 print:hidden">
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                </div>
                <div class="p-4 sm:p-6">
                    @if (empty($visualisasi['klaster_chart']['labels']))
                        <div class="py-10 text-center text-sm text-ttdk-neutral-600">Belum ada klaster ILP aktif untuk dibandingkan.</div>
                    @else
                        <div class="relative w-full h-[300px]">
                            <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card"><x-skeleton.chart type="bar" height="h-[300px]" /></div>
                            <canvas x-ref="klasterCanvas" role="img" aria-label="Grafik batang capaian antar Klaster ILP"></canvas>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Slide 4 --}}
        <section x-show="isSlideVisible(4)" class="spm-surface overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black">4. Prioritas Sisa Sasaran (Gap) &amp; Tindak Lanjut</h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">Jumlah sasaran yang masih perlu dilayani hingga akhir tahun {{ $tahun }}.</p>
                </div>
                @if (! empty($visualisasi['gap_chart']['labels']))
                    <button type="button" @click="exportChart('gap', 'spm-prioritas-gap-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')" class="min-h-11 px-3.5 py-2 rounded-xl border border-ttdk-brand-700 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-800 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 shrink-0 print:hidden">
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                @endif
            </div>
            <div class="p-4 sm:p-6">
                @if (empty($visualisasi['gap_chart']['labels']))
                    <div class="py-10 text-center space-y-2">
                        <div class="w-12 h-12 rounded-2xl bg-ttdk-success-100 text-ttdk-success-700 flex items-center justify-center mx-auto"><i class="fa-solid fa-circle-check text-lg" aria-hidden="true"></i></div>
                        <p class="text-sm font-bold text-ttdk-black">Tidak ada sisa gap sasaran pada periode ini</p>
                        <p class="text-xs text-ttdk-neutral-600">Seluruh indikator bertarget telah mencapai 100% sasaran tahunan atau target tahun {{ $tahun }} belum diisi.</p>
                    </div>
                @else
                    <div class="relative w-full h-[340px]">
                        <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card"><x-skeleton.chart type="horizontal-bar" height="h-[340px]" /></div>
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
