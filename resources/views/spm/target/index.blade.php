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
        class="flex flex-col gap-6 px-2 py-4 pb-24 font-sans text-ttdk-text-primary sm:px-4 sm:pb-8"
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
            visibleInKlaster(klasterNama) {
                return this.targets.filter((item, idx) => item.klaster_nama === klasterNama && this.matchesFilter(idx)).length;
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
        @include('components.flash-alerts')

        {{-- Header & Kontrol Filter (SATUSEHAT Card Surface) --}}
        <header class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg" aria-live="polite">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-ttdk-24 leading-ttdk-heading font-extrabold tracking-tight text-ttdk-text-primary">
                            Target Sasaran Tahunan SPM
                        </h1>
                        <span class="inline-flex items-center rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1 text-ttdk-12 font-semibold text-ttdk-brand-700 tabular-nums">
                            {{ $tahun }}
                        </span>
                        @if (! $canEditTarget)
                            <span class="inline-flex items-center gap-1.5 rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1 text-ttdk-12 font-semibold text-ttdk-brand-800">
                                <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i>
                                <span>Mode Baca Saja</span>
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                        Tetapkan perkiraan sasaran 1 tahun penuh (<strong class="font-semibold text-ttdk-text-primary tabular-nums">{{ $tahun }}</strong>) untuk wilayah kerja Puskesmas Merdeka.
                    </p>
                </div>

                <div class="flex flex-wrap items-end gap-2.5">
                    <form method="GET" action="{{ route("{$routePrefix}.target.index") }}" class="flex flex-wrap items-end gap-2.5">
                        <div>
                            <label for="filter_tahun" class="form-label mb-1 block text-ttdk-12">Tahun</label>
                            <select id="filter_tahun" name="tahun" class="spm-select tabular-nums">
                                @foreach ($yearOptions as $yearOption)
                                    <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>Tahun {{ $yearOption }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="spm-btn-primary">Tampilkan</button>
                    </form>

                    @if ($canEditTarget)
                        <button type="button" @click="openCopyModal()" class="spm-btn-subtle">
                            <i class="fa-solid fa-copy text-xs shrink-0" aria-hidden="true"></i>
                            <span>Salin Target dari Tahun Sebelumnya</span>
                        </button>
                    @endif
                </div>
            </div>

            @if ($indikatorList->isNotEmpty())
                <div class="mt-5 flex flex-col gap-3 border-t border-ttdk-stroke-subtle pt-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="relative w-full lg:max-w-sm">
                        <label for="target_search_input" class="sr-only">Cari indikator target tahunan</label>
                        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-ttdk-text-secondary" aria-hidden="true"></i>
                        <input
                            id="target_search_input"
                            type="search"
                            x-model="searchQuery"
                            placeholder="Cari kode atau nama indikator..."
                            class="spm-input py-2 pl-9 text-ttdk-14"
                        >
                    </div>

                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Saring status target">
                        <span class="mr-1 text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">Status:</span>
                        <button
                            type="button"
                            @click="statusFilter = 'all'"
                            :aria-pressed="(statusFilter === 'all').toString()"
                            :class="statusFilter === 'all'
                                ? 'border-ttdk-brand-700 bg-ttdk-brand-700 text-white'
                                : 'border-ttdk-stroke-divider bg-ttdk-bg-card text-ttdk-text-secondary hover:border-ttdk-brand-700 hover:text-ttdk-brand-700'"
                            class="min-h-11 rounded-ttdk-full border px-4 py-2 text-ttdk-12 font-semibold transition-colors tabular-nums"
                        >
                            Semua ({{ $indikatorList->count() }})
                        </button>
                        <button
                            type="button"
                            @click="statusFilter = 'zero'"
                            :aria-pressed="(statusFilter === 'zero').toString()"
                            :class="statusFilter === 'zero'
                                ? 'border-ttdk-brand-700 bg-ttdk-brand-700 text-white'
                                : 'border-ttdk-stroke-divider bg-ttdk-bg-card text-ttdk-text-secondary hover:border-ttdk-brand-700 hover:text-ttdk-brand-700'"
                            class="min-h-11 rounded-ttdk-full border px-4 py-2 text-ttdk-12 font-semibold transition-colors tabular-nums"
                        >
                            Masih Nol (<span x-text="totalIndicators - targetedCount">0</span>)
                        </button>
                        <button
                            type="button"
                            @click="statusFilter = 'filled'"
                            :aria-pressed="(statusFilter === 'filled').toString()"
                            :class="statusFilter === 'filled'
                                ? 'border-ttdk-brand-700 bg-ttdk-brand-700 text-white'
                                : 'border-ttdk-stroke-divider bg-ttdk-bg-card text-ttdk-text-secondary hover:border-ttdk-brand-700 hover:text-ttdk-brand-700'"
                            class="min-h-11 rounded-ttdk-full border px-4 py-2 text-ttdk-12 font-semibold transition-colors tabular-nums"
                        >
                            Sudah Bertarget (<span x-text="targetedCount">0</span>)
                        </button>
                    </div>
                </div>
            @endif
        </header>

        @if ($indikatorList->isEmpty())
            <section class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card px-6 py-14 text-center shadow-ttdk-sm">
                <div class="mx-auto max-w-lg space-y-3">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-ttdk-md bg-ttdk-brand-subtle text-ttdk-brand-700">
                        <i class="fa-solid fa-bullseye text-lg" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                        Belum ada indikator SPM aktif
                    </h2>
                    <p class="text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                        Aktifkan indikator melalui menu Master Indikator terlebih dahulu sebelum menetapkan target tahun {{ $tahun }}.
                    </p>
                </div>
            </section>
        @else
            {{-- Ringkasan KPI (4 Kartu) --}}
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan Target Sasaran">
                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Total Indikator
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-primary tabular-nums" x-text="totalIndicators">
                        {{ $indikatorList->count() }}
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                        Tersebar di {{ $groupedTargetRows->count() }} klaster ILP
                    </p>
                </article>

                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Sudah Bertarget
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-brand-700 tabular-nums">
                        <span x-text="targetedCount">0</span>
                        <span class="text-ttdk-16 font-semibold text-ttdk-text-disabled">/ <span x-text="totalIndicators">{{ $indikatorList->count() }}</span></span>
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                        <strong class="text-ttdk-text-primary" x-text="completionPercent + '%'">0%</strong> indikator sudah terisi
                    </p>
                </article>

                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Masih Nol
                    </p>
                    <p
                        class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold tabular-nums"
                        :class="(totalIndicators - targetedCount) > 0 ? 'text-ttdk-text-warning-strong' : 'text-ttdk-text-success-strong'"
                        x-text="totalIndicators - targetedCount"
                    >
                        0
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                        Indikator yang belum memiliki angka sasaran
                    </p>
                </article>

                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Total Sasaran
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-primary tabular-nums" x-text="totalSasaran.toLocaleString('id-ID')">
                        0
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                        Akumulasi sasaran tahun {{ $tahun }}
                    </p>
                </article>
            </section>

            @if ($canEditTarget)
                <form id="spm-target-form" method="POST" action="{{ route("{$routePrefix}.target.upsert") }}" class="flex flex-col gap-5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
            @endif

                <div x-show="visibleCount === 0" x-cloak class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card px-6 py-10 text-center shadow-ttdk-sm space-y-3">
                    <p class="text-ttdk-14 font-bold text-ttdk-text-primary">Tidak ada indikator yang cocok dengan pencarian Anda</p>
                    <button
                        type="button"
                        @click="searchQuery = ''; statusFilter = 'all'"
                        class="min-h-11 rounded-ttdk-full border border-ttdk-stroke-divider bg-ttdk-bg-card px-4 py-2 text-ttdk-12 font-semibold text-ttdk-brand-700 transition-colors hover:border-ttdk-brand-700"
                    >
                        Tampilkan Semua Indikator
                    </button>
                </div>

                {{-- Kelompok Target per Klaster ILP --}}
                @foreach ($groupedTargetRows as $klasterNama => $entries)
                    <section x-show="visibleInKlaster(@js($klasterNama)) > 0" class="overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-sm">
                        <div class="flex items-center justify-between gap-2 border-b border-ttdk-stroke-subtle bg-ttdk-brand-subtle/40 px-5 py-3.5">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-sitemap text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                                <h2 class="text-ttdk-14 font-bold text-ttdk-brand-900">{{ $klasterNama }}</h2>
                            </div>
                            <span
                                class="rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-bg-card px-2.5 py-0.5 text-ttdk-12 font-semibold text-ttdk-brand-800 tabular-nums"
                                x-text="visibleInKlaster(@js($klasterNama)) + ' indikator'"
                            >{{ $entries->count() }} indikator</span>
                        </div>

                        <div class="divide-y divide-ttdk-stroke-subtle">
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
                                    class="grid grid-cols-1 items-center gap-4 p-4 transition-colors sm:px-6 sm:py-5 lg:grid-cols-12"
                                    :class="sanitized(targets[{{ $index }}]?.jumlah_sasaran) === 0 ? 'bg-ttdk-warning-50/40' : 'bg-ttdk-bg-card hover:bg-ttdk-bg-subtle/60'"
                                >
                                    @if ($canEditTarget)
                                        <input type="hidden" name="targets[{{ $index }}][indikator_id]" value="{{ $indikator->id }}">
                                    @endif

                                    <div class="space-y-1.5 lg:col-span-5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-ttdk-md border border-ttdk-brand-200 bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-ttdk-12 font-bold text-ttdk-brand-800 tabular-nums">
                                                {{ $indikator->kode }}
                                            </span>
                                            <span class="text-ttdk-12 font-semibold text-ttdk-text-secondary">
                                                Satuan: {{ $indikator->satuan_sasaran }}
                                            </span>
                                        </div>
                                        <p class="text-ttdk-14 font-bold leading-snug text-ttdk-text-primary sm:text-ttdk-16">
                                            {{ $indikator->nama_indikator }}
                                        </p>
                                    </div>

                                    <div class="space-y-1.5 lg:col-span-3">
                                        @if ($canEditTarget)
                                            <label for="target_sasaran_{{ $index }}" class="block text-ttdk-12 font-bold text-ttdk-text-primary">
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
                                            <p class="text-ttdk-12 font-semibold text-ttdk-text-secondary tabular-nums" aria-live="polite">
                                                <template x-if="monthlyEstimate({{ $index }}) !== null">
                                                    <span>Perkiraan: <strong class="text-ttdk-brand-700" x-text="'~' + monthlyEstimate({{ $index }}) + ' / bulan'"></strong></span>
                                                </template>
                                                <template x-if="monthlyEstimate({{ $index }}) === null">
                                                    <span class="text-ttdk-text-warning-strong">Belum diisi (masih 0)</span>
                                                </template>
                                            </p>
                                            @error($sasaranErrorKey)
                                                <p role="alert" class="flex items-center gap-1 text-ttdk-12 font-semibold text-ttdk-text-error">
                                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                    <span>{{ $message }}</span>
                                                </p>
                                            @enderror
                                        @else
                                            <p class="text-ttdk-12 font-semibold text-ttdk-text-secondary">Sasaran Setahun</p>
                                            <p class="text-ttdk-18 font-extrabold text-ttdk-text-primary tabular-nums">
                                                {{ number_format((int) ($existingTarget?->jumlah_sasaran ?? 0), 0, ',', '.') }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="space-y-1.5 lg:col-span-4">
                                        @if ($canEditTarget)
                                            <label for="target_catatan_{{ $index }}" class="block text-ttdk-12 font-bold text-ttdk-text-primary">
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
                                                <p role="alert" class="flex items-center gap-1 text-ttdk-12 font-semibold text-ttdk-text-error">
                                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                    <span>{{ $message }}</span>
                                                </p>
                                            @enderror
                                        @else
                                            <p class="text-ttdk-12 font-semibold text-ttdk-text-secondary">Catatan</p>
                                            <p class="text-ttdk-14 text-ttdk-text-secondary">{{ $existingTarget?->catatan ?: 'Belum ada catatan' }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                {{-- Footer Simpan Target --}}
                <div class="flex flex-col justify-between gap-3 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card px-5 py-4 shadow-ttdk-sm sm:flex-row sm:items-center sm:px-6">
                    @if ($canEditTarget)
                        <p class="text-ttdk-12 leading-ttdk-body text-ttdk-text-secondary sm:text-ttdk-14">
                            Pastikan angka proyeksi sasaran sesuai data wilayah kerja Puskesmas Merdeka tahun <strong class="font-semibold text-ttdk-text-primary tabular-nums">{{ $tahun }}</strong>.
                        </p>
                        <button
                            type="submit"
                            x-show="!hasUnsavedChanges"
                            class="spm-btn-primary w-full shrink-0 sm:w-auto"
                        >
                            <i class="fa-solid fa-floppy-disk text-xs shrink-0" aria-hidden="true"></i>
                            <span>Simpan Target Tahunan {{ $tahun }}</span>
                        </button>
                    @else
                        <p class="text-ttdk-12 leading-ttdk-body text-ttdk-text-secondary sm:text-ttdk-14">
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
                class="fixed bottom-4 left-3 right-3 z-30 flex flex-col justify-between gap-3 rounded-ttdk-lg border-2 border-ttdk-brand-700 bg-ttdk-bg-card px-4 py-3 shadow-ttdk-lg sm:left-auto sm:right-6 sm:max-w-lg sm:flex-row sm:items-center"
            >
                <div class="flex items-center gap-2.5">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-ttdk-full bg-ttdk-warning-500" aria-hidden="true"></span>
                    <p class="text-ttdk-12 font-bold text-ttdk-text-primary sm:text-ttdk-14">Ada perubahan target yang belum disimpan.</p>
                </div>
                <button
                    type="button"
                    @click="submitTargetForm()"
                    class="spm-btn-primary shrink-0 text-ttdk-12 sm:text-ttdk-14"
                >
                    <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i>
                    <span>Simpan Target Tahunan {{ $tahun }}</span>
                </button>
            </div>
        @endif

        {{-- Modal Salin Target --}}
        @if ($canEditTarget)
            <div x-show="copyModalOpen" x-modal-trap="copyModalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="modal-copy-target-title" class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4">
                <div x-show="copyModalOpen" x-transition.opacity @click="closeCopyModal()" class="fixed inset-0 bg-ttdk-bg-overlay" aria-hidden="true"></div>

                <div
                    x-show="copyModalOpen"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-10 max-h-[92vh] w-full overflow-y-auto rounded-t-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-lg sm:max-w-lg sm:rounded-ttdk-lg"
                >
                    <div class="sticky top-0 flex items-center justify-between gap-3 border-b border-ttdk-stroke-subtle bg-ttdk-bg-card px-5 py-4">
                        <div>
                            <h2 id="modal-copy-target-title" class="text-ttdk-16 font-bold text-ttdk-text-primary">Salin Target dari Tahun Sebelumnya</h2>
                            <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">Salin angka sasaran dari tahun sebelumnya sebagai dasar, lalu sesuaikan jika ada perubahan.</p>
                        </div>
                        <button type="button" @click="closeCopyModal()" aria-label="Tutup dialog salin target tahunan" class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-ttdk-md text-ttdk-text-secondary transition-colors hover:bg-ttdk-bg-subtle hover:text-ttdk-text-primary">
                            <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route("{$routePrefix}.target.copy") }}" class="space-y-4 p-5">
                        @csrf
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="copy_source_tahun" class="mb-1.5 block text-ttdk-14 font-semibold text-ttdk-text-primary">Ambil dari Tahun <span class="text-ttdk-text-error" aria-hidden="true">*</span></label>
                                <input x-ref="sourceTahunInput" id="copy_source_tahun" type="number" name="source_tahun" @wheel.prevent value="{{ $defaultSourceTahun }}" min="2020" max="2100" step="1" inputmode="numeric" required class="spm-input font-semibold tabular-nums {{ $errors->has('source_tahun') ? 'border-ttdk-error-600' : '' }}">
                                @error('source_tahun')
                                    <p role="alert" class="mt-1.5 text-ttdk-12 font-semibold text-ttdk-text-error">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="copy_target_tahun" class="mb-1.5 block text-ttdk-14 font-semibold text-ttdk-text-primary">Salin ke Tahun <span class="text-ttdk-text-error" aria-hidden="true">*</span></label>
                                <input id="copy_target_tahun" type="number" name="target_tahun" @wheel.prevent value="{{ $defaultTargetTahun }}" min="2020" max="2100" step="1" inputmode="numeric" required class="spm-input font-semibold tabular-nums {{ $errors->has('target_tahun') ? 'border-ttdk-error-600' : '' }}">
                                @error('target_tahun')
                                    <p role="alert" class="mt-1.5 text-ttdk-12 font-semibold text-ttdk-text-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-bg-subtle p-3.5">
                            <input type="hidden" name="overwrite_existing" value="0">
                            <label for="copy_overwrite_existing" class="flex min-h-11 items-start gap-3">
                                <input id="copy_overwrite_existing" type="checkbox" name="overwrite_existing" value="1" @checked($defaultOverwrite) class="mt-1 h-4 w-4 shrink-0 rounded border-ttdk-stroke-strong text-ttdk-brand-700 focus:ring-ttdk-brand-700">
                                <span class="text-ttdk-14">
                                    <span class="block font-semibold text-ttdk-text-primary">Timpa target sasaran yang sudah ada</span>
                                    <span class="mt-0.5 block text-ttdk-12 text-ttdk-text-secondary">Jika tidak dicentang, hanya indikator yang masih 0 yang akan diisi.</span>
                                </span>
                            </label>
                        </div>

                        <div class="flex flex-col-reverse gap-2.5 border-t border-ttdk-stroke-subtle pt-3 sm:flex-row sm:justify-end">
                            <button type="button" @click="closeCopyModal()" class="spm-btn-secondary">Batal</button>
                            <button type="submit" class="spm-btn-primary">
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
