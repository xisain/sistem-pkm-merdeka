@extends('layouts.app')

@section('title', "Rekap Matriks Tahunan SPM {$tahun} - PKM Merdeka")

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $formatPersen = static function (?float $value): string {
            if ($value === null) {
                return '—';
            }

            if (abs($value - round($value)) < 0.001) {
                return number_format($value, 0, ',', '.') . '%';
            }

            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '%';
        };

        $grandTotalYtd = array_sum($bulanTotals);
        $klasterNames = collect($rows)->pluck('klaster_nama')->unique()->filter()->values()->all();
        $rowsMeta = collect($rows)->map(fn (array $row): array => [
            'klaster' => $row['klaster_nama'],
            'search' => strtolower($row['kode'] . ' ' . $row['nama_indikator'] . ' ' . $row['klaster_nama']),
        ])->values()->all();
    @endphp

    <div
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5"
        x-data="{
            rowsMeta: @js($rowsMeta),
            searchQuery: '',
            selectedKlaster: 'all',
            focusQuarter: 'all',
            matchesMeta(item) {
                if (this.selectedKlaster !== 'all' && this.selectedKlaster !== item.klaster) return false;
                const q = this.searchQuery.trim().toLowerCase();
                if (q === '') return true;
                return item.search.includes(q);
            },
            matchesRow(klaster, text) {
                if (this.selectedKlaster !== 'all' && this.selectedKlaster !== klaster) return false;
                const q = this.searchQuery.trim().toLowerCase();
                if (q === '') return true;
                return text.toLowerCase().includes(q);
            },
            get visibleCount() {
                return this.rowsMeta.filter((item) => this.matchesMeta(item)).length;
            },
            get isFiltered() {
                return this.selectedKlaster !== 'all' || this.searchQuery.trim() !== '';
            },
            resetFilters() {
                this.searchQuery = '';
                this.selectedKlaster = 'all';
            },
            isQuarterVisible(quarterNum) {
                return this.focusQuarter === 'all' || Number(this.focusQuarter) === Number(quarterNum);
            }
        }"
    >
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'rekap'])

        {{-- Header Ringkas --}}
        <header class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Rekap Matriks Tahunan SPM
                </h1>
                <p class="text-xs sm:text-sm text-ttdk-neutral-600 tabular-nums">
                    Matriks layanan Januari sampai Desember <strong class="text-ttdk-black">{{ $tahun }}</strong>.
                    @if (! empty($rows))
                        Total seluruh layanan tahun {{ $tahun }}: <strong class="text-ttdk-brand-700">{{ number_format($grandTotalYtd, 0, ',', '.') }}</strong>.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route("{$routePrefix}.rekap.index") }}" class="flex items-center gap-2">
                    <label for="rekap_tahun" class="sr-only">Tahun</label>
                    <select id="rekap_tahun" name="tahun" class="spm-select tabular-nums">
                        @foreach ($yearOptions as $yearOption)
                            <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>Tahun {{ $yearOption }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="spm-btn-secondary">Tampilkan</button>
                </form>

                <div x-data="{ exportOpen: false }" @keydown.escape.window="exportOpen = false" class="relative">
                    <button
                        type="button"
                        @click="exportOpen = !exportOpen"
                        aria-haspopup="menu"
                        :aria-expanded="exportOpen.toString()"
                        class="spm-btn-primary"
                    >
                        <i class="fa-solid fa-file-csv text-sm shrink-0" aria-hidden="true"></i>
                        <span>Unduh CSV</span>
                        <i class="fa-solid fa-chevron-down text-xs shrink-0 transition-transform" :class="{ 'rotate-180': exportOpen }" aria-hidden="true"></i>
                    </button>

                    <div
                        x-show="exportOpen"
                        x-cloak
                        @click.outside="exportOpen = false"
                        role="menu"
                        aria-label="Pilihan Export CSV SPM"
                        class="absolute right-0 mt-2 w-64 rounded-2xl bg-white border border-ttdk-neutral-200 shadow-ttdk-lg py-1.5 z-30 text-left"
                    >
                        <a
                            href="{{ route("{$routePrefix}.rekap.export", ['tahun' => $tahun]) }}"
                            role="menuitem"
                            @click="exportOpen = false"
                            class="flex flex-col px-4 py-2.5 text-sm text-ttdk-black hover:bg-ttdk-brand-subtle/40 transition-colors"
                        >
                            <span class="font-bold">Semua (Jan–Des)</span>
                            <span class="text-xs text-ttdk-neutral-600">12 bulan &amp; subtotal TW I–IV</span>
                        </a>

                        <div class="my-1 border-t border-ttdk-neutral-100" role="separator"></div>

                        @foreach ($triwulanGroups as $quarterNumber => $group)
                            <a
                                href="{{ route("{$routePrefix}.rekap.export", ['tahun' => $tahun, 'triwulan' => $quarterNumber]) }}"
                                role="menuitem"
                                @click="exportOpen = false"
                                class="flex items-center justify-between gap-2 px-4 py-2.5 text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-brand-subtle/40 hover:text-ttdk-black transition-colors"
                            >
                                <span>{{ $group['full_label'] }} ({{ $group['range_label'] }})</span>
                                <span class="text-xs font-bold text-ttdk-brand-700">{{ $group['short_label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </header>

        @include('components.flash-alerts')

        @if (empty($rows))
            <section class="spm-surface px-6 py-14 text-center">
                <div class="max-w-lg mx-auto space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-table-cells text-xl" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-base font-bold text-ttdk-black">Belum ada indikator SPM aktif</h2>
                    <p class="text-sm text-ttdk-neutral-600">
                        Aktifkan indikator melalui menu Master Indikator terlebih dahulu untuk menyusun matriks rekap tahun {{ $tahun }}.
                    </p>
                </div>
            </section>
        @else
            {{-- Filter Pencarian, Klaster & Fokus Triwulan --}}
            <section class="spm-surface px-4 sm:px-5 py-4 space-y-3">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1">
                        <div class="relative flex-1 max-w-sm">
                            <label for="rekap_search_input" class="sr-only">Cari indikator pada rekap matriks</label>
                            <i class="fa-solid fa-magnifying-glass text-xs text-ttdk-neutral-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                            <input id="rekap_search_input" type="search" x-model="searchQuery" placeholder="Cari kode atau nama indikator..." class="spm-input pl-9 py-2 text-sm">
                        </div>

                        @if (count($klasterNames) > 1)
                            <div class="flex items-center gap-2">
                                <label for="rekap_klaster_filter" class="sr-only">Klaster ILP</label>
                                <select id="rekap_klaster_filter" x-model="selectedKlaster" class="spm-select text-xs sm:text-sm">
                                    <option value="all">Semua Klaster ILP</option>
                                    @foreach ($klasterNames as $klasterName)
                                        <option value="{{ $klasterName }}">{{ $klasterName }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    <div class="hidden md:flex flex-wrap items-center gap-1.5" role="group" aria-label="Fokus tampilan triwulan">
                        <button
                            type="button"
                            @click="focusQuarter = 'all'"
                            :aria-pressed="(focusQuarter === 'all').toString()"
                            :class="focusQuarter === 'all' ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                            class="min-h-11 px-3 py-1.5 rounded-xl border text-xs font-bold transition-colors"
                        >
                            Semua 12 Bulan
                        </button>
                        @foreach ($triwulanGroups as $quarterNumber => $group)
                            <button
                                type="button"
                                @click="focusQuarter = @js($quarterNumber)"
                                :aria-pressed="(focusQuarter === @js($quarterNumber)).toString()"
                                :class="focusQuarter === @js($quarterNumber) ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                                class="min-h-11 px-3 py-1.5 rounded-xl border text-xs font-bold transition-colors"
                            >
                                {{ $group['short_label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Empty State Pencarian / Filter --}}
            <section x-show="visibleCount === 0" x-cloak class="spm-surface px-6 py-12 text-center space-y-3">
                <p class="text-sm font-bold text-ttdk-black">Tidak ada indikator yang cocok dengan filter Anda</p>
                <p class="text-xs text-ttdk-neutral-600">Ubah kata kunci pencarian atau pilih Klaster ILP lain.</p>
                <button type="button" @click="resetFilters()" class="spm-btn-secondary text-xs">
                    Tampilkan Semua Indikator
                </button>
            </section>

            {{-- Matriks Desktop --}}
            <section x-show="visibleCount > 0" class="hidden md:block spm-surface overflow-hidden">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Matriks Realisasi 12 Indikator &times; 12 Bulan ({{ $tahun }})
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Kategori dievaluasi terhadap target penuh 100% sasaran tahunan. Gunakan tombol TW I sampai IV di atas agar kolom tampil ringkas di layar.
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-ttdk-neutral-100 px-3 py-1 text-xs font-bold text-ttdk-neutral-700 tabular-nums shrink-0">
                        {{ count($rows) }} indikator aktif
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm text-left border-collapse">
                        <thead>
                            <tr class="border-b border-ttdk-neutral-200 bg-ttdk-neutral-50 text-[11px] font-bold text-ttdk-neutral-700 uppercase tracking-wider">
                                <th scope="col" rowspan="2" class="sticky left-0 bg-ttdk-neutral-50 z-10 px-4 py-3 min-w-72 border-r border-ttdk-neutral-200 align-bottom">Indikator SPM</th>
                                @foreach ($triwulanGroups as $quarterNumber => $group)
                                    <th
                                        scope="colgroup"
                                        colspan="4"
                                        x-show="isQuarterVisible({{ $quarterNumber }})"
                                        class="px-3 py-2 text-center whitespace-nowrap bg-ttdk-neutral-100/70 border-r border-ttdk-neutral-200"
                                    >
                                        {{ $group['full_label'] }}
                                        <span class="font-medium normal-case text-ttdk-neutral-700">({{ $group['range_label'] }})</span>
                                    </th>
                                @endforeach
                                <th scope="col" rowspan="2" class="px-3.5 py-3 text-right whitespace-nowrap bg-ttdk-brand-subtle/40 text-ttdk-black align-bottom">Total YTD</th>
                                <th scope="col" rowspan="2" class="px-3.5 py-3 text-right whitespace-nowrap align-bottom">Target</th>
                                <th scope="col" rowspan="2" class="px-3.5 py-3 text-right whitespace-nowrap align-bottom">% YTD</th>
                                <th scope="col" rowspan="2" class="px-4 py-3 whitespace-nowrap align-bottom">Kategori</th>
                            </tr>
                            <tr class="border-b border-ttdk-neutral-200 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-700 uppercase tracking-wider">
                                @foreach ($triwulanGroups as $quarterNumber => $group)
                                    @foreach ($group['months'] as $monthNumber)
                                        <th scope="col" x-show="isQuarterVisible({{ $quarterNumber }})" class="px-2.5 py-2.5 text-right whitespace-nowrap tabular-nums">
                                            {{ $monthAbbreviations[$monthNumber] }}
                                        </th>
                                    @endforeach
                                    <th scope="col" x-show="isQuarterVisible({{ $quarterNumber }})" class="px-3 py-2.5 text-right whitespace-nowrap tabular-nums bg-ttdk-neutral-100/80 text-ttdk-black border-r border-ttdk-neutral-200">
                                        {{ $group['short_label'] }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ttdk-neutral-100">
                            @foreach ($rows as $row)
                                @php
                                    $kategori = $row['kategori'];
                                    $searchStr = $row['kode'] . ' ' . $row['nama_indikator'] . ' ' . $row['klaster_nama'];
                                @endphp
                                <tr x-show="matchesRow(@js($row['klaster_nama']), @js($searchStr))" class="group hover:bg-ttdk-neutral-50 transition-colors align-middle">
                                    <td class="sticky left-0 bg-white group-hover:bg-ttdk-neutral-50 z-10 px-4 py-3 border-r border-ttdk-neutral-200">
                                        <div class="flex items-center gap-2 mb-0.5">
                                            <span class="inline-flex items-center rounded-md bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-[11px] font-bold text-ttdk-brand-800 tabular-nums">{{ $row['kode'] }}</span>
                                            <span class="text-[11px] text-ttdk-neutral-600 truncate max-w-44">{{ $row['klaster_nama'] }}</span>
                                        </div>
                                        <p class="font-semibold text-ttdk-black leading-snug">{{ $row['nama_indikator'] }}</p>
                                    </td>

                                    @foreach ($triwulanGroups as $quarterNumber => $group)
                                        @foreach ($group['months'] as $monthNumber)
                                            @php $monthValue = (int) ($row['bulan_values'][$monthNumber] ?? 0); @endphp
                                            <td x-show="isQuarterVisible({{ $quarterNumber }})" class="px-2.5 py-3 text-right tabular-nums {{ $monthValue > 0 ? 'text-ttdk-black font-medium' : 'text-ttdk-neutral-600' }}">
                                                {{ number_format($monthValue, 0, ',', '.') }}
                                            </td>
                                        @endforeach
                                        @php $quarterValue = (int) ($row['triwulan_values'][$quarterNumber] ?? 0); @endphp
                                        <td x-show="isQuarterVisible({{ $quarterNumber }})" class="px-3 py-3 text-right font-bold tabular-nums bg-ttdk-neutral-50 border-r border-ttdk-neutral-200 {{ $quarterValue > 0 ? 'text-ttdk-black' : 'text-ttdk-neutral-600' }}">
                                            {{ number_format($quarterValue, 0, ',', '.') }}
                                        </td>
                                    @endforeach

                                    <td class="px-3.5 py-3 text-right font-bold text-ttdk-black bg-ttdk-brand-subtle/20 tabular-nums">{{ number_format($row['total_ytd'], 0, ',', '.') }}</td>
                                    <td class="px-3.5 py-3 text-right font-semibold text-ttdk-neutral-800 tabular-nums">{{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '—' }}</td>
                                    <td class="px-3.5 py-3 text-right font-bold text-ttdk-brand-700 tabular-nums">{{ $formatPersen($row['persen_ytd']) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $kategori->badgeClasses() }}">
                                            <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                            <span>{{ $kategori->label() }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot x-show="!isFiltered">
                            <tr class="border-t-2 border-ttdk-neutral-200 bg-ttdk-neutral-50 font-bold text-ttdk-black">
                                <td class="sticky left-0 bg-ttdk-neutral-50 z-10 px-4 py-3 border-r border-ttdk-neutral-200">Total Layanan per Bulan</td>
                                @foreach ($triwulanGroups as $quarterNumber => $group)
                                    @foreach ($group['months'] as $monthNumber)
                                        <td x-show="isQuarterVisible({{ $quarterNumber }})" class="px-2.5 py-3 text-right tabular-nums">{{ number_format($bulanTotals[$monthNumber] ?? 0, 0, ',', '.') }}</td>
                                    @endforeach
                                    <td x-show="isQuarterVisible({{ $quarterNumber }})" class="px-3 py-3 text-right tabular-nums bg-ttdk-neutral-100/80 border-r border-ttdk-neutral-200">{{ number_format($triwulanTotals[$quarterNumber] ?? 0, 0, ',', '.') }}</td>
                                @endforeach
                                <td class="px-3.5 py-3 text-right bg-ttdk-brand-subtle/40 tabular-nums">{{ number_format($grandTotalYtd, 0, ',', '.') }}</td>
                                <td class="px-3.5 py-3 text-right tabular-nums text-ttdk-neutral-600">—</td>
                                <td class="px-3.5 py-3 text-right tabular-nums text-ttdk-neutral-600">—</td>
                                <td class="px-4 py-3 text-ttdk-neutral-700">Agregat</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            {{-- Kartu Mobile Ringkas (< md) --}}
            <section x-show="visibleCount > 0" aria-label="Rekap Matriks SPM Mobile" class="md:hidden space-y-3">
                @foreach ($rows as $row)
                    @php
                        $kategori = $row['kategori'];
                        $searchStr = $row['kode'] . ' ' . $row['nama_indikator'] . ' ' . $row['klaster_nama'];
                    @endphp
                    <article
                        x-data="{ expanded: false }"
                        x-show="matchesRow(@js($row['klaster_nama']), @js($searchStr))"
                        class="spm-surface p-4 space-y-3"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-xs font-bold text-ttdk-brand-800 tabular-nums">{{ $row['kode'] }}</span>
                                    <span class="text-xs text-ttdk-neutral-600">{{ $row['klaster_nama'] }}</span>
                                </div>
                                <h2 class="text-sm font-bold text-ttdk-black leading-snug">{{ $row['nama_indikator'] }}</h2>
                            </div>
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold shrink-0 {{ $kategori->badgeClasses() }}">
                                <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                <span>{{ $kategori->label() }}</span>
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-2.5 text-center tabular-nums">
                            <div>
                                <p class="text-[11px] font-semibold text-ttdk-neutral-600">Total YTD</p>
                                <p class="text-sm font-bold text-ttdk-black mt-0.5">{{ number_format($row['total_ytd'], 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold text-ttdk-neutral-600">Target</p>
                                <p class="text-sm font-bold text-ttdk-black mt-0.5">{{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold text-ttdk-neutral-600">% YTD</p>
                                <p class="text-sm font-bold text-ttdk-brand-700 mt-0.5">{{ $formatPersen($row['persen_ytd']) }}</p>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="expanded = !expanded"
                            :aria-expanded="expanded.toString()"
                            class="w-full min-h-11 px-3 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-700 text-xs font-bold text-ttdk-neutral-800 inline-flex items-center justify-between gap-2 transition-colors"
                        >
                            <span x-text="expanded ? 'Sembunyikan Rincian Triwulan' : 'Lihat Rincian per Bulan (TW I - IV)'">Lihat Rincian per Bulan (TW I - IV)</span>
                            <i class="fa-solid fa-chevron-down text-[10px] transition-transform" :class="expanded ? 'rotate-180' : ''" aria-hidden="true"></i>
                        </button>

                        <div x-show="expanded" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs tabular-nums pt-1">
                            @foreach ($triwulanGroups as $quarterNumber => $group)
                                @php $quarterValue = (int) ($row['triwulan_values'][$quarterNumber] ?? 0); @endphp
                                <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/70 p-2.5 space-y-2">
                                    <div class="flex items-center justify-between gap-2 border-b border-ttdk-neutral-200 pb-1.5">
                                        <span class="font-bold text-ttdk-black">{{ $group['full_label'] }} <span class="font-medium text-ttdk-neutral-600">({{ $group['short_label'] }})</span></span>
                                        <span class="font-bold {{ $quarterValue > 0 ? 'text-ttdk-brand-700' : 'text-ttdk-neutral-600' }}">{{ number_format($quarterValue, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="grid grid-cols-3 gap-1.5">
                                        @foreach ($group['months'] as $monthNumber)
                                            @php $monthValue = (int) ($row['bulan_values'][$monthNumber] ?? 0); @endphp
                                            <div class="rounded-lg bg-white border border-ttdk-neutral-200 px-2 py-1 flex items-center justify-between gap-1">
                                                <span class="text-ttdk-neutral-600 font-medium">{{ $monthAbbreviations[$monthNumber] }}</span>
                                                <span class="font-bold {{ $monthValue > 0 ? 'text-ttdk-black' : 'text-ttdk-neutral-600' }}">{{ number_format($monthValue, 0, ',', '.') }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
@endsection
