@extends('layouts.app')

@section('title', 'Dashboard SPM — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $spmPrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';

        $bulanSingkat = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $maxTren = max(1, (int) $trenBulanan->max());
        $totalTren = (int) $trenBulanan->sum();
        $perluPerhatian = $ringkasanIndikator
            ->where('tercapai', false)
            ->sortBy('capaian_persentase')
            ->values();
    @endphp

    <div class="px-2 sm:px-4 py-4 flex flex-col gap-6">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Dashboard Standar Pelayanan Minimal
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Pemantauan capaian kumulatif indikator SPM terverifikasi tahun {{ $tahun }} secara terpusat.
                </p>
            </div>

            <div class="flex flex-wrap items-end gap-2.5">
                <form method="GET" action="{{ route($spmPrefix . '.dashboard') }}" class="flex flex-wrap items-end gap-2">
                    <div>
                        <label for="tahun" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Tahun
                        </label>
                        <input
                            type="number"
                            id="tahun"
                            name="tahun"
                            min="2020"
                            max="2100"
                            value="{{ $tahun }}"
                            class="w-24 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                        >
                    </div>

                    <div>
                        <label for="unit_id" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Klaster / Unit
                        </label>
                        <div class="relative">
                            <select
                                id="unit_id"
                                name="unit_id"
                                class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                            >
                                <option value="">Semua Klaster</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}" {{ $unitId === (string) $unit->id ? 'selected' : '' }}>
                                        {{ $unit->nama_unit }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                <i class="fa-solid fa-chevron-down text-[11px]"></i>
                            </span>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-ttdk-neutral-800 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-filter text-xs text-ttdk-neutral-500" aria-hidden="true"></i>
                        <span>Terapkan</span>
                    </button>
                </form>

                <a
                    href="{{ route($spmPrefix . '.capaian.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong"
                >
                    <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                    <span>Input Capaian</span>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-5 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-6 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-ttdk-neutral-500">
                            Rata-rata Capaian Terverifikasi ({{ $tahun }})
                        </p>
                        <p class="text-4xl font-extrabold text-ttdk-black tracking-tight tabular-nums mt-2">
                            {{ number_format($rataRataCapaian, 2) }}<span class="text-xl font-bold text-ttdk-neutral-500 ml-0.5">%</span>
                        </p>
                    </div>
                    <span class="w-11 h-11 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chart-pie text-base" aria-hidden="true"></i>
                    </span>
                </div>

                <div>
                    <div class="w-full h-2.5 rounded-full bg-ttdk-neutral-100 overflow-hidden" role="progressbar" aria-valuenow="{{ min(100, $rataRataCapaian) }}" aria-valuemin="0" aria-valuemax="100" aria-label="Rata-rata capaian SPM">
                        <div class="h-full rounded-full bg-ttdk-brand-600 transition-all" style="width: {{ min(100, $rataRataCapaian) }}%"></div>
                    </div>
                    <p class="text-xs text-ttdk-neutral-600 mt-2">
                        <span class="font-semibold text-ttdk-black">{{ $indikatorTercapai }} dari {{ $totalIndikator }}</span> indikator telah memenuhi target tahun {{ $tahun }}.
                    </p>
                </div>
            </div>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <a
                    href="{{ route($spmPrefix . '.capaian.index', ['tahun' => $tahun, 'status' => 'diajukan']) }}"
                    class="bg-white border border-ttdk-neutral-100 rounded-2xl p-5 flex flex-col justify-between gap-3 hover:border-ttdk-brand-200 transition-colors group"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-ttdk-neutral-500">Menunggu Verifikasi</span>
                        <span class="w-9 h-9 rounded-lg {{ $menungguVerifikasi > 0 ? 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)' : 'bg-ttdk-neutral-50 text-ttdk-neutral-500' }} flex items-center justify-center">
                            <i class="fa-solid fa-clock text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-3xl font-bold text-ttdk-black tabular-nums">{{ $menungguVerifikasi }}</p>
                        <p class="text-xs text-ttdk-neutral-500 mt-1 group-hover:text-ttdk-brand-700 transition-colors">
                            Laporan bulanan diajukan
                        </p>
                    </div>
                </a>

                <a
                    href="{{ route($spmPrefix . '.evaluasi.index', ['tahun' => $tahun]) }}"
                    class="bg-white border border-ttdk-neutral-100 rounded-2xl p-5 flex flex-col justify-between gap-3 hover:border-ttdk-brand-200 transition-colors group"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-ttdk-neutral-500">RTL Aktif</span>
                        <span class="w-9 h-9 rounded-lg {{ $rtlAktif > 0 ? 'bg-ttdk-error-100 text-ttdk-error-500' : 'bg-ttdk-neutral-50 text-ttdk-neutral-500' }} flex items-center justify-center">
                            <i class="fa-solid fa-clipboard-list text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-3xl font-bold text-ttdk-black tabular-nums">{{ $rtlAktif }}</p>
                        <p class="text-xs text-ttdk-neutral-500 mt-1 group-hover:text-ttdk-brand-700 transition-colors">
                            Tindak lanjut belum selesai
                        </p>
                    </div>
                </a>

                <a
                    href="{{ route($spmPrefix . '.indikator.index') }}"
                    class="bg-white border border-ttdk-neutral-100 rounded-2xl p-5 flex flex-col justify-between gap-3 hover:border-ttdk-brand-200 transition-colors group"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-ttdk-neutral-500">Indikator Aktif</span>
                        <span class="w-9 h-9 rounded-lg bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center">
                            <i class="fa-solid fa-list-check text-sm" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div>
                        <p class="text-3xl font-bold text-ttdk-black tabular-nums">{{ $totalIndikator }}</p>
                        <p class="text-xs text-ttdk-neutral-500 mt-1 group-hover:text-ttdk-brand-700 transition-colors">
                            Kelola master indikator
                        </p>
                    </div>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-7 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-6 flex flex-col justify-between">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Total Sasaran Terlayani Terverifikasi per Bulan ({{ $tahun }})
                        </h2>
                        <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                            Akumulasi bulanan seluruh indikator SPM yang berstatus diverifikasi.
                        </p>
                    </div>
                    <span class="text-xs font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-50 border border-ttdk-neutral-100 px-3 py-1 rounded-full tabular-nums">
                        Total: {{ number_format($totalTren) }}
                    </span>
                </div>

                @if ($totalTren > 0)
                    <div class="grid grid-cols-12 gap-2 items-end h-52 pt-4">
                        @foreach ($bulanSingkat as $nomorBulan => $labelBulan)
                            @php
                                $nilai = (int) ($trenBulanan[$nomorBulan] ?? 0);
                                $tinggiPersen = $nilai > 0 ? max(6, (int) round(($nilai / $maxTren) * 100)) : 2;
                            @endphp
                            <div class="flex flex-col items-center gap-2 h-full justify-end group">
                                <span class="text-[11px] font-semibold text-ttdk-neutral-600 tabular-nums opacity-80 group-hover:opacity-100">
                                    {{ $nilai > 0 ? number_format($nilai) : '0' }}
                                </span>
                                <div class="w-full max-w-8 flex-1 flex items-end">
                                    <div
                                        class="w-full rounded-t-lg transition-all {{ $nilai > 0 ? 'bg-ttdk-brand-600 group-hover:bg-ttdk-brand-700' : 'bg-ttdk-neutral-100' }}"
                                        style="height: {{ $tinggiPersen }}%"
                                        title="{{ $labelBulan }} {{ $tahun }}: {{ number_format($nilai) }} terlayani"
                                    ></div>
                                </div>
                                <span class="text-[11px] font-medium text-ttdk-neutral-500">
                                    {{ $labelBulan }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center py-12 text-center">
                        <div class="w-12 h-12 rounded-full bg-ttdk-neutral-50 text-ttdk-neutral-400 flex items-center justify-center mb-3">
                            <i class="fa-solid fa-chart-column text-lg" aria-hidden="true"></i>
                        </div>
                        <p class="text-sm font-semibold text-ttdk-neutral-800">
                            Belum ada data bulanan terverifikasi pada tahun {{ $tahun }}
                        </p>
                        <p class="text-xs text-ttdk-neutral-500 mt-1 max-w-sm">
                            Input capaian bulanan dan lakukan verifikasi agar grafik tren pelayanan tampil di sini.
                        </p>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-6 flex flex-col">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-ttdk-black">
                            Indikator Belum Mencapai Target
                        </h2>
                        <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                            Diurutkan dari persentase capaian terendah.
                        </p>
                    </div>
                    <a
                        href="{{ route($spmPrefix . '.evaluasi.create') }}"
                        class="text-xs font-semibold text-ttdk-brand-700 hover:underline shrink-0"
                    >
                        Buat Evaluasi
                    </a>
                </div>

                <div class="divide-y divide-ttdk-neutral-100 flex-1">
                    @forelse ($perluPerhatian->take(5) as $item)
                        <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ttdk-black truncate">
                                    <span class="font-mono text-xs text-ttdk-neutral-500 mr-1">{{ $item['indikator']->kode_indikator }}</span>
                                    {{ $item['indikator']->nama_indikator }}
                                </p>
                                <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                                    @if ($item['target'])
                                        {{ number_format($item['total_terlayani']) }} / {{ number_format($item['target']->jumlah_sasaran) }} {{ $item['indikator']->satuan }}
                                    @else
                                        Target tahun {{ $tahun }} belum ditetapkan
                                    @endif
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums shrink-0 {{ $item['target'] ? 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600' }}">
                                {{ $item['target'] ? number_format($item['capaian_persentase'], 1).'%' : 'Belum Ada Target' }}
                            </span>
                        </div>
                    @empty
                        <div class="py-12 text-center">
                            <p class="text-sm font-semibold text-ttdk-neutral-800">
                                {{ $totalIndikator > 0 ? 'Seluruh indikator telah mencapai target' : 'Belum ada indikator aktif' }}
                            </p>
                            <p class="text-xs text-ttdk-neutral-500 mt-1">
                                {{ $totalIndikator > 0 ? 'Pertahankan kualitas layanan dan kelengkapan pelaporan bulanan.' : 'Tambahkan master indikator SPM terlebih dahulu.' }}
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-ttdk-neutral-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black">
                        Ringkasan Capaian Indikator SPM {{ $tahun }}
                    </h2>
                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                        Perbandingan sasaran tahunan terhadap realisasi terverifikasi.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <a
                        href="{{ route($spmPrefix . '.target.index', ['tahun' => $tahun]) }}"
                        class="px-3.5 py-2 text-xs font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-50 border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-100 transition-colors"
                    >
                        Kelola Target
                    </a>
                    <a
                        href="{{ route($spmPrefix . '.capaian.index', ['tahun' => $tahun]) }}"
                        class="px-3.5 py-2 text-xs font-semibold text-ttdk-brand-700 bg-ttdk-brand-subtle rounded-xl hover:bg-ttdk-brand-100 transition-colors"
                    >
                        Semua Capaian
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-5 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Indikator
                            </th>
                            <th scope="col" class="px-5 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                Klaster
                            </th>
                            <th scope="col" class="px-5 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-right">
                                Sasaran
                            </th>
                            <th scope="col" class="px-5 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-right">
                                Terlayani
                            </th>
                            <th scope="col" class="px-5 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider w-44">
                                Capaian
                            </th>
                            <th scope="col" class="px-5 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center">
                                Status
                            </th>
                            <th scope="col" class="px-5 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-right">
                                Tindak Lanjut
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($ringkasanIndikator as $item)
                            @php
                                $ind = $item['indikator'];
                                $target = $item['target'];
                                $persen = $item['capaian_persentase'];
                            @endphp
                            <tr class="hover:bg-ttdk-brand-subtle/25 transition-colors">
                                <td class="px-5 py-3.5">
                                    <span class="font-mono text-xs font-semibold text-ttdk-brand-700">{{ $ind->kode_indikator }}</span>
                                    <p class="font-semibold text-ttdk-black mt-0.5">{{ $ind->nama_indikator }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-ttdk-neutral-600">
                                    {{ $ind->unit?->nama_unit ?? '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right tabular-nums text-ttdk-neutral-700">
                                    {{ $target ? number_format($target->jumlah_sasaran).' '.$ind->satuan : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right tabular-nums font-semibold text-ttdk-black">
                                    {{ number_format($item['total_terlayani']) }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex-1 h-2 rounded-full bg-ttdk-neutral-100 overflow-hidden">
                                            <div
                                                class="h-full rounded-full {{ $item['tercapai'] ? 'bg-ttdk-success-500' : 'bg-ttdk-brand-600' }}"
                                                style="width: {{ min(100, $persen) }}%"
                                            ></div>
                                        </div>
                                        <span class="text-xs font-semibold tabular-nums text-ttdk-neutral-800 w-12 text-right">
                                            {{ number_format($persen, 1) }}%
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if (! $target)
                                        <span class="inline-flex items-center rounded-full bg-ttdk-neutral-100 px-2.5 py-1 text-xs font-semibold text-ttdk-neutral-600">
                                            Belum Ada Target
                                        </span>
                                    @elseif ($item['tercapai'])
                                        <span class="inline-flex items-center rounded-full bg-ttdk-success-100 px-2.5 py-1 text-xs font-semibold text-(--ttdk-text-icon-status-success-strong)">
                                            Tercapai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-ttdk-warning-100 px-2.5 py-1 text-xs font-semibold text-(--ttdk-text-icon-status-warning-strong)">
                                            Belum Tercapai
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if ($target)
                                        <a
                                            href="{{ route($spmPrefix . '.capaian.create', ['target_id' => $target->id]) }}"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-ttdk-brand-700 hover:underline"
                                        >
                                            Input Bulanan
                                        </a>
                                    @else
                                        <a
                                            href="{{ route($spmPrefix . '.target.create', ['tahun' => $tahun]) }}"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-ttdk-neutral-700 hover:text-ttdk-brand-700 hover:underline"
                                        >
                                            Set Target
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-14 text-center">
                                    <p class="text-sm font-semibold text-ttdk-neutral-800">
                                        Belum ada data indikator SPM aktif
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-1">
                                        Tambahkan indikator melalui menu Indikator SPM untuk mulai memantau capaian.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
