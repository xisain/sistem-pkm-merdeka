@extends('layouts.app')

@section('title', "Laporan Bulanan SPM {$monthOptions[$bulan]} {$tahun} - PKM Merdeka")

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $namaBulan = $monthOptions[$bulan] ?? (string) $bulan;
        $isLocked = $periode?->isLocked() ?? false;
        $dikunciPadaWib = $periode?->dikunci_pada?->timezone('Asia/Jakarta')->format('d M Y H:i');
        $prevMonthDate = \Illuminate\Support\Carbon::create((int) $tahun, (int) $bulan, 1)->subMonth();
        $nextMonthDate = \Illuminate\Support\Carbon::create((int) $tahun, (int) $bulan, 1)->addMonth();
        $markerPosition = min(100, max(0, (float) $kpi['target_proporsional_persen']));

        $formatPersen = static function (?float $value): string {
            if ($value === null) {
                return 'Belum ada target';
            }

            if (abs($value - round($value)) < 0.001) {
                return number_format($value, 0, ',', '.') . '%';
            }

            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '%';
        };

        $filteredTotal = $filteredRows->count();
        $filteredTercapai = $filteredRows->filter(fn (array $r): bool => $r['kategori'] === \App\Enums\Spm\KategoriCapaianSpm::Tercapai)->count();
        $filteredPerhatian = $filteredRows->filter(fn (array $r): bool => $r['kategori'] === \App\Enums\Spm\KategoriCapaianSpm::PerluPerhatian)->count();
        $filteredBerbukti = $filteredRows->filter(fn (array $r): bool => ($r['bukti_count'] ?? 0) > 0)->count();

        $rowsMeta = $filteredRows->map(fn (array $r): array => [
            'kategori' => $r['kategori']->value,
            'search' => strtolower($r['kode'] . ' ' . $r['nama_indikator'] . ' ' . $r['pj_nama'] . ' ' . $r['klaster_nama']),
        ])->values()->all();
    @endphp

    <div
        class="flex flex-col gap-6 px-2 py-4 font-sans text-ttdk-text-primary sm:px-4"
        x-data="{
            rowsMeta: @js($rowsMeta),
            viewStyle: 'cards',
            searchQuery: '',
            statusFilter: 'all',
            matchesMeta(item) {
                if (this.statusFilter !== 'all' && this.statusFilter !== item.kategori) return false;
                const q = this.searchQuery.trim().toLowerCase();
                if (q === '') return true;
                return item.search.includes(q);
            },
            matchesRow(kategori, text) {
                if (this.statusFilter !== 'all' && this.statusFilter !== kategori) return false;
                const q = this.searchQuery.trim().toLowerCase();
                if (q === '') return true;
                return text.toLowerCase().includes(q);
            },
            get visibleCount() {
                return this.rowsMeta.filter((item) => this.matchesMeta(item)).length;
            },
            resetFilters() {
                this.searchQuery = '';
                this.statusFilter = 'all';
            }
        }"
    >
        <div class="print:hidden">
            @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'laporan'])
        </div>

        @include('components.flash-alerts')

        {{-- Header & Kontrol Filter (SATUSEHAT Card Surface) --}}
        <header class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-ttdk-24 leading-ttdk-heading font-extrabold tracking-tight text-ttdk-text-primary">
                            Laporan Bulanan SPM: {{ $namaBulan }} {{ $tahun }}
                        </h1>
                        <span class="inline-flex items-center rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1 text-ttdk-12 font-semibold text-ttdk-brand-700 tabular-nums">
                            {{ $namaBulan }} {{ $tahun }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-ttdk-full border px-3 py-1 text-ttdk-12 font-semibold {{ $isLocked ? 'border-ttdk-warning-200 bg-ttdk-warning-100 text-ttdk-text-warning-strong' : 'border-ttdk-success-200 bg-ttdk-success-100 text-ttdk-text-success-strong' }}">
                            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                            <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                        </span>
                    </div>
                    <p class="mt-1 text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary tabular-nums">
                        Menampilkan <strong class="font-semibold text-ttdk-text-primary">{{ $filteredTotal }} indikator</strong> (Tercapai: {{ $filteredTercapai }}, Perlu Perhatian: {{ $filteredPerhatian }}, Berbukti: {{ $filteredBerbukti }}). Patokan bulan {{ $namaBulan }}: <strong class="font-semibold text-ttdk-brand-700">{{ number_format($kpi['target_proporsional_persen'], 1, ',', '.') }}%</strong>.
                        @if ($isLocked && $dikunciPadaWib)
                            Dikunci oleh {{ $periode?->pengunci?->name ?? 'Pengguna' }} ({{ $dikunciPadaWib }} WIB).
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 print:hidden">
                    <a
                        href="{{ route("{$routePrefix}.laporan.index", ['tahun' => $prevMonthDate->year, 'bulan' => $prevMonthDate->month, 'unit_id' => $selectedUnitId]) }}"
                        aria-label="Bulan sebelumnya"
                        class="spm-btn-secondary px-3"
                    >
                        <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                    </a>

                    <form method="GET" action="{{ route("{$routePrefix}.laporan.index") }}" class="flex flex-wrap items-center gap-2">
                        <label for="laporan_bulan" class="sr-only">Bulan</label>
                        <select id="laporan_bulan" name="bulan" class="spm-select">
                            @foreach ($monthOptions as $monthNumber => $monthLabel)
                                <option value="{{ $monthNumber }}" @selected((int) $monthNumber === (int) $bulan)>{{ $monthLabel }}</option>
                            @endforeach
                        </select>

                        <label for="laporan_tahun" class="sr-only">Tahun</label>
                        <select id="laporan_tahun" name="tahun" class="spm-select tabular-nums">
                            @foreach ($yearOptions as $yearOption)
                                <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>{{ $yearOption }}</option>
                            @endforeach
                        </select>

                        <label for="laporan_klaster" class="sr-only">Klaster ILP</label>
                        <select id="laporan_klaster" name="unit_id" class="spm-select max-w-52">
                            <option value="">Semua Klaster ILP</option>
                            @foreach ($klasterOptions as $unit)
                                <option value="{{ $unit->id }}" @selected($selectedUnitId === $unit->id)>{{ $unit->nama_unit }}</option>
                            @endforeach
                        </select>

                        <button type="submit" class="spm-btn-secondary">Tampilkan</button>
                    </form>

                    <a
                        href="{{ route("{$routePrefix}.laporan.index", ['tahun' => $nextMonthDate->year, 'bulan' => $nextMonthDate->month, 'unit_id' => $selectedUnitId]) }}"
                        aria-label="Bulan berikutnya"
                        class="spm-btn-secondary px-3"
                    >
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </a>

                    <button type="button" onclick="window.print()" class="spm-btn-subtle shrink-0">
                        <i class="fa-solid fa-print text-xs" aria-hidden="true"></i>
                        <span>Cetak Laporan</span>
                    </button>
                </div>
            </div>

            @if ($filteredRows->isNotEmpty())
                {{-- Bilah Pencarian, Filter Status & Switcher Tampilan --}}
                <div class="mt-5 flex flex-col justify-between gap-3 border-t border-ttdk-stroke-subtle pt-4 lg:flex-row lg:items-center print:hidden">
                    <div class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="relative max-w-sm flex-1">
                            <label for="laporan_quick_search" class="sr-only">Cari indikator atau penanggung jawab</label>
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-ttdk-text-secondary" aria-hidden="true"></i>
                            <input
                                id="laporan_quick_search"
                                type="search"
                                x-model="searchQuery"
                                placeholder="Cari indikator, kode, atau nama PJ..."
                                class="spm-input py-2 pl-9 text-ttdk-14"
                            >
                        </div>

                        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Saring status capaian laporan">
                            @foreach ([
                                ['key' => 'all', 'label' => 'Semua'],
                                ['key' => 'perlu_perhatian', 'label' => 'Perlu Perhatian'],
                                ['key' => 'hampir_tercapai', 'label' => 'Hampir Tercapai'],
                                ['key' => 'tercapai', 'label' => 'Tercapai'],
                            ] as $pill)
                                <button
                                    type="button"
                                    @click="statusFilter = @js($pill['key'])"
                                    :aria-pressed="(statusFilter === @js($pill['key'])).toString()"
                                    :class="statusFilter === @js($pill['key']) ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700' : 'bg-ttdk-bg-card text-ttdk-text-secondary border-ttdk-stroke-divider hover:border-ttdk-brand-700 hover:text-ttdk-brand-700'"
                                    class="min-h-11 rounded-ttdk-full border px-4 py-2 text-ttdk-12 font-semibold transition-colors"
                                >
                                    {{ $pill['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div role="group" aria-label="Pilih gaya tampilan laporan" class="hidden shrink-0 items-center rounded-ttdk-full border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-1 md:inline-flex">
                        <button
                            type="button"
                            @click="viewStyle = 'cards'"
                            :aria-pressed="(viewStyle === 'cards').toString()"
                            :class="viewStyle === 'cards' ? 'bg-ttdk-brand-700 text-white shadow-ttdk-sm' : 'text-ttdk-text-secondary hover:bg-ttdk-bg-card hover:text-ttdk-text-primary'"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-ttdk-full px-4 py-2 text-ttdk-12 font-semibold transition-colors"
                        >
                            <i class="fa-solid fa-grip text-xs" aria-hidden="true"></i>
                            <span>Kartu Ringkas</span>
                        </button>
                        <button
                            type="button"
                            @click="viewStyle = 'table'"
                            :aria-pressed="(viewStyle === 'table').toString()"
                            :class="viewStyle === 'table' ? 'bg-ttdk-brand-700 text-white shadow-ttdk-sm' : 'text-ttdk-text-secondary hover:bg-ttdk-bg-card hover:text-ttdk-text-primary'"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-ttdk-full px-4 py-2 text-ttdk-12 font-semibold transition-colors"
                        >
                            <i class="fa-solid fa-table text-xs" aria-hidden="true"></i>
                            <span>Tabel Lengkap</span>
                        </button>
                    </div>
                </div>
            @endif
        </header>

        @if ($filteredRows->isEmpty())
            <section class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card px-6 py-14 text-center shadow-ttdk-sm">
                <div class="mx-auto max-w-lg space-y-3">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-ttdk-md bg-ttdk-brand-subtle text-ttdk-brand-700">
                        <i class="fa-solid fa-file-lines text-lg" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                        Tidak ada indikator pada filter ini
                    </h2>
                    <p class="text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                        Belum ada indikator SPM aktif untuk Klaster ILP yang dipilih pada periode {{ $namaBulan }} {{ $tahun }}.
                    </p>
                </div>
            </section>
        @else
            {{-- Ringkasan KPI (4 Kartu) --}}
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan KPI Laporan">
                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Total Indikator
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-primary tabular-nums">
                        {{ $filteredTotal }}
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                        Patokan {{ $namaBulan }}: <strong class="text-ttdk-brand-700">{{ number_format($kpi['target_proporsional_persen'], 1, ',', '.') }}%</strong>
                    </p>
                </article>

                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Tercapai
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-brand-700 tabular-nums">
                        {{ $filteredTercapai }}
                        <span class="text-ttdk-16 font-semibold text-ttdk-text-disabled">/ {{ $filteredTotal }}</span>
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                        Memenuhi target proporsional
                    </p>
                </article>

                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Perlu Perhatian
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-error tabular-nums">
                        {{ $filteredPerhatian }}
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                        Di bawah target proporsional
                    </p>
                </article>

                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Berkas Bukti
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-primary tabular-nums">
                        {{ $filteredBerbukti }}
                        <span class="text-ttdk-16 font-semibold text-ttdk-text-disabled">/ {{ $filteredTotal }}</span>
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                        Indikator memiliki dokumen bukti
                    </p>
                </article>
            </section>

            {{-- Empty State Pencarian / Filter --}}
            <section x-show="visibleCount === 0" x-cloak class="space-y-3 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card px-6 py-12 text-center shadow-ttdk-sm print:hidden">
                <p class="text-ttdk-14 font-bold text-ttdk-text-primary">Tidak ada indikator yang cocok dengan pencarian Anda</p>
                <p class="text-ttdk-12 text-ttdk-text-secondary">Ubah kata kunci pencarian atau pilih filter status lain.</p>
                <button type="button" @click="resetFilters()" class="spm-btn-secondary text-ttdk-12">
                    Tampilkan Semua Indikator
                </button>
            </section>

            {{-- Tampilan Kartu Ringkas --}}
            <section
                aria-label="Daftar Kartu Laporan Bulanan SPM"
                x-show="visibleCount > 0"
                :class="viewStyle === 'cards' ? 'grid' : 'grid md:hidden'"
                class="grid-cols-1 gap-4 lg:grid-cols-2 print:hidden"
            >
                @foreach ($filteredRows as $row)
                    @php
                        $kategori = $row['kategori'];
                        $barColorClass = match ($kategori) {
                            \App\Enums\Spm\KategoriCapaianSpm::Tercapai => 'bg-ttdk-brand-700',
                            \App\Enums\Spm\KategoriCapaianSpm::HampirTercapai => 'bg-ttdk-warning-500',
                            \App\Enums\Spm\KategoriCapaianSpm::PerluPerhatian => 'bg-ttdk-error-500',
                            \App\Enums\Spm\KategoriCapaianSpm::BelumAdaTarget => 'bg-ttdk-neutral-300',
                        };
                        $barWidth = $row['persen_ytd'] === null ? 0 : min(100, max(0, (float) $row['persen_ytd']));
                        $searchStr = $row['kode'] . ' ' . $row['nama_indikator'] . ' ' . $row['pj_nama'] . ' ' . $row['klaster_nama'];
                        $pjInitial = strtoupper(substr((string) ($row['pj_nama'] ?? '?'), 0, 1));
                    @endphp
                    <article
                        x-show="matchesRow(@js($kategori->value), @js($searchStr))"
                        class="flex flex-col justify-between gap-4 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm transition-colors hover:border-ttdk-brand-700/60 sm:p-ttdk-lg"
                    >
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-ttdk-sm border border-ttdk-brand-200 bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-ttdk-12 font-bold text-ttdk-brand-700 tabular-nums">{{ $row['kode'] }}</span>
                                    <span class="text-ttdk-12 font-semibold text-ttdk-text-secondary">{{ $row['klaster_nama'] }}</span>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-ttdk-full px-2.5 py-1 text-ttdk-12 font-bold {{ $kategori->badgeClasses() }}">
                                    <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                    <span>{{ $kategori->label() }}</span>
                                </span>
                            </div>

                            <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">{{ $row['nama_indikator'] }}</h2>

                            <div class="space-y-1.5 pt-1">
                                <div class="flex items-baseline justify-between gap-2 tabular-nums">
                                    <span class="text-ttdk-24 font-extrabold text-ttdk-text-primary">{{ $formatPersen($row['persen_ytd']) }}</span>
                                    <span class="text-ttdk-12 font-semibold text-ttdk-text-secondary">
                                        <strong class="text-ttdk-text-primary">{{ number_format($row['capaian_ytd'], 0, ',', '.') }}</strong>
                                        / {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '-' }} {{ $row['satuan_sasaran'] }}
                                    </span>
                                </div>
                                <div class="relative h-2.5 w-full rounded-ttdk-full bg-ttdk-neutral-100">
                                    <div class="h-full rounded-ttdk-full {{ $barColorClass }}" style="width: {{ $barWidth }}%"></div>
                                    <div class="absolute -top-0.75 h-4 w-0.5 rounded-ttdk-full bg-ttdk-text-primary" style="left: {{ $markerPosition }}%" aria-hidden="true"></div>
                                </div>
                            </div>

                            <dl class="grid grid-cols-3 gap-2 rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-3 text-center text-ttdk-12 tabular-nums">
                                <div>
                                    <dt class="text-ttdk-text-secondary">Bulan {{ $namaBulan }}</dt>
                                    <dd class="mt-0.5 font-bold text-ttdk-text-primary">+{{ number_format($row['capaian_bulan'], 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-ttdk-text-secondary">Total YTD</dt>
                                    <dd class="mt-0.5 font-bold text-ttdk-brand-700">{{ number_format($row['capaian_ytd'], 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-ttdk-text-secondary">Sisa Target</dt>
                                    <dd class="mt-0.5 font-bold text-ttdk-text-primary">{{ $row['target_tahunan'] > 0 ? number_format($row['gap_sasaran'], 0, ',', '.') : '-' }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ttdk-stroke-subtle pt-3">
                            <div class="flex flex-wrap items-center gap-2 text-ttdk-12 text-ttdk-text-secondary">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-ttdk-full bg-ttdk-brand-subtle text-[11px] font-bold text-ttdk-brand-700" aria-hidden="true">{{ $pjInitial }}</span>
                                    <strong class="text-ttdk-text-primary">{{ $row['pj_nama'] }}</strong>
                                </span>
                                @if ($row['bukti_count'] > 0)
                                    <span class="inline-flex items-center gap-1 rounded-ttdk-full bg-ttdk-info-100 px-2.5 py-0.5 font-bold text-ttdk-info-700 tabular-nums">
                                        <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                        <span>{{ $row['bukti_count'] }} Berkas</span>
                                    </span>
                                @endif
                            </div>

                            <a href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $row['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}" class="spm-btn-primary px-4 py-2 text-ttdk-12">
                                <span>Detail</span>
                                <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                @endforeach
            </section>

            {{-- Tampilan Tabel Lengkap (Desktop Opsional & Mode Cetak) --}}
            <section
                x-show="visibleCount > 0"
                :class="viewStyle === 'table' ? 'hidden md:block print:block' : 'hidden print:block'"
                class="overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-sm"
            >
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-ttdk-12 sm:text-ttdk-14">
                        <thead>
                            <tr class="border-b border-ttdk-stroke-subtle bg-ttdk-neutral-50 text-ttdk-12 font-bold uppercase tracking-wider text-ttdk-text-secondary">
                                <th scope="col" class="min-w-72 px-4 py-3.5">Indikator SPM</th>
                                <th scope="col" class="whitespace-nowrap px-3.5 py-3.5 text-right tabular-nums">Target</th>
                                <th scope="col" class="whitespace-nowrap px-3.5 py-3.5 text-right tabular-nums">Bulan {{ $namaBulan }}</th>
                                <th scope="col" class="whitespace-nowrap bg-ttdk-brand-subtle/30 px-3.5 py-3.5 text-right text-ttdk-text-primary tabular-nums">Total YTD</th>
                                <th scope="col" class="whitespace-nowrap px-3.5 py-3.5 text-right tabular-nums">% YTD</th>
                                <th scope="col" class="whitespace-nowrap px-3.5 py-3.5 text-right tabular-nums">Sisa (Gap)</th>
                                <th scope="col" class="whitespace-nowrap px-3.5 py-3.5">Status</th>
                                <th scope="col" class="whitespace-nowrap px-3.5 py-3.5 text-center">Bukti</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3.5 text-right print:hidden">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ttdk-stroke-subtle">
                            @foreach ($filteredRows as $row)
                                @php
                                    $kategori = $row['kategori'];
                                    $searchStr = $row['kode'] . ' ' . $row['nama_indikator'] . ' ' . $row['pj_nama'] . ' ' . $row['klaster_nama'];
                                @endphp
                                <tr x-show="matchesRow(@js($kategori->value), @js($searchStr))" class="align-middle transition-colors hover:bg-ttdk-neutral-50/70">
                                    <td class="px-4 py-3.5">
                                        <div class="mb-1 flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-ttdk-sm border border-ttdk-brand-200 bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-[11px] font-bold text-ttdk-brand-700 tabular-nums">{{ $row['kode'] }}</span>
                                            <span class="text-[11px] font-medium text-ttdk-text-secondary">{{ $row['klaster_nama'] }}</span>
                                        </div>
                                        <p class="font-semibold leading-snug text-ttdk-text-primary">{{ $row['nama_indikator'] }}</p>
                                        <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">PJ: <strong class="text-ttdk-text-primary">{{ $row['pj_nama'] }}</strong> | {{ $row['satuan_sasaran'] }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-3.5 py-3.5 text-right font-semibold text-ttdk-text-secondary tabular-nums">{{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '-' }}</td>
                                    <td class="whitespace-nowrap px-3.5 py-3.5 text-right font-medium text-ttdk-text-primary tabular-nums">{{ number_format($row['capaian_bulan'], 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap bg-ttdk-brand-subtle/20 px-3.5 py-3.5 text-right font-bold text-ttdk-text-primary tabular-nums">{{ number_format($row['capaian_ytd'], 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-3.5 py-3.5 text-right font-bold text-ttdk-brand-700 tabular-nums">{{ $formatPersen($row['persen_ytd']) }}</td>
                                    <td class="whitespace-nowrap px-3.5 py-3.5 text-right font-semibold text-ttdk-text-secondary tabular-nums">{{ $row['target_tahunan'] > 0 ? number_format($row['gap_sasaran'], 0, ',', '.') : '-' }}</td>
                                    <td class="whitespace-nowrap px-3.5 py-3.5">
                                        <span class="inline-flex items-center gap-1.5 rounded-ttdk-full px-2.5 py-1 text-ttdk-12 font-bold {{ $kategori->badgeClasses() }}">
                                            <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                            <span>{{ $kategori->label() }}</span>
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-3.5 py-3.5 text-center">
                                        @if ($row['bukti_count'] > 0)
                                            <span class="inline-flex items-center gap-1 rounded-ttdk-full bg-ttdk-info-100 px-2.5 py-1 text-ttdk-12 font-bold text-ttdk-info-700 tabular-nums">
                                                <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                                <span>{{ $row['bukti_count'] }} Berkas</span>
                                            </span>
                                        @else
                                            <span class="text-ttdk-12 text-ttdk-text-secondary">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right print:hidden">
                                        <a href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $row['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}" class="spm-btn-subtle px-3.5 py-2 text-ttdk-12">
                                            <span>Detail</span>
                                            <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
