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
        $avgPersen = $kpi['rata_rata_persen_ytd'] === null
            ? '—'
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
        :class="presentationMode ? 'fixed inset-0 z-50 overflow-y-auto bg-ttdk-bg-page p-4 sm:p-8 space-y-5' : 'px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5'"
    >
        {{-- Header & Kontrol Presentasi --}}
        <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                        <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Visualisasi Data SPM — {{ $namaBulan }} {{ $tahun }}
                </h1>
            </div>

            <div class="flex flex-wrap items-end gap-2.5 print:hidden">
                <form
                    x-show="!presentationMode"
                    method="GET"
                    action="{{ route("{$routePrefix}.visualisasi.index") }}"
                    class="flex flex-wrap items-end gap-2.5"
                >
                    <div class="flex flex-col gap-1">
                        <label for="vis_bulan" class="text-xs font-semibold text-ttdk-neutral-700">Bulan</label>
                        <select
                            id="vis_bulan"
                            name="bulan"
                            class="min-h-11 sm:min-h-10 px-3 py-2 text-sm font-semibold border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 cursor-pointer"
                        >
                            @foreach ($monthOptions as $monthNumber => $monthLabel)
                                <option value="{{ $monthNumber }}" @selected((int) $monthNumber === (int) $bulan)>
                                    {{ $monthLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="vis_tahun" class="text-xs font-semibold text-ttdk-neutral-700">Tahun</label>
                        <select
                            id="vis_tahun"
                            name="tahun"
                            class="min-h-11 sm:min-h-10 px-3 py-2 text-sm font-semibold border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black tabular-nums focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 cursor-pointer"
                        >
                            @foreach ($yearOptions as $yearOption)
                                <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>
                                    {{ $yearOption }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button
                        type="submit"
                        class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors cursor-pointer"
                    >
                        Tampilkan
                    </button>
                </form>

                <div
                    x-show="!presentationMode"
                    class="flex flex-col gap-1"
                >
                    <span class="text-xs font-semibold text-ttdk-neutral-700">Satuan Grafik</span>
                    <div
                        role="group"
                        aria-label="Pilih satuan visualisasi grafik"
                        class="inline-flex items-center rounded-xl border border-ttdk-neutral-200 bg-white p-1"
                    >
                        <button
                            type="button"
                            @click="setDisplayMode('persen')"
                            :aria-pressed="displayMode === 'persen'"
                            :class="displayMode === 'persen' ? 'bg-ttdk-brand-700 text-white shadow-xs' : 'text-ttdk-neutral-700 hover:bg-ttdk-neutral-100'"
                            class="min-h-11 sm:min-h-9 px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer"
                        >
                            Persentase (%)
                        </button>
                        <button
                            type="button"
                            @click="setDisplayMode('angka')"
                            :aria-pressed="displayMode === 'angka'"
                            :class="displayMode === 'angka' ? 'bg-ttdk-brand-700 text-white shadow-xs' : 'text-ttdk-neutral-700 hover:bg-ttdk-neutral-100'"
                            class="min-h-11 sm:min-h-9 px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer"
                        >
                            Angka (Jumlah)
                        </button>
                    </div>
                </div>

                <button
                    type="button"
                    x-show="!presentationMode"
                    @click="enterPresentationMode()"
                    class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 cursor-pointer"
                >
                    <i class="fa-solid fa-display text-xs" aria-hidden="true"></i>
                    <span>Mode Presentasi</span>
                </button>

                <button
                    type="button"
                    x-show="!presentationMode"
                    onclick="window.print()"
                    class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 inline-flex items-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 cursor-pointer"
                >
                    <i class="fa-solid fa-print text-xs" aria-hidden="true"></i>
                    <span>Cetak</span>
                </button>

                {{-- Kontrol Slide saat Mode Presentasi --}}
                <div
                    x-show="presentationMode"
                    x-cloak
                    class="flex flex-wrap items-center gap-2 bg-white border border-ttdk-neutral-200 rounded-xl p-1.5 shadow-ttdk-sm"
                >
                    <button
                        type="button"
                        @click="prevSlide()"
                        class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg text-xs font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-100 cursor-pointer"
                    >
                        <i class="fa-solid fa-chevron-left mr-1" aria-hidden="true"></i>
                        Sebelumnya
                    </button>

                    @foreach ([1 => '1. 12 Indikator', 2 => '2. Tren Tahunan', 3 => '3. Status & Klaster', 4 => '4. Prioritas Gap', 'all' => 'Semua'] as $slideKey => $slideLabel)
                        <button
                            type="button"
                            @click="setSlide(@js($slideKey))"
                            :aria-pressed="activeSlide === @js($slideKey)"
                            :class="activeSlide === @js($slideKey) ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700 hover:bg-ttdk-neutral-100'"
                            class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                        >
                            {{ $slideLabel }}
                        </button>
                    @endforeach

                    <button
                        type="button"
                        @click="nextSlide()"
                        class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg text-xs font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-100 cursor-pointer"
                    >
                        Berikutnya
                        <i class="fa-solid fa-chevron-right ml-1" aria-hidden="true"></i>
                    </button>

                    <div
                        role="group"
                        aria-label="Pilih satuan grafik presentasi"
                        class="inline-flex items-center rounded-lg border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-0.5"
                    >
                        <button
                            type="button"
                            @click="setDisplayMode('persen')"
                            :aria-pressed="displayMode === 'persen'"
                            :class="displayMode === 'persen' ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700 hover:bg-white'"
                            class="min-h-11 sm:min-h-9 px-2.5 py-1 rounded-md text-xs font-bold transition-colors cursor-pointer"
                        >
                            %
                        </button>
                        <button
                            type="button"
                            @click="setDisplayMode('angka')"
                            :aria-pressed="displayMode === 'angka'"
                            :class="displayMode === 'angka' ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700 hover:bg-white'"
                            class="min-h-11 sm:min-h-9 px-2.5 py-1 rounded-md text-xs font-bold transition-colors cursor-pointer"
                        >
                            Angka
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="exitPresentationMode()"
                        class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg bg-ttdk-error-100 text-ttdk-error-700 text-xs font-bold hover:bg-ttdk-error-200 cursor-pointer"
                    >
                        <i class="fa-solid fa-xmark mr-1" aria-hidden="true"></i>
                        Keluar
                    </button>
                </div>
            </div>
        </div>

        {{-- Sub-navigasi Modul SPM --}}
        <div x-show="!presentationMode" class="print:hidden">
            @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'visualisasi'])
        </div>

        <div x-show="!presentationMode">
            @include('components.flash-alerts')
        </div>

        {{-- Strip Ringkasan Paparan --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 tabular-nums">
            <article class="bg-white border border-ttdk-brand-200 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-700">Rata-rata Capaian YTD</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-ttdk-black mt-1">{{ $avgPersen }}</p>
                <p class="text-xs text-ttdk-neutral-600 mt-0.5">Acuan proporsional: {{ number_format($kpi['target_proporsional_persen'], 1, ',', '.') }}%</p>
            </article>

            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Sesuai Target</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-ttdk-black mt-1">
                    {{ $kpi['tercapai_count'] }} <span class="text-sm font-semibold text-ttdk-neutral-600">/ {{ $kpi['total_indikator'] }}</span>
                </p>
                <p class="text-xs text-ttdk-neutral-600 mt-0.5">Hampir tercapai: {{ $kpi['hampir_tercapai_count'] }}</p>
            </article>

            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Perlu Perhatian</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-ttdk-error-700 mt-1">{{ $kpi['perlu_perhatian_count'] }}</p>
                <p class="text-xs text-ttdk-neutral-600 mt-0.5">Belum ada target: {{ $kpi['indikator_belum_ada_target'] }}</p>
            </article>

            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Total Dilayani YTD</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-ttdk-black mt-1">{{ number_format($kpi['total_capaian_ytd'], 0, ',', '.') }}</p>
                <p class="text-xs text-ttdk-neutral-600 mt-0.5">Dari sasaran {{ number_format($kpi['total_sasaran'], 0, ',', '.') }}</p>
            </article>
        </section>

        {{-- Slide 1: Grafik 12 Indikator vs Target Proporsional --}}
        <section
            x-show="isSlideVisible(1)"
            class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden"
        >
            <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black" x-text="displayMode === 'angka' ? '1. Jumlah Dilayani YTD vs Target Sasaran 12 Indikator SPM' : '1. Capaian YTD 12 Indikator SPM vs Acuan Target Proporsional'">
                        1. Capaian YTD 12 Indikator SPM vs Acuan Target Proporsional
                    </h2>
                    <p
                        x-show="displayMode === 'persen'"
                        class="text-xs text-ttdk-neutral-600 mt-0.5"
                    >
                        Garis hitam putus-putus menandai batas acuan proporsional bulan {{ $namaBulan }} ({{ number_format($kpi['target_proporsional_persen'], 1, ',', '.') }}%).
                    </p>
                    <p
                        x-show="displayMode === 'angka'"
                        x-cloak
                        class="text-xs text-ttdk-neutral-600 mt-0.5"
                    >
                        Perbandingan jumlah sasaran yang telah dilayani (YTD s.d. {{ $namaBulan }}) terhadap target sasaran tahun {{ $tahun }}.
                    </p>
                </div>

                <button
                    type="button"
                    @click="exportChart('indikator', 'spm-12-indikator-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')"
                    class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 shrink-0 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 cursor-pointer print:hidden"
                >
                    <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                    <span>Unduh PNG</span>
                </button>
            </div>

            <div class="p-4 sm:p-6">
                @if (empty($visualisasi['indikator_chart']['labels']))
                    <div class="py-10 text-center text-sm text-ttdk-neutral-600">
                        Belum ada indikator SPM aktif untuk divisualisasikan.
                    </div>
                @else
                    <div class="relative w-full h-[460px]">
                        <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card">
                            <x-skeleton.chart type="horizontal-bar" height="h-[460px]" />
                        </div>
                        <canvas x-ref="indikatorCanvas" role="img" aria-label="Grafik batang horizontal capaian 12 indikator SPM"></canvas>
                    </div>
                @endif
            </div>
        </section>

        {{-- Slide 2: Grafik Tren Kumulatif Jan-Des vs Target Linier --}}
        <section
            x-show="isSlideVisible(2)"
            class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden"
        >
            <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black" x-text="displayMode === 'angka' ? '2. Tren Jumlah Dilayani Kumulatif (Jan–Des {{ $tahun }}) vs Target Linier' : '2. Tren Kumulatif Bulanan (Jan–Des {{ $tahun }}) vs Garis Target Linier'">
                        2. Tren Kumulatif Bulanan (Jan–Des {{ $tahun }}) vs Garis Target Linier
                    </h2>
                    <p
                        x-show="displayMode === 'persen'"
                        class="text-xs text-ttdk-neutral-600 mt-0.5"
                    >
                        Bandingkan laju realisasi kumulatif rata-rata Puskesmas atau pilih indikator spesifik untuk dipaparkan.
                    </p>
                    <p
                        x-show="displayMode === 'angka'"
                        x-cloak
                        class="text-xs text-ttdk-neutral-600 mt-0.5"
                    >
                        Bandingkan akumulasi jumlah sasaran yang dilayani setiap bulan terhadap target sasaran linier tahun {{ $tahun }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 print:hidden">
                    <label for="trend_indikator_select" class="sr-only">Pilih indikator tren</label>
                    <select
                        id="trend_indikator_select"
                        x-model="selectedTrendIndikator"
                        @change="updateTrendChart()"
                        class="min-h-11 sm:min-h-10 max-w-xs px-3 py-2 text-xs font-semibold border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 cursor-pointer"
                    >
                        <option value="all" x-text="displayMode === 'angka' ? 'Total Semua Indikator' : 'Rata-rata Semua Indikator Bertarget'">Rata-rata Semua Indikator Bertarget</option>
                        @foreach ($visualisasi['trend_chart']['indikator_options'] as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                        @endforeach
                    </select>

                    <button
                        type="button"
                        @click="exportChart('trend', 'spm-tren-tahunan-{{ $tahun }}')"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 shrink-0 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 cursor-pointer"
                    >
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                </div>
            </div>

            <div class="p-4 sm:p-6">
                <div class="relative w-full h-[340px]">
                    <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card">
                        <x-skeleton.chart type="bar" height="h-[340px]" />
                    </div>
                    <canvas x-ref="trendCanvas" role="img" aria-label="Grafik garis tren kumulatif bulanan SPM"></canvas>
                </div>
            </div>
        </section>

        {{-- Slide 3: Donut Status & Perbandingan Klaster ILP --}}
        <div
            x-show="isSlideVisible(3)"
            class="grid grid-cols-1 lg:grid-cols-12 gap-5"
        >
            <section class="lg:col-span-5 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            3A. Distribusi Status Indikator
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">Komposisi pencapaian bulan {{ $namaBulan }}.</p>
                    </div>
                    <button
                        type="button"
                        @click="exportChart('status', 'spm-distribusi-status-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')"
                        class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5 shrink-0 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 cursor-pointer print:hidden"
                    >
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                </div>

                <div class="p-4 sm:p-6">
                    <div class="relative w-full h-[300px]">
                        <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card">
                            <x-skeleton.chart type="donut" height="h-[300px]" />
                        </div>
                        <canvas x-ref="statusCanvas" role="img" aria-label="Grafik donat distribusi status indikator SPM"></canvas>
                    </div>
                </div>
            </section>

            <section class="lg:col-span-7 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black" x-text="displayMode === 'angka' ? '3B. Perbandingan Jumlah Dilayani Antar Klaster ILP' : '3B. Perbandingan Capaian Antar Klaster ILP'">
                            3B. Perbandingan Capaian Antar Klaster ILP
                        </h2>
                        <p
                            x-show="displayMode === 'persen'"
                            class="text-xs text-ttdk-neutral-600 mt-0.5"
                        >
                            Rata-rata persentase YTD tiap klaster pengampu.
                        </p>
                        <p
                            x-show="displayMode === 'angka'"
                            x-cloak
                            class="text-xs text-ttdk-neutral-600 mt-0.5"
                        >
                            Total jumlah dilayani YTD dibandingkan total sasaran tahunan tiap klaster pengampu.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="exportChart('klaster', 'spm-klaster-ilp-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')"
                        class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5 shrink-0 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 cursor-pointer print:hidden"
                    >
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                </div>

                <div class="p-4 sm:p-6">
                    @if (empty($visualisasi['klaster_chart']['labels']))
                        <div class="py-10 text-center text-sm text-ttdk-neutral-600">
                            Belum ada klaster ILP aktif untuk dibandingkan.
                        </div>
                    @else
                        <div class="relative w-full h-[300px]">
                            <div x-show="!chartsReady" class="absolute inset-0 z-10 bg-ttdk-bg-card">
                                <x-skeleton.chart type="bar" height="h-[300px]" />
                            </div>
                            <canvas x-ref="klasterCanvas" role="img" aria-label="Grafik batang capaian antar Klaster ILP"></canvas>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Slide 4: Prioritas Gap Sasaran & Tindak Lanjut --}}
        <section
            x-show="isSlideVisible(4)"
            class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden"
        >
            <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black">
                        4. Prioritas Gap Sasaran &amp; Catatan Tindak Lanjut
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Selisih sasaran tahunan yang masih perlu dikejar hingga akhir tahun {{ $tahun }}.
                    </p>
                </div>

                @if (! empty($visualisasi['gap_chart']['labels']))
                    <button
                        type="button"
                        @click="exportChart('gap', 'spm-prioritas-gap-{{ $tahun }}-{{ sprintf('%02d', $bulan) }}')"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 shrink-0 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 cursor-pointer print:hidden"
                    >
                        <i class="fa-solid fa-image text-xs" aria-hidden="true"></i>
                        <span>Unduh PNG</span>
                    </button>
                @endif
            </div>

            <div class="p-4 sm:p-6">
                @if (empty($visualisasi['gap_chart']['labels']))
                    <div class="py-10 text-center space-y-2">
                        <div class="w-11 h-11 rounded-2xl bg-ttdk-success-100 text-ttdk-success-700 flex items-center justify-center mx-auto">
                            <i class="fa-solid fa-circle-check text-lg" aria-hidden="true"></i>
                        </div>
                        <p class="text-sm font-bold text-ttdk-black">
                            Tidak ada sisa gap sasaran pada periode ini
                        </p>
                        <p class="text-xs text-ttdk-neutral-600">
                            Seluruh indikator bertarget telah mencapai 100% sasaran tahunan atau target tahun {{ $tahun }} belum diisi.
                        </p>
                    </div>
                @else
                    <div class="relative w-full h-[340px]">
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
                    <thead>
                        <tr>
                            <th scope="col">Indikator</th>
                            <th scope="col">Capaian Persentase</th>
                            <th scope="col">Jumlah Dilayani</th>
                            <th scope="col">Target Tahunan</th>
                        </tr>
                    </thead>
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

            @if (! empty($visualisasi['status_donut']['labels']))
                <table>
                    <caption>Distribusi Status Pencapaian Indikator</caption>
                    <thead>
                        <tr>
                            <th scope="col">Status</th>
                            <th scope="col">Jumlah Indikator</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($visualisasi['status_donut']['labels'] as $idx => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                <td>{{ $visualisasi['status_donut']['values'][$idx] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if (! empty($visualisasi['klaster_chart']['labels']))
                <table>
                    <caption>Perbandingan Capaian Antar Klaster ILP</caption>
                    <thead>
                        <tr>
                            <th scope="col">Klaster ILP</th>
                            <th scope="col">Rata-rata Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($visualisasi['klaster_chart']['labels'] as $idx => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                <td>{{ $visualisasi['klaster_chart']['values'][$idx] ?? 0 }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if (! empty($visualisasi['gap_chart']['labels']))
                <table>
                    <caption>Prioritas Selisih Sasaran Tahunan</caption>
                    <thead>
                        <tr>
                            <th scope="col">Indikator</th>
                            <th scope="col">Sisa Sasaran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($visualisasi['gap_chart']['labels'] as $idx => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                <td>{{ $visualisasi['gap_chart']['values'][$idx] ?? 0 }}</td>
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
