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

        $formatPersen = static function (?float $value): string {
            if ($value === null) {
                return '—';
            }

            if (abs($value - round($value)) < 0.001) {
                return number_format($value, 0, ',', '.') . '%';
            }

            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '%';
        };
    @endphp

    <div class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5">
        {{-- Header & Filter --}}
        <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Laporan Bulanan SPM — {{ $namaBulan }} {{ $tahun }}
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Ringkasan capaian bulanan seluruh indikator SPM Puskesmas Merdeka. Klik <strong class="font-semibold text-ttdk-neutral-800">Detail</strong> pada indikator untuk melihat tren 12 bulan, kendala, RTL, dan berkas bukti.
                </p>
            </div>

            <div class="flex flex-wrap items-end gap-2.5 print:hidden">
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.laporan.index") }}"
                    class="flex flex-wrap items-end gap-2.5"
                >
                    <div class="flex flex-col gap-1">
                        <label for="laporan_bulan" class="text-xs font-semibold text-ttdk-neutral-700">Bulan</label>
                        <select
                            id="laporan_bulan"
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
                        <label for="laporan_tahun" class="text-xs font-semibold text-ttdk-neutral-700">Tahun</label>
                        <select
                            id="laporan_tahun"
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

                    <div class="flex flex-col gap-1">
                        <label for="laporan_klaster" class="text-xs font-semibold text-ttdk-neutral-700">Klaster ILP</label>
                        <select
                            id="laporan_klaster"
                            name="unit_id"
                            @change="$el.form.submit()"
                            class="min-h-11 sm:min-h-10 px-3 py-2 text-sm font-semibold border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 cursor-pointer"
                        >
                            <option value="">Semua Klaster ILP</option>
                            @foreach ($klasterOptions as $unit)
                                <option value="{{ $unit->id }}" @selected($selectedUnitId === $unit->id)>
                                    {{ $unit->nama_unit }}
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

                <button
                    type="button"
                    onclick="window.print()"
                    class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-sm font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center gap-2 transition-colors cursor-pointer"
                >
                    <i class="fa-solid fa-print text-xs" aria-hidden="true"></i>
                    <span>Cetak Laporan</span>
                </button>
            </div>
        </div>

        {{-- Sub-navigasi Modul SPM --}}
        <div class="print:hidden">
            @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'laporan'])
        </div>

        @include('components.flash-alerts')

        {{-- Ringkasan Periode --}}
        <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 text-xs sm:text-sm">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                    <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                    <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                </span>
                @if ($isLocked && $dikunciPadaWib)
                    <span class="text-xs text-ttdk-neutral-600">
                        Dikunci oleh {{ $periode?->pengunci?->name ?? 'Pengguna' }} pada {{ $dikunciPadaWib }} WIB
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3 text-xs font-semibold text-ttdk-neutral-700 tabular-nums">
                <span>Menampilkan: <strong class="text-ttdk-black">{{ $filteredRows->count() }} indikator</strong></span>
                <span>Target Proporsional: <strong class="text-ttdk-brand-700">{{ number_format($kpi['target_proporsional_persen'], 1, ',', '.') }}%</strong></span>
            </div>
        </section>

        {{-- Daftar Laporan Semua Indikator --}}
        @if ($filteredRows->isEmpty())
            <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-6 py-12 text-center max-w-lg mx-auto space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-file-lines text-lg" aria-hidden="true"></i>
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
            {{-- Tabel Desktop & Print --}}
            <section class="hidden md:block print:block bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm text-left border-collapse">
                        <thead>
                            <tr class="border-b border-ttdk-neutral-200 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-700 uppercase tracking-wider">
                                <th scope="col" class="px-4 py-3.5 min-w-72">
                                    Indikator SPM
                                </th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap tabular-nums">
                                    Target
                                </th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap tabular-nums">
                                    Bulan {{ $namaBulan }}
                                </th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap tabular-nums bg-ttdk-brand-subtle/30 text-ttdk-black">
                                    YTD
                                </th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap tabular-nums">
                                    % YTD
                                </th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap tabular-nums">
                                    Gap
                                </th>
                                <th scope="col" class="px-3.5 py-3.5 whitespace-nowrap">
                                    Kategori
                                </th>
                                <th scope="col" class="px-3.5 py-3.5 text-center whitespace-nowrap">
                                    Bukti
                                </th>
                                <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap print:hidden">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ttdk-neutral-100">
                            @foreach ($filteredRows as $row)
                                @php
                                    $kategori = $row['kategori'];
                                @endphp
                                <tr class="hover:bg-ttdk-neutral-50 transition-colors align-middle">
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="inline-flex items-center rounded-md bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-[11px] font-bold text-ttdk-brand-700 tabular-nums">
                                                {{ $row['kode'] }}
                                            </span>
                                            <span class="text-[11px] font-medium text-ttdk-neutral-600">
                                                {{ $row['klaster_nama'] }}
                                            </span>
                                        </div>
                                        <p class="font-semibold text-ttdk-black leading-snug">
                                            {{ $row['nama_indikator'] }}
                                        </p>
                                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                                            <i class="fa-solid fa-user-check text-[10px] mr-1 text-ttdk-brand-700" aria-hidden="true"></i>
                                            <span>PJ: <strong class="font-semibold text-ttdk-neutral-800">{{ $row['pj_nama'] }}</strong></span>
                                            <span class="mx-1.5 text-ttdk-neutral-300">·</span>
                                            <span>{{ $row['satuan_sasaran'] }}</span>
                                        </p>
                                    </td>

                                    <td class="px-3.5 py-3.5 text-right font-semibold text-ttdk-neutral-800 tabular-nums whitespace-nowrap">
                                        {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '—' }}
                                    </td>

                                    <td class="px-3.5 py-3.5 text-right font-medium text-ttdk-black tabular-nums whitespace-nowrap">
                                        {{ number_format($row['capaian_bulan'], 0, ',', '.') }}
                                    </td>

                                    <td class="px-3.5 py-3.5 text-right font-bold text-ttdk-black bg-ttdk-brand-subtle/20 tabular-nums whitespace-nowrap">
                                        {{ number_format($row['capaian_ytd'], 0, ',', '.') }}
                                    </td>

                                    <td class="px-3.5 py-3.5 text-right font-bold text-ttdk-brand-700 tabular-nums whitespace-nowrap">
                                        {{ $formatPersen($row['persen_ytd']) }}
                                    </td>

                                    <td class="px-3.5 py-3.5 text-right font-semibold text-ttdk-neutral-800 tabular-nums whitespace-nowrap">
                                        {{ $row['target_tahunan'] > 0 ? number_format($row['gap_sasaran'], 0, ',', '.') : '—' }}
                                    </td>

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
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 text-right whitespace-nowrap print:hidden">
                                        <a
                                            href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $row['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                            class="min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                                        >
                                            <i class="fa-solid fa-magnifying-glass-chart text-xs shrink-0" aria-hidden="true"></i>
                                            <span>Detail</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Kartu Ringkas Mobile (< md) --}}
            <section aria-label="Laporan Bulanan SPM Mobile" class="md:hidden print:hidden space-y-3">
                @foreach ($filteredRows as $row)
                    @php
                        $kategori = $row['kategori'];
                    @endphp
                    <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                        {{ $row['kode'] }}
                                    </span>
                                    <span class="text-xs text-ttdk-neutral-600">
                                        {{ $row['klaster_nama'] }}
                                    </span>
                                </div>
                                <h2 class="text-sm font-bold text-ttdk-black leading-snug">
                                    {{ $row['nama_indikator'] }}
                                </h2>
                                <p class="text-xs text-ttdk-neutral-600">
                                    PJ: <strong class="text-ttdk-neutral-800">{{ $row['pj_nama'] }}</strong> · {{ $row['satuan_sasaran'] }}
                                </p>
                            </div>

                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold shrink-0 {{ $kategori->badgeClasses() }}">
                                <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                <span>{{ $kategori->label() }}</span>
                            </span>
                        </div>

                        <dl class="grid grid-cols-2 gap-2 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-2.5 text-xs tabular-nums">
                            <div>
                                <dt class="text-ttdk-neutral-600">Target</dt>
                                <dd class="font-bold text-ttdk-black mt-0.5">
                                    {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '—' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-ttdk-neutral-600">Bulan {{ $namaBulan }}</dt>
                                <dd class="font-bold text-ttdk-black mt-0.5">
                                    {{ number_format($row['capaian_bulan'], 0, ',', '.') }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-ttdk-neutral-600">Kumulatif YTD</dt>
                                <dd class="font-bold text-ttdk-black mt-0.5">
                                    {{ number_format($row['capaian_ytd'], 0, ',', '.') }} ({{ $formatPersen($row['persen_ytd']) }})
                                </dd>
                            </div>
                            <div>
                                <dt class="text-ttdk-neutral-600">Gap Sasaran</dt>
                                <dd class="font-bold text-ttdk-neutral-800 mt-0.5">
                                    {{ $row['target_tahunan'] > 0 ? number_format($row['gap_sasaran'], 0, ',', '.') : '—' }}
                                </dd>
                            </div>
                        </dl>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <div>
                                @if ($row['bukti_count'] > 0)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-info-100 text-ttdk-info-700 px-2.5 py-1 text-[11px] font-bold tabular-nums">
                                        <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                        <span>{{ $row['bukti_count'] }} Berkas</span>
                                    </span>
                                @endif
                            </div>

                            <a
                                href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $row['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                class="min-h-11 px-4 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                            >
                                <i class="fa-solid fa-magnifying-glass-chart text-xs shrink-0" aria-hidden="true"></i>
                                <span>Detail</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
@endsection
