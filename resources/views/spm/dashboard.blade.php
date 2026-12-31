@extends('layouts.app')

@section('title', "Dashboard Monitoring SPM {$monthOptions[$bulan]} {$tahun} - PKM Merdeka")

@section('content')
    @php
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $dashboardIndicators = collect($groupedIndikators)
            ->flatMap(function ($rows, $klasterNama) {
                return collect($rows)->map(function ($row) use ($klasterNama) {
                    $indikator = data_get($row, 'indikator');
                    $kategori = data_get($row, 'kategori');
                    $kategoriValue = $kategori instanceof \BackedEnum ? $kategori->value : (string) $kategori;
                    $persenYtd = data_get($row, 'persen_ytd');
                    $persenBulan = data_get($row, 'persen_bulan');

                    return [
                        'id' => data_get($indikator, 'id') ?? data_get($row, 'indikator_id'),
                        'kode' => data_get($indikator, 'kode', data_get($row, 'kode', '-')),
                        'nama_indikator' => data_get($indikator, 'nama_indikator', data_get($row, 'nama_indikator', '-')),
                        'satuan_sasaran' => data_get($indikator, 'satuan_sasaran', data_get($row, 'satuan_sasaran', '-')),
                        'definisi_operasional' => data_get($indikator, 'definisi_operasional', data_get($row, 'definisi_operasional', '-')),
                        'urutan' => (int) data_get($indikator, 'urutan', data_get($row, 'urutan', 0)),
                        'klaster_nama' => $klasterNama,
                        'pj_user_id' => data_get($row, 'pj_user_id'),
                        'pj_nama' => data_get($row, 'pj_nama', 'Belum ditentukan'),
                        'bukti_count' => (int) data_get($row, 'bukti_count', 0),
                        'target_tahunan' => (float) data_get($row, 'target_tahunan', 0),
                        'capaian_bulan' => (float) data_get($row, 'capaian_bulan', 0),
                        'capaian_ytd' => (float) data_get($row, 'capaian_ytd', 0),
                        'target_proporsional_persen' => (float) data_get($row, 'target_proporsional_persen', 100),
                        'persen_ytd' => $persenYtd !== null ? (float) $persenYtd : null,
                        'persen_bulan' => $persenBulan !== null ? (float) $persenBulan : null,
                        'gap_sasaran' => (float) data_get($row, 'gap_sasaran', 0),
                        'melebihi_target' => (bool) data_get($row, 'melebihi_target', false),
                        'kategori' => $kategoriValue,
                        'kendala' => data_get($row, 'kendala'),
                        'rencana_tindak_lanjut' => data_get($row, 'rencana_tindak_lanjut'),
                    ];
                });
            })
            ->sortBy('urutan')
            ->values();

        $clusterNames = $groupedIndikators->keys()->values();
        $fmt = static fn ($value): string => number_format((float) $value, 0, ',', '.');
        $fmtPercent = static function ($value): string {
            if ($value === null) {
                return '—';
            }

            return number_format((float) $value, 2, ',', '.') . '%';
        };
        $periodeStatusLabel = $periode?->status?->label() ?? 'Terbuka';
        $isPeriodeLocked = $periode?->isLocked() ?? false;
    @endphp

    <div id="spm-dashboard" class="flex flex-col gap-6 px-2 py-4 font-sans text-ttdk-text-primary sm:px-4">
        <div id="spm-toast-container" class="fixed bottom-5 right-5 z-[70] flex flex-col gap-2"></div>

        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'dashboard'])
        @include('components.flash-alerts')

        {{-- Header & Kontrol Filter (SATUSEHAT Card Surface) --}}
        <header class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-ttdk-24 leading-ttdk-heading font-extrabold tracking-tight text-ttdk-text-primary">
                            Dashboard Monitoring Standar Pelayanan Minimal 
                        </h1>
                        <span
                            class="inline-flex items-center rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1 text-ttdk-12 font-semibold text-ttdk-brand-700 tabular-nums">
                            {{ $tahun }}
                        </span>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-ttdk-full border px-3 py-1 text-ttdk-12 font-semibold {{ $isPeriodeLocked ? 'border-ttdk-warning-200 bg-ttdk-warning-100 text-ttdk-text-warning-strong' : 'border-ttdk-success-200 bg-ttdk-success-100 text-ttdk-text-success-strong' }}">
                            <i class="fa-solid {{ $isPeriodeLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                            <span>Periode {{ $periodeStatusLabel }}</span>
                        </span>
                    </div>
                    <p class="mt-1 text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                        Puskesmas Merdeka · Integrasi Layanan Primer (ILP)
                    </p>
                    <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">
                        Periode {{ $monthOptions[$bulan] ?? $bulan }} {{ $tahun }} · Status: {{ $periodeStatusLabel }}
                    </p>
                </div>

                <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-end gap-2.5">
                    <div>
                        <label for="tahun" class="form-label mb-1 block text-ttdk-12">Tahun</label>
                        <select id="tahun" name="tahun" class="spm-select tabular-nums">
                            @foreach ($yearOptions as $year)
                                <option value="{{ $year }}" @selected((int) $tahun === (int) $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="bulan" class="form-label mb-1 block text-ttdk-12">Bulan</label>
                        <select id="bulan" name="bulan" class="spm-select">
                            @foreach ($monthOptions as $month => $monthName)
                                <option value="{{ $month }}" @selected((int) $bulan === (int) $month)>{{ $monthName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="spm-btn-primary">
                        Terapkan
                    </button>
                </form>
            </div>

            @if ($dashboardIndicators->isNotEmpty())
                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-ttdk-stroke-subtle pt-4">
                    <div class="flex flex-wrap items-center gap-2" id="status-pills" role="group" aria-label="Filter status capaian">
                        <span class="mr-1 text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">Status:</span>
                        <button type="button" data-status="ALL" aria-pressed="true"
                            class="status-pill is-active min-h-11 rounded-ttdk-full border border-ttdk-stroke-divider bg-ttdk-bg-card px-4 py-2 text-ttdk-12 font-semibold text-ttdk-text-secondary transition-colors hover:border-ttdk-brand-700 hover:text-ttdk-brand-700">
                            Semua
                        </button>
                        <button type="button" data-status="tercapai" aria-pressed="false"
                            class="status-pill min-h-11 rounded-ttdk-full border border-ttdk-stroke-divider bg-ttdk-bg-card px-4 py-2 text-ttdk-12 font-semibold text-ttdk-text-secondary transition-colors hover:border-ttdk-brand-700 hover:text-ttdk-brand-700">
                            Tercapai
                        </button>
                        <button type="button" data-status="hampir_tercapai" aria-pressed="false"
                            class="status-pill min-h-11 rounded-ttdk-full border border-ttdk-stroke-divider bg-ttdk-bg-card px-4 py-2 text-ttdk-12 font-semibold text-ttdk-text-secondary transition-colors hover:border-ttdk-brand-700 hover:text-ttdk-brand-700">
                            Hampir Tercapai
                        </button>
                        <button type="button" data-status="perlu_perhatian" aria-pressed="false"
                            class="status-pill min-h-11 rounded-ttdk-full border border-ttdk-stroke-divider bg-ttdk-bg-card px-4 py-2 text-ttdk-12 font-semibold text-ttdk-text-secondary transition-colors hover:border-ttdk-brand-700 hover:text-ttdk-brand-700">
                            Perlu Perhatian
                        </button>
                        @if (($kpi['indikator_belum_ada_target'] ?? 0) > 0)
                            <button type="button" data-status="belum_ada_target" aria-pressed="false"
                                class="status-pill min-h-11 rounded-ttdk-full border border-ttdk-stroke-divider bg-ttdk-bg-card px-4 py-2 text-ttdk-12 font-semibold text-ttdk-text-secondary transition-colors hover:border-ttdk-brand-700 hover:text-ttdk-brand-700">
                                Belum Ada Target
                            </button>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <label class="text-ttdk-12 font-semibold text-ttdk-text-secondary" for="cluster-filter">Klaster</label>
                        <select id="cluster-filter" class="spm-select max-w-xs">
                            <option value="ALL">Semua Klaster ({{ $clusterNames->count() }})</option>
                            @foreach ($clusterNames as $clusterName)
                                <option value="{{ $clusterName }}">{{ $clusterName }}</option>
                            @endforeach
                        </select>
                        <span class="text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                            Menampilkan <strong id="filter-count-label" class="text-ttdk-text-primary">{{ $dashboardIndicators->count() }}</strong> dari {{ $dashboardIndicators->count() }} indikator
                        </span>
                        <button id="export-csv-btn" type="button" class="spm-btn-subtle">
                            <i class="fa-solid fa-file-arrow-down text-xs" aria-hidden="true"></i>
                            <span>Ekspor CSV</span>
                        </button>
                    </div>
                </div>
            @endif
        </header>

        {{-- Banner Peringatan Target Kosong --}}
        @if (($kpi['total_indikator'] ?? 0) > 0 && ($kpi['indikator_bertarget'] ?? 0) === 0)
            <section role="status"
                class="flex items-start gap-3 rounded-ttdk-lg border border-ttdk-stroke-warning bg-ttdk-warning-100 px-5 py-4 shadow-ttdk-sm">
                <i class="fa-solid fa-triangle-exclamation mt-0.5 text-base text-ttdk-text-warning-strong" aria-hidden="true"></i>
                <div>
                    <h2 class="text-ttdk-14 font-bold text-ttdk-text-warning-strong">
                        Belum Ada Target Sasaran {{ $tahun }}
                    </h2>
                    <p class="mt-1 text-ttdk-14 leading-ttdk-body text-ttdk-neutral-800">
                        Belum ada target sasaran tahun {{ $tahun }} untuk Puskesmas Merdeka. Tetapkan jumlah sasaran tiap indikator agar persentase capaian dapat dihitung.
                    </p>
                </div>
            </section>
        @endif

        @if ($dashboardIndicators->isEmpty())
            <section class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card px-6 py-14 text-center shadow-ttdk-sm">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-ttdk-md bg-ttdk-brand-subtle text-ttdk-brand-700">
                    <i class="fa-solid fa-chart-column text-lg" aria-hidden="true"></i>
                </div>
                <h2 class="mt-4 text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                    Belum ada indikator SPM aktif
                </h2>
                <p class="mt-1 text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                    Saat ini belum tersedia indikator SPM aktif untuk periode {{ $monthOptions[$bulan] ?? $bulan }} {{ $tahun }}.
                </p>
            </section>
        @else
            <div class="flex flex-col gap-6">
                {{-- Ringkasan KPI (4 Kartu) --}}
                <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan KPI">
                    <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                        <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                            Rata-rata Capaian YTD
                        </p>
                        <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-brand-700 tabular-nums">
                            {{ $fmtPercent($kpi['rata_rata_persen_ytd'] ?? null) }}
                        </p>
                        <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                            Target proporsional: <strong class="text-ttdk-text-primary">{{ $fmtPercent($kpi['target_proporsional_persen'] ?? 100) }}</strong>
                        </p>
                    </article>

                    <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                        <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                            Indikator Tercapai
                        </p>
                        <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-primary tabular-nums">
                            {{ $kpi['tercapai_count'] ?? 0 }}
                            <span class="text-ttdk-16 font-semibold text-ttdk-text-disabled">/ {{ $kpi['total_indikator'] ?? 0 }}</span>
                        </p>
                        <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                            {{ $kpi['melebihi_target_count'] ?? 0 }} indikator melebihi target
                        </p>
                    </article>

                    <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                        <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                            Total Gap Sasaran
                        </p>
                        <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-error tabular-nums">
                            {{ $fmt($kpi['total_gap_sasaran'] ?? 0) }}
                        </p>
                        <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                            Sasaran belum terlayani secara kumulatif
                        </p>
                    </article>

                    <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                        <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                            Status Capaian
                        </p>
                        <div class="mt-3 space-y-2 text-ttdk-14">
                            <div class="flex items-center justify-between">
                                <span class="text-ttdk-text-secondary">Hampir Tercapai</span>
                                <strong class="font-bold text-ttdk-text-warning-strong tabular-nums">{{ $kpi['hampir_tercapai_count'] ?? 0 }}</strong>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-ttdk-text-secondary">Perlu Perhatian</span>
                                <strong class="font-bold text-ttdk-text-error tabular-nums">{{ $kpi['perlu_perhatian_count'] ?? 0 }}</strong>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-ttdk-text-secondary">Belum Ada Target</span>
                                <strong class="font-bold text-ttdk-text-primary tabular-nums">{{ $kpi['indikator_belum_ada_target'] ?? 0 }}</strong>
                            </div>
                        </div>
                    </article>
                </section>

                {{-- Grafik Utama --}}
                <section class="grid grid-cols-1 gap-6 lg:grid-cols-3" aria-label="Visualisasi capaian indikator">
                    <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg lg:col-span-2">
                        <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                            Capaian YTD per Indikator SPM (%)
                        </h2>
                        <p class="mb-4 mt-1 text-ttdk-12 text-ttdk-text-secondary">
                            Perbandingan capaian kumulatif terhadap target tahunan.
                        </p>
                        <div class="relative h-[390px]"><canvas id="ytdBarChart"></canvas></div>
                    </article>

                    <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
                        <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                            Distribusi Status Capaian
                        </h2>
                        <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                            Jumlah indikator berdasarkan kategori.
                        </p>
                        <div class="relative mx-auto my-4 h-[240px] max-w-[280px]"><canvas id="statusDonutChart"></canvas></div>
                        <div id="donut-legend" class="space-y-2 border-t border-ttdk-stroke-subtle pt-3 text-ttdk-14"></div>
                    </article>
                </section>

                {{-- Perbandingan Performa per Klaster ILP --}}
                <section class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
                    <div class="mb-5">
                        <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                            Perbandingan Performa per Klaster ILP
                        </h2>
                        <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                            Rata-rata capaian YTD dan gap sasaran per klaster pengampu.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
                        <div class="space-y-3 lg:col-span-5">
                            @forelse($klasterSummary as $klaster)
                                <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50/70 p-ttdk-md">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <h3 class="text-ttdk-14 font-bold text-ttdk-text-primary">
                                                {{ $klaster['nama_klaster'] ?? '-' }}
                                            </h3>
                                            <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                                                {{ $klaster['total_indikator'] ?? 0 }} indikator · {{ $klaster['tercapai_count'] ?? 0 }} tercapai
                                            </p>
                                        </div>
                                        <span
                                            class="rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1 text-ttdk-12 font-bold text-ttdk-brand-700 tabular-nums">
                                            {{ $fmtPercent($klaster['rata_rata_persen_ytd'] ?? null) }}
                                        </span>
                                    </div>
                                    <div class="mt-3 flex items-center justify-between border-t border-ttdk-stroke-subtle pt-2.5 text-ttdk-12">
                                        <span class="text-ttdk-text-secondary">Gap Sasaran</span>
                                        <strong class="font-bold text-ttdk-text-error tabular-nums">
                                            {{ $fmt($klaster['total_gap_sasaran'] ?? 0) }}
                                        </strong>
                                    </div>
                                </div>
                            @empty
                                <p class="text-ttdk-14 text-ttdk-text-secondary">Belum ada ringkasan klaster.</p>
                            @endforelse
                        </div>
                        <div class="relative h-[300px] lg:col-span-7"><canvas id="clusterComparisonChart"></canvas></div>
                    </div>
                </section>

                {{-- Panel Audit Kelengkapan Data --}}
                <section class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                        Panel Audit Kelengkapan Data
                    </h2>
                    <p class="mb-5 mt-1 text-ttdk-12 text-ttdk-text-secondary">
                        Temuan administratif yang dihitung dari data indikator periode terpilih.
                    </p>
                    <div id="audit-alerts-grid" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4"></div>
                </section>

                {{-- Tabel Daftar & Prioritas Intervensi Indikator SPM --}}
                <section class="overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-sm">
                    <div class="flex flex-col gap-4 border-b border-ttdk-stroke-subtle p-ttdk-md sm:p-ttdk-lg lg:flex-row lg:items-end lg:justify-between">
                        <div>
                            <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                                Daftar &amp; Prioritas Intervensi Indikator SPM
                            </h2>
                            <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                                Cari, urutkan, dan buka detail indikator untuk melihat capaian serta rencana tindak lanjut.
                            </p>
                        </div>
                        <div class="flex flex-col gap-2.5 sm:flex-row">
                            <label for="table-search" class="sr-only">Cari indikator SPM</label>
                            <input id="table-search" type="search" placeholder="Cari kode, indikator, atau PJ..."
                                class="spm-input min-w-[240px]">
                            <label for="table-sort" class="sr-only">Urutkan indikator</label>
                            <select id="table-sort" class="spm-select">
                                <option value="urutan">Urutan SPM</option>
                                <option value="gap_desc">Gap Terbesar</option>
                                <option value="ytd_asc">Capaian Terendah</option>
                                <option value="ytd_desc">Capaian Tertinggi</option>
                            </select>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[950px] border-collapse text-left">
                            <thead class="border-b border-ttdk-stroke-subtle bg-ttdk-neutral-50 text-ttdk-12 uppercase tracking-wider text-ttdk-text-secondary">
                                <tr>
                                    <th class="px-4 py-3.5 font-semibold">Kode</th>
                                    <th class="px-4 py-3.5 font-semibold">Nama Indikator &amp; Klaster</th>
                                    <th class="px-4 py-3.5 font-semibold">Penanggung Jawab</th>
                                    <th class="px-4 py-3.5 text-right font-semibold">Target / YTD</th>
                                    <th class="px-4 py-3.5 font-semibold">Progres</th>
                                    <th class="px-4 py-3.5 text-right font-semibold">Gap</th>
                                    <th class="px-4 py-3.5 font-semibold">Status</th>
                                    <th class="px-4 py-3.5 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="spm-table-body" class="divide-y divide-ttdk-stroke-subtle text-ttdk-14"></tbody>
                        </table>
                    </div>
                    <div id="table-empty-state" class="hidden px-4 py-12 text-center">
                        <p class="font-semibold text-ttdk-text-primary">Tidak ada indikator yang cocok.</p>
                        <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">Ubah filter status, klaster, atau kata kunci pencarian Anda.</p>
                    </div>
                </section>

                <footer class="pb-4 text-center text-ttdk-12 text-ttdk-text-disabled">
                    Dashboard Monitoring Standar Pelayanan Minimal (SPM) · Puskesmas Merdeka · ILP
                </footer>
            </div>
        @endif
    </div>

    {{-- Modal Detail Indikator (SATUSEHAT Modal Surface) --}}
    <div id="detail-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-ttdk-bg-overlay p-4"
        role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-lg">
            <div class="flex items-start justify-between gap-4 border-b border-ttdk-stroke-subtle bg-ttdk-neutral-50/70 p-ttdk-md sm:p-ttdk-lg">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="modal-kode"
                            class="rounded-ttdk-xs bg-ttdk-brand-subtle px-2.5 py-1 font-mono text-ttdk-12 font-bold text-ttdk-brand-800"></span>
                        <span id="modal-status-badge"
                            class="rounded-ttdk-full border px-2.5 py-1 text-ttdk-12 font-semibold"></span>
                    </div>
                    <h3 id="modal-title" class="mt-2 text-ttdk-18 leading-ttdk-heading font-bold text-ttdk-text-primary"></h3>
                    <p id="modal-klaster" class="mt-1 text-ttdk-12 text-ttdk-text-secondary"></p>
                </div>
                <button id="close-modal-btn" type="button"
                    class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-ttdk-sm text-ttdk-text-secondary transition-colors hover:bg-ttdk-neutral-100 hover:text-ttdk-text-primary"
                    aria-label="Tutup dialog">
                    <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                </button>
            </div>

            <div class="space-y-5 overflow-y-auto p-ttdk-md text-ttdk-14 sm:p-ttdk-lg">
                <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-ttdk-md">
                    <p class="mb-1 text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Definisi Operasional
                    </p>
                    <p id="modal-definisi" class="leading-ttdk-body text-ttdk-neutral-800"></p>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-bg-card p-3">
                        <p class="text-ttdk-12 text-ttdk-text-secondary">Target Tahunan</p>
                        <strong id="modal-target" class="mt-1 block text-ttdk-16 font-bold text-ttdk-text-primary tabular-nums"></strong>
                    </div>
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-bg-card p-3">
                        <p class="text-ttdk-12 text-ttdk-text-secondary">Capaian YTD</p>
                        <strong id="modal-ytd" class="mt-1 block text-ttdk-16 font-bold text-ttdk-text-primary tabular-nums"></strong>
                    </div>
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-bg-card p-3">
                        <p class="text-ttdk-12 text-ttdk-text-secondary">Persen YTD</p>
                        <strong id="modal-persen-ytd" class="mt-1 block text-ttdk-16 font-bold text-ttdk-brand-700 tabular-nums"></strong>
                    </div>
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-bg-card p-3">
                        <p class="text-ttdk-12 text-ttdk-text-secondary">Gap Sasaran</p>
                        <strong id="modal-gap" class="mt-1 block text-ttdk-16 font-bold text-ttdk-text-error tabular-nums"></strong>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-2 rounded-ttdk-md border border-ttdk-stroke-subtle p-ttdk-md">
                        <p class="flex justify-between gap-2">
                            <span class="text-ttdk-text-secondary">Satuan</span>
                            <strong id="modal-satuan" class="text-right text-ttdk-text-primary"></strong>
                        </p>
                        <p class="flex justify-between gap-2">
                            <span class="text-ttdk-text-secondary">Penanggung Jawab</span>
                            <strong id="modal-pj" class="text-right text-ttdk-text-primary"></strong>
                        </p>
                        <p class="flex justify-between gap-2">
                            <span class="text-ttdk-text-secondary">Bukti Dukung</span>
                            <strong id="modal-bukti" class="text-right text-ttdk-text-primary"></strong>
                        </p>
                    </div>
                    <div class="space-y-2 rounded-ttdk-md border border-ttdk-stroke-subtle p-ttdk-md">
                        <p class="flex justify-between gap-2">
                            <span class="text-ttdk-text-secondary">Capaian Bulan</span>
                            <strong id="modal-capaian-bulan" class="tabular-nums text-ttdk-text-primary"></strong>
                        </p>
                        <p class="flex justify-between gap-2">
                            <span class="text-ttdk-text-secondary">Persen Bulan</span>
                            <strong id="modal-persen-bulan" class="tabular-nums text-ttdk-text-primary"></strong>
                        </p>
                        <p class="flex justify-between gap-2">
                            <span class="text-ttdk-text-secondary">Target Proporsional</span>
                            <strong id="modal-target-prop" class="tabular-nums text-ttdk-text-primary"></strong>
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-ttdk-md">
                        <p class="mb-1 text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">Kendala</p>
                        <p id="modal-kendala" class="leading-ttdk-body text-ttdk-neutral-800"></p>
                    </div>
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-ttdk-md">
                        <p class="mb-1 text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">Rencana Tindak Lanjut</p>
                        <p id="modal-rtl" class="leading-ttdk-body text-ttdk-neutral-800"></p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end border-t border-ttdk-stroke-subtle bg-ttdk-neutral-50/70 px-5 py-3.5">
                <button id="close-modal-footer-btn" type="button" class="spm-btn-secondary">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .status-pill.is-active {
            background-color: var(--ttdk-brand-700);
            color: var(--ttdk-color-neutral-white);
            border-color: var(--ttdk-brand-700);
        }

        .status-pill.is-active:hover {
            background-color: var(--ttdk-brand-800);
            color: var(--ttdk-color-neutral-white);
            border-color: var(--ttdk-brand-800);
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const allIndicators = {{ Js::from($dashboardIndicators) }};
            const clusterSummary = {{ Js::from(collect($klasterSummary)->values()) }};

            if (!allIndicators.length) {
                return;
            }

            const cssToken = (name, fallback) =>
                getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;

            const colors = {
                brandPrimary: cssToken('--ttdk-chart-single-data-primary', '#16b3ac'),
                success: cssToken('--ttdk-color-green-500', '#3cc14e'),
                warning: cssToken('--ttdk-color-yellow-500', '#eebb04'),
                error: cssToken('--ttdk-color-red-500', '#f02d2d'),
                errorSoft: cssToken('--ttdk-chart-categorical-data-03', '#f46767'),
                neutral: cssToken('--ttdk-color-neutral-400', '#969ba2'),
                textSecondary: cssToken('--ttdk-text-icon-secondary', '#62686f'),
                strokeSubtle: cssToken('--ttdk-stroke-subtle', '#e4e5e7'),
                cardBg: cssToken('--ttdk-bg-card', '#ffffff'),
            };

            if (typeof Chart !== 'undefined') {
                Chart.defaults.font.family = "'Manrope', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
                Chart.defaults.color = colors.textSecondary;
            }

            const state = {
                cluster: 'ALL',
                status: 'ALL',
                search: '',
                sort: 'urutan'
            };
            let ytdChart, donutChart, clusterChart;

            const escapeHtml = str => String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const number = n => new Intl.NumberFormat('id-ID', {
                maximumFractionDigits: 0
            }).format(Number(n || 0));

            const percent = n => n === null || n === undefined
                ? '—'
                : new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(Number(n)) + '%';

            const statusMeta = key => ({
                tercapai: {
                    label: 'Tercapai',
                    color: colors.success,
                    badge: 'bg-ttdk-success-100 text-ttdk-text-success-strong border-ttdk-success-200',
                    bar: 'bg-ttdk-success-500',
                    dot: 'bg-ttdk-success-500'
                },
                hampir_tercapai: {
                    label: 'Hampir Tercapai',
                    color: colors.warning,
                    badge: 'bg-ttdk-warning-100 text-ttdk-text-warning-strong border-ttdk-warning-200',
                    bar: 'bg-ttdk-warning-500',
                    dot: 'bg-ttdk-warning-500'
                },
                perlu_perhatian: {
                    label: 'Perlu Perhatian',
                    color: colors.error,
                    badge: 'bg-ttdk-error-100 text-ttdk-text-error-strong border-ttdk-error-200',
                    bar: 'bg-ttdk-error-500',
                    dot: 'bg-ttdk-error-500'
                },
                belum_ada_target: {
                    label: 'Belum Ada Target',
                    color: colors.neutral,
                    badge: 'bg-ttdk-neutral-50 text-ttdk-text-secondary border-ttdk-stroke-subtle',
                    bar: 'bg-ttdk-neutral-300',
                    dot: 'bg-ttdk-neutral-400'
                }
            })[key] || {
                label: 'Belum Ada Target',
                color: colors.neutral,
                badge: 'bg-ttdk-neutral-50 text-ttdk-text-secondary border-ttdk-stroke-subtle',
                bar: 'bg-ttdk-neutral-300',
                dot: 'bg-ttdk-neutral-400'
            };

            const filtered = () => allIndicators.filter(d =>
                (state.cluster === 'ALL' || d.klaster_nama === state.cluster) &&
                (state.status === 'ALL' || d.kategori === state.status)
            );

            const tableRows = () => {
                const q = state.search.trim().toLocaleLowerCase('id');
                return filtered()
                    .filter(d => !q || [d.kode, d.nama_indikator, d.klaster_nama, d.pj_nama].some(v =>
                        String(v || '').toLocaleLowerCase('id').includes(q)
                    ))
                    .sort((a, b) => {
                        if (state.sort === 'gap_desc') return b.gap_sasaran - a.gap_sasaran;
                        if (state.sort === 'ytd_asc') return (a.persen_ytd ?? -1) - (b.persen_ytd ?? -1);
                        if (state.sort === 'ytd_desc') return (b.persen_ytd ?? -1) - (a.persen_ytd ?? -1);
                        return a.urutan - b.urutan;
                    });
            };

            function renderCharts(data) {
                const legendEl = document.getElementById('donut-legend');
                const kategoriKeys = ['tercapai', 'hampir_tercapai', 'perlu_perhatian'];
                const belumTargetCount = data.filter(d => d.kategori === 'belum_ada_target').length;
                if (belumTargetCount > 0) {
                    kategoriKeys.push('belum_ada_target');
                }
                const counts = kategoriKeys.map(k => data.filter(d => d.kategori === k).length);

                if (legendEl) {
                    legendEl.innerHTML = kategoriKeys.map((k, i) => `
                        <div class="flex items-center justify-between text-ttdk-14">
                            <span class="inline-flex items-center gap-2 text-ttdk-text-secondary">
                                <span class="h-2.5 w-2.5 rounded-full ${statusMeta(k).dot}" aria-hidden="true"></span>
                                <span>${escapeHtml(statusMeta(k).label)}</span>
                            </span>
                            <strong class="font-bold text-ttdk-text-primary tabular-nums">${counts[i]} <small class="font-normal text-ttdk-text-disabled">(${data.length ? (counts[i] / data.length * 100).toFixed(1).replace('.', ',') : '0,0'}%)</small></strong>
                        </div>
                    `).join('');
                }

                if (typeof Chart === 'undefined') {
                    return;
                }

                const ytdCanvas = document.getElementById('ytdBarChart');
                if (ytdCanvas) {
                    const labels = data.map(d => d.kode);
                    const ytdValues = data.map(d => Number(d.persen_ytd ?? 0));
                    if (ytdChart) ytdChart.destroy();
                    ytdChart = new Chart(ytdCanvas, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Capaian YTD (%)',
                                data: ytdValues,
                                backgroundColor: data.map(d => statusMeta(d.kategori).color),
                                borderRadius: 6
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                x: {
                                    min: 0,
                                    max: Math.max(110, Math.ceil(Math.max(0, ...ytdValues) / 10) * 10),
                                    grid: {
                                        color: colors.strokeSubtle
                                    },
                                    ticks: {
                                        callback: v => v + '%'
                                    }
                                },
                                y: {
                                    grid: {
                                        display: false
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    callbacks: {
                                        title: items => {
                                            const d = data[items[0].dataIndex];
                                            return `${d.kode} — ${d.nama_indikator}`;
                                        },
                                        label: item => {
                                            const d = data[item.dataIndex];
                                            return `${percent(d.persen_ytd)} (${number(d.capaian_ytd)} / ${number(d.target_tahunan)})`;
                                        }
                                    }
                                }
                            }
                        }
                    });
                }

                const donutCanvas = document.getElementById('statusDonutChart');
                if (donutCanvas) {
                    if (donutChart) donutChart.destroy();
                    donutChart = new Chart(donutCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: kategoriKeys.map(k => statusMeta(k).label),
                            datasets: [{
                                data: counts,
                                backgroundColor: kategoriKeys.map(k => statusMeta(k).color),
                                borderColor: colors.cardBg,
                                borderWidth: 3
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '70%',
                            plugins: {
                                legend: {
                                    display: false
                                }
                            }
                        }
                    });
                }

                const clusterCanvas = document.getElementById('clusterComparisonChart');
                if (clusterCanvas) {
                    if (clusterChart) clusterChart.destroy();
                    clusterChart = new Chart(clusterCanvas, {
                        type: 'bar',
                        data: {
                            labels: clusterSummary.map(c => c.nama_klaster),
                            datasets: [{
                                    label: 'Rata-rata YTD (%)',
                                    data: clusterSummary.map(c => Number(c.rata_rata_persen_ytd || 0)),
                                    backgroundColor: colors.brandPrimary,
                                    borderRadius: 6,
                                    yAxisID: 'y'
                                },
                                {
                                    label: 'Gap Sasaran',
                                    data: clusterSummary.map(c => Number(c.total_gap_sasaran || 0)),
                                    backgroundColor: colors.errorSoft,
                                    borderRadius: 6,
                                    yAxisID: 'y1'
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                x: {
                                    grid: {
                                        display: false
                                    }
                                },
                                y: {
                                    min: 0,
                                    max: 110,
                                    grid: {
                                        color: colors.strokeSubtle
                                    },
                                    ticks: {
                                        callback: v => v + '%'
                                    }
                                },
                                y1: {
                                    position: 'right',
                                    min: 0,
                                    grid: {
                                        drawOnChartArea: false
                                    }
                                }
                            }
                        }
                    });
                }
            }

            function renderAudit() {
                const container = document.getElementById('audit-alerts-grid');
                if (!container) return;

                const noPj = allIndicators.filter(d => !d.pj_user_id);
                const noMonthly = allIndicators.filter(d => Number(d.capaian_bulan) === 0);
                const noEvidence = allIndicators.filter(d => Number(d.bukti_count) === 0);
                const noRtl = allIndicators.filter(d => d.target_tahunan > 0 && Number(d.persen_ytd ?? 0) < 100 && (!d.kendala || !d.rencana_tindak_lanjut));

                const alerts = [{
                        title: `${noPj.length} indikator tanpa penanggung jawab`,
                        desc: noPj.length ? noPj.map(d => d.kode).join(', ') :
                            'Seluruh indikator telah memiliki penanggung jawab.',
                        tone: noPj.length ? 'warning' : 'success'
                    },
                    {
                        title: `${noMonthly.length} indikator belum memiliki capaian bulan berjalan`,
                        desc: noMonthly.length ? noMonthly.map(d => d.kode).join(', ') :
                            'Seluruh indikator memiliki input capaian bulan berjalan.',
                        tone: noMonthly.length ? 'warning' : 'success'
                    },
                    {
                        title: `${noEvidence.length} indikator belum memiliki bukti dukung`,
                        desc: noEvidence.length ? noEvidence.map(d => d.kode).join(', ') :
                            'Bukti dukung telah tersedia untuk seluruh indikator.',
                        tone: noEvidence.length ? 'error' : 'success'
                    },
                    {
                        title: `${noRtl.length} indikator belum mencapai target dan belum lengkap kendala/RTL`,
                        desc: noRtl.length ? noRtl.map(d => d.kode).join(', ') :
                            'Kendala dan RTL telah terisi atau target sudah tercapai.',
                        tone: noRtl.length ? 'error' : 'success'
                    }
                ];

                const toneClass = {
                    error: 'border-ttdk-error-200 bg-ttdk-error-100/70 text-ttdk-text-error-strong',
                    warning: 'border-ttdk-warning-200 bg-ttdk-warning-100/80 text-ttdk-text-warning-strong',
                    success: 'border-ttdk-success-200 bg-ttdk-success-100/70 text-ttdk-text-success-strong'
                };

                container.innerHTML = alerts.map(a => `
                    <article class="rounded-ttdk-md border p-4 ${toneClass[a.tone]}">
                        <h3 class="text-ttdk-14 font-bold">${escapeHtml(a.title)}</h3>
                        <p class="mt-1 text-ttdk-12 leading-ttdk-body text-ttdk-neutral-700">${escapeHtml(a.desc)}</p>
                    </article>
                `).join('');
            }

            function renderTable() {
                const rows = tableRows();
                const tbody = document.getElementById('spm-table-body');
                const countLabel = document.getElementById('filter-count-label');
                const emptyState = document.getElementById('table-empty-state');

                if (countLabel) countLabel.textContent = filtered().length;
                if (emptyState) emptyState.classList.toggle('hidden', rows.length > 0);
                if (!tbody) return;

                tbody.innerHTML = rows.map(d => {
                    const m = statusMeta(d.kategori);
                    const width = d.persen_ytd === null ? 0 : Math.min(100, Math.max(0, Number(d.persen_ytd)));
                    const targetDisplay = d.target_tahunan > 0 ? number(d.target_tahunan) : '—';
                    const gapDisplay = d.target_tahunan > 0 ? number(d.gap_sasaran) : '—';

                    return `<tr class="group cursor-pointer transition-colors hover:bg-ttdk-brand-subtle/40" data-kode="${escapeHtml(d.kode)}">
                        <td class="whitespace-nowrap px-4 py-3.5"><span class="rounded-ttdk-xs bg-ttdk-brand-subtle px-2.5 py-1 font-mono text-ttdk-12 font-bold text-ttdk-brand-800">${escapeHtml(d.kode)}</span></td>
                        <td class="px-4 py-3.5"><div class="font-semibold text-ttdk-text-primary">${escapeHtml(d.nama_indikator)}</div><div class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">${escapeHtml(d.klaster_nama)}</div></td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-ttdk-12 ${d.pj_user_id ? 'text-ttdk-neutral-700' : 'italic text-ttdk-text-warning-strong'}">${escapeHtml(d.pj_nama || 'Belum ditentukan')}</td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-right tabular-nums"><strong class="text-ttdk-text-primary">${number(d.capaian_ytd)}</strong><div class="text-ttdk-12 text-ttdk-text-disabled">dari ${targetDisplay}</div></td>
                        <td class="min-w-[150px] px-4 py-3.5"><div class="mb-1 flex justify-between text-ttdk-12 tabular-nums"><strong class="text-ttdk-text-primary">${percent(d.persen_ytd)}</strong>${d.melebihi_target ? '<span class="font-semibold text-ttdk-text-success-strong">+Target</span>' : ''}</div><div class="h-2 overflow-hidden rounded-full bg-ttdk-neutral-100"><div class="h-full rounded-full ${m.bar}" style="width:${width}%"></div></div></td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-right font-bold tabular-nums ${d.gap_sasaran > 0 ? 'text-ttdk-text-error' : 'text-ttdk-text-success-strong'}">${gapDisplay}</td>
                        <td class="whitespace-nowrap px-4 py-3.5"><span class="rounded-ttdk-full border px-2.5 py-1 text-ttdk-12 font-semibold ${m.badge}">${escapeHtml(m.label)}</span></td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-center"><button type="button" class="min-h-9 rounded-ttdk-sm border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1.5 text-ttdk-12 font-semibold text-ttdk-brand-800 transition-colors hover:bg-ttdk-brand-100" data-detail="${escapeHtml(d.kode)}">Lihat Detail</button></td>
                    </tr>`;
                }).join('');
            }

            function openDetail(kode) {
                const d = allIndicators.find(x => x.kode === kode);
                if (!d) return;
                const m = statusMeta(d.kategori);
                const set = (id, value) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = value ?? '-';
                };

                set('modal-kode', d.kode);
                set('modal-title', d.nama_indikator);
                set('modal-klaster', d.klaster_nama);
                set('modal-status-badge', m.label);

                const badgeEl = document.getElementById('modal-status-badge');
                if (badgeEl) {
                    badgeEl.className = `rounded-ttdk-full border px-2.5 py-1 text-ttdk-12 font-semibold ${m.badge}`;
                }

                set('modal-definisi', d.definisi_operasional || 'Belum tersedia.');
                set('modal-target', d.target_tahunan > 0 ? number(d.target_tahunan) : '—');
                set('modal-ytd', number(d.capaian_ytd));
                set('modal-persen-ytd', percent(d.persen_ytd));
                set('modal-gap', d.target_tahunan > 0 ? number(d.gap_sasaran) : '—');
                set('modal-satuan', d.satuan_sasaran);
                set('modal-pj', d.pj_nama);
                set('modal-bukti', `${d.bukti_count} dokumen`);
                set('modal-capaian-bulan', number(d.capaian_bulan));
                set('modal-persen-bulan', percent(d.persen_bulan));
                set('modal-target-prop', percent(d.target_proporsional_persen));
                set('modal-kendala', d.kendala || 'Belum diisi oleh penanggung jawab.');
                set('modal-rtl', d.rencana_tindak_lanjut || 'Belum diisi oleh penanggung jawab.');

                const modal = document.getElementById('detail-modal');
                if (modal) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    document.body.classList.add('overflow-hidden');
                }
            }

            function closeDetail() {
                const modal = document.getElementById('detail-modal');
                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    document.body.classList.remove('overflow-hidden');
                }
            }

            function sanitizeCsvCell(value) {
                const str = String(value ?? '');
                const neutralized = /^[\s]*[=+\-@\t\r\n]/.test(str) ? "'" + str : str;
                return '"' + neutralized.replace(/"/g, '""') + '"';
            }

            function exportCSV() {
                const rows = tableRows();
                if (!rows.length) return;
                const headers = ['Kode', 'Nama Indikator', 'Klaster', 'Satuan', 'Penanggung Jawab',
                    'Target Tahunan', 'Capaian Bulan', 'Persen Bulan', 'Capaian YTD', 'Persen YTD',
                    'Gap Sasaran', 'Status', 'Bukti Dukung'
                ];
                const lines = [
                    headers.map(sanitizeCsvCell).join(','),
                    ...rows.map(d => [
                        d.kode,
                        d.nama_indikator,
                        d.klaster_nama,
                        d.satuan_sasaran,
                        d.pj_nama,
                        d.target_tahunan,
                        d.capaian_bulan,
                        d.persen_bulan ?? '—',
                        d.capaian_ytd,
                        d.persen_ytd ?? '—',
                        d.gap_sasaran,
                        statusMeta(d.kategori).label,
                        d.bukti_count
                    ].map(sanitizeCsvCell).join(','))
                ];
                const url = URL.createObjectURL(new Blob(['\uFEFF' + lines.join('\n')], {
                    type: 'text/csv;charset=utf-8;'
                }));
                const a = document.createElement('a');
                a.href = url;
                a.download = `SPM_Puskesmas_Merdeka_${new Date().toISOString().slice(0, 10)}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            }

            function update() {
                const data = filtered();
                renderCharts(data);
                renderTable();
            }

            document.getElementById('cluster-filter')?.addEventListener('change', e => {
                state.cluster = e.target.value;
                update();
            });
            document.querySelectorAll('.status-pill').forEach(btn => btn.addEventListener('click', () => {
                state.status = btn.dataset.status;
                document.querySelectorAll('.status-pill').forEach(b => {
                    const active = b === btn;
                    b.classList.toggle('is-active', active);
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                update();
            }));
            document.getElementById('table-search')?.addEventListener('input', e => {
                state.search = e.target.value;
                renderTable();
            });
            document.getElementById('table-sort')?.addEventListener('change', e => {
                state.sort = e.target.value;
                renderTable();
            });
            document.getElementById('spm-table-body')?.addEventListener('click', e => {
                const btn = e.target.closest('[data-detail]');
                const row = e.target.closest('tr[data-kode]');
                if (btn) openDetail(btn.dataset.detail);
                else if (row) openDetail(row.dataset.kode);
            });
            document.getElementById('close-modal-btn')?.addEventListener('click', closeDetail);
            document.getElementById('close-modal-footer-btn')?.addEventListener('click', closeDetail);
            document.getElementById('detail-modal')?.addEventListener('click', e => {
                if (e.target.id === 'detail-modal') closeDetail();
            });
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') closeDetail();
            });
            document.getElementById('export-csv-btn')?.addEventListener('click', exportCSV);

            renderAudit();
            update();
        });
    </script>
@endpush
