@extends('layouts.app')

@section('title', 'Dashboard SPM — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $spmPrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';

        $yearMin = (int) now()->year - 3;
        $yearMax = (int) now()->year + 1;
        $yearOptions = collect(range($yearMax, $yearMin));
        if (! $yearOptions->contains($tahun)) {
            $yearOptions->push($tahun);
            $yearOptions = $yearOptions->sortDesc()->values();
        }

        $bulanSingkat = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $donutCircumference = 314.16;
        $donutTotal = max(0, (int) $totalIndikator);
        $donutSegments = [
            [
                'key' => 'diverifikasi',
                'label' => 'Tervalidasi',
                'count' => (int) ($distribusiStatus['diverifikasi'] ?? 0),
                'stroke' => 'stroke-ttdk-success-500',
                'dot' => 'bg-ttdk-success-500',
            ],
            [
                'key' => 'diajukan',
                'label' => 'Diajukan',
                'count' => (int) ($distribusiStatus['diajukan'] ?? 0),
                'stroke' => 'stroke-ttdk-blue-600',
                'dot' => 'bg-ttdk-blue-600',
            ],
            [
                'key' => 'draft',
                'label' => 'Draft / Belum Input',
                'count' => (int) ($distribusiStatus['draft'] ?? 0),
                'stroke' => 'stroke-ttdk-neutral-400',
                'dot' => 'bg-ttdk-neutral-400',
            ],
            [
                'key' => 'ditolak',
                'label' => 'Perlu Revisi',
                'count' => (int) ($distribusiStatus['ditolak'] ?? 0),
                'stroke' => 'stroke-ttdk-error-500',
                'dot' => 'bg-ttdk-error-500',
            ],
        ];

        $runningOffset = 0.0;
        foreach ($donutSegments as &$segment) {
            $pct = $donutTotal > 0 ? ($segment['count'] / $donutTotal) * 100 : 0.0;
            $len = $donutTotal > 0 ? round(($segment['count'] / $donutTotal) * $donutCircumference, 2) : 0.0;
            $segment['percent'] = round($pct, 1);
            $segment['length'] = $len;
            $segment['offset'] = round(-$runningOffset, 2);
            $runningOffset += $len;
        }
        unset($segment);

        $barChartData = $ringkasanIndikator->map(fn (array $item): array => [
            'id' => (string) $item['indikator']->id,
            'kode' => $item['indikator']->kode_indikator,
            'nama' => $item['indikator']->nama_indikator,
            'unit_id' => (string) ($item['indikator']->unit_id ?? ''),
            'persen' => round((float) $item['capaian_persentase'], 1),
            'sasaran' => (int) $item['jumlah_sasaran'],
            'terlayani' => (int) $item['total_terlayani'],
        ])->values()->all();
    @endphp

    <div class="px-2 sm:px-4 py-4 flex flex-col gap-6">
        {{-- 1. PAGE SUBHEADER & QUICK FILTERS --}}
        <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4">
            <div class="flex flex-col gap-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase tracking-wider bg-ttdk-brand-100 text-ttdk-brand-800">
                        SPM Kesehatan {{ $tahun }}
                    </span>
                    <span class="text-xs font-medium text-ttdk-neutral-500">
                        Puskesmas Merdeka &middot; Periode TW {{ $triwulanAktif }} ({{ $labelTriwulanAktif }})
                    </span>
                </div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Dashboard Standar Pelayanan Minimal
                </h1>
                <p class="text-sm text-ttdk-neutral-600">
                    Monitoring Capaian Standar Pelayanan Minimal Bidang Kesehatan tahun {{ $tahun }}.
                </p>
            </div>

            <div class="flex flex-wrap items-end gap-2.5">
                <form
                    method="GET"
                    action="{{ route($spmPrefix . '.dashboard') }}"
                    class="flex flex-wrap items-end gap-2"
                    x-data
                >
                    <div>
                        <label for="tahun" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Tahun
                        </label>
                        <div class="relative">
                            <select
                                id="tahun"
                                name="tahun"
                                @change="$el.form.submit()"
                                class="appearance-none h-10 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition cursor-pointer"
                            >
                                @foreach ($yearOptions as $yearOption)
                                    <option value="{{ $yearOption }}" {{ $tahun === (int) $yearOption ? 'selected' : '' }}>
                                        {{ $yearOption }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                <i class="fa-solid fa-chevron-down text-[11px]"></i>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label for="unit_id" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Klaster / Unit
                        </label>
                        <div class="relative">
                            <select
                                id="unit_id"
                                name="unit_id"
                                @change="$el.form.submit()"
                                class="appearance-none h-10 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition cursor-pointer"
                            >
                                <option value="">Semua Klaster</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}" {{ $unitId === (string) $unit->id ? 'selected' : '' }}>
                                        {{ $unit->nama_unit }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                <i class="fa-solid fa-chevron-down text-[11px]"></i>
                            </span>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 h-10 px-4 text-sm font-semibold text-ttdk-neutral-800 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-filter text-xs text-ttdk-neutral-500" aria-hidden="true"></i>
                        <span>Terapkan</span>
                    </button>
                </form>

                <a
                    href="{{ route($spmPrefix . '.target.index', ['tahun' => $tahun]) }}"
                    class="inline-flex items-center gap-2 h-10 px-3.5 text-sm font-semibold text-ttdk-neutral-800 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors"
                >
                    <i class="fa-solid fa-bullseye text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                    <span>Target Tahunan</span>
                </a>

                <a
                    href="{{ route($spmPrefix . '.evaluasi.index', ['tahun' => $tahun]) }}"
                    class="inline-flex items-center gap-2 h-10 px-3.5 text-sm font-semibold text-ttdk-neutral-800 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors"
                >
                    <i class="fa-solid fa-clipboard-check text-xs text-ttdk-blue-600" aria-hidden="true"></i>
                    <span>Evaluasi &amp; RTL</span>
                    @if ($rtlAktif > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong) tabular-nums">
                            {{ $rtlAktif }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route($spmPrefix . '.capaian.create') }}"
                    class="inline-flex items-center gap-2 h-10 px-4 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong"
                >
                    <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                    <span>Input Capaian</span>
                </a>
            </div>
        </div>

        {{-- 2. FIVE SUMMARY KPI CARDS --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
            {{-- Card 1: Total Indikator --}}
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl p-4 shadow-ttdk-sm flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-ttdk-neutral-600">Total Indikator</span>
                    <div class="w-9 h-9 rounded-lg bg-ttdk-brand-100 text-ttdk-brand-800 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-clipboard-list text-sm" aria-hidden="true"></i>
                    </div>
                </div>
                <div>
                    <p class="text-3xl font-bold text-ttdk-black tabular-nums leading-tight">{{ $totalIndikator }}</p>
                    <p class="text-xs text-ttdk-neutral-500 mt-1">Indikator SPM aktif</p>
                </div>
            </div>

            {{-- Card 2: Data Terinput --}}
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl p-4 shadow-ttdk-sm flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-ttdk-neutral-600">Data Terinput</span>
                    <div class="w-9 h-9 rounded-lg bg-ttdk-success-100 text-(--ttdk-text-icon-status-success-strong) flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-circle-check text-sm" aria-hidden="true"></i>
                    </div>
                </div>
                <div>
                    <p class="text-3xl font-bold text-ttdk-black tabular-nums leading-tight">{{ $indikatorTerinput }}</p>
                    <p class="text-xs text-ttdk-neutral-500 mt-1">dari {{ $totalIndikator }} indikator dilaporkan</p>
                </div>
            </div>

            {{-- Card 3: Laporan Tertunda --}}
            <a
                href="{{ route($spmPrefix . '.capaian.index', ['tahun' => $tahun, 'status' => 'diajukan']) }}"
                class="bg-white border border-ttdk-neutral-100 rounded-2xl p-4 shadow-ttdk-sm flex flex-col justify-between gap-3 hover:border-ttdk-brand-200 transition-colors group"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-ttdk-neutral-600">Laporan Tertunda</span>
                    <div class="w-9 h-9 rounded-lg {{ $laporanTertunda > 0 || $menungguVerifikasi > 0 ? 'bg-ttdk-error-100 text-ttdk-error-700' : 'bg-ttdk-neutral-50 text-ttdk-neutral-500' }} flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-clock text-sm" aria-hidden="true"></i>
                    </div>
                </div>
                <div>
                    <p class="text-3xl font-bold text-ttdk-black tabular-nums leading-tight">{{ $laporanTertunda }}</p>
                    <p class="text-xs text-ttdk-neutral-500 mt-1 group-hover:text-ttdk-brand-700 transition-colors">
                        {{ $menungguVerifikasi }} menunggu verifikasi
                    </p>
                </div>
            </a>

            {{-- Card 4: Periode Pelaporan --}}
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl p-4 shadow-ttdk-sm flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-ttdk-neutral-600">Periode Pelaporan</span>
                    <div class="w-9 h-9 rounded-lg bg-ttdk-blue-100 text-ttdk-blue-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-calendar-days text-sm" aria-hidden="true"></i>
                    </div>
                </div>
                <div>
                    <p class="text-3xl font-bold text-ttdk-black tabular-nums leading-tight">TW {{ $triwulanAktif }}</p>
                    <p class="text-xs text-ttdk-neutral-500 mt-1">Tahun {{ $tahun }} ({{ $labelTriwulanAktif }})</p>
                </div>
            </div>

            {{-- Card 5: Data Tervalidasi --}}
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl p-4 shadow-ttdk-sm flex flex-col justify-between gap-3 sm:col-span-2 xl:col-span-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-ttdk-neutral-600">Data Tervalidasi</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-ttdk-brand-700 text-white text-[11px] font-semibold tabular-nums shrink-0">
                        <i class="fa-solid fa-shield-check text-[10px]" aria-hidden="true"></i>
                        <span>{{ number_format($persenTervalidasi, 1, ',', '.') }}%</span>
                    </span>
                </div>
                <div>
                    <p class="text-3xl font-bold text-ttdk-black tabular-nums leading-tight">{{ $indikatorTervalidasi }}</p>
                    <p class="text-xs text-ttdk-neutral-500 mt-1">
                        Rata-rata capaian {{ number_format($rataRataCapaian, 1, ',', '.') }}%
                    </p>
                </div>
            </div>
        </div>

        {{-- 3. ANALYTICS CHARTS SECTION (2x2 GRID) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Chart 1: Tren Capaian Bulanan (Jan - Des) --}}
            <div
                class="bg-white border border-ttdk-neutral-100 rounded-2xl p-6 shadow-ttdk-sm flex flex-col gap-4"
                x-data="{
                    selectedIndicator: 'all',
                    hoveredIdx: null,
                    monthNames: @js($bulanSingkat),
                    series: @js($trenPerIndikator),
                    get currentMonths() {
                        const item = this.series[this.selectedIndicator] || this.series['all'];
                        return item ? item.months : [];
                    },
                    get activeIdx() {
                        if (this.hoveredIdx !== null) {
                            return this.hoveredIdx;
                        }
                        let lastNonZero = -1;
                        this.currentMonths.forEach((m, idx) => {
                            if (m.realisasi > 0 || m.persen > 0) {
                                lastNonZero = idx;
                            }
                        });
                        return lastNonZero >= 0 ? lastNonZero : 0;
                    },
                    get activePoint() {
                        return this.currentMonths[this.activeIdx] || { bulan: 1, realisasi: 0, persen: 0 };
                    },
                    pointX(idx) {
                        return 45 + idx * 44.545;
                    },
                    pointY(persen) {
                        const clamped = Math.min(100, Math.max(0, Number(persen) || 0));
                        return Number((145 - (clamped / 100) * 125).toFixed(2));
                    },
                    get linePath() {
                        if (!this.currentMonths.length) return '';
                        return this.currentMonths
                            .map((m, idx) => (idx === 0 ? 'M ' : 'L ') + this.pointX(idx).toFixed(1) + ' ' + this.pointY(m.persen))
                            .join(' ');
                    },
                    get areaPath() {
                        if (!this.currentMonths.length) return '';
                        const line = this.linePath;
                        const lastX = this.pointX(this.currentMonths.length - 1).toFixed(1);
                        return line + ' L ' + lastX + ' 150 L 45 150 Z';
                    },
                    formatNumber(val) {
                        return new Intl.NumberFormat('id-ID').format(val || 0);
                    },
                    formatPercent(val) {
                        return (Number(val) || 0).toFixed(1).replace('.', ',');
                    }
                }"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">Tren Capaian Bulanan (Jan - Des)</h2>
                        <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                            Persentase rata-rata capaian kumulatif tahun {{ $tahun }}
                        </p>
                    </div>
                    <div class="relative shrink-0">
                        <select
                            aria-label="Filter Indikator Tren"
                            x-model="selectedIndicator"
                            @change="hoveredIdx = null"
                            class="appearance-none h-9 pl-3 pr-8 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-ttdk-black text-xs font-semibold cursor-pointer focus:border-ttdk-brand-strong focus:outline-none max-w-56 truncate"
                        >
                            <option value="all">Semua Indikator</option>
                            @foreach ($ringkasanIndikator as $item)
                                <option value="{{ $item['indikator']->id }}">
                                    {{ $item['indikator']->kode_indikator }} — {{ $item['indikator']->nama_indikator }}
                                </option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </span>
                    </div>
                </div>

                <div class="relative w-full h-56 pt-6">
                    <div class="absolute right-2 top-0 bg-ttdk-black text-white px-3 py-1.5 rounded-lg shadow-ttdk-sm text-[11px] font-semibold pointer-events-none z-10 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-ttdk-brand-400"></span>
                        <span x-text="monthNames[activeIdx] + ': Realisasi ' + formatNumber(activePoint.realisasi) + ' (' + formatPercent(activePoint.persen) + '%)'"></span>
                    </div>

                    <svg class="w-full h-full overflow-visible text-ttdk-brand-700" viewBox="0 0 560 190" role="img" aria-label="Grafik tren capaian bulanan">
                        <defs>
                            <linearGradient id="spmLineGrad" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="currentColor" stop-opacity="0.2"></stop>
                                <stop offset="100%" stop-color="currentColor" stop-opacity="0.0"></stop>
                            </linearGradient>
                        </defs>

                        <g class="text-ttdk-neutral-100" stroke="currentColor" stroke-dasharray="3 3" stroke-width="1">
                            <line x1="36" x2="540" y1="20" y2="20"></line>
                            <line x1="36" x2="540" y1="51.25" y2="51.25"></line>
                            <line x1="36" x2="540" y1="82.5" y2="82.5"></line>
                            <line x1="36" x2="540" y1="113.75" y2="113.75"></line>
                            <line x1="36" x2="540" y1="145" y2="145"></line>
                        </g>

                        <g class="text-ttdk-neutral-500 fill-current text-[11px] font-semibold">
                            <text x="0" y="24">100%</text>
                            <text x="0" y="55">75%</text>
                            <text x="0" y="86">50%</text>
                            <text x="0" y="118">25%</text>
                            <text x="0" y="149">0%</text>
                        </g>

                        <path :d="areaPath" fill="url(#spmLineGrad)"></path>
                        <path :d="linePath" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"></path>

                        <template x-for="(m, idx) in currentMonths" :key="m.bulan">
                            <g>
                                <circle
                                    :cx="pointX(idx)"
                                    :cy="pointY(m.persen)"
                                    :r="activeIdx === idx ? 5.5 : 3.5"
                                    :class="activeIdx === idx ? 'fill-white stroke-ttdk-brand-700' : 'fill-ttdk-brand-600 stroke-white'"
                                    stroke-width="2"
                                    class="cursor-pointer transition-all outline-none"
                                    tabindex="0"
                                    @mouseenter="hoveredIdx = idx"
                                    @focus="hoveredIdx = idx"
                                ></circle>
                                <text
                                    :x="pointX(idx)"
                                    y="174"
                                    text-anchor="middle"
                                    :class="activeIdx === idx ? 'fill-ttdk-brand-700 font-bold' : 'fill-ttdk-neutral-500 font-medium'"
                                    class="text-[11px]"
                                    x-text="monthNames[idx]"
                                ></text>
                            </g>
                        </template>
                    </svg>
                </div>
            </div>

            {{-- Chart 2: Perbandingan Capaian Indikator --}}
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl p-6 shadow-ttdk-sm flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Perbandingan Capaian {{ $totalIndikator }} Indikator
                        </h2>
                        <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                            Realisasi kumulatif terhadap target tahunan (%)
                        </p>
                    </div>
                    <span class="text-xs font-semibold text-ttdk-brand-700 bg-ttdk-brand-100 px-2.5 py-1 rounded-lg shrink-0">
                        TW {{ $triwulanAktif }} {{ $tahun }}
                    </span>
                </div>

                @if ($ringkasanIndikator->isNotEmpty())
                    <div class="flex flex-col gap-2.5 max-h-60 overflow-y-auto pr-1">
                        @foreach ($ringkasanIndikator as $idx => $item)
                            @php
                                $ind = $item['indikator'];
                                $persen = (float) $item['capaian_persentase'];
                                $barClass = match (true) {
                                    $persen >= 85.0 => 'bg-ttdk-success-500',
                                    $persen >= 70.0 => 'bg-ttdk-brand-600',
                                    $persen >= 50.0 => 'bg-ttdk-blue-600',
                                    default => 'bg-ttdk-error-500',
                                };
                            @endphp
                            <div class="flex items-center gap-3">
                                <span
                                    class="w-44 shrink-0 truncate text-xs font-medium text-ttdk-neutral-800"
                                    title="{{ $ind->kode_indikator }} — {{ $ind->nama_indikator }}"
                                >
                                    {{ $idx + 1 }}. {{ $ind->nama_indikator }}
                                </span>
                                <div class="flex-1 h-2.5 bg-ttdk-neutral-100 rounded-full overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all {{ $barClass }}"
                                        style="width: {{ min(100, $persen) }}%"
                                    ></div>
                                </div>
                                <span class="w-14 text-right text-xs font-semibold text-ttdk-black tabular-nums shrink-0">
                                    {{ number_format($persen, 1, ',', '.') }}%
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center py-12 text-center">
                        <p class="text-sm font-semibold text-ttdk-neutral-800">Belum ada indikator SPM aktif</p>
                        <p class="text-xs text-ttdk-neutral-500 mt-1">Tambahkan master indikator untuk melihat perbandingan capaian.</p>
                    </div>
                @endif
            </div>

            {{-- Chart 3: Distribusi Status Pelaporan --}}
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl p-6 shadow-ttdk-sm flex flex-col gap-4">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black">Distribusi Status Pelaporan</h2>
                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                        Rekapitulasi status verifikasi {{ $totalIndikator }} indikator SPM
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-around gap-6 py-2 flex-1">
                    <div class="relative w-44 h-44 flex items-center justify-center shrink-0">
                        <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120" role="img" aria-label="Diagram donat distribusi status pelaporan">
                            <circle
                                class="stroke-ttdk-neutral-100"
                                cx="60"
                                cy="60"
                                fill="none"
                                r="50"
                                stroke-width="14"
                            ></circle>
                            @foreach ($donutSegments as $segment)
                                @if ($segment['count'] > 0)
                                    <circle
                                        class="{{ $segment['stroke'] }}"
                                        cx="60"
                                        cy="60"
                                        fill="none"
                                        r="50"
                                        stroke-dasharray="{{ $segment['length'] }} {{ $donutCircumference }}"
                                        stroke-dashoffset="{{ $segment['offset'] }}"
                                        stroke-width="14"
                                    ></circle>
                                @endif
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-3xl font-bold text-ttdk-black tabular-nums leading-none">{{ $totalIndikator }}</span>
                            <span class="text-[11px] font-semibold text-ttdk-neutral-500 mt-1">Indikator</span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 w-full sm:w-auto min-w-52">
                        @foreach ($donutSegments as $segment)
                            <div class="flex items-center justify-between gap-6">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-3 h-3 rounded-full shrink-0 {{ $segment['dot'] }}"></span>
                                    <span class="text-sm text-ttdk-neutral-800">{{ $segment['label'] }}</span>
                                </div>
                                <span class="text-sm font-semibold text-ttdk-black tabular-nums">
                                    {{ $segment['count'] }} ({{ number_format($segment['percent'], 1, ',', '.') }}%)
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Chart 4: Target vs Realisasi --}}
            <div
                class="bg-white border border-ttdk-neutral-100 rounded-2xl p-6 shadow-ttdk-sm flex flex-col gap-4"
                x-data="{
                    selectedCluster: '',
                    items: @js($barChartData),
                    get visibleItems() {
                        const filtered = this.selectedCluster
                            ? this.items.filter(item => item.unit_id === this.selectedCluster)
                            : this.items;
                        return filtered.slice(0, 6);
                    },
                    barHeight(persen) {
                        const clamped = Math.min(100, Math.max(0, Number(persen) || 0));
                        return Math.max(4, Math.round(clamped));
                    },
                    barY(persen) {
                        return 135 - this.barHeight(persen);
                    },
                    groupX(idx) {
                        return 28 + idx * 78;
                    }
                }"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">Target vs Realisasi</h2>
                        <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                            Perbandingan sasaran tahunan (100%) dan capaian terverifikasi
                        </p>
                    </div>
                    <div class="relative shrink-0">
                        <select
                            aria-label="Filter Klaster Target vs Realisasi"
                            x-model="selectedCluster"
                            class="appearance-none h-9 pl-3 pr-8 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-ttdk-black text-xs font-semibold cursor-pointer focus:border-ttdk-brand-strong focus:outline-none max-w-52 truncate"
                        >
                            <option value="">Semua Klaster</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-ttdk-blue-200"></span>
                        <span class="text-xs font-semibold text-ttdk-neutral-600">Target (100%)</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-ttdk-brand-600"></span>
                        <span class="text-xs font-semibold text-ttdk-neutral-600">Realisasi (%)</span>
                    </div>
                </div>

                <template x-if="visibleItems.length > 0">
                    <div class="w-full h-44">
                        <svg class="w-full h-full overflow-visible" viewBox="0 0 500 165" role="img" aria-label="Grafik perbandingan target dan realisasi">
                            <g class="text-ttdk-neutral-100" stroke="currentColor" stroke-dasharray="3 3" stroke-width="1">
                                <line x1="0" x2="500" y1="35" y2="35"></line>
                                <line x1="0" x2="500" y1="68" y2="68"></line>
                                <line x1="0" x2="500" y1="101" y2="101"></line>
                                <line x1="0" x2="500" y1="135" y2="135"></line>
                            </g>

                            <template x-for="(item, idx) in visibleItems" :key="item.id">
                                <g>
                                    <rect
                                        class="fill-ttdk-blue-200"
                                        height="100"
                                        rx="3"
                                        width="18"
                                        :x="groupX(idx)"
                                        y="35"
                                    ></rect>
                                    <rect
                                        class="fill-ttdk-brand-600"
                                        rx="3"
                                        width="18"
                                        :height="barHeight(item.persen)"
                                        :x="groupX(idx) + 22"
                                        :y="barY(item.persen)"
                                    ></rect>
                                    <text
                                        class="fill-ttdk-black text-[10px] font-semibold"
                                        text-anchor="middle"
                                        :x="groupX(idx) + 31"
                                        :y="barY(item.persen) - 5"
                                        x-text="item.persen.toFixed(0) + '%'"
                                    ></text>
                                    <text
                                        class="fill-ttdk-neutral-600 text-[11px] font-semibold"
                                        text-anchor="middle"
                                        :x="groupX(idx) + 20"
                                        y="153"
                                        x-text="item.kode"
                                    ></text>
                                </g>
                            </template>
                        </svg>
                    </div>
                </template>
                <template x-if="visibleItems.length === 0">
                    <div class="flex-1 flex flex-col items-center justify-center py-10 text-center">
                        <p class="text-sm font-semibold text-ttdk-neutral-800">Tidak ada data pada klaster terpilih</p>
                        <p class="text-xs text-ttdk-neutral-500 mt-1">Pilih klaster lain atau tambahkan indikator baru.</p>
                    </div>
                </template>
            </div>
        </div>

        {{-- 4. TABEL MONITORING INDIKATOR SPM --}}
        <div
            class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden flex flex-col"
            x-data="{
                search: '',
                statusFilter: 'all',
                sortMode: 'default',
                totalCount: {{ $totalIndikator }},
                visibleCount: {{ $totalIndikator }},
                get sortLabel() {
                    if (this.sortMode === 'desc') return 'Capaian Tertinggi';
                    if (this.sortMode === 'asc') return 'Capaian Terendah';
                    return 'Urutan Default';
                },
                cycleSort() {
                    this.sortMode = this.sortMode === 'default' ? 'desc' : (this.sortMode === 'desc' ? 'asc' : 'default');
                    this.applyFilterAndSort();
                },
                applyFilterAndSort() {
                    const tbody = this.$refs.tbody;
                    if (!tbody) return;

                    const rows = Array.from(tbody.querySelectorAll('tr[data-row]'));
                    const query = this.search.trim().toLowerCase();

                    rows.sort((a, b) => {
                        if (this.sortMode === 'desc') {
                            return parseFloat(b.dataset.capaian || '0') - parseFloat(a.dataset.capaian || '0');
                        }
                        if (this.sortMode === 'asc') {
                            return parseFloat(a.dataset.capaian || '0') - parseFloat(b.dataset.capaian || '0');
                        }
                        return parseInt(a.dataset.order || '0', 10) - parseInt(b.dataset.order || '0', 10);
                    });

                    let count = 0;
                    rows.forEach((row) => {
                        tbody.appendChild(row);
                        const matchesQuery = !query || (row.dataset.search || '').includes(query);
                        const matchesStatus = this.statusFilter === 'all' || row.dataset.status === this.statusFilter;
                        const visible = matchesQuery && matchesStatus;
                        row.hidden = !visible;
                        if (visible) count++;
                    });

                    this.visibleCount = count;
                }
            }"
        >
            {{-- Table Toolbar --}}
            <div class="p-6 border-b border-ttdk-neutral-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-ttdk-black">Tabel Monitoring Indikator SPM</h2>
                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                        Data capaian kumulatif dan status pelaporan triwulan tahun {{ $tahun }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input
                            type="text"
                            x-model="search"
                            @input="applyFilterAndSort()"
                            placeholder="Cari nama atau kode indikator..."
                            aria-label="Cari nama atau kode indikator"
                            class="h-10 pl-9 pr-3.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-sm text-ttdk-black placeholder:text-ttdk-neutral-400 w-64 focus:border-ttdk-brand-strong focus:bg-white focus:outline-none transition"
                        >
                    </div>

                    <div class="relative">
                        <select
                            aria-label="Filter Status Pelaporan"
                            x-model="statusFilter"
                            @change="applyFilterAndSort()"
                            class="appearance-none h-10 pl-3.5 pr-8 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-sm text-ttdk-black cursor-pointer focus:border-ttdk-brand-strong focus:outline-none transition"
                        >
                            <option value="all">Semua Status</option>
                            <option value="diverifikasi">Tervalidasi</option>
                            <option value="diajukan">Diajukan</option>
                            <option value="draft">Draft / Belum Input</option>
                            <option value="ditolak">Perlu Revisi</option>
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </span>
                    </div>

                    <button
                        type="button"
                        @click="cycleSort()"
                        class="inline-flex items-center gap-2 h-10 px-3.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-xs font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-100 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-arrow-up-arrow-down text-xs text-ttdk-neutral-500" aria-hidden="true"></i>
                        <span x-text="sortLabel">Urutan Default</span>
                    </button>
                </div>
            </div>

            {{-- Table Container --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-ttdk-neutral-50/90 border-b border-ttdk-neutral-100 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                            <th scope="col" class="py-3 px-4 w-12">No</th>
                            <th scope="col" class="py-3 px-4 min-w-64">Nama Indikator</th>
                            <th scope="col" class="py-3 px-4 text-right">Target Tahunan</th>
                            <th scope="col" class="py-3 px-4 text-right">Realisasi Kumulatif</th>
                            <th scope="col" class="py-3 px-4 text-right">Capaian</th>
                            <th scope="col" class="py-3 px-4 text-right">TW 1</th>
                            <th scope="col" class="py-3 px-4 text-right">TW 2</th>
                            <th scope="col" class="py-3 px-4 text-right">TW 3</th>
                            <th scope="col" class="py-3 px-4 text-right">TW 4</th>
                            <th scope="col" class="py-3 px-4">Status Pelaporan</th>
                            <th scope="col" class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody x-ref="tbody" class="divide-y divide-ttdk-neutral-100 text-ttdk-black">
                        @forelse ($ringkasanIndikator as $index => $item)
                            @php
                                $ind = $item['indikator'];
                                $target = $item['target'];
                                $persen = (float) $item['capaian_persentase'];
                                $statusKey = $item['status_pelaporan'];
                                $filterStatusGroup = $statusKey === 'belum_input' ? 'draft' : $statusKey;

                                $badgeConfig = match ($statusKey) {
                                    'diverifikasi' => [
                                        'label' => 'Tervalidasi',
                                        'bg' => 'bg-ttdk-success-100 text-(--ttdk-text-icon-status-success-strong)',
                                        'dot' => 'bg-ttdk-success-500',
                                    ],
                                    'diajukan' => [
                                        'label' => 'Diajukan',
                                        'bg' => 'bg-ttdk-blue-100 text-ttdk-blue-700',
                                        'dot' => 'bg-ttdk-blue-600',
                                    ],
                                    'ditolak' => [
                                        'label' => 'Perlu Revisi',
                                        'bg' => 'bg-ttdk-error-100 text-ttdk-error-700',
                                        'dot' => 'bg-ttdk-error-500',
                                    ],
                                    default => [
                                        'label' => $statusKey === 'draft' ? 'Draft' : 'Belum Input',
                                        'bg' => 'bg-ttdk-neutral-100 text-ttdk-neutral-700',
                                        'dot' => 'bg-ttdk-neutral-500',
                                    ],
                                };

                                $capaianColor = match (true) {
                                    $persen >= 85.0 => 'text-(--ttdk-text-icon-status-success-strong)',
                                    $persen >= 70.0 => 'text-ttdk-brand-700',
                                    $persen > 0.0 && $persen < 50.0 => 'text-ttdk-error-700',
                                    default => 'text-ttdk-black',
                                };
                            @endphp
                            <tr
                                data-row
                                data-order="{{ $index }}"
                                data-capaian="{{ $persen }}"
                                data-status="{{ $filterStatusGroup }}"
                                data-search="{{ strtolower($ind->kode_indikator.' '.$ind->nama_indikator.' '.($ind->penanggungJawab?->nama ?? '')) }}"
                                class="hover:bg-ttdk-brand-subtle/20 transition-colors"
                            >
                                <td class="py-3.5 px-4 tabular-nums text-ttdk-neutral-500 font-medium">
                                    {{ $index + 1 }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-ttdk-neutral-100 text-ttdk-neutral-700 font-mono text-[11px] font-semibold">
                                            {{ $ind->kode_indikator }}
                                        </span>
                                        <span class="font-semibold text-ttdk-black">{{ $ind->nama_indikator }}</span>
                                    </div>
                                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                                        {{ $ind->unit?->nama_unit ?? 'Tanpa Klaster' }}
                                        @if ($ind->penanggungJawab)
                                            &middot; PJ: {{ $ind->penanggungJawab->nama }}
                                        @endif
                                    </p>
                                </td>
                                <td class="py-3.5 px-4 text-right tabular-nums text-ttdk-neutral-700">
                                    {{ $target ? number_format($target->jumlah_sasaran).' '.$ind->satuan : '-' }}
                                </td>
                                <td class="py-3.5 px-4 text-right tabular-nums font-semibold text-ttdk-black">
                                    {{ number_format($item['total_terlayani']) }}
                                </td>
                                <td class="py-3.5 px-4 text-right tabular-nums font-bold {{ $capaianColor }}">
                                    {{ $target ? number_format($persen, 1, ',', '.').'%' : '-' }}
                                </td>
                                @foreach ([1, 2, 3, 4] as $q)
                                    @php $qVal = $item['triwulan'][$q] ?? null; @endphp
                                    <td class="py-3.5 px-4 text-right tabular-nums {{ $qVal !== null ? 'text-ttdk-black font-medium' : 'text-ttdk-neutral-400' }}">
                                        {{ $qVal !== null ? number_format($qVal, 1, ',', '.').'%' : '-' }}
                                    </td>
                                @endforeach
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeConfig['bg'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $badgeConfig['dot'] }}"></span>
                                        <span>{{ $badgeConfig['label'] }}</span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <a
                                            href="{{ route($spmPrefix . '.capaian.index', ['tahun' => $tahun, 'indikator_id' => $ind->id]) }}"
                                            class="p-1.5 rounded-lg text-ttdk-neutral-500 hover:bg-ttdk-neutral-100 hover:text-ttdk-black transition-colors"
                                            title="Detail Capaian Bulanan"
                                        >
                                            <i class="fa-solid fa-eye text-xs" aria-hidden="true"></i>
                                        </a>
                                        @if ($target)
                                            <a
                                                href="{{ route($spmPrefix . '.capaian.create', ['target_id' => $target->id]) }}"
                                                class="p-1.5 rounded-lg text-ttdk-neutral-500 hover:bg-ttdk-neutral-100 hover:text-ttdk-brand-700 transition-colors"
                                                title="Input Capaian Bulanan"
                                            >
                                                <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                                            </a>
                                        @else
                                            <a
                                                href="{{ route($spmPrefix . '.target.create', ['tahun' => $tahun]) }}"
                                                class="p-1.5 rounded-lg text-ttdk-neutral-500 hover:bg-ttdk-neutral-100 hover:text-ttdk-brand-700 transition-colors"
                                                title="Tetapkan Target Tahunan"
                                            >
                                                <i class="fa-solid fa-bullseye text-xs" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        <a
                                            href="{{ route($spmPrefix . '.evaluasi.index', ['tahun' => $tahun]) }}"
                                            class="p-1.5 rounded-lg text-ttdk-brand-700 hover:bg-ttdk-brand-100 transition-colors"
                                            title="Evaluasi &amp; RTL"
                                        >
                                            <i class="fa-solid fa-clipboard-check text-xs" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-6 py-14 text-center">
                                    <p class="text-sm font-semibold text-ttdk-neutral-800">
                                        Belum ada data indikator SPM aktif
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-1">
                                        Tambahkan indikator melalui menu Master Indikator untuk mulai memantau capaian.
                                    </p>
                                </td>
                            </tr>
                        @endforelse

                        @if ($ringkasanIndikator->isNotEmpty())
                            <tr x-show="visibleCount === 0" x-cloak>
                                <td colspan="11" class="px-6 py-10 text-center">
                                    <p class="text-sm font-semibold text-ttdk-neutral-800">
                                        Tidak ada indikator yang cocok dengan filter pencarian
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-1">
                                        Ubah kata kunci pencarian atau pilih status pelaporan lain.
                                    </p>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            {{-- Table Footer --}}
            <div class="px-6 py-4 bg-ttdk-neutral-50/80 border-t border-ttdk-neutral-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <span class="text-xs font-medium text-ttdk-neutral-600" x-text="visibleCount === 0 ? 'Tidak ada indikator yang ditampilkan' : 'Menampilkan ' + visibleCount + ' dari ' + totalCount + ' indikator'">
                    Menampilkan {{ $totalIndikator }} dari {{ $totalIndikator }} indikator
                </span>
                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route($spmPrefix . '.riwayat.index') }}"
                        class="text-xs font-semibold text-ttdk-neutral-700 hover:text-ttdk-brand-700 hover:underline"
                    >
                        Riwayat Perubahan
                    </a>
                    <span class="text-ttdk-neutral-300" aria-hidden="true">&middot;</span>
                    <a
                        href="{{ route($spmPrefix . '.indikator.index') }}"
                        class="text-xs font-semibold text-ttdk-brand-700 hover:underline"
                    >
                        Master Indikator
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
