@extends('layouts.app')

@section('title', "Detail Laporan {$detail['indikator']->kode} {$monthOptions[$bulan]} {$tahun} - PKM Merdeka")

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $indikator = $detail['indikator'];
        $kategori = $detail['kategori'];
        $periode = $detail['periode'];
        $buktiList = $detail['bukti_list'];
        $namaBulan = $monthOptions[$bulan] ?? (string) $bulan;
        $isLocked = $periode?->isLocked() ?? false;
        $dikunciPadaWib = $periode?->dikunci_pada?->timezone('Asia/Jakarta')->format('d M Y H:i');

        $formatPersen = static function (?float $value): string {
            if ($value === null) {
                return 'Belum ada target';
            }

            if (abs($value - round($value)) < 0.001) {
                return number_format($value, 0, ',', '.') . '%';
            }

            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '%';
        };

        $ytdBarWidth = $detail['persen_ytd'] === null ? 0 : min(100, max(0, (float) $detail['persen_ytd']));
        $markerPos = min(100, max(0, (float) $detail['target_proporsional_persen']));
        $maxMonthly = max(1, (int) collect($detail['monthly_trend'])->max('jumlah_dilayani'));
        $shortMonths = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
    @endphp

    <div class="flex flex-col gap-6 px-2 py-4 font-sans text-ttdk-text-primary sm:px-4">
        <div class="print:hidden">
            @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'laporan'])
        </div>

        @include('components.flash-alerts')

        {{-- Header & Kontrol Periode (SATUSEHAT Card Surface) --}}
        <header class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
            <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center print:hidden">
                <a href="{{ route("{$routePrefix}.laporan.index", ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="spm-btn-secondary self-start text-ttdk-12">
                    <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                    <span>Kembali ke Laporan Bulanan</span>
                </a>

                <form method="GET" action="{{ route("{$routePrefix}.laporan.show", $indikator) }}" class="flex flex-wrap items-center gap-2">
                    <label for="detail_bulan" class="sr-only">Bulan</label>
                    <select id="detail_bulan" name="bulan" class="spm-select">
                        @foreach ($monthOptions as $monthNumber => $monthLabel)
                            <option value="{{ $monthNumber }}" @selected((int) $monthNumber === (int) $bulan)>{{ $monthLabel }}</option>
                        @endforeach
                    </select>

                    <label for="detail_tahun" class="sr-only">Tahun</label>
                    <select id="detail_tahun" name="tahun" class="spm-select tabular-nums">
                        @foreach ($yearOptions as $yearOption)
                            <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>{{ $yearOption }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="spm-btn-secondary">Tampilkan</button>
                </form>
            </div>

            <div class="mt-4 space-y-2 border-t border-ttdk-stroke-subtle pt-4 print:mt-0 print:border-0 print:pt-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-ttdk-sm border border-ttdk-brand-200 bg-ttdk-brand-subtle px-2.5 py-1 font-mono text-ttdk-12 font-bold text-ttdk-brand-700 tabular-nums">{{ $indikator->kode }}</span>
                    <span class="inline-flex items-center rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1 text-ttdk-12 font-semibold text-ttdk-brand-700 tabular-nums">
                        {{ $namaBulan }} {{ $tahun }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-ttdk-full px-3 py-1 text-ttdk-12 font-bold {{ $kategori->badgeClasses() }}">
                        <i class="{{ $kategori->iconClass() }} text-[11px]" aria-hidden="true"></i>
                        <span>{{ $kategori->label() }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-ttdk-full border px-3 py-1 text-ttdk-12 font-semibold {{ $isLocked ? 'border-ttdk-warning-200 bg-ttdk-warning-100 text-ttdk-text-warning-strong' : 'border-ttdk-success-200 bg-ttdk-success-100 text-ttdk-text-success-strong' }}">
                        <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                    </span>
                </div>
                <h1 class="text-ttdk-24 leading-ttdk-heading font-extrabold tracking-tight text-ttdk-text-primary">
                    {{ $indikator->nama_indikator }}
                </h1>
                <p class="text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                    {{ $detail['klaster_nama'] }} | PJ: <strong class="font-semibold text-ttdk-text-primary">{{ $detail['pj_nama'] }}</strong> | Satuan: {{ $indikator->satuan_sasaran }}
                    @if ($isLocked && $dikunciPadaWib)
                        | Dikunci {{ $dikunciPadaWib }} WIB
                    @endif
                </p>
            </div>
        </header>

        {{-- Ringkasan Angka + Meter Progres Proporsional --}}
        <section class="space-y-5 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
            <div class="grid grid-cols-2 gap-3 tabular-nums lg:grid-cols-4">
                <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-4">
                    <p class="text-ttdk-12 font-semibold text-ttdk-text-secondary">Target {{ $tahun }}</p>
                    <p class="mt-1 text-ttdk-24 leading-ttdk-heading font-extrabold text-ttdk-text-primary">{{ $detail['target_tahunan'] > 0 ? number_format($detail['target_tahunan'], 0, ',', '.') : '-' }}</p>
                    <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">{{ $indikator->satuan_sasaran }}</p>
                </div>
                <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-4">
                    <p class="text-ttdk-12 font-semibold text-ttdk-text-secondary">Bulan {{ $namaBulan }}</p>
                    <p class="mt-1 text-ttdk-24 leading-ttdk-heading font-extrabold text-ttdk-text-primary">+{{ number_format($detail['capaian_bulan'], 0, ',', '.') }}</p>
                    <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">{{ $formatPersen($detail['persen_bulan']) }} dari target</p>
                </div>
                <div class="rounded-ttdk-md border border-ttdk-brand-200 bg-ttdk-brand-subtle/40 p-4">
                    <p class="text-ttdk-12 font-bold text-ttdk-brand-800">Total s.d. {{ $namaBulan }} (YTD)</p>
                    <p class="mt-1 text-ttdk-24 leading-ttdk-heading font-extrabold text-ttdk-brand-900">{{ number_format($detail['capaian_ytd'], 0, ',', '.') }}</p>
                    <p class="mt-0.5 text-ttdk-12 font-bold text-ttdk-brand-700">{{ $formatPersen($detail['persen_ytd']) }}</p>
                </div>
                <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-4">
                    <p class="text-ttdk-12 font-semibold text-ttdk-text-secondary">Sisa Target (Gap)</p>
                    <p class="mt-1 text-ttdk-24 leading-ttdk-heading font-extrabold text-ttdk-text-primary">{{ $detail['target_tahunan'] > 0 ? number_format($detail['gap_sasaran'], 0, ',', '.') : '-' }}</p>
                    <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">{{ $detail['melebihi_target'] ? 'Melampaui 100% target' : 'Perlu dicapai s.d. Des' }}</p>
                </div>
            </div>

            <div class="space-y-2 border-t border-ttdk-stroke-subtle pt-4">
                <div class="flex flex-wrap items-center justify-between gap-2 text-ttdk-12 tabular-nums">
                    <span class="font-bold text-ttdk-text-primary">Capaian YTD terhadap Patokan Bulan {{ $namaBulan }} ({{ number_format($detail['target_proporsional_persen'], 1, ',', '.') }}%)</span>
                    <span class="font-extrabold text-ttdk-brand-700">{{ $formatPersen($detail['persen_ytd']) }}</span>
                </div>
                <div class="relative h-3 w-full rounded-ttdk-full bg-ttdk-neutral-100">
                    <div class="h-full rounded-ttdk-full bg-ttdk-brand-700" style="width: {{ $ytdBarWidth }}%"></div>
                    <div class="absolute -top-1 h-5 w-0.5 rounded-ttdk-full bg-ttdk-text-primary" style="left: {{ $markerPos }}%" aria-hidden="true"></div>
                </div>
            </div>
        </section>

        {{-- Definisi, Evaluasi & Bukti Laporan --}}
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <article class="space-y-4 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg lg:col-span-6">
                <div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">Evaluasi &amp; Definisi Operasional</h2>
                    <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">Catatan lapangan dan rencana perbaikan untuk bulan {{ $namaBulan }} {{ $tahun }}.</p>
                </div>

                <div class="space-y-1 rounded-ttdk-md border border-ttdk-brand-200 bg-ttdk-brand-subtle/30 p-4">
                    <h3 class="text-ttdk-12 font-bold uppercase tracking-wider text-ttdk-brand-800">Definisi Operasional</h3>
                    <p class="text-ttdk-14 leading-ttdk-body text-ttdk-text-primary">{{ $indikator->definisi_operasional ?: 'Definisi operasional belum diisi.' }}</p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1 rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-4">
                        <h3 class="text-ttdk-12 font-bold uppercase tracking-wider text-ttdk-text-secondary">Kendala Lapangan</h3>
                        <p class="text-ttdk-14 leading-ttdk-body text-ttdk-text-primary">{{ filled($detail['kendala']) ? $detail['kendala'] : 'Tidak ada kendala yang dicatat pada periode ini.' }}</p>
                    </div>
                    <div class="space-y-1 rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-4">
                        <h3 class="text-ttdk-12 font-bold uppercase tracking-wider text-ttdk-text-secondary">Rencana Tindak Lanjut</h3>
                        <p class="text-ttdk-14 leading-ttdk-body text-ttdk-text-primary">{{ filled($detail['rencana_tindak_lanjut']) ? $detail['rencana_tindak_lanjut'] : 'Belum ada rencana tindak lanjut yang dicatat.' }}</p>
                    </div>
                </div>
            </article>

            <article class="space-y-4 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg lg:col-span-6">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">Bukti Laporan Bulan {{ $namaBulan }} {{ $tahun }}</h2>
                        <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">Dokumen pendukung tersimpan aman di penyimpanan privat.</p>
                    </div>
                    <span class="inline-flex shrink-0 items-center gap-1 rounded-ttdk-full bg-ttdk-info-100 px-3 py-1 text-ttdk-12 font-bold text-ttdk-info-700 tabular-nums">
                        <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                        <span>{{ $buktiList->count() }} Berkas</span>
                    </span>
                </div>

                @if ($buktiList->isEmpty())
                    <div class="rounded-ttdk-md border border-dashed border-ttdk-stroke-divider bg-ttdk-neutral-50 px-4 py-10 text-center text-ttdk-14 text-ttdk-text-secondary">
                        Belum ada berkas bukti yang dilampirkan untuk {{ $indikator->kode }} pada bulan {{ $namaBulan }} {{ $tahun }}.
                    </div>
                @elseif (! $canAccessBukti)
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 px-4 py-6 text-ttdk-14 text-ttdk-text-secondary">
                        <i class="fa-solid fa-lock mr-1.5 text-ttdk-text-secondary" aria-hidden="true"></i>
                        Terdapat <strong class="text-ttdk-text-primary tabular-nums">{{ $buktiList->count() }}</strong> berkas bukti terlampir. Akses pratinjau dan unduh dibatasi untuk Admin, Programmer, Kepala Puskesmas, dan Kepala Tata Usaha.
                    </div>
                @else
                    <div class="divide-y divide-ttdk-stroke-subtle overflow-hidden rounded-ttdk-md border border-ttdk-stroke-subtle">
                        @foreach ($buktiList as $bukti)
                            <div class="flex flex-col justify-between gap-3 p-3.5 sm:flex-row sm:items-center">
                                <div class="min-w-0 space-y-1">
                                    <p class="truncate text-ttdk-14 font-semibold text-ttdk-text-primary">{{ $bukti->nama_file_asli }}</p>
                                    <p class="text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                                        {{ $bukti->formattedSize() }} | {{ $bukti->pengunggah?->name ?? 'Petugas' }}
                                        @if ($bukti->created_at)
                                            | {{ $bukti->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                                        @endif
                                    </p>
                                    @if (filled($bukti->keterangan))
                                        <p class="text-ttdk-12 text-ttdk-text-secondary">{{ $bukti->keterangan }}</p>
                                    @endif
                                </div>

                                <div class="flex shrink-0 items-center gap-2 print:hidden">
                                    @if ($bukti->isPreviewable())
                                        <a href="{{ route("{$routePrefix}.capaian.bukti.preview", $bukti) }}" target="_blank" rel="noopener noreferrer" class="spm-btn-secondary px-3 py-1.5 text-ttdk-12">
                                            <i class="fa-solid fa-eye text-[11px]" aria-hidden="true"></i>
                                            <span>Pratinjau</span>
                                        </a>
                                    @endif
                                    <a href="{{ route("{$routePrefix}.capaian.bukti.download", $bukti) }}" class="spm-btn-primary px-3 py-1.5 text-ttdk-12">
                                        <i class="fa-solid fa-download text-[11px]" aria-hidden="true"></i>
                                        <span>Unduh</span>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        </section>

        {{-- Tren 12 Bulan (Batang Interaktif + Tabel Rincian Tanpa Duplikasi Bar) --}}
        <section class="overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-sm">
            <div class="border-b border-ttdk-stroke-subtle bg-ttdk-neutral-50/70 px-5 py-4 sm:px-6">
                <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">Perkembangan Bulanan {{ $indikator->kode }} Tahun {{ $tahun }}</h2>
                <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">Klik batang atau nama bulan untuk melihat evaluasi dan bukti bulan tersebut.</p>
            </div>

            <div class="overflow-x-auto border-b border-ttdk-stroke-subtle px-5 py-5 sm:px-6">
                <div class="grid h-32 min-w-[540px] grid-cols-12 items-end gap-2">
                    @foreach ($detail['monthly_trend'] as $monthNum => $trend)
                        @php
                            $val = (int) $trend['jumlah_dilayani'];
                            $heightPct = $val > 0 ? max(12, (int) round(($val / $maxMonthly) * 100)) : 4;
                            $isActiveMonth = (int) $monthNum === (int) $bulan;
                        @endphp
                        <a href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $indikator, 'tahun' => $tahun, 'bulan' => $monthNum]) }}" class="group flex h-full flex-col items-center justify-end gap-1.5">
                            <span class="text-[11px] font-bold tabular-nums {{ $isActiveMonth ? 'text-ttdk-brand-700' : 'text-ttdk-text-secondary' }}">{{ $val > 0 ? number_format($val, 0, ',', '.') : '' }}</span>
                            <div class="flex w-full flex-1 items-end">
                                <div class="w-full rounded-t-ttdk-sm transition-colors {{ $isActiveMonth ? 'bg-ttdk-brand-700' : ($val > 0 ? 'bg-ttdk-brand-300 group-hover:bg-ttdk-brand-600' : 'bg-ttdk-neutral-100') }}" style="height: {{ $heightPct }}%"></div>
                            </div>
                            <span class="text-ttdk-12 font-bold {{ $isActiveMonth ? 'text-ttdk-brand-700 underline' : 'text-ttdk-text-secondary' }}">{{ $shortMonths[$monthNum] ?? $monthNum }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-ttdk-14">
                    <thead>
                        <tr class="border-b border-ttdk-stroke-subtle bg-ttdk-neutral-50 text-ttdk-12 font-bold uppercase tracking-wider text-ttdk-text-secondary">
                            <th scope="col" class="px-5 py-3">Bulan</th>
                            <th scope="col" class="px-4 py-3 text-right">Bulan Ini</th>
                            <th scope="col" class="px-4 py-3 text-right">Total YTD</th>
                            <th scope="col" class="px-4 py-3 text-right">% YTD</th>
                            <th scope="col" class="px-4 py-3 text-center">Bukti</th>
                            <th scope="col" class="px-5 py-3">Ringkasan Kendala</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-stroke-subtle">
                        @foreach ($detail['monthly_trend'] as $monthNum => $trend)
                            <tr class="{{ (int) $monthNum === (int) $bulan ? 'bg-ttdk-brand-subtle/40 font-semibold' : 'hover:bg-ttdk-neutral-50' }}">
                                <td class="whitespace-nowrap px-5 py-3 text-ttdk-text-primary">
                                    <a href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $indikator, 'tahun' => $tahun, 'bulan' => $monthNum]) }}" class="inline-flex min-h-11 items-center py-1 hover:text-ttdk-brand-700 hover:underline sm:min-h-0">
                                        {{ $monthOptions[$monthNum] ?? $monthNum }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-ttdk-text-secondary tabular-nums">{{ number_format($trend['jumlah_dilayani'], 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-ttdk-text-primary tabular-nums">{{ number_format($trend['kumulatif_ytd'], 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-ttdk-brand-700 tabular-nums">{{ $trend['persen_ytd'] === null ? '-' : $formatPersen($trend['persen_ytd']) }}</td>
                                <td class="px-4 py-3 text-center tabular-nums">
                                    <span class="inline-flex items-center rounded-ttdk-full px-2 py-0.5 text-ttdk-12 font-semibold {{ $trend['bukti_count'] > 0 ? 'bg-ttdk-info-100 text-ttdk-info-700' : 'bg-ttdk-neutral-100 text-ttdk-text-secondary' }}">{{ $trend['bukti_count'] }}</span>
                                </td>
                                <td class="px-5 py-3 text-ttdk-12 text-ttdk-text-secondary">{{ $trend['kendala'] ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
