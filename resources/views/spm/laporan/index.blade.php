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
    @endphp

    <div
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-6"
        x-data="{
            viewStyle: 'cards',
            searchQuery: '',
            statusFilter: 'all',
            matchesRow(kategori, text) {
                if (this.statusFilter !== 'all' && this.statusFilter !== kategori) return false;
                const q = this.searchQuery.trim().toLowerCase();
                if (q === '') return true;
                return text.toLowerCase().includes(q);
            }
        }"
    >
        <div class="print:hidden">
            @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'laporan'])
        </div>

        {{-- Executive Hero Band (SATUSEHAT Deep Teal) --}}
        <section class="spm-hero space-y-5 print:bg-white print:text-ttdk-black print:border-ttdk-neutral-200 print:p-4">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-white/15 print:hidden">
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route("{$routePrefix}.laporan.index", ['tahun' => $prevMonthDate->year, 'bulan' => $prevMonthDate->month, 'unit_id' => $selectedUnitId]) }}"
                        aria-label="Bulan sebelumnya"
                        class="spm-hero-control min-w-11 inline-flex items-center justify-center px-3"
                    >
                        <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                    </a>

                    <form
                        method="GET"
                        action="{{ route("{$routePrefix}.laporan.index") }}"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <label for="laporan_bulan" class="sr-only">Bulan</label>
                        <select id="laporan_bulan" name="bulan" class="spm-hero-select">
                            @foreach ($monthOptions as $monthNumber => $monthLabel)
                                <option value="{{ $monthNumber }}" @selected((int) $monthNumber === (int) $bulan)>
                                    {{ $monthLabel }}
                                </option>
                            @endforeach
                        </select>

                        <label for="laporan_tahun" class="sr-only">Tahun</label>
                        <select id="laporan_tahun" name="tahun" class="spm-hero-select tabular-nums">
                            @foreach ($yearOptions as $yearOption)
                                <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>
                                    {{ $yearOption }}
                                </option>
                            @endforeach
                        </select>

                        <label for="laporan_klaster" class="sr-only">Klaster ILP</label>
                        <select id="laporan_klaster" name="unit_id" class="spm-hero-select max-w-56">
                            <option value="">Semua Klaster ILP</option>
                            @foreach ($klasterOptions as $unit)
                                <option value="{{ $unit->id }}" @selected($selectedUnitId === $unit->id)>
                                    {{ $unit->nama_unit }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="spm-hero-control">
                            Tampilkan
                        </button>
                    </form>

                    <a
                        href="{{ route("{$routePrefix}.laporan.index", ['tahun' => $nextMonthDate->year, 'bulan' => $nextMonthDate->month, 'unit_id' => $selectedUnitId]) }}"
                        aria-label="Bulan berikutnya"
                        class="spm-hero-control min-w-11 inline-flex items-center justify-center px-3"
                    >
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>

                <button
                    type="button"
                    onclick="window.print()"
                    class="min-h-11 px-4 py-2 rounded-xl bg-white text-ttdk-brand-900 hover:bg-ttdk-brand-100 text-sm font-bold inline-flex items-center justify-center gap-2 transition-colors shrink-0"
                >
                    <i class="fa-solid fa-print text-xs" aria-hidden="true"></i>
                    <span>Cetak Laporan</span>
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-end">
                <div class="lg:col-span-6 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-0.5 text-xs font-bold {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                            <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                        </span>
                        @if ($isLocked && $dikunciPadaWib)
                            <span class="text-xs text-ttdk-brand-100 print:text-ttdk-neutral-700">
                                Dikunci oleh {{ $periode?->pengunci?->name ?? 'Pengguna' }} ({{ $dikunciPadaWib }} WIB)
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white print:text-ttdk-black tracking-tight">
                        Laporan Bulanan SPM: {{ $namaBulan }} {{ $tahun }}
                    </h1>
                    <p class="text-sm text-ttdk-brand-100 print:text-ttdk-neutral-700">
                        Klik <strong>Detail</strong> pada indikator mana pun untuk melihat perkembangan 12 bulan, catatan kendala, rencana tindak lanjut, dan berkas bukti.
                    </p>
                </div>

                <div class="lg:col-span-6 grid grid-cols-2 sm:grid-cols-4 gap-2.5 tabular-nums print:hidden">
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Indikator</p>
                        <p class="text-2xl font-extrabold text-white mt-0.5">{{ $filteredTotal }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Tercapai</p>
                        <p class="text-2xl font-extrabold text-white mt-0.5">{{ $filteredTercapai }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Perhatian</p>
                        <p class="text-2xl font-extrabold text-white mt-0.5">{{ $filteredPerhatian }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Berbukti</p>
                        <p class="text-2xl font-extrabold text-white mt-0.5">{{ $filteredBerbukti }}</p>
                    </div>
                </div>
            </div>
        </section>

        @include('components.flash-alerts')

        @if ($filteredRows->isEmpty())
            <section class="spm-surface px-6 py-14 text-center">
                <div class="max-w-lg mx-auto space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-file-lines text-xl" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-base font-bold text-ttdk-black">
                        Tidak ada indikator pada filter ini
                    </h2>
                    <p class="text-sm text-ttdk-neutral-600">
                        Belum ada indikator SPM aktif untuk Klaster ILP yang dipilih pada periode {{ $namaBulan }} {{ $tahun }}.
                    </p>
                </div>
            </section>
        @else
            {{-- Bilah Kontrol Pencarian, Status & Switcher Tampilan --}}
            <section class="spm-surface px-4 sm:px-5 py-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 print:hidden">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1">
                    <div class="relative flex-1 max-w-sm">
                        <label for="laporan_quick_search" class="sr-only">Cari indikator atau penanggung jawab</label>
                        <i class="fa-solid fa-magnifying-glass text-xs text-ttdk-neutral-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                        <input
                            id="laporan_quick_search"
                            type="search"
                            x-model="searchQuery"
                            placeholder="Cari indikator, kode, atau nama PJ..."
                            class="spm-input pl-9 py-2 text-sm"
                        >
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Saring status capaian laporan">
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
                                :class="statusFilter === @js($pill['key']) ? 'bg-ttdk-brand-800 text-white border-ttdk-brand-800' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                                class="min-h-11 px-3 py-1.5 rounded-xl border text-xs font-bold transition-colors"
                            >
                                {{ $pill['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div
                    role="group"
                    aria-label="Pilih gaya tampilan laporan"
                    class="hidden md:inline-flex items-center rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-1 shrink-0"
                >
                    <button
                        type="button"
                        @click="viewStyle = 'cards'"
                        :aria-pressed="(viewStyle === 'cards').toString()"
                        :class="viewStyle === 'cards' ? 'bg-ttdk-brand-800 text-white' : 'text-ttdk-neutral-800 hover:bg-white'"
                        class="min-h-10 px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition-colors"
                    >
                        <i class="fa-solid fa-grip text-xs" aria-hidden="true"></i>
                        <span>Kartu Ringkas</span>
                    </button>
                    <button
                        type="button"
                        @click="viewStyle = 'table'"
                        :aria-pressed="(viewStyle === 'table').toString()"
                        :class="viewStyle === 'table' ? 'bg-ttdk-brand-800 text-white' : 'text-ttdk-neutral-800 hover:bg-white'"
                        class="min-h-10 px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition-colors"
                    >
                        <i class="fa-solid fa-table text-xs" aria-hidden="true"></i>
                        <span>Tabel Lengkap</span>
                    </button>
                </div>
            </section>

            {{-- Tampilan Kartu Laporan Visual (Default untuk Kemudahan Baca Orang Awam) --}}
            <section
                aria-label="Daftar Kartu Laporan Bulanan SPM"
                :class="viewStyle === 'cards' ? 'grid' : 'grid md:hidden'"
                class="grid-cols-1 lg:grid-cols-2 gap-4 print:hidden"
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
                        class="spm-surface p-5 flex flex-col justify-between gap-4 hover:border-ttdk-brand-700/60 transition-colors"
                    >
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-xs font-bold text-ttdk-brand-800 tabular-nums">
                                        {{ $row['kode'] }}
                                    </span>
                                    <span class="text-xs font-semibold text-ttdk-neutral-600">
                                        {{ $row['klaster_nama'] }}
                                    </span>
                                </div>
                                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold shrink-0 {{ $kategori->badgeClasses() }}">
                                    <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                    <span>{{ $kategori->label() }}</span>
                                </span>
                            </div>

                            <h2 class="text-base font-bold text-ttdk-black leading-snug">
                                {{ $row['nama_indikator'] }}
                            </h2>

                            {{-- Progres Bar Visual --}}
                            <div class="space-y-1.5 pt-1">
                                <div class="flex items-baseline justify-between gap-2 tabular-nums">
                                    <span class="text-xl font-extrabold text-ttdk-black">
                                        {{ $formatPersen($row['persen_ytd']) }}
                                    </span>
                                    <span class="text-xs font-semibold text-ttdk-neutral-700">
                                        <strong class="text-ttdk-black">{{ number_format($row['capaian_ytd'], 0, ',', '.') }}</strong>
                                        /
                                        {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '-' }}
                                        {{ $row['satuan_sasaran'] }}
                                    </span>
                                </div>
                                <div class="relative h-2.5 w-full rounded-full bg-ttdk-neutral-100">
                                    <div class="h-full rounded-full {{ $barColorClass }}" style="width: {{ $barWidth }}%"></div>
                                    <div class="absolute -top-0.75 w-0.5 h-4 bg-ttdk-black rounded-full" style="left: {{ $markerPosition }}%" aria-hidden="true"></div>
                                </div>
                            </div>

                            <dl class="grid grid-cols-3 gap-2 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-3 text-center text-xs tabular-nums">
                                <div>
                                    <dt class="text-ttdk-neutral-600">Bulan {{ $namaBulan }}</dt>
                                    <dd class="font-bold text-ttdk-black mt-0.5">+{{ number_format($row['capaian_bulan'], 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-ttdk-neutral-600">Total YTD</dt>
                                    <dd class="font-bold text-ttdk-brand-700 mt-0.5">{{ number_format($row['capaian_ytd'], 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-ttdk-neutral-600">Sisa Target</dt>
                                    <dd class="font-bold text-ttdk-neutral-800 mt-0.5">{{ $row['target_tahunan'] > 0 ? number_format($row['gap_sasaran'], 0, ',', '.') : '-' }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="pt-3 border-t border-ttdk-neutral-100 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-ttdk-neutral-700">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-6 h-6 rounded-full bg-ttdk-brand-subtle text-ttdk-brand-800 font-bold text-[11px] inline-flex items-center justify-center shrink-0" aria-hidden="true">{{ $pjInitial }}</span>
                                    <strong class="text-ttdk-black">{{ $row['pj_nama'] }}</strong>
                                </span>
                                @if ($row['bukti_count'] > 0)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-info-100 text-ttdk-info-700 px-2.5 py-0.5 font-bold tabular-nums">
                                        <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                        <span>{{ $row['bukti_count'] }} Berkas</span>
                                    </span>
                                @endif
                            </div>

                            <a
                                href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $row['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                class="min-h-11 px-4 py-2 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-xs font-bold text-white inline-flex items-center gap-1.5 transition-colors"
                            >
                                <span>Detail</span>
                                <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                @endforeach
            </section>

            {{-- Tampilan Tabel Lengkap (Desktop Opsional & Mode Cetak) --}}
            <section
                :class="viewStyle === 'table' ? 'hidden md:block print:block' : 'hidden print:block'"
                class="spm-surface overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm text-left border-collapse">
                        <thead>
                            <tr class="border-b border-ttdk-neutral-200 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-700 uppercase tracking-wider">
                                <th scope="col" class="px-4 py-3.5 min-w-72">Indikator SPM</th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap tabular-nums">Target</th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap tabular-nums">Bulan {{ $namaBulan }}</th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap tabular-nums bg-ttdk-brand-subtle/30 text-ttdk-black">Total YTD</th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap tabular-nums">% YTD</th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap tabular-nums">Sisa (Gap)</th>
                                <th scope="col" class="px-3.5 py-3.5 whitespace-nowrap">Status</th>
                                <th scope="col" class="px-3.5 py-3.5 text-center whitespace-nowrap">Bukti</th>
                                <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap print:hidden">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ttdk-neutral-100">
                            @foreach ($filteredRows as $row)
                                @php
                                    $kategori = $row['kategori'];
                                    $searchStr = $row['kode'] . ' ' . $row['nama_indikator'] . ' ' . $row['pj_nama'] . ' ' . $row['klaster_nama'];
                                @endphp
                                <tr x-show="matchesRow(@js($kategori->value), @js($searchStr))" class="hover:bg-ttdk-neutral-50/70 transition-colors align-middle">
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="inline-flex items-center rounded-md bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-[11px] font-bold text-ttdk-brand-800 tabular-nums">{{ $row['kode'] }}</span>
                                            <span class="text-[11px] font-medium text-ttdk-neutral-600">{{ $row['klaster_nama'] }}</span>
                                        </div>
                                        <p class="font-semibold text-ttdk-black leading-snug">{{ $row['nama_indikator'] }}</p>
                                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">PJ: <strong class="text-ttdk-neutral-800">{{ $row['pj_nama'] }}</strong> | {{ $row['satuan_sasaran'] }}</p>
                                    </td>
                                    <td class="px-3.5 py-3.5 text-right font-semibold text-ttdk-neutral-800 tabular-nums whitespace-nowrap">{{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '-' }}</td>
                                    <td class="px-3.5 py-3.5 text-right font-medium text-ttdk-black tabular-nums whitespace-nowrap">{{ number_format($row['capaian_bulan'], 0, ',', '.') }}</td>
                                    <td class="px-3.5 py-3.5 text-right font-bold text-ttdk-black bg-ttdk-brand-subtle/20 tabular-nums whitespace-nowrap">{{ number_format($row['capaian_ytd'], 0, ',', '.') }}</td>
                                    <td class="px-3.5 py-3.5 text-right font-bold text-ttdk-brand-700 tabular-nums whitespace-nowrap">{{ $formatPersen($row['persen_ytd']) }}</td>
                                    <td class="px-3.5 py-3.5 text-right font-semibold text-ttdk-neutral-800 tabular-nums whitespace-nowrap">{{ $row['target_tahunan'] > 0 ? number_format($row['gap_sasaran'], 0, ',', '.') : '-' }}</td>
                                    <td class="px-3.5 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $kategori->badgeClasses() }}">
                                            <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                            <span>{{ $kategori->label() }}</span>
                                        </span>
                                    </td>
                                    <td class="px-3.5 py-3.5 text-center whitespace-nowrap">
                                        @if ($row['bukti_count'] > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-info-100 text-ttdk-info-700 px-2.5 py-1 text-xs font-bold tabular-nums">
                                                <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                                <span>{{ $row['bukti_count'] }} Berkas</span>
                                            </span>
                                        @else
                                            <span class="text-xs text-ttdk-neutral-600">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap print:hidden">
                                        <a href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $row['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}" class="min-h-11 px-3.5 py-2 rounded-xl border border-ttdk-brand-700 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-800 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5 transition-colors">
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
