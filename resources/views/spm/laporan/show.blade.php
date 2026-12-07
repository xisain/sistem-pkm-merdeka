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
                return '—';
            }

            if (abs($value - round($value)) < 0.001) {
                return number_format($value, 0, ',', '.') . '%';
            }

            return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '%';
        };
    @endphp

    <div class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5">
        {{-- Breadcrumb & Filter Periode --}}
        <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-ttdk-neutral-600 print:hidden">
                    <a
                        href="{{ route("{$routePrefix}.laporan.index", ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                        class="inline-flex items-center gap-1.5 text-ttdk-brand-700 hover:underline min-h-10 px-1 rounded focus-visible:outline-2 focus-visible:outline-ttdk-brand-600"
                    >
                        <i class="fa-solid fa-arrow-left text-[11px]" aria-hidden="true"></i>
                        <span>Kembali ke Laporan Bulanan</span>
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-1 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                        {{ $indikator->kode }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $kategori->badgeClasses() }}">
                        <i class="{{ $kategori->iconClass() }} text-[11px]" aria-hidden="true"></i>
                        <span>{{ $kategori->label() }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                        <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                    </span>
                </div>

                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    {{ $indikator->nama_indikator }}
                </h1>
                <p class="text-sm text-ttdk-neutral-600">
                    {{ $detail['klaster_nama'] }} · PJ: <strong class="text-ttdk-black">{{ $detail['pj_nama'] }}</strong> · Satuan: {{ $indikator->satuan_sasaran }}
                </p>
            </div>

            <form
                method="GET"
                action="{{ route("{$routePrefix}.laporan.show", $indikator) }}"
                class="flex flex-wrap items-end gap-2.5 print:hidden"
            >
                <div class="flex flex-col gap-1">
                    <label for="detail_bulan" class="text-xs font-semibold text-ttdk-neutral-700">Bulan</label>
                    <select
                        id="detail_bulan"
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
                    <label for="detail_tahun" class="text-xs font-semibold text-ttdk-neutral-700">Tahun</label>
                    <select
                        id="detail_tahun"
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
                    class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors cursor-pointer"
                >
                    Tampilkan
                </button>
            </form>
        </div>

        <div class="print:hidden">
            @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'laporan'])
        </div>

        @include('components.flash-alerts')

        {{-- Definisi Operasional & Ringkasan Angka --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <article class="lg:col-span-5 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-5 space-y-3">
                <h2 class="text-sm font-bold text-ttdk-black uppercase tracking-wider">
                    Definisi Operasional &amp; Status
                </h2>
                <p class="text-sm text-ttdk-neutral-700 leading-relaxed">
                    {{ $indikator->definisi_operasional ?: 'Definisi operasional belum diisi.' }}
                </p>
                @if ($isLocked && $dikunciPadaWib)
                    <p class="text-xs text-ttdk-warning-700 bg-ttdk-warning-100 rounded-xl px-3 py-2 font-medium">
                        Periode {{ $namaBulan }} {{ $tahun }} dikunci oleh {{ $periode?->pengunci?->name ?? 'Pengguna' }} pada {{ $dikunciPadaWib }} WIB.
                    </p>
                @endif
            </article>

            <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-4 gap-4 tabular-nums">
                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Target {{ $tahun }}</p>
                    <p class="text-2xl font-extrabold text-ttdk-black mt-1">
                        {{ $detail['target_tahunan'] > 0 ? number_format($detail['target_tahunan'], 0, ',', '.') : '—' }}
                    </p>
                    <p class="text-xs text-ttdk-neutral-500 mt-1">{{ $indikator->satuan_sasaran }}</p>
                </article>

                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Bulan {{ $namaBulan }}</p>
                    <p class="text-2xl font-extrabold text-ttdk-black mt-1">
                        {{ number_format($detail['capaian_bulan'], 0, ',', '.') }}
                    </p>
                    <p class="text-xs text-ttdk-neutral-500 mt-1">
                        {{ $formatPersen($detail['persen_bulan']) }} dari target
                    </p>
                </article>

                <article class="bg-white border border-ttdk-brand-200 rounded-2xl shadow-ttdk-sm p-4">
                    <p class="text-xs font-semibold text-ttdk-brand-700">Kumulatif YTD</p>
                    <p class="text-2xl font-extrabold text-ttdk-black mt-1">
                        {{ number_format($detail['capaian_ytd'], 0, ',', '.') }}
                    </p>
                    <p class="text-xs font-bold text-ttdk-brand-700 mt-1">
                        {{ $formatPersen($detail['persen_ytd']) }} (Acuan {{ number_format($detail['target_proporsional_persen'], 1, ',', '.') }}%)
                    </p>
                </article>

                <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Gap Sasaran</p>
                    <p class="text-2xl font-extrabold text-ttdk-black mt-1">
                        {{ $detail['target_tahunan'] > 0 ? number_format($detail['gap_sasaran'], 0, ',', '.') : '—' }}
                    </p>
                    <p class="text-xs text-ttdk-neutral-500 mt-1">
                        {{ $detail['melebihi_target'] ? 'Melampaui 100% target' : 'Sisa sasaran tahunan' }}
                    </p>
                </article>
            </div>
        </section>

        {{-- Kendala, RTL & Lampiran Bukti Bulan Ini --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <article class="lg:col-span-6 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-5 space-y-4">
                <h2 class="text-base font-bold text-ttdk-black">
                    Evaluasi Bulan {{ $namaBulan }} {{ $tahun }}
                </h2>

                <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-4 space-y-1">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Kendala Lapangan
                    </h3>
                    <p class="text-sm text-ttdk-black leading-relaxed">
                        {{ filled($detail['kendala']) ? $detail['kendala'] : 'Tidak ada kendala yang dicatat pada periode ini.' }}
                    </p>
                </div>

                <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-4 space-y-1">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                        Rencana Tindak Lanjut (RTL)
                    </h3>
                    <p class="text-sm text-ttdk-black leading-relaxed">
                        {{ filled($detail['rencana_tindak_lanjut']) ? $detail['rencana_tindak_lanjut'] : 'Belum ada rencana tindak lanjut yang dicatat pada periode ini.' }}
                    </p>
                </div>
            </article>

            <article class="lg:col-span-6 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Bukti Laporan Bulan {{ $namaBulan }} {{ $tahun }}
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Dokumen bukti bersifat opsional dan tersimpan di penyimpanan privat sistem.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-info-100 px-2.5 py-1 text-xs font-bold text-ttdk-info-700 tabular-nums">
                        <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                        <span>{{ $buktiList->count() }} Berkas</span>
                    </span>
                </div>

                @if ($buktiList->isEmpty())
                    <div class="rounded-xl border border-dashed border-ttdk-neutral-200 bg-ttdk-neutral-50 px-4 py-8 text-center text-sm text-ttdk-neutral-600">
                        Belum ada berkas bukti yang dilampirkan untuk {{ $indikator->kode }} pada bulan {{ $namaBulan }} {{ $tahun }}.
                    </div>
                @elseif (! $canAccessBukti)
                    <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 px-4 py-6 text-sm text-ttdk-neutral-700">
                        <i class="fa-solid fa-lock text-ttdk-neutral-500 mr-1.5" aria-hidden="true"></i>
                        Terdapat <strong class="tabular-nums">{{ $buktiList->count() }}</strong> berkas bukti terlampir. Akses pratinjau dan unduh berkas bukti dibatasi hanya untuk Admin, Programmer, Kepala Puskesmas, dan Kepala Tata Usaha.
                    </div>
                @else
                    <div class="divide-y divide-ttdk-neutral-100 border border-ttdk-neutral-100 rounded-xl overflow-hidden">
                        @foreach ($buktiList as $bukti)
                            <div class="p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="text-sm font-semibold text-ttdk-black truncate">
                                        {{ $bukti->nama_file_asli }}
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-600 tabular-nums">
                                        {{ $bukti->formattedSize() }}
                                        · Diunggah oleh <strong class="text-ttdk-neutral-800">{{ $bukti->pengunggah?->name ?? 'Petugas' }}</strong>
                                        @if ($bukti->created_at)
                                            · {{ $bukti->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                                        @endif
                                    </p>
                                    @if (filled($bukti->keterangan))
                                        <p class="text-xs text-ttdk-neutral-700">{{ $bukti->keterangan }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 shrink-0 print:hidden">
                                    @if ($bukti->isPreviewable())
                                        <a
                                            href="{{ route("{$routePrefix}.capaian.bukti.preview", $bukti) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="min-h-10 px-3 py-1.5 rounded-lg border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 inline-flex items-center gap-1.5"
                                        >
                                            <i class="fa-solid fa-eye text-[11px]" aria-hidden="true"></i>
                                            <span>Pratinjau</span>
                                        </a>
                                    @endif
                                    <a
                                        href="{{ route("{$routePrefix}.capaian.bukti.download", $bukti) }}"
                                        class="min-h-10 px-3 py-1.5 rounded-lg border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5"
                                    >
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

        {{-- Tren 12 Bulan Indikator --}}
        <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50">
                <h2 class="text-base font-bold text-ttdk-black">
                    Perkembangan Bulanan {{ $indikator->kode }} Tahun {{ $tahun }}
                </h2>
                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                    Realisasi tiap bulan beserta akumulasi YTD, jumlah lampiran bukti, dan ringkasan catatan.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                            <th scope="col" class="px-5 py-3">Bulan</th>
                            <th scope="col" class="px-4 py-3 text-right">Bulan Ini</th>
                            <th scope="col" class="px-4 py-3 text-right">Kumulatif YTD</th>
                            <th scope="col" class="px-4 py-3 text-right">% YTD</th>
                            <th scope="col" class="px-4 py-3 text-center">Bukti</th>
                            <th scope="col" class="px-5 py-3">Ringkasan Kendala</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @foreach ($detail['monthly_trend'] as $monthNum => $trend)
                            <tr class="{{ (int) $monthNum === (int) $bulan ? 'bg-ttdk-brand-subtle/40 font-semibold' : 'hover:bg-ttdk-neutral-50' }}">
                                <td class="px-5 py-3 text-ttdk-black">
                                    <a
                                        href="{{ route("{$routePrefix}.laporan.show", ['indikator' => $indikator, 'tahun' => $tahun, 'bulan' => $monthNum]) }}"
                                        class="hover:text-ttdk-brand-700 hover:underline"
                                    >
                                        {{ $monthOptions[$monthNum] ?? $monthNum }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-ttdk-neutral-800">
                                    {{ number_format($trend['jumlah_dilayani'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-ttdk-black font-semibold">
                                    {{ number_format($trend['kumulatif_ytd'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-ttdk-brand-700 font-semibold">
                                    {{ $formatPersen($trend['persen_ytd']) }}
                                </td>
                                <td class="px-4 py-3 text-center tabular-nums">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $trend['bukti_count'] > 0 ? 'bg-ttdk-info-100 text-ttdk-info-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600' }}">
                                        {{ $trend['bukti_count'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-xs text-ttdk-neutral-700">
                                    {{ $trend['kendala'] ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
