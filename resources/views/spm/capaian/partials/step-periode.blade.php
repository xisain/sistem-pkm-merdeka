{{-- Langkah 1: Pemilihan Periode Pelaporan --}}
<section
    x-show="activeStep === 1"
    x-cloak
    aria-labelledby="step-periode-heading"
    class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden"
>
    <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50">
        <h2 id="step-periode-heading" class="text-base font-bold text-ttdk-black">
            Langkah 1: Pilih Periode Pelaporan SPM
        </h2>
        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
            Tentukan bulan dan tahun yang akan Anda isi atau periksa sebelum melanjutkan ke pengisian angka capaian.
        </p>
    </div>

    <div class="p-4 sm:p-6 space-y-5">
        <form
            method="GET"
            action="{{ route("{$routePrefix}.capaian.index") }}"
            class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end"
        >
            <input type="hidden" name="step" value="2">

            <div class="flex flex-col gap-1.5">
                <label for="step_filter_bulan" class="text-sm font-semibold text-ttdk-neutral-800">
                    Bulan Pelaporan
                </label>
                <select
                    id="step_filter_bulan"
                    name="bulan"
                    class="min-h-11 px-3.5 py-2.5 text-sm font-semibold border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 cursor-pointer"
                >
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
                <select
                    id="step_filter_tahun"
                    name="tahun"
                    class="min-h-11 px-3.5 py-2.5 text-sm font-semibold border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black tabular-nums focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 cursor-pointer"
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
                class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
            >
                <span>Muat Periode &amp; Lanjut</span>
                <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
            </button>
        </form>

        {{-- Ringkasan Periode Terpilih Saat Ini --}}
        <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/70 p-4 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            <div>
                <p class="text-xs font-semibold text-ttdk-neutral-600">Periode Aktif Saat Ini</p>
                <p class="font-bold text-ttdk-black mt-1">{{ $namaBulan }} {{ $tahun }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-ttdk-neutral-600">Target Proporsional</p>
                <p class="font-bold text-ttdk-brand-700 tabular-nums mt-1">
                    {{ number_format($targetProporsionalPersen, 1, ',', '.') }}%
                </p>
            </div>
            <div>
                <p class="text-xs font-semibold text-ttdk-neutral-600">Cakupan Indikator Anda</p>
                <p class="font-bold text-ttdk-black tabular-nums mt-1">
                    {{ $rowsPrepared->count() }} indikator aktif
                </p>
            </div>
        </div>
    </div>

    <div class="px-4 sm:px-6 py-4 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="text-xs text-ttdk-neutral-600">
            Periode <span class="font-semibold text-ttdk-black">{{ $namaBulan }} {{ $tahun }}</span> sudah dimuat. Anda dapat langsung melanjutkan pengisian.
        </p>
        <button
            type="button"
            @click="setStep(2)"
            class="w-full sm:w-auto min-h-11 px-5 py-2.5 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle hover:bg-ttdk-brand-100 text-sm font-semibold text-ttdk-brand-700 inline-flex items-center justify-center gap-2 transition-colors cursor-pointer"
        >
            <span>Lanjut ke Isi Capaian</span>
            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
        </button>
    </div>
</section>
