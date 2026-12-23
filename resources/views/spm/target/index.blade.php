@extends('layouts.app')

@section('title', "Target Sasaran Tahunan SPM {$tahun} - PKM Merdeka")

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $indexedIndikators = $indikatorList->values()->map(fn ($indikator, int $index): array => [
            'index' => $index,
            'indikator' => $indikator,
            'klaster_nama' => $indikator->unit?->nama_unit ?? 'Belum Dipetakan ke Klaster ILP',
        ]);
        $groupedTargetRows = $indexedIndikators->groupBy('klaster_nama');

        $targetsInitialState = $indexedIndikators->map(function (array $entry) use ($targetsByIndikator): array {
            $indikator = $entry['indikator'];
            $index = $entry['index'];
            $existing = $targetsByIndikator->get($indikator->id);
            $rawValue = old("targets.{$index}.jumlah_sasaran", $existing?->jumlah_sasaran ?? 0);
            $rawCatatan = (string) old("targets.{$index}.catatan", $existing?->catatan ?? '');

            return [
                'kode' => $indikator->kode,
                'nama_indikator' => $indikator->nama_indikator,
                'klaster_nama' => $entry['klaster_nama'],
                'jumlah_sasaran' => is_numeric($rawValue) ? max(0, (int) $rawValue) : 0,
                'catatan' => $rawCatatan,
            ];
        })->all();

        $targetsSnapshot = array_map(
            static fn (array $item): array => [
                'jumlah_sasaran' => $item['jumlah_sasaran'],
                'catatan' => $item['catatan'],
            ],
            $targetsInitialState,
        );

        $hasCopyErrors = $errors->hasAny(['source_tahun', 'target_tahun', 'overwrite_existing']);
        $defaultSourceTahun = (int) old('source_tahun', max(2020, $tahun - 1));
        $defaultTargetTahun = (int) old('target_tahun', $tahun);
        $defaultOverwrite = filter_var(old('overwrite_existing', false), FILTER_VALIDATE_BOOLEAN);
    @endphp

    <div
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-6 pb-24 sm:pb-8"
        x-data="{
            targets: @js($targetsInitialState),
            initialSnapshot: @js($targetsSnapshot),
            searchQuery: '',
            statusFilter: 'all',
            copyModalOpen: @js($hasCopyErrors),
            sanitized(value) {
                const n = Number(value);
                return Number.isFinite(n) && n >= 0 ? Math.trunc(n) : 0;
            },
            monthlyEstimate(index) {
                const val = this.sanitized(this.targets[index]?.jumlah_sasaran);
                if (val <= 0) return null;
                return Math.max(1, Math.round(val / 12)).toLocaleString('id-ID');
            },
            matchesFilter(index) {
                const item = this.targets[index];
                if (!item) return false;
                const val = this.sanitized(item.jumlah_sasaran);
                if (this.statusFilter === 'zero' && val > 0) return false;
                if (this.statusFilter === 'filled' && val <= 0) return false;
                const q = this.searchQuery.trim().toLowerCase();
                if (q === '') return true;
                return (item.kode + ' ' + item.nama_indikator + ' ' + item.klaster_nama).toLowerCase().includes(q);
            },
            get visibleCount() {
                return this.targets.filter((_, idx) => this.matchesFilter(idx)).length;
            },
            get totalIndicators() {
                return this.targets.length;
            },
            get targetedCount() {
                return this.targets.filter((item) => this.sanitized(item.jumlah_sasaran) > 0).length;
            },
            get completionPercent() {
                if (this.totalIndicators === 0) return 0;
                return Math.round((this.targetedCount / this.totalIndicators) * 100);
            },
            get totalSasaran() {
                return this.targets.reduce((sum, item) => sum + this.sanitized(item.jumlah_sasaran), 0);
            },
            get hasUnsavedChanges() {
                return this.targets.some((item, idx) => {
                    const snap = this.initialSnapshot[idx];
                    if (!snap) return false;
                    return this.sanitized(item.jumlah_sasaran) !== snap.jumlah_sasaran
                        || String(item.catatan || '') !== snap.catatan;
                });
            },
            submitTargetForm() {
                const form = document.getElementById('spm-target-form');
                if (form) {
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }
            },
            openCopyModal() {
                this.copyModalOpen = true;
                this.$nextTick(() => this.$refs.sourceTahunInput?.focus());
            },
            closeCopyModal() {
                this.copyModalOpen = false;
            }
        }"
        @keydown.escape.window="closeCopyModal()"
    >
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'target'])

        {{-- Executive Hero Band --}}
        <section class="spm-hero space-y-5" aria-live="polite">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-white/15">
                <div class="space-y-1.5">
                    @if (! $canEditTarget)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-0.5 text-xs font-bold text-white">
                            <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i>
                            <span>Mode Baca Saja</span>
                        </span>
                    @endif
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Target Sasaran Tahunan SPM
                    </h1>
                    <p class="text-sm text-ttdk-brand-100 max-w-2xl">
                        Tetapkan perkiraan jumlah sasaran selama 1 tahun penuh (<strong class="text-white tabular-nums">{{ $tahun }}</strong>). Perkiraan rata-rata per bulan muncul otomatis di setiap baris agar mudah dicek kewajarannya.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <form method="GET" action="{{ route("{$routePrefix}.target.index") }}" class="flex items-center gap-2">
                        <label for="filter_tahun" class="sr-only">Tahun Sasaran</label>
                        <select id="filter_tahun" name="tahun" class="spm-hero-select tabular-nums">
                            @foreach ($yearOptions as $yearOption)
                                <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>
                                    Tahun {{ $yearOption }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="spm-hero-control">Tampilkan</button>
                    </form>

                    @if ($canEditTarget)
                        <button
                            type="button"
                            @click="openCopyModal()"
                            class="min-h-11 px-4 py-2 rounded-xl bg-white text-ttdk-brand-900 hover:bg-ttdk-brand-100 text-sm font-bold inline-flex items-center justify-center gap-2 transition-colors"
                        >
                            <i class="fa-solid fa-copy text-xs shrink-0" aria-hidden="true"></i>
                            <span>Salin Target dari Tahun Sebelumnya</span>
                        </button>
                    @endif
                </div>
            </div>

            @if ($indikatorList->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                    <div class="md:col-span-8 space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-semibold text-ttdk-brand-100 tabular-nums">
                            <span>Kelengkapan Target Tahun {{ $tahun }}</span>
                            <span class="text-white font-bold">
                                <span x-text="targetedCount"></span> dari {{ $indikatorList->count() }} indikator bertarget (<span x-text="completionPercent"></span>%)
                            </span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-white/15 overflow-hidden">
                            <div class="h-full rounded-full bg-ttdk-brand-300 transition-all" :style="'width: ' + completionPercent + '%'"></div>
                        </div>
                    </div>

                    <div class="md:col-span-4 flex items-center justify-between md:justify-end gap-4 text-xs tabular-nums">
                        <div class="text-left md:text-right">
                            <span class="block text-ttdk-brand-200">Total Sasaran Setahun</span>
                            <strong class="text-lg font-extrabold text-white" x-text="totalSasaran.toLocaleString('id-ID')"></strong>
                        </div>
                    </div>
                </div>
            @endif
        </section>

        @include('components.flash-alerts')

        @if ($indikatorList->isEmpty())
            <section class="spm-surface px-6 py-14 text-center">
                <div class="max-w-lg mx-auto space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-bullseye text-xl" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-base font-bold text-ttdk-black">Belum ada indikator SPM aktif</h2>
                    <p class="text-sm text-ttdk-neutral-600">
                        Aktifkan indikator melalui menu Master Indikator terlebih dahulu sebelum menetapkan target tahun {{ $tahun }}.
                    </p>
                </div>
            </section>
        @else
            {{-- Filter & Pencarian --}}
            <section class="spm-surface px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="relative flex-1 max-w-sm">
                    <label for="target_search_input" class="sr-only">Cari indikator target tahunan</label>
                    <i class="fa-solid fa-magnifying-glass text-xs text-ttdk-neutral-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                    <input
                        id="target_search_input"
                        type="search"
                        x-model="searchQuery"
                        placeholder="Cari kode atau nama indikator..."
                        class="spm-input pl-9 py-2 text-sm"
                    >
                </div>

                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Saring status target">
                    <button
                        type="button"
                        @click="statusFilter = 'all'"
                        :aria-pressed="(statusFilter === 'all').toString()"
                        :class="statusFilter === 'all' ? 'bg-ttdk-brand-800 text-white border-ttdk-brand-800' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                        class="min-h-11 px-3.5 py-1.5 rounded-xl border text-xs font-bold transition-colors"
                    >
                        Semua ({{ $indikatorList->count() }})
                    </button>
                    <button
                        type="button"
                        @click="statusFilter = 'zero'"
                        :aria-pressed="(statusFilter === 'zero').toString()"
                        :class="statusFilter === 'zero' ? 'bg-ttdk-brand-800 text-white border-ttdk-brand-800' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                        class="min-h-11 px-3.5 py-1.5 rounded-xl border text-xs font-bold transition-colors tabular-nums"
                    >
                        Masih Nol (<span x-text="totalIndicators - targetedCount">0</span>)
                    </button>
                    <button
                        type="button"
                        @click="statusFilter = 'filled'"
                        :aria-pressed="(statusFilter === 'filled').toString()"
                        :class="statusFilter === 'filled' ? 'bg-ttdk-brand-800 text-white border-ttdk-brand-800' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                        class="min-h-11 px-3.5 py-1.5 rounded-xl border text-xs font-bold transition-colors tabular-nums"
                    >
                        Sudah Bertarget (<span x-text="targetedCount">0</span>)
                    </button>
                </div>
            </section>

            @if ($canEditTarget)
                <form id="spm-target-form" method="POST" action="{{ route("{$routePrefix}.target.upsert") }}" class="space-y-5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
            @endif

                <div x-show="visibleCount === 0" x-cloak class="spm-surface px-6 py-10 text-center space-y-2">
                    <p class="text-sm font-bold text-ttdk-black">Tidak ada indikator yang cocok dengan pencarian Anda</p>
                    <button type="button" @click="searchQuery = ''; statusFilter = 'all'" class="min-h-11 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-brand-700 hover:border-ttdk-brand-700">
                        Tampilkan Semua Indikator
                    </button>
                </div>

                {{-- Kelompok Target per Klaster ILP --}}
                @foreach ($groupedTargetRows as $klasterNama => $entries)
                    <section x-show="visibleCount > 0" class="spm-surface overflow-hidden">
                        <div class="px-5 py-3.5 bg-ttdk-brand-subtle/40 border-b border-ttdk-neutral-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-sitemap text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                                <h2 class="text-sm font-bold text-ttdk-brand-900">{{ $klasterNama }}</h2>
                            </div>
                            <span class="text-xs font-bold text-ttdk-brand-800 tabular-nums">{{ $entries->count() }} indikator</span>
                        </div>

                        <div class="divide-y divide-ttdk-neutral-100">
                            @foreach ($entries as $entry)
                                @php
                                    $indikator = $entry['indikator'];
                                    $index = $entry['index'];
                                    $existingTarget = $targetsByIndikator->get($indikator->id);
                                    $sasaranErrorKey = "targets.{$index}.jumlah_sasaran";
                                    $catatanErrorKey = "targets.{$index}.catatan";
                                @endphp
                                <div
                                    x-show="matchesFilter({{ $index }})"
                                    class="p-4 sm:px-6 sm:py-5 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center transition-colors"
                                    :class="sanitized(targets[{{ $index }}]?.jumlah_sasaran) === 0 ? 'bg-ttdk-warning-50/40' : 'bg-white hover:bg-ttdk-neutral-50/60'"
                                >
                                    @if ($canEditTarget)
                                        <input type="hidden" name="targets[{{ $index }}][indikator_id]" value="{{ $indikator->id }}">
                                    @endif

                                    <div class="lg:col-span-5 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-xs font-bold text-ttdk-brand-800 tabular-nums">
                                                {{ $indikator->kode }}
                                            </span>
                                            <span class="text-xs font-semibold text-ttdk-neutral-600">
                                                Satuan: {{ $indikator->satuan_sasaran }}
                                            </span>
                                        </div>
                                        <p class="text-sm sm:text-base font-bold text-ttdk-black leading-snug">
                                            {{ $indikator->nama_indikator }}
                                        </p>
                                    </div>

                                    <div class="lg:col-span-3 space-y-1">
                                        @if ($canEditTarget)
                                            <label for="target_sasaran_{{ $index }}" class="block text-xs font-bold text-ttdk-neutral-800">
                                                Sasaran Setahun ({{ $indikator->satuan_sasaran }})
                                            </label>
                                            <input
                                                id="target_sasaran_{{ $index }}"
                                                type="number"
                                                name="targets[{{ $index }}][jumlah_sasaran]"
                                                x-model.number="targets[{{ $index }}].jumlah_sasaran"
                                                @focus="$event.target.select()"
                                                @wheel.prevent
                                                value="{{ old("targets.{$index}.jumlah_sasaran", $existingTarget?->jumlah_sasaran ?? 0) }}"
                                                min="0"
                                                step="1"
                                                inputmode="numeric"
                                                required
                                                aria-label="Jumlah sasaran {{ $indikator->kode }} {{ $indikator->nama_indikator }}"
                                                class="spm-input min-h-12 text-base font-extrabold tabular-nums {{ $errors->has($sasaranErrorKey) ? 'border-ttdk-error-600' : '' }}"
                                            >
                                            <p class="text-xs font-semibold text-ttdk-neutral-700 tabular-nums" aria-live="polite">
                                                <template x-if="monthlyEstimate({{ $index }}) !== null">
                                                    <span>Perkiraan: <strong class="text-ttdk-brand-700" x-text="'~' + monthlyEstimate({{ $index }}) + ' / bulan'"></strong></span>
                                                </template>
                                                <template x-if="monthlyEstimate({{ $index }}) === null">
                                                    <span class="text-ttdk-warning-700">Belum diisi (masih 0)</span>
                                                </template>
                                            </p>
                                            @error($sasaranErrorKey)
                                                <p role="alert" class="text-xs font-semibold text-ttdk-error-700 flex items-center gap-1">
                                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                    <span>{{ $message }}</span>
                                                </p>
                                            @enderror
                                        @else
                                            <p class="text-xs font-semibold text-ttdk-neutral-600">Sasaran Setahun</p>
                                            <p class="text-lg font-extrabold text-ttdk-black tabular-nums">
                                                {{ number_format((int) ($existingTarget?->jumlah_sasaran ?? 0), 0, ',', '.') }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="lg:col-span-4 space-y-1">
                                        @if ($canEditTarget)
                                            <label for="target_catatan_{{ $index }}" class="block text-xs font-bold text-ttdk-neutral-800">
                                                Sumber Estimasi / Catatan (Opsional)
                                            </label>
                                            <input
                                                id="target_catatan_{{ $index }}"
                                                type="text"
                                                name="targets[{{ $index }}][catatan]"
                                                x-model="targets[{{ $index }}].catatan"
                                                value="{{ old("targets.{$index}.catatan", $existingTarget?->catatan ?? '') }}"
                                                maxlength="1000"
                                                placeholder="Contoh: Data proyeksi Dinkes / BPS"
                                                aria-label="Catatan sasaran {{ $indikator->kode }}"
                                                class="spm-input min-h-12 {{ $errors->has($catatanErrorKey) ? 'border-ttdk-error-600' : '' }}"
                                            >
                                            @error($catatanErrorKey)
                                                <p role="alert" class="text-xs font-semibold text-ttdk-error-700 flex items-center gap-1">
                                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                    <span>{{ $message }}</span>
                                                </p>
                                            @enderror
                                        @else
                                            <p class="text-xs font-semibold text-ttdk-neutral-600">Catatan</p>
                                            <p class="text-sm text-ttdk-neutral-700">{{ $existingTarget?->catatan ?: 'Belum ada catatan' }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                {{-- Footer Simpan Target --}}
                <div class="spm-surface px-5 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    @if ($canEditTarget)
                        <p class="text-xs sm:text-sm text-ttdk-neutral-700">
                            Pastikan angka proyeksi sasaran sesuai data wilayah kerja Puskesmas Merdeka tahun <strong class="text-ttdk-black tabular-nums">{{ $tahun }}</strong>.
                        </p>
                        <button
                            type="submit"
                            class="w-full sm:w-auto min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-sm font-bold text-white inline-flex items-center justify-center gap-2 transition-colors shrink-0"
                        >
                            <i class="fa-solid fa-floppy-disk text-xs shrink-0" aria-hidden="true"></i>
                            <span>Simpan Target Tahunan {{ $tahun }}</span>
                        </button>
                    @else
                        <p class="text-xs sm:text-sm text-ttdk-neutral-700">
                            Perubahan target sasaran tahunan hanya dapat dilakukan oleh Kepala Puskesmas, Kepala TU, atau Administrator.
                        </p>
                    @endif
                </div>

            @if ($canEditTarget)
                </form>
            @endif
        @endif

        @if ($canEditTarget && $indikatorList->isNotEmpty())
            <div
                x-show="hasUnsavedChanges"
                x-cloak
                role="status"
                class="fixed bottom-4 left-3 right-3 sm:left-auto sm:right-6 sm:max-w-lg z-30 rounded-2xl border-2 border-ttdk-brand-800 bg-white shadow-ttdk-lg px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-ttdk-warning-500 shrink-0" aria-hidden="true"></span>
                    <p class="text-xs sm:text-sm font-bold text-ttdk-black">Ada perubahan target yang belum disimpan.</p>
                </div>
                <button
                    type="button"
                    @click="submitTargetForm()"
                    class="min-h-11 px-4 py-2 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-xs sm:text-sm font-bold text-white inline-flex items-center justify-center gap-2 shrink-0 transition-colors"
                >
                    <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i>
                    <span>Simpan Sekarang</span>
                </button>
            </div>
        @endif

        {{-- Modal Salin Target --}}
        @if ($canEditTarget)
            <div x-show="copyModalOpen" x-modal-trap="copyModalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="modal-copy-target-title" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
                <div x-show="copyModalOpen" x-transition.opacity @click="closeCopyModal()" class="fixed inset-0 bg-ttdk-black/45" aria-hidden="true"></div>

                <div
                    x-show="copyModalOpen"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-10 w-full sm:max-w-lg bg-white border border-ttdk-neutral-200 rounded-t-2xl sm:rounded-2xl shadow-ttdk-lg max-h-[92vh] overflow-y-auto"
                >
                    <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-center justify-between gap-3 sticky top-0 bg-white">
                        <div>
                            <h2 id="modal-copy-target-title" class="text-base font-bold text-ttdk-black">Salin Target dari Tahun Sebelumnya</h2>
                            <p class="text-xs text-ttdk-neutral-600 mt-0.5">Salin angka sasaran dari tahun sebelumnya sebagai dasar, lalu sesuaikan jika ada perubahan.</p>
                        </div>
                        <button type="button" @click="closeCopyModal()" aria-label="Tutup dialog salin target tahunan" class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 hover:text-ttdk-black shrink-0">
                            <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route("{$routePrefix}.target.copy") }}" class="p-5 space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="copy_source_tahun" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">Ambil dari Tahun <span class="text-ttdk-error-600" aria-hidden="true">*</span></label>
                                <input x-ref="sourceTahunInput" id="copy_source_tahun" type="number" name="source_tahun" @wheel.prevent value="{{ $defaultSourceTahun }}" min="2020" max="2100" step="1" inputmode="numeric" required class="spm-input font-semibold tabular-nums {{ $errors->has('source_tahun') ? 'border-ttdk-error-600' : '' }}">
                                @error('source_tahun')
                                    <p role="alert" class="mt-1.5 text-xs font-semibold text-ttdk-error-700">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="copy_target_tahun" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">Salin ke Tahun <span class="text-ttdk-error-600" aria-hidden="true">*</span></label>
                                <input id="copy_target_tahun" type="number" name="target_tahun" @wheel.prevent value="{{ $defaultTargetTahun }}" min="2020" max="2100" step="1" inputmode="numeric" required class="spm-input font-semibold tabular-nums {{ $errors->has('target_tahun') ? 'border-ttdk-error-600' : '' }}">
                                @error('target_tahun')
                                    <p role="alert" class="mt-1.5 text-xs font-semibold text-ttdk-error-700">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-3.5">
                            <input type="hidden" name="overwrite_existing" value="0">
                            <label for="copy_overwrite_existing" class="min-h-11 flex items-start gap-3">
                                <input id="copy_overwrite_existing" type="checkbox" name="overwrite_existing" value="1" @checked($defaultOverwrite) class="mt-1 w-4 h-4 rounded border-ttdk-stroke-strong text-ttdk-brand-700 focus:ring-ttdk-brand-700 shrink-0">
                                <span class="text-sm">
                                    <span class="font-semibold text-ttdk-black block">Timpa target sasaran yang sudah ada</span>
                                    <span class="text-xs text-ttdk-neutral-600 block mt-0.5">Jika tidak dicentang, hanya indikator yang masih 0 yang akan diisi.</span>
                                </span>
                            </label>
                        </div>

                        <div class="pt-3 border-t border-ttdk-neutral-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                            <button type="button" @click="closeCopyModal()" class="min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50">Batal</button>
                            <button type="submit" class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-sm font-bold text-white inline-flex items-center justify-center gap-2">
                                <i class="fa-solid fa-copy text-xs shrink-0" aria-hidden="true"></i>
                                <span>Salin Target</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
