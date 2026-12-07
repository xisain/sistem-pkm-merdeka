@extends('layouts.app')

@section('title', "Dashboard Monitoring SPM {$monthOptions[$bulan]} {$tahun} - PKM Merdeka")

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $namaBulan = $monthOptions[$bulan] ?? (string) $bulan;
        $canOperateSpm = auth()->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false;
        $isLocked = $periode?->isLocked() ?? false;
        $dikunciPadaWib = $periode?->dikunci_pada?->timezone('Asia/Jakarta')->format('d M Y H:i');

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
    @endphp

    <div
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5"
        x-data="{ filtersOpen: false }"
    >
        {{-- Header & Filter Periode --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                        Dashboard Monitoring SPM
                    </h1>
                    <p class="text-sm text-ttdk-neutral-600 mt-1">
                        Pemantauan capaian kumulatif (YTD) 12 indikator Standar Pelayanan Minimal Puskesmas Merdeka per Klaster ILP untuk periode
                        <span class="font-semibold text-ttdk-black">{{ $namaBulan }} {{ $tahun }}</span>.
                    </p>
                </div>

                <button
                    type="button"
                    @click="filtersOpen = !filtersOpen"
                    :aria-expanded="filtersOpen.toString()"
                    class="lg:hidden min-h-11 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 inline-flex items-center gap-2 shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                >
                    <i class="fa-solid fa-sliders text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                    <span>Filter</span>
                </button>
            </div>

            <form
                method="GET"
                action="{{ route("{$routePrefix}.dashboard") }}"
                :class="filtersOpen ? 'flex' : 'hidden lg:flex'"
                class="flex-wrap items-end gap-2.5"
            >
                <div class="flex flex-col gap-1">
                    <label for="dashboard_bulan" class="text-xs font-semibold text-ttdk-neutral-700">
                        Bulan Acuan
                    </label>
                    <select
                        id="dashboard_bulan"
                        name="bulan"
                        @change="$el.form.submit()"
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
                    <label for="dashboard_tahun" class="text-xs font-semibold text-ttdk-neutral-700">
                        Tahun
                    </label>
                    <select
                        id="dashboard_tahun"
                        name="tahun"
                        @change="$el.form.submit()"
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
                    class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                >
                    Tampilkan
                </button>
            </form>
        </div>

        {{-- Sub-navigasi Modul SPM --}}
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'dashboard'])

        {{-- Flash & Validation Alerts --}}
        @include('components.flash-alerts')

        {{-- Hero KPI Strip (Asimetris: 1 Kartu Primer Dominan + 3 Kartu Pendukung Kompak) --}}
        <section aria-label="Ringkasan KPI SPM" class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            {{-- Kartu Primer Dominan --}}
            <article class="lg:col-span-5 bg-white border border-ttdk-brand-200 rounded-2xl shadow-ttdk-sm p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-700">
                            Capaian Rata-rata SPM YTD
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Akumulasi Jan s.d. {{ $namaBulan }} {{ $tahun }} · Puskesmas Merdeka
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-bold text-ttdk-brand-700 tabular-nums shrink-0">
                        <i class="fa-solid fa-bullseye text-[11px]" aria-hidden="true"></i>
                        <span>Target {{ $proporsionalFormatted }}</span>
                    </span>
                </div>

                <div class="flex items-baseline justify-between gap-4">
                    <p class="text-3xl sm:text-4xl font-extrabold text-ttdk-black tracking-tight tabular-nums">
                        {{ $formatPersen($kpi['rata_rata_persen_ytd']) }}
                    </p>
                    <p class="text-xs font-semibold text-ttdk-neutral-700 text-right tabular-nums">
                        {{ $kpi['indikator_bertarget'] }} / {{ $kpi['total_indikator'] }} indikator bertarget
                    </p>
                </div>

                <div class="space-y-1.5">
                    <div class="relative h-2.5 w-full rounded-full bg-ttdk-neutral-100">
                        <div
                            class="h-2.5 rounded-full bg-ttdk-brand-600 transition-all"
                            style="width: {{ $avgBarWidth }}%"
                        ></div>
                        <div
                            class="absolute -top-0.75 w-0.5 h-4 bg-ttdk-black rounded-full"
                            style="left: {{ $markerPosition }}%"
                            title="Target Proporsional {{ $proporsionalFormatted }}"
                        ></div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-ttdk-neutral-600 tabular-nums">
                        <span>Dilayani YTD: <strong class="text-ttdk-black">{{ number_format($kpi['total_capaian_ytd'], 0, ',', '.') }}</strong></span>
                        <span>Sasaran: <strong class="text-ttdk-black">{{ number_format($kpi['total_sasaran'], 0, ',', '.') }}</strong></span>
                    </div>
                </div>
            </article>

            {{-- 3 Kartu Pendukung Kompak --}}
            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
                {{-- Sesuai Target --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                            Sesuai Target
                        </span>
                        <span class="w-8 h-8 rounded-lg bg-ttdk-success-100 text-ttdk-success-700 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-circle-check text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ $kpi['tercapai_count'] }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">/ {{ $kpi['total_indikator'] }}</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1 tabular-nums">
                            Memenuhi acuan &ge; {{ $proporsionalFormatted }}
                        </p>
                    </div>
                    @if ($kpi['melebihi_target_count'] > 0)
                        <p class="text-xs font-semibold text-ttdk-brand-700 tabular-nums">
                            {{ $kpi['melebihi_target_count'] }} indikator melampaui 100%
                        </p>
                    @else
                        <p class="text-xs text-ttdk-neutral-600 tabular-nums">
                            Hampir tercapai: {{ $kpi['hampir_tercapai_count'] }} indikator
                        </p>
                    @endif
                </article>

                {{-- Status Periode Aktif --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                            Status Periode Aktif
                        </span>
                        <span class="w-8 h-8 rounded-lg {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }} flex items-center justify-center shrink-0">
                            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div class="space-y-1.5">
                        @if ($isLocked)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-warning-100 px-2.5 py-1 text-xs font-bold text-ttdk-warning-700">
                                <i class="fa-solid fa-lock text-[10px]" aria-hidden="true"></i>
                                <span>Periode Terkunci</span>
                            </span>
                            <p class="text-xs text-ttdk-neutral-700">
                                {{ $namaBulan }} {{ $tahun }}
                                @if ($dikunciPadaWib)
                                    · {{ $dikunciPadaWib }} WIB
                                @endif
                            </p>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 py-1 text-xs font-bold text-ttdk-success-700">
                                <i class="fa-solid fa-lock-open text-[10px]" aria-hidden="true"></i>
                                <span>Periode Terbuka</span>
                            </span>
                            <p class="text-xs text-ttdk-neutral-700">
                                {{ $namaBulan }} {{ $tahun }} aktif untuk pelaporan
                            </p>
                        @endif
                    </div>
                    @if ($canOperateSpm)
                        <a
                            href="{{ route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                            class="inline-flex items-center gap-1.5 min-h-11 sm:min-h-10 px-2 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                        >
                            <span>Kelola di Input Capaian</span>
                            <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    @else
                        <p class="text-xs text-ttdk-neutral-600">Akses baca saja (monitoring)</p>
                    @endif
                </article>

                {{-- Perlu Perhatian --}}
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                            Perlu Perhatian
                        </span>
                        <span class="w-8 h-8 rounded-lg bg-ttdk-error-100 text-ttdk-error-700 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-circle-xmark text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-ttdk-black tabular-nums">
                            {{ $kpi['perlu_perhatian_count'] }}
                            <span class="text-sm font-semibold text-ttdk-neutral-600">indikator</span>
                        </p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1 tabular-nums">
                            Di bawah 80% target proporsional
                        </p>
                    </div>
                    <p class="text-xs font-semibold text-ttdk-neutral-700 tabular-nums">
                        Total gap sasaran: {{ number_format($kpi['total_gap_sasaran'], 0, ',', '.') }}
                    </p>
                </article>
            </div>
        </section>

        {{-- Peringatan Jika Target Tahunan Belum Diisi --}}
        @if ($kpi['total_indikator'] > 0 && $kpi['indikator_bertarget'] === 0)
            <section
                role="status"
                class="rounded-2xl border border-(--ttdk-stroke-status-warning)/50 bg-ttdk-warning-100 px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-ttdk-warning-700 text-base mt-0.5 shrink-0" aria-hidden="true"></i>
                    <div class="space-y-0.5">
                        <h2 class="text-sm font-bold text-ttdk-warning-700">
                            Target sasaran tahun {{ $tahun }} belum ditetapkan
                        </h2>
                        <p class="text-sm text-ttdk-neutral-800">
                            Belum ada target sasaran tahun {{ $tahun }} untuk Puskesmas Merdeka. Tetapkan jumlah sasaran tiap indikator agar persentase capaian dapat dihitung.
                        </p>
                    </div>
                </div>
                @if ($canOperateSpm)
                    <a
                        href="{{ route("{$routePrefix}.target.index", ['tahun' => $tahun]) }}"
                        class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-white border border-(--ttdk-stroke-status-warning) text-sm font-semibold text-ttdk-warning-700 hover:bg-ttdk-warning-50 inline-flex items-center justify-center gap-2 shrink-0 transition-colors"
                    >
                        <i class="fa-solid fa-bullseye text-xs" aria-hidden="true"></i>
                        <span>Atur Target {{ $tahun }}</span>
                    </a>
                @endif
            </section>
        @elseif ($kpi['indikator_belum_ada_target'] > 0)
            <section
                role="status"
                class="rounded-2xl border border-ttdk-neutral-200 bg-white px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <p class="text-xs sm:text-sm text-ttdk-neutral-700">
                    <i class="fa-solid fa-circle-info text-ttdk-brand-700 mr-1.5" aria-hidden="true"></i>
                    Sebanyak <strong class="text-ttdk-black tabular-nums">{{ $kpi['indikator_belum_ada_target'] }}</strong> indikator belum memiliki target sasaran tahun {{ $tahun }} dan ditampilkan sebagai <strong class="text-ttdk-black">Belum Ada Target (—)</strong>.
                </p>
                @if ($canOperateSpm)
                    <a
                        href="{{ route("{$routePrefix}.target.index", ['tahun' => $tahun]) }}"
                        class="inline-flex items-center gap-1.5 min-h-11 sm:min-h-10 px-2 rounded-lg text-xs font-semibold text-ttdk-brand-700 hover:underline shrink-0 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        Lengkapi Target Tahunan
                    </a>
                @endif
            </section>
        @endif

        @if ($groupedIndikators->isEmpty())
            {{-- Empty State Indikator --}}
            <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm px-6 py-12 text-center">
                <div class="max-w-lg mx-auto space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-chart-column text-lg" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-base font-bold text-ttdk-black">
                        Belum ada indikator SPM aktif
                    </h2>
                    <p class="text-sm text-ttdk-neutral-600">
                        Saat ini belum tersedia indikator SPM aktif untuk ditampilkan pada dashboard periode {{ $namaBulan }} {{ $tahun }}. Aktifkan indikator melalui menu Master Indikator atau jalankan seeder SpmSeeder.
                    </p>
                </div>
            </section>
        @else
            {{-- Tabel Progres 12 Indikator Dikelompokkan per Klaster ILP --}}
            <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Progres 12 Indikator SPM per Klaster ILP
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Garis penanda vertikal pada bilah progres menunjukkan acuan target proporsional bulan {{ $namaBulan }} ({{ $proporsionalFormatted }}).
                        </p>
                    </div>
                    <div class="inline-flex items-center gap-2 self-start sm:self-center text-xs font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl px-3 py-1.5">
                        <span class="inline-block w-0.5 h-3.5 bg-ttdk-black rounded-full" aria-hidden="true"></span>
                        <span class="tabular-nums">Penanda Proporsional: {{ $proporsionalFormatted }}</span>
                    </div>
                </div>

                <div class="divide-y divide-ttdk-neutral-200">
                    @foreach ($groupedIndikators as $klasterNama => $rowsInKlaster)
                        <div>
                            {{-- Header Klaster ILP --}}
                            <div class="px-4 sm:px-6 py-3 bg-ttdk-brand-subtle/50 border-b border-ttdk-neutral-100 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-sitemap text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                                    <h3 class="text-sm font-bold text-ttdk-black">
                                        {{ $klasterNama }}
                                    </h3>
                                </div>
                                <span class="text-xs font-semibold text-ttdk-brand-700 tabular-nums">
                                    {{ $rowsInKlaster->count() }} indikator
                                </span>
                            </div>

                            <div class="md:overflow-x-auto">
                                <table class="block md:table w-full text-sm text-left">
                                    <thead class="hidden md:table-header-group">
                                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                            <th scope="col" class="px-5 py-3">Indikator</th>
                                            <th scope="col" class="px-4 py-3 text-right w-28">Target</th>
                                            <th scope="col" class="px-4 py-3 text-right w-28">Bulan Ini</th>
                                            <th scope="col" class="px-4 py-3 text-right w-28">YTD</th>
                                            <th scope="col" class="px-4 py-3 w-64">Progres YTD</th>
                                            <th scope="col" class="px-4 py-3 text-right w-24">Gap</th>
                                            <th scope="col" class="px-5 py-3 w-44">Kategori</th>
                                        </tr>
                                    </thead>
                                    <tbody class="block md:table-row-group divide-y divide-ttdk-neutral-100">
                                        @foreach ($rowsInKlaster as $row)
                                            @php
                                                $kategori = $row['kategori'];
                                                $barColorClass = match ($kategori) {
                                                    \App\Enums\Spm\KategoriCapaianSpm::Tercapai => 'bg-ttdk-brand-600',
                                                    \App\Enums\Spm\KategoriCapaianSpm::HampirTercapai => 'bg-ttdk-warning-500',
                                                    \App\Enums\Spm\KategoriCapaianSpm::PerluPerhatian => 'bg-ttdk-error-500',
                                                    \App\Enums\Spm\KategoriCapaianSpm::BelumAdaTarget => 'bg-ttdk-neutral-300',
                                                };
                                            @endphp
                                            <tr class="block md:table-row p-4 md:p-0 space-y-3 md:space-y-0 hover:bg-ttdk-neutral-50 transition-colors align-middle">
                                                {{-- Kode & Nama Indikator --}}
                                                <td class="block md:table-cell md:px-5 md:py-3.5">
                                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                                        <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                                            {{ $row['kode'] }}
                                                        </span>
                                                        <span class="text-xs text-ttdk-neutral-600">
                                                            {{ $row['satuan_sasaran'] }}
                                                        </span>
                                                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ ($row['bukti_count'] ?? 0) > 0 ? 'bg-ttdk-info-100 text-ttdk-info-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600' }} tabular-nums">
                                                            <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                                            <span>{{ ($row['bukti_count'] ?? 0) > 0 ? $row['bukti_count'] . ' Bukti' : '0 Bukti' }}</span>
                                                        </span>
                                                    </div>
                                                    <a
                                                        href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $row['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                                        class="font-semibold text-ttdk-black hover:text-ttdk-brand-700 hover:underline leading-snug inline-block focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 rounded"
                                                    >
                                                        {{ $row['nama_indikator'] }}
                                                    </a>
                                                    <p class="text-xs text-ttdk-neutral-600 mt-1">
                                                        <i class="fa-solid fa-user-check text-[10px] mr-1 text-ttdk-brand-700" aria-hidden="true"></i>
                                                        <span>PJ: {{ $row['pj_nama'] ?? 'Belum ditentukan' }}</span>
                                                    </p>
                                                </td>

                                                {{-- Target Tahunan --}}
                                                <td class="block md:table-cell md:px-4 md:py-3.5 md:text-right tabular-nums">
                                                    <span class="md:hidden text-xs font-semibold text-ttdk-neutral-600 mr-2">Target Tahunan:</span>
                                                    <span class="font-semibold text-ttdk-black">
                                                        {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '—' }}
                                                    </span>
                                                </td>

                                                {{-- Capaian Bulan Ini --}}
                                                <td class="block md:table-cell md:px-4 md:py-3.5 md:text-right tabular-nums">
                                                    <span class="md:hidden text-xs font-semibold text-ttdk-neutral-600 mr-2">Bulan {{ $namaBulan }}:</span>
                                                    <span class="text-ttdk-neutral-800">
                                                        {{ number_format($row['capaian_bulan'], 0, ',', '.') }}
                                                    </span>
                                                </td>

                                                {{-- Capaian YTD --}}
                                                <td class="block md:table-cell md:px-4 md:py-3.5 md:text-right tabular-nums">
                                                    <span class="md:hidden text-xs font-semibold text-ttdk-neutral-600 mr-2">Kumulatif YTD:</span>
                                                    <span class="font-bold text-ttdk-black">
                                                        {{ number_format($row['capaian_ytd'], 0, ',', '.') }}
                                                    </span>
                                                </td>

                                                {{-- Progress Bar + Target Proporsional Marker --}}
                                                <td class="block md:table-cell md:px-4 md:py-3.5">
                                                    <div class="flex items-center justify-between gap-2 mb-1.5 tabular-nums">
                                                        <span class="text-sm font-bold text-ttdk-black">
                                                            {{ $formatPersen($row['persen_ytd']) }}
                                                        </span>
                                                        @if ($row['melebihi_target'])
                                                            <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-brand-subtle px-2 py-0.5 text-[11px] font-bold text-ttdk-brand-700">
                                                                <i class="fa-solid fa-arrow-trend-up text-[10px]" aria-hidden="true"></i>
                                                                <span>&gt; 100%</span>
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div
                                                        class="relative h-2.5 w-full rounded-full bg-ttdk-neutral-100"
                                                        role="progressbar"
                                                        aria-valuemin="0"
                                                        aria-valuemax="100"
                                                        aria-valuenow="{{ (int) round($row['progress_bar_width']) }}"
                                                        aria-label="Progres {{ $row['kode'] }}"
                                                    >
                                                        <div
                                                            class="h-2.5 rounded-full {{ $barColorClass }}"
                                                            style="width: {{ $row['progress_bar_width'] }}%"
                                                        ></div>
                                                        <div
                                                            class="absolute -top-0.75 w-0.5 h-4 bg-ttdk-black rounded-full"
                                                            style="left: {{ $markerPosition }}%"
                                                            title="Target Proporsional {{ $proporsionalFormatted }}"
                                                        ></div>
                                                    </div>
                                                </td>

                                                {{-- Gap Sasaran --}}
                                                <td class="block md:table-cell md:px-4 md:py-3.5 md:text-right tabular-nums">
                                                    <span class="md:hidden text-xs font-semibold text-ttdk-neutral-600 mr-2">Gap Sasaran:</span>
                                                    <span class="font-semibold {{ $row['gap_sasaran'] > 0 ? 'text-ttdk-neutral-800' : 'text-ttdk-neutral-600' }}">
                                                        {{ $row['target_tahunan'] > 0 ? number_format($row['gap_sasaran'], 0, ',', '.') : '—' }}
                                                    </span>
                                                </td>

                                                {{-- Badge Kategori --}}
                                                <td class="block md:table-cell md:px-5 md:py-3.5">
                                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $kategori->badgeClasses() }}">
                                                        <i class="{{ $kategori->iconClass() }} text-[11px]" aria-hidden="true"></i>
                                                        <span>{{ $kategori->label() }}</span>
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Panel Bawah: Ringkasan Klaster ILP & Top-3 Gap Kendala / RTL --}}
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
                {{-- Ringkasan Klaster ILP --}}
                <section class="xl:col-span-5 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50">
                        <h2 class="text-base font-bold text-ttdk-black">
                            Ringkasan Klaster ILP
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Rata-rata capaian YTD dan distribusi kategori per klaster pengampu.
                        </p>
                    </div>

                    <div class="divide-y divide-ttdk-neutral-100">
                        @foreach ($klasterSummary as $klaster)
                            <article class="p-4 sm:px-6 space-y-2.5">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-sm font-bold text-ttdk-black">
                                            {{ $klaster['nama_klaster'] }}
                                        </h3>
                                        <p class="text-xs text-ttdk-neutral-600 mt-0.5 tabular-nums">
                                            {{ $klaster['total_indikator'] }} indikator · Gap total {{ number_format($klaster['total_gap_sasaran'], 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <span class="text-lg font-extrabold text-ttdk-brand-700 tabular-nums shrink-0">
                                        {{ $formatPersen($klaster['rata_rata_persen_ytd']) }}
                                    </span>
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

                {{-- Top-3 Gap Indikator & Tindak Lanjut --}}
                <section class="xl:col-span-7 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-bold text-ttdk-black">
                                    Top-3 Gap Indikator &amp; Tindak Lanjut
                                </h2>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    Prioritas indikator dengan selisih sasaran terbesar pada {{ $namaBulan }} {{ $tahun }}.
                                </p>
                            </div>
                            @if ($canOperateSpm)
                                <a
                                    href="{{ route("{$routePrefix}.capaian.index", ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                                    class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 shrink-0 transition-colors"
                                >
                                    <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                                    <span>Tindak Lanjuti di Input Capaian</span>
                                </a>
                            @endif
                        </div>

                        @if (empty($topGaps))
                            <div class="px-6 py-10 text-center space-y-2">
                                <div class="w-10 h-10 rounded-xl bg-ttdk-success-100 text-ttdk-success-700 flex items-center justify-center mx-auto">
                                    <i class="fa-solid fa-circle-check text-base" aria-hidden="true"></i>
                                </div>
                                <p class="text-sm font-bold text-ttdk-black">
                                    Tidak ada gap indikator prioritas
                                </p>
                                <p class="text-xs text-ttdk-neutral-600 max-w-md mx-auto">
                                    Seluruh indikator bertarget telah memenuhi target proporsional {{ $proporsionalFormatted }}, atau target sasaran tahun {{ $tahun }} belum ditetapkan.
                                </p>
                            </div>
                        @else
                            <div class="divide-y divide-ttdk-neutral-100">
                                @foreach ($topGaps as $gap)
                                    @php
                                        $gapKategori = $gap['kategori'];
                                    @endphp
                                    <article class="p-4 sm:px-6 space-y-3">
                                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                            <div class="space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                                        {{ $gap['kode'] }}
                                                    </span>
                                                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $gapKategori->badgeClasses() }}">
                                                        <i class="{{ $gapKategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                                        <span>{{ $gapKategori->label() }}</span>
                                                    </span>
                                                </div>
                                                <h3 class="text-sm font-bold text-ttdk-black">
                                                    {{ $gap['nama_indikator'] }}
                                                </h3>
                                            </div>
                                            <div class="sm:text-right shrink-0 tabular-nums">
                                                <p class="text-sm font-extrabold text-ttdk-error-700">
                                                    Gap {{ number_format($gap['gap_sasaran'], 0, ',', '.') }}
                                                </p>
                                                <p class="text-xs text-ttdk-neutral-600">
                                                    Capaian {{ $formatPersen($gap['persen_ytd']) }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-3">
                                                <p class="font-bold text-ttdk-neutral-700 mb-1">
                                                    Kendala Bulan {{ $namaBulan }}
                                                </p>
                                                <p class="text-ttdk-neutral-800 leading-relaxed">
                                                    {{ filled($gap['kendala']) ? $gap['kendala'] : 'Kendala lapangan belum dicatat pada periode ini.' }}
                                                </p>
                                            </div>
                                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-3">
                                                <p class="font-bold text-ttdk-neutral-700 mb-1">
                                                    Rencana Tindak Lanjut (RTL)
                                                </p>
                                                <p class="text-ttdk-neutral-800 leading-relaxed">
                                                    {{ filled($gap['rencana_tindak_lanjut']) ? $gap['rencana_tindak_lanjut'] : 'Rencana tindak lanjut belum dicatat.' }}
                                                </p>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        @endif
    </div>
@endsection
