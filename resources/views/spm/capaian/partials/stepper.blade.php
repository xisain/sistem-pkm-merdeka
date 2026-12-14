{{-- Stepper 4 Langkah Non-Blocking Input Capaian SPM --}}
<nav
    aria-label="Tahapan input capaian SPM"
    class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-2 sm:p-2.5"
>
    <ol class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        {{-- Langkah 1: Pilih Periode --}}
        <li>
            <button
                type="button"
                @click="setStep(1)"
                :aria-current="activeStep === 1 ? 'step' : false"
                :class="activeStep === 1
                    ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700 shadow-xs'
                    : 'bg-ttdk-neutral-50 text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700'"
                class="w-full min-h-11 px-3 py-2.5 rounded-xl border text-left flex items-center gap-2.5 transition-colors cursor-pointer"
            >
                <span
                    :class="activeStep === 1 ? 'bg-white text-ttdk-brand-700' : 'bg-white text-ttdk-brand-700 border border-ttdk-brand-200'"
                    class="w-7 h-7 rounded-lg text-xs font-extrabold inline-flex items-center justify-center shrink-0 tabular-nums"
                    aria-hidden="true"
                >
                    1
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-bold leading-tight truncate">Pilih Periode</span>
                    <span
                        :class="activeStep === 1 ? 'text-ttdk-brand-100' : 'text-ttdk-neutral-600'"
                        class="block text-xs leading-tight truncate mt-0.5"
                    >
                        {{ $namaBulan }} {{ $tahun }}
                    </span>
                </span>
            </button>
        </li>

        {{-- Langkah 2: Isi Capaian & Catatan --}}
        <li>
            <button
                type="button"
                @click="setStep(2)"
                :aria-current="activeStep === 2 ? 'step' : false"
                :class="activeStep === 2
                    ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700 shadow-xs'
                    : 'bg-ttdk-neutral-50 text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700'"
                class="w-full min-h-11 px-3 py-2.5 rounded-xl border text-left flex items-center gap-2.5 transition-colors cursor-pointer"
            >
                <span
                    :class="activeStep === 2 ? 'bg-white text-ttdk-brand-700' : 'bg-white text-ttdk-brand-700 border border-ttdk-brand-200'"
                    class="w-7 h-7 rounded-lg text-xs font-extrabold inline-flex items-center justify-center shrink-0 tabular-nums"
                    aria-hidden="true"
                >
                    2
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-bold leading-tight truncate">Isi Capaian</span>
                    <span
                        :class="activeStep === 2 ? 'text-ttdk-brand-100' : 'text-ttdk-neutral-600'"
                        class="block text-xs leading-tight truncate mt-0.5 tabular-nums"
                        x-text="filledCount + '/' + rows.length + ' terisi'"
                    >
                        {{ $rowsPrepared->filter(fn (array $r): bool => $r['jumlah_dilayani'] > 0)->count() }}/{{ $rowsPrepared->count() }} terisi
                    </span>
                </span>
            </button>
        </li>

        {{-- Langkah 3: Unggah Bukti Dukung --}}
        <li>
            <button
                type="button"
                @click="setStep(3)"
                :aria-current="activeStep === 3 ? 'step' : false"
                :class="activeStep === 3
                    ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700 shadow-xs'
                    : 'bg-ttdk-neutral-50 text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700'"
                class="w-full min-h-11 px-3 py-2.5 rounded-xl border text-left flex items-center gap-2.5 transition-colors cursor-pointer"
            >
                <span
                    :class="activeStep === 3 ? 'bg-white text-ttdk-brand-700' : 'bg-white text-ttdk-brand-700 border border-ttdk-brand-200'"
                    class="w-7 h-7 rounded-lg text-xs font-extrabold inline-flex items-center justify-center shrink-0 tabular-nums"
                    aria-hidden="true"
                >
                    3
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-bold leading-tight truncate">Bukti Dukung</span>
                    <span
                        :class="activeStep === 3 ? 'text-ttdk-brand-100' : 'text-ttdk-neutral-600'"
                        class="block text-xs leading-tight truncate mt-0.5 tabular-nums"
                        x-text="buktiReadyCount + '/' + rows.length + ' indikator'"
                    >
                        {{ $rowsPrepared->filter(fn (array $r): bool => $r['bukti_count'] > 0)->count() }}/{{ $rowsPrepared->count() }} indikator
                    </span>
                </span>
            </button>
        </li>

        {{-- Langkah 4: Tinjau & Kunci Periode --}}
        <li>
            <button
                type="button"
                @click="setStep(4)"
                :aria-current="activeStep === 4 ? 'step' : false"
                :class="activeStep === 4
                    ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700 shadow-xs'
                    : 'bg-ttdk-neutral-50 text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700'"
                class="w-full min-h-11 px-3 py-2.5 rounded-xl border text-left flex items-center gap-2.5 transition-colors cursor-pointer"
            >
                <span
                    :class="activeStep === 4 ? 'bg-white text-ttdk-brand-700' : 'bg-white text-ttdk-brand-700 border border-ttdk-brand-200'"
                    class="w-7 h-7 rounded-lg text-xs font-extrabold inline-flex items-center justify-center shrink-0 tabular-nums"
                    aria-hidden="true"
                >
                    4
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-bold leading-tight truncate">Tinjau &amp; Selesai</span>
                    <span
                        :class="activeStep === 4 ? 'text-ttdk-brand-100' : 'text-ttdk-neutral-600'"
                        class="block text-xs leading-tight truncate mt-0.5"
                    >
                        {{ $isLocked ? 'Terkunci' : ($canLockPeriode ? 'Siap kunci' : 'Ringkasan') }}
                    </span>
                </span>
            </button>
        </li>
    </ol>
</nav>
