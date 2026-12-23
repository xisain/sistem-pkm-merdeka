@php
    $nowJakarta = \Illuminate\Support\Carbon::now('Asia/Jakarta');
    $prevJakarta = $nowJakarta->copy()->subMonth();
    $isCurrentMonthSelected = (int) $tahun === $nowJakarta->year && (int) $bulan === $nowJakarta->month;
    $isPrevMonthSelected = (int) $tahun === $prevJakarta->year && (int) $bulan === $prevJakarta->month;
@endphp

<section
    x-show="activeStep === 1"
    x-cloak
    aria-labelledby="step-periode-heading"
    class="spm-surface overflow-hidden"
>
    <div class="px-5 sm:px-7 py-5 border-b border-ttdk-neutral-100">
        <h2 id="step-periode-heading" class="text-lg font-bold text-ttdk-black">
            Pilih Bulan dan Tahun yang Ingin Dilaporkan
        </h2>
        <p class="text-sm text-ttdk-neutral-600 mt-1">
            Klik salah satu pintasan di bawah ini untuk langsung mulai, atau pilih bulan tertentu.
        </p>
    </div>

    <div class="p-5 sm:p-7 space-y-6">
        {{-- Kartu Pintasan 1-Klik --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <a
                href="{{ route("{$routePrefix}.capaian.index", ['tahun' => $nowJakarta->year, 'bulan' => $nowJakarta->month, 'step' => 2]) }}"
                class="rounded-2xl border-2 p-5 flex items-center justify-between gap-4 transition-colors {{ $isCurrentMonthSelected ? 'border-ttdk-brand-700 bg-ttdk-brand-subtle/40' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-700' }}"
            >
                <div class="space-y-1">
                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-0.5 text-xs font-bold text-ttdk-brand-800">
                        Bulan Berjalan
                    </span>
                    <p class="text-lg font-extrabold text-ttdk-black">
                        {{ $monthOptions[$nowJakarta->month] ?? $nowJakarta->month }} {{ $nowJakarta->year }}
                    </p>
                    <p class="text-xs text-ttdk-neutral-600">
                        Langsung buka pengisian capaian bulan ini
                    </p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-ttdk-brand-800 text-white flex items-center justify-center shrink-0" aria-hidden="true">
                    <i class="fa-solid fa-arrow-right text-sm"></i>
                </span>
            </a>

            <a
                href="{{ route("{$routePrefix}.capaian.index", ['tahun' => $prevJakarta->year, 'bulan' => $prevJakarta->month, 'step' => 2]) }}"
                class="rounded-2xl border-2 p-5 flex items-center justify-between gap-4 transition-colors {{ $isPrevMonthSelected ? 'border-ttdk-brand-700 bg-ttdk-brand-subtle/40' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-700' }}"
            >
                <div class="space-y-1">
                    <span class="inline-flex items-center rounded-lg bg-ttdk-neutral-100 px-2.5 py-0.5 text-xs font-bold text-ttdk-neutral-700">
                        Bulan Lalu
                    </span>
                    <p class="text-lg font-extrabold text-ttdk-black">
                        {{ $monthOptions[$prevJakarta->month] ?? $prevJakarta->month }} {{ $prevJakarta->year }}
                    </p>
                    <p class="text-xs text-ttdk-neutral-600">
                        Lengkapi atau periksa laporan bulan sebelumnya
                    </p>
                </div>
                <span class="w-11 h-11 rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 text-ttdk-neutral-800 flex items-center justify-center shrink-0" aria-hidden="true">
                    <i class="fa-solid fa-arrow-right text-sm"></i>
                </span>
            </a>
        </div>

        {{-- Pilih Bulan & Tahun Lain --}}
        <form
            method="GET"
            action="{{ route("{$routePrefix}.capaian.index") }}"
            class="rounded-2xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-5 grid grid-cols-1 sm:grid-cols-3 gap-4 items-end"
        >
            <input type="hidden" name="step" value="2">

            <div class="flex flex-col gap-1.5">
                <label for="step_filter_bulan" class="text-sm font-semibold text-ttdk-neutral-800">
                    Pilih Bulan Lain
                </label>
                <select id="step_filter_bulan" name="bulan" class="spm-select w-full">
                    @foreach ($monthOptions as $monthNumber => $monthLabel)
                        <option value="{{ $monthNumber }}" @selected((int) $monthNumber === (int) $bulan)>
                            {{ $monthLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="step_filter_tahun" class="text-sm font-semibold text-ttdk-neutral-800">
                    Tahun Pelaporan
                </label>
                <select id="step_filter_tahun" name="tahun" class="spm-select w-full tabular-nums">
                    @foreach ($yearOptions as $yearOption)
                        <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>
                            {{ $yearOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button
                type="submit"
                class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 transition-colors"
            >
                <span>Muat Periode &amp; Lanjut</span>
                <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
            </button>
        </form>
    </div>

    <div class="px-5 sm:px-7 py-4 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="text-xs sm:text-sm text-ttdk-neutral-700">
            Saat ini terbuka: <strong class="text-ttdk-black">{{ $namaBulan }} {{ $tahun }}</strong> (patokan bulan ke-{{ $bulan }} = <strong class="text-ttdk-brand-700 tabular-nums">{{ number_format($targetProporsionalPersen, 1, ',', '.') }}%</strong>).
        </p>
        <button
            type="button"
            @click="setStep(2)"
            class="w-full sm:w-auto min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 transition-colors"
        >
            <span>Lanjut ke Isi Capaian</span>
            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
        </button>
    </div>
</section>
