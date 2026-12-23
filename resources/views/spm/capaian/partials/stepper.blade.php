<nav
    aria-label="Tahapan input capaian SPM"
    class="spm-surface px-4 py-3.5 sm:px-6 sm:py-4"
>
    <ol class="grid grid-cols-2 lg:flex lg:items-center gap-3 lg:gap-2">
        {{-- Step 1 --}}
        <li class="lg:flex-1">
            <button
                type="button"
                @click="setStep(1)"
                :aria-current="activeStep === 1 ? 'step' : false"
                class="w-full min-h-12 px-3 py-2 rounded-xl text-left flex items-center gap-3 transition-colors"
                :class="activeStep === 1 ? 'bg-ttdk-brand-subtle text-ttdk-brand-900' : 'hover:bg-ttdk-neutral-50 text-ttdk-neutral-800'"
            >
                <span
                    class="w-8 h-8 rounded-full text-xs font-extrabold inline-flex items-center justify-center shrink-0 tabular-nums transition-colors"
                    :class="activeStep === 1
                        ? 'bg-ttdk-brand-800 text-white'
                        : 'bg-ttdk-success-100 text-ttdk-success-700 border border-ttdk-success-200'"
                    aria-hidden="true"
                >
                    <template x-if="activeStep > 1"><i class="fa-solid fa-check text-xs"></i></template>
                    <template x-if="activeStep === 1"><span>1</span></template>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs sm:text-sm font-bold leading-tight truncate">Pilih Periode</span>
                    <span class="block text-xs text-ttdk-neutral-600 leading-tight truncate mt-0.5">{{ $namaBulan }} {{ $tahun }}</span>
                </span>
            </button>
        </li>

        <li aria-hidden="true" class="spm-step-connector" :class="activeStep >= 2 ? 'bg-ttdk-brand-700' : ''"></li>

        {{-- Step 2 --}}
        <li class="lg:flex-1">
            <button
                type="button"
                @click="setStep(2)"
                :aria-current="activeStep === 2 ? 'step' : false"
                class="w-full min-h-12 px-3 py-2 rounded-xl text-left flex items-center gap-3 transition-colors"
                :class="activeStep === 2 ? 'bg-ttdk-brand-subtle text-ttdk-brand-900' : 'hover:bg-ttdk-neutral-50 text-ttdk-neutral-800'"
            >
                <span
                    class="w-8 h-8 rounded-full text-xs font-extrabold inline-flex items-center justify-center shrink-0 tabular-nums transition-colors"
                    :class="activeStep === 2
                        ? 'bg-ttdk-brand-800 text-white'
                        : (filledCount === rows.length && rows.length > 0
                            ? 'bg-ttdk-success-100 text-ttdk-success-700 border border-ttdk-success-200'
                            : 'bg-ttdk-neutral-100 text-ttdk-neutral-700')"
                    aria-hidden="true"
                >
                    <template x-if="activeStep !== 2 && filledCount === rows.length && rows.length > 0"><i class="fa-solid fa-check text-xs"></i></template>
                    <template x-if="activeStep === 2 || filledCount < rows.length || rows.length === 0"><span>2</span></template>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs sm:text-sm font-bold leading-tight truncate">Isi Capaian</span>
                    <span
                        class="block text-xs text-ttdk-neutral-600 leading-tight truncate mt-0.5 tabular-nums"
                        x-text="filledCount + '/' + rows.length + ' terisi'"
                    >
                        {{ $rowsPrepared->filter(fn (array $r): bool => $r['jumlah_dilayani'] > 0)->count() }}/{{ $rowsPrepared->count() }} terisi
                    </span>
                </span>
            </button>
        </li>

        <li aria-hidden="true" class="spm-step-connector" :class="activeStep >= 3 ? 'bg-ttdk-brand-700' : ''"></li>

        {{-- Step 3 --}}
        <li class="lg:flex-1">
            <button
                type="button"
                @click="setStep(3)"
                :aria-current="activeStep === 3 ? 'step' : false"
                class="w-full min-h-12 px-3 py-2 rounded-xl text-left flex items-center gap-3 transition-colors"
                :class="activeStep === 3 ? 'bg-ttdk-brand-subtle text-ttdk-brand-900' : 'hover:bg-ttdk-neutral-50 text-ttdk-neutral-800'"
            >
                <span
                    class="w-8 h-8 rounded-full text-xs font-extrabold inline-flex items-center justify-center shrink-0 tabular-nums transition-colors"
                    :class="activeStep === 3
                        ? 'bg-ttdk-brand-800 text-white'
                        : (buktiReadyCount > 0
                            ? 'bg-ttdk-success-100 text-ttdk-success-700 border border-ttdk-success-200'
                            : 'bg-ttdk-neutral-100 text-ttdk-neutral-700')"
                    aria-hidden="true"
                >
                    <template x-if="activeStep !== 3 && buktiReadyCount === rows.length && rows.length > 0"><i class="fa-solid fa-check text-xs"></i></template>
                    <template x-if="activeStep === 3 || buktiReadyCount < rows.length || rows.length === 0"><span>3</span></template>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs sm:text-sm font-bold leading-tight truncate">Bukti Dukung</span>
                    <span
                        class="block text-xs text-ttdk-neutral-600 leading-tight truncate mt-0.5 tabular-nums"
                        x-text="buktiReadyCount + '/' + rows.length + ' indikator'"
                    >
                        {{ $rowsPrepared->filter(fn (array $r): bool => $r['bukti_count'] > 0)->count() }}/{{ $rowsPrepared->count() }} indikator
                    </span>
                </span>
            </button>
        </li>

        <li aria-hidden="true" class="spm-step-connector" :class="activeStep >= 4 ? 'bg-ttdk-brand-700' : ''"></li>

        {{-- Step 4 --}}
        <li class="lg:flex-1">
            <button
                type="button"
                @click="setStep(4)"
                :aria-current="activeStep === 4 ? 'step' : false"
                class="w-full min-h-12 px-3 py-2 rounded-xl text-left flex items-center gap-3 transition-colors"
                :class="activeStep === 4 ? 'bg-ttdk-brand-subtle text-ttdk-brand-900' : 'hover:bg-ttdk-neutral-50 text-ttdk-neutral-800'"
            >
                <span
                    class="w-8 h-8 rounded-full text-xs font-extrabold inline-flex items-center justify-center shrink-0 tabular-nums transition-colors"
                    :class="activeStep === 4 ? 'bg-ttdk-brand-800 text-white' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700'"
                    aria-hidden="true"
                >
                    4
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs sm:text-sm font-bold leading-tight truncate">Tinjau &amp; Selesai</span>
                    <span class="block text-xs text-ttdk-neutral-600 leading-tight truncate mt-0.5">
                        {{ $isLocked ? 'Terkunci' : ($canLockPeriode ? 'Siap kunci' : 'Ringkasan') }}
                    </span>
                </span>
            </button>
        </li>
    </ol>
</nav>
