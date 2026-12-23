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

    <div class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5">
        <div class="print:hidden">
            @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'laporan'])
        </div>

        {{-- Header Ringkas & Print-Ready --}}
        <header class="space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 print:hidden">
                <a href="{{ route("{$routePrefix}.laporan.index", ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="spm-btn-secondary self-start text-xs">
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

            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-1 font-mono font-bold text-ttdk-brand-800 tabular-nums">{{ $indikator->kode }}</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-bold {{ $kategori->badgeClasses() }}">
                        <i class="{{ $kategori->iconClass() }} text-[11px]" aria-hidden="true"></i>
                        <span>{{ $kategori->label() }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 font-bold {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                        <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight leading-snug">
                    {{ $indikator->nama_indikator }}
                </h1>
                <p class="text-xs sm:text-sm text-ttdk-neutral-600">
                    {{ $detail['klaster_nama'] }} | PJ: <strong class="text-ttdk-black">{{ $detail['pj_nama'] }}</strong> | Satuan: {{ $indikator->satuan_sasaran }}
                    @if ($isLocked && $dikunciPadaWib)
                        | Dikunci {{ $dikunciPadaWib }} WIB
                    @endif
                </p>
            </div>
        </header>

        @include('components.flash-alerts')

        {{-- Ringkasan Angka + Meter Progres Proporsional --}}
        <section class="spm-surface p-5 sm:p-6 space-y-5">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 tabular-nums">
                <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-4">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Target {{ $tahun }}</p>
                    <p class="text-2xl font-extrabold text-ttdk-black mt-1">{{ $detail['target_tahunan'] > 0 ? number_format($detail['target_tahunan'], 0, ',', '.') : '-' }}</p>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">{{ $indikator->satuan_sasaran }}</p>
                </div>
                <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-4">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Bulan {{ $namaBulan }}</p>
                    <p class="text-2xl font-extrabold text-ttdk-black mt-1">+{{ number_format($detail['capaian_bulan'], 0, ',', '.') }}</p>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">{{ $formatPersen($detail['persen_bulan']) }} dari target</p>
                </div>
                <div class="rounded-xl bg-ttdk-brand-subtle/40 border border-ttdk-brand-200 p-4">
                    <p class="text-xs font-bold text-ttdk-brand-800">Total s.d. {{ $namaBulan }} (YTD)</p>
                    <p class="text-2xl font-extrabold text-ttdk-brand-900 mt-1">{{ number_format($detail['capaian_ytd'], 0, ',', '.') }}</p>
                    <p class="text-xs font-bold text-ttdk-brand-700 mt-0.5">{{ $formatPersen($detail['persen_ytd']) }}</p>
                </div>
                <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-4">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Sisa Target (Gap)</p>
                    <p class="text-2xl font-extrabold text-ttdk-black mt-1">{{ $detail['target_tahunan'] > 0 ? number_format($detail['gap_sasaran'], 0, ',', '.') : '-' }}</p>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">{{ $detail['melebihi_target'] ? 'Melampaui 100% target' : 'Perlu dicapai s.d. Des' }}</p>
                </div>
            </div>

            <div class="space-y-2 pt-3 border-t border-ttdk-neutral-100">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs tabular-nums">
                    <span class="font-bold text-ttdk-neutral-800">Capaian YTD terhadap Patokan Bulan {{ $namaBulan }} ({{ number_format($detail['target_proporsional_persen'], 1, ',', '.') }}%)</span>
                    <span class="font-extrabold text-ttdk-brand-700">{{ $formatPersen($detail['persen_ytd']) }}</span>
                </div>
                <div class="relative h-3 w-full rounded-full bg-ttdk-neutral-100">
                    <div class="h-full rounded-full bg-ttdk-brand-700" style="width: {{ $ytdBarWidth }}%"></div>
                    <div class="absolute -top-1 w-0.5 h-5 bg-ttdk-black rounded-full" style="left: {{ $markerPos }}%" aria-hidden="true"></div>
                </div>
            </div>
        </section>

        {{-- Definisi, Evaluasi & Bukti Laporan --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <article class="lg:col-span-6 spm-surface p-5 sm:p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black">Evaluasi &amp; Definisi Operasional</h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">Catatan lapangan dan rencana perbaikan untuk bulan {{ $namaBulan }} {{ $tahun }}.</p>
                </div>

                <div class="rounded-xl bg-ttdk-brand-subtle/30 border border-ttdk-brand-200 p-4 space-y-1">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-800">Definisi Operasional</h3>
                    <p class="text-sm text-ttdk-neutral-800 leading-relaxed">{{ $indikator->definisi_operasional ?: 'Definisi operasional belum diisi.' }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-4 space-y-1">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-700">Kendala Lapangan</h3>
                        <p class="text-sm text-ttdk-black leading-relaxed">{{ filled($detail['kendala']) ? $detail['kendala'] : 'Tidak ada kendala yang dicatat pada periode ini.' }}</p>
                    </div>
                    <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-4 space-y-1">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-700">Rencana Tindak Lanjut</h3>
                        <p class="text-sm text-ttdk-black leading-relaxed">{{ filled($detail['rencana_tindak_lanjut']) ? $detail['rencana_tindak_lanjut'] : 'Belum ada rencana tindak lanjut yang dicatat.' }}</p>
                    </div>
                </div>
            </article>

            <article class="lg:col-span-6 spm-surface p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">Bukti Laporan Bulan {{ $namaBulan }} {{ $tahun }}</h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">Dokumen pendukung tersimpan aman di penyimpanan privat.</p>
                    </div>
                    <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-info-100 px-3 py-1 text-xs font-bold text-ttdk-info-700 tabular-nums shrink-0">
                        <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                        <span>{{ $buktiList->count() }} Berkas</span>
                    </span>
                </div>

                @if ($buktiList->isEmpty())
                    <div class="rounded-xl border border-dashed border-ttdk-neutral-300 bg-ttdk-neutral-50 px-4 py-10 text-center text-sm text-ttdk-neutral-700">
                        Belum ada berkas bukti yang dilampirkan untuk {{ $indikator->kode }} pada bulan {{ $namaBulan }} {{ $tahun }}.
                    </div>
                @elseif (! $canAccessBukti)
                    <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 px-4 py-6 text-sm text-ttdk-neutral-700">
                        <i class="fa-solid fa-lock text-ttdk-neutral-600 mr-1.5" aria-hidden="true"></i>
                        Terdapat <strong class="tabular-nums">{{ $buktiList->count() }}</strong> berkas bukti terlampir. Akses pratinjau dan unduh dibatasi untuk Admin, Programmer, Kepala Puskesmas, dan Kepala Tata Usaha.
                    </div>
                @else
                    <div class="divide-y divide-ttdk-neutral-100 border border-ttdk-neutral-200 rounded-xl overflow-hidden">
                        @foreach ($buktiList as $bukti)
                            <div class="p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="text-sm font-semibold text-ttdk-black truncate">{{ $bukti->nama_file_asli }}</p>
                                    <p class="text-xs text-ttdk-neutral-600 tabular-nums">
                                        {{ $bukti->formattedSize() }} | {{ $bukti->pengunggah?->name ?? 'Petugas' }}
                                        @if ($bukti->created_at)
                                            | {{ $bukti->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                                        @endif
                                    </p>
                                    @if (filled($bukti->keterangan))
                                        <p class="text-xs text-ttdk-neutral-700">{{ $bukti->keterangan }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 shrink-0 print:hidden">
                                    @if ($bukti->isPreviewable())
                                        <a href="{{ route("{$routePrefix}.capaian.bukti.preview", $bukti) }}" target="_blank" rel="noopener noreferrer" class="spm-btn-secondary px-3 py-1.5 text-xs">
                                            <i class="fa-solid fa-eye text-[11px]" aria-hidden="true"></i>
                                            <span>Pratinjau</span>
                                        </a>
                                    @endif
                                    <a href="{{ route("{$routePrefix}.capaian.bukti.download", $bukti) }}" class="spm-btn-primary px-3 py-1.5 text-xs">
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
        <section class="spm-surface overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/70">
                <h2 class="text-base font-bold text-ttdk-black">Perkembangan Bulanan {{ $indikator->kode }} Tahun {{ $tahun }}</h2>
                <p class="text-xs text-ttdk-neutral-600 mt-0.5">Klik batang atau nama bulan untuk melihat evaluasi dan bukti bulan tersebut.</p>
            </div>

            <div class="px-5 sm:px-6 py-5 border-b border-ttdk-neutral-100 overflow-x-auto">
                <div class="grid grid-cols-12 gap-2 min-w-[540px] items-end h-32">
                    @foreach ($detail['monthly_trend'] as $monthNum => $trend)
                        @php
                            $val = (int) $trend['jumlah_dilayani'];
                            $heightPct = $val > 0 ? max(12, (int) round(($val / $maxMonthly) * 100)) : 4;
                            $isActiveMonth = (int) $monthNum === (int) $bulan;
                        @endphp
                        <a href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $indikator, 'tahun' => $tahun, 'bulan' => $monthNum]) }}" class="group flex flex-col items-center justify-end gap-1.5 h-full">
                            <span class="text-[11px] font-bold tabular-nums {{ $isActiveMonth ? 'text-ttdk-brand-700' : 'text-ttdk-neutral-600' }}">{{ $val > 0 ? number_format($val, 0, ',', '.') : '' }}</span>
                            <div class="w-full flex-1 flex items-end">
                                <div class="w-full rounded-t-lg transition-colors {{ $isActiveMonth ? 'bg-ttdk-brand-700' : ($val > 0 ? 'bg-ttdk-brand-300 group-hover:bg-ttdk-brand-600' : 'bg-ttdk-neutral-100') }}" style="height: {{ $heightPct }}%"></div>
                            </div>
                            <span class="text-xs font-bold {{ $isActiveMonth ? 'text-ttdk-brand-700 underline' : 'text-ttdk-neutral-700' }}">{{ $shortMonths[$monthNum] ?? $monthNum }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-200 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-700 uppercase tracking-wider">
                            <th scope="col" class="px-5 py-3">Bulan</th>
                            <th scope="col" class="px-4 py-3 text-right">Bulan Ini</th>
                            <th scope="col" class="px-4 py-3 text-right">Total YTD</th>
                            <th scope="col" class="px-4 py-3 text-right">% YTD</th>
                            <th scope="col" class="px-4 py-3 text-center">Bukti</th>
                            <th scope="col" class="px-5 py-3">Ringkasan Kendala</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @foreach ($detail['monthly_trend'] as $monthNum => $trend)
                            <tr class="{{ (int) $monthNum === (int) $bulan ? 'bg-ttdk-brand-subtle/40 font-semibold' : 'hover:bg-ttdk-neutral-50' }}">
                                <td class="px-5 py-3 text-ttdk-black whitespace-nowrap">
                                    <a href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $indikator, 'tahun' => $tahun, 'bulan' => $monthNum]) }}" class="inline-flex items-center min-h-11 sm:min-h-0 py-1 hover:text-ttdk-brand-700 hover:underline">
                                        {{ $monthOptions[$monthNum] ?? $monthNum }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-ttdk-neutral-800 whitespace-nowrap">{{ number_format($trend['jumlah_dilayani'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-ttdk-black font-semibold whitespace-nowrap">{{ number_format($trend['kumulatif_ytd'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-bold text-ttdk-brand-700 whitespace-nowrap">{{ $trend['persen_ytd'] === null ? '-' : $formatPersen($trend['persen_ytd']) }}</td>
                                <td class="px-4 py-3 text-center tabular-nums">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $trend['bukti_count'] > 0 ? 'bg-ttdk-info-100 text-ttdk-info-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700' }}">{{ $trend['bukti_count'] }}</span>
                                </td>
                                <td class="px-5 py-3 text-xs text-ttdk-neutral-700">{{ $trend['kendala'] ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
