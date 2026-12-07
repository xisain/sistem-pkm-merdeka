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
                    Laporan terpadu seluruh indikator SPM Puskesmas Merdeka lengkap dengan Penanggung Jawab, capaian kumulatif, kendala, RTL, dan lampiran bukti.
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
        <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            @if ($filteredRows->isEmpty())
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
            @else
                <div class="divide-y divide-ttdk-neutral-100">
                    @foreach ($filteredRows as $row)
                        @php
                            $kategori = $row['kategori'];
                            $buktiList = $row['bukti_list'] ?? collect();
                        @endphp
                        <article class="p-4 sm:p-6 space-y-4">
                            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                            {{ $row['kode'] }}
                                        </span>
                                        <span class="text-xs font-semibold text-ttdk-neutral-600">
                                            {{ $row['klaster_nama'] }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $kategori->badgeClasses() }}">
                                            <i class="{{ $kategori->iconClass() }} text-[10px]" aria-hidden="true"></i>
                                            <span>{{ $kategori->label() }}</span>
                                        </span>
                                    </div>

                                    <h2 class="text-base font-bold text-ttdk-black">
                                        {{ $row['nama_indikator'] }}
                                    </h2>

                                    <p class="text-xs text-ttdk-neutral-600">
                                        <i class="fa-solid fa-user-check text-[10px] mr-1 text-ttdk-brand-700" aria-hidden="true"></i>
                                        <span>PJ Indikator: <strong class="text-ttdk-neutral-800">{{ $row['pj_nama'] }}</strong></span>
                                        <span class="mx-1.5 text-ttdk-neutral-300">·</span>
                                        <span>Satuan: {{ $row['satuan_sasaran'] }}</span>
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0 print:hidden">
                                    <a
                                        href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $row['indikator_id'], 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                                        class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                                    >
                                        <i class="fa-solid fa-magnifying-glass-chart text-xs" aria-hidden="true"></i>
                                        <span>Detail Indikator</span>
                                    </a>
                                </div>
                            </div>

                            {{-- Metrik Angka --}}
                            <dl class="grid grid-cols-2 sm:grid-cols-5 gap-3 bg-ttdk-neutral-50 border border-ttdk-neutral-100 rounded-xl p-3.5 text-xs tabular-nums">
                                <div>
                                    <dt class="text-ttdk-neutral-600">Target Tahunan</dt>
                                    <dd class="text-sm font-bold text-ttdk-black mt-0.5">
                                        {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '—' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-ttdk-neutral-600">Bulan {{ $namaBulan }}</dt>
                                    <dd class="text-sm font-bold text-ttdk-black mt-0.5">
                                        {{ number_format($row['capaian_bulan'], 0, ',', '.') }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-ttdk-neutral-600">Kumulatif YTD</dt>
                                    <dd class="text-sm font-bold text-ttdk-black mt-0.5">
                                        {{ number_format($row['capaian_ytd'], 0, ',', '.') }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-ttdk-neutral-600">Capaian % YTD</dt>
                                    <dd class="text-sm font-bold text-ttdk-brand-700 mt-0.5">
                                        {{ $formatPersen($row['persen_ytd']) }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-ttdk-neutral-600">Gap Sasaran</dt>
                                    <dd class="text-sm font-bold text-ttdk-neutral-800 mt-0.5">
                                        {{ $row['target_tahunan'] > 0 ? number_format($row['gap_sasaran'], 0, ',', '.') : '—' }}
                                    </dd>
                                </div>
                            </dl>

                            {{-- Kendala, RTL & Bukti --}}
                            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 text-xs">
                                <div class="rounded-xl border border-ttdk-neutral-100 bg-white p-3">
                                    <p class="font-bold text-ttdk-neutral-700 mb-1">Kendala Bulan {{ $namaBulan }}</p>
                                    <p class="text-ttdk-neutral-800 leading-relaxed">
                                        {{ filled($row['kendala']) ? $row['kendala'] : 'Tidak ada kendala yang dicatat.' }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-ttdk-neutral-100 bg-white p-3">
                                    <p class="font-bold text-ttdk-neutral-700 mb-1">Rencana Tindak Lanjut (RTL)</p>
                                    <p class="text-ttdk-neutral-800 leading-relaxed">
                                        {{ filled($row['rencana_tindak_lanjut']) ? $row['rencana_tindak_lanjut'] : 'Belum ada RTL yang dicatat.' }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-ttdk-neutral-100 bg-white p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="font-bold text-ttdk-neutral-700">Lampiran Bukti</p>
                                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $row['bukti_count'] > 0 ? 'bg-ttdk-info-100 text-ttdk-info-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600' }}">
                                            <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                            <span>{{ $row['bukti_count'] }} Berkas</span>
                                        </span>
                                    </div>

                                    @if ($row['bukti_count'] === 0)
                                        <p class="text-ttdk-neutral-600">Tidak ada berkas bukti terlampir (opsional).</p>
                                    @elseif (! $canAccessBukti)
                                        <p class="text-ttdk-neutral-600">
                                            {{ $row['bukti_count'] }} berkas bukti terlampir (hanya dapat diunduh oleh Pimpinan / Admin).
                                        </p>
                                    @else
                                        <ul class="space-y-1.5 print:hidden">
                                            @foreach ($buktiList as $bukti)
                                                <li class="flex items-center justify-between gap-2 text-xs">
                                                    <span class="truncate text-ttdk-neutral-800 font-medium" title="{{ $bukti->nama_file_asli }}">
                                                        {{ $bukti->nama_file_asli }}
                                                    </span>
                                                    <span class="inline-flex items-center gap-1.5 shrink-0">
                                                        @if ($bukti->isPreviewable())
                                                            <a
                                                                href="{{ route("{$routePrefix}.capaian.bukti.preview", $bukti) }}"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                class="text-ttdk-brand-700 hover:underline font-semibold"
                                                            >
                                                                Pratinjau
                                                            </a>
                                                        @endif
                                                        <a
                                                            href="{{ route("{$routePrefix}.capaian.bukti.download", $bukti) }}"
                                                            class="text-ttdk-brand-700 hover:underline font-semibold"
                                                        >
                                                            Unduh
                                                        </a>
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
