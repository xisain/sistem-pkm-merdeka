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
    @endphp

    <div class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5">
        {{-- Header & Filter Tahun + Unduh CSV --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Rekap Matriks Tahunan SPM
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Matriks realisasi bulanan (Januari–Desember) 12 indikator SPM Puskesmas Merdeka tahun
                    <span class="font-semibold text-ttdk-black tabular-nums">{{ $tahun }}</span>.
                </p>
            </div>

            <div class="flex flex-wrap items-end gap-2.5">
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.rekap.index") }}"
                    class="flex flex-wrap items-end gap-2"
                >
                    <div class="flex flex-col gap-1">
                        <label for="rekap_tahun" class="text-xs font-semibold text-ttdk-neutral-700">
                            Tahun
                        </label>
                        <select
                            id="rekap_tahun"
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

                <a
                    href="{{ route("{$routePrefix}.rekap.export", ['tahun' => $tahun]) }}"
                    class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong"
                >
                    <i class="fa-solid fa-file-csv text-sm shrink-0" aria-hidden="true"></i>
                    <span>Unduh CSV</span>
                </a>
            </div>
        </div>

        {{-- Sub-navigasi Modul SPM --}}
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'rekap'])

        {{-- Flash & Validation Alerts --}}
        @include('components.flash-alerts')

        @if (empty($rows))
            {{-- Empty State --}}
            <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm px-6 py-12 text-center">
                <div class="max-w-lg mx-auto space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-table-cells text-lg" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-base font-bold text-ttdk-black">
                        Belum ada indikator SPM aktif
                    </h2>
                    <p class="text-sm text-ttdk-neutral-600">
                        Saat ini belum tersedia indikator SPM aktif untuk disusun dalam matriks rekap tahun {{ $tahun }}. Aktifkan indikator melalui menu Master Indikator atau jalankan seeder SpmSeeder.
                    </p>
                </div>
            </section>
        @else
            {{-- Matriks Desktop (Sticky Left Column) --}}
            <section class="hidden md:block bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Matriks Realisasi 12 Indikator &times; 12 Bulan ({{ $tahun }})
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Kategori pada rekap tahunan dievaluasi terhadap target penuh 100% sasaran tahunan Puskesmas Merdeka.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-3 py-1 text-xs font-semibold text-ttdk-neutral-700 tabular-nums">
                        <i class="fa-solid fa-hospital text-[11px] text-ttdk-brand-700" aria-hidden="true"></i>
                        <span>{{ count($rows) }} indikator aktif</span>
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm text-left border-collapse">
                        <thead>
                            <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-700 uppercase tracking-wider">
                                <th
                                    scope="col"
                                    class="sticky left-0 bg-ttdk-neutral-50 z-10 px-4 py-3.5 min-w-72 border-r border-ttdk-neutral-100"
                                >
                                    Indikator SPM
                                </th>
                                @foreach ($monthAbbreviations as $monthLabel)
                                    <th scope="col" class="px-3 py-3.5 text-right whitespace-nowrap tabular-nums">
                                        {{ $monthLabel }}
                                    </th>
                                @endforeach
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap bg-ttdk-brand-subtle/40 text-ttdk-black">
                                    Total YTD
                                </th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap">
                                    Target
                                </th>
                                <th scope="col" class="px-3.5 py-3.5 text-right whitespace-nowrap">
                                    % YTD
                                </th>
                                <th scope="col" class="px-4 py-3.5 whitespace-nowrap">
                                    Kategori
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ttdk-neutral-100">
                            @foreach ($rows as $row)
                                @php
                                    $kategori = $row['kategori'];
                                @endphp
                                <tr class="group hover:bg-ttdk-neutral-50 transition-colors align-middle">
                                    <td class="sticky left-0 bg-white group-hover:bg-ttdk-neutral-50 z-10 px-4 py-3 border-r border-ttdk-neutral-100">
                                        <div class="flex items-center gap-2 mb-0.5">
                                            <span class="inline-flex items-center rounded-md bg-ttdk-brand-subtle px-2 py-0.5 font-mono text-[11px] font-bold text-ttdk-brand-700 tabular-nums">
                                                {{ $row['kode'] }}
                                            </span>
                                            <span class="text-[11px] text-ttdk-neutral-600 truncate max-w-44">
                                                {{ $row['klaster_nama'] }}
                                            </span>
                                        </div>
                                        <p class="font-semibold text-ttdk-black leading-snug">
                                            {{ $row['nama_indikator'] }}
                                        </p>
                                    </td>

                                    @for ($m = 1; $m <= 12; $m++)
                                        @php
                                            $monthValue = (int) ($row['bulan_values'][$m] ?? 0);
                                        @endphp
                                        <td class="px-3 py-3 text-right tabular-nums {{ $monthValue > 0 ? 'text-ttdk-black font-medium' : 'text-ttdk-neutral-600' }}">
                                            {{ number_format($monthValue, 0, ',', '.') }}
                                        </td>
                                    @endfor

                                    <td class="px-3.5 py-3 text-right font-bold text-ttdk-black bg-ttdk-brand-subtle/20 tabular-nums">
                                        {{ number_format($row['total_ytd'], 0, ',', '.') }}
                                    </td>

                                    <td class="px-3.5 py-3 text-right font-semibold text-ttdk-neutral-800 tabular-nums">
                                        {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '—' }}
                                    </td>

                                    <td class="px-3.5 py-3 text-right font-bold text-ttdk-black tabular-nums">
                                        {{ $formatPersen($row['persen_ytd']) }}
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $kategori->badgeClasses() }}">
                                            <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                            <span>{{ $kategori->label() }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-ttdk-neutral-200 bg-ttdk-neutral-50 font-bold text-ttdk-black">
                                <td class="sticky left-0 bg-ttdk-neutral-50 z-10 px-4 py-3 border-r border-ttdk-neutral-100">
                                    Total Layanan per Bulan
                                </td>
                                @for ($m = 1; $m <= 12; $m++)
                                    <td class="px-3 py-3 text-right tabular-nums">
                                        {{ number_format($bulanTotals[$m] ?? 0, 0, ',', '.') }}
                                    </td>
                                @endfor
                                <td class="px-3.5 py-3 text-right bg-ttdk-brand-subtle/40 tabular-nums">
                                    {{ number_format($grandTotalYtd, 0, ',', '.') }}
                                </td>
                                <td class="px-3.5 py-3 text-right tabular-nums text-ttdk-neutral-600">—</td>
                                <td class="px-3.5 py-3 text-right tabular-nums text-ttdk-neutral-600">—</td>
                                <td class="px-4 py-3 text-ttdk-neutral-600">Agregat</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            {{-- Fallback Kartu Mobile (< md) --}}
            <section aria-label="Rekap Matriks SPM Mobile" class="md:hidden space-y-3">
                @foreach ($rows as $row)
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
                            </div>

                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold shrink-0 {{ $kategori->badgeClasses() }}">
                                <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                <span>{{ $kategori->label() }}</span>
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-2.5 text-center tabular-nums">
                            <div>
                                <p class="text-[11px] font-semibold text-ttdk-neutral-600">Total YTD</p>
                                <p class="text-sm font-bold text-ttdk-black mt-0.5">{{ number_format($row['total_ytd'], 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold text-ttdk-neutral-600">Target</p>
                                <p class="text-sm font-bold text-ttdk-black mt-0.5">
                                    {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '—' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold text-ttdk-neutral-600">% YTD</p>
                                <p class="text-sm font-bold text-ttdk-brand-700 mt-0.5">{{ $formatPersen($row['persen_ytd']) }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-4 gap-1.5 text-xs tabular-nums">
                            @foreach ($monthAbbreviations as $monthNumber => $monthLabel)
                                @php
                                    $monthValue = (int) ($row['bulan_values'][$monthNumber] ?? 0);
                                @endphp
                                <div class="rounded-lg border border-ttdk-neutral-100 px-2 py-1.5 flex items-center justify-between gap-1">
                                    <span class="text-ttdk-neutral-600 font-medium">{{ $monthLabel }}</span>
                                    <span class="font-bold {{ $monthValue > 0 ? 'text-ttdk-black' : 'text-ttdk-neutral-600' }}">
                                        {{ number_format($monthValue, 0, ',', '.') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
@endsection
