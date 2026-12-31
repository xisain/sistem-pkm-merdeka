@extends('layouts.app')

@section('title', 'Master 12 Indikator SPM - PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $activeCount = $indikatorList->where('is_active', true)->count();
        $missingPjCount = $indikatorList->whereNull('pj_user_id')->count();
        $totalCount = $indikatorList->count();
        $groupedMaster = $indikatorList->groupBy(fn ($item): string => $item->unit?->nama_unit ?? 'Belum Dipetakan ke Klaster ILP');
        $itemsMeta = $indikatorList->map(fn ($item): array => [
            'klaster' => $item->unit?->nama_unit ?? 'Belum Dipetakan ke Klaster ILP',
            'is_active' => (bool) $item->is_active,
            'has_pj' => $item->pj_user_id !== null,
            'search' => mb_strtolower($item->kode . ' ' . $item->nama_indikator . ' ' . ($item->unit?->nama_unit ?? '') . ' ' . ($item->pjUser?->name ?? '')),
        ])->values()->all();

        $oldIndikatorId = old('indikator_id');
        $reopenIndikator = $errors->any() && $oldIndikatorId
            ? $indikatorList->firstWhere('id', $oldIndikatorId)
            : null;

        $initialForm = $reopenIndikator ? [
            'id' => $reopenIndikator->id,
            'kode' => $reopenIndikator->kode,
            'nama_indikator' => (string) old('nama_indikator', $reopenIndikator->nama_indikator),
            'unit_id' => (string) old('unit_id', $reopenIndikator->unit_id ?? ''),
            'pj_user_id' => (string) old('pj_user_id', $reopenIndikator->pj_user_id ?? ''),
            'satuan_sasaran' => (string) old('satuan_sasaran', $reopenIndikator->satuan_sasaran),
            'definisi_operasional' => (string) old('definisi_operasional', $reopenIndikator->definisi_operasional ?? ''),
            'is_active' => old('is_active', $reopenIndikator->is_active ? '1' : '0') === '1' || old('is_active') === true ? '1' : '0',
            'action' => route("{$routePrefix}.master.indikator.update", $reopenIndikator),
        ] : [
            'id' => '',
            'kode' => '',
            'nama_indikator' => '',
            'unit_id' => '',
            'pj_user_id' => '',
            'satuan_sasaran' => '',
            'definisi_operasional' => '',
            'is_active' => '1',
            'action' => '',
        ];
    @endphp

    <div
        class="flex flex-col gap-6 px-2 py-4 font-sans text-ttdk-text-primary sm:px-4"
        x-data="{
            modalOpen: @js($reopenIndikator !== null),
            form: @js($initialForm),
            searchQuery: '',
            quickFilter: 'all',
            itemsMeta: @js($itemsMeta),
            matchesItem(isActive, hasPj, text) {
                if (this.quickFilter === 'active' && !isActive) return false;
                if (this.quickFilter === 'inactive' && isActive) return false;
                if (this.quickFilter === 'no_pj' && hasPj) return false;
                const q = this.searchQuery.trim().toLowerCase();
                if (q === '') return true;
                return text.toLowerCase().includes(q);
            },
            visibleInKlaster(klasterNama) {
                return this.itemsMeta.filter((item) => item.klaster === klasterNama && this.matchesItem(item.is_active, item.has_pj, item.search)).length;
            },
            get totalVisibleCount() {
                return this.itemsMeta.filter((item) => this.matchesItem(item.is_active, item.has_pj, item.search)).length;
            },
            resetFilters() {
                this.searchQuery = '';
                this.quickFilter = 'all';
            },
            openEdit(indikator) {
                this.form = {
                    id: indikator.id,
                    kode: indikator.kode,
                    nama_indikator: indikator.nama_indikator,
                    unit_id: indikator.unit_id ?? '',
                    pj_user_id: indikator.pj_user_id ?? '',
                    satuan_sasaran: indikator.satuan_sasaran,
                    definisi_operasional: indikator.definisi_operasional ?? '',
                    is_active: indikator.is_active ? '1' : '0',
                    action: indikator.action,
                };
                this.modalOpen = true;
                this.$nextTick(() => this.$refs.namaIndikatorInput?.focus());
            },
            closeEdit() {
                this.modalOpen = false;
            }
        }"
        @keydown.escape.window="closeEdit()"
    >
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'master'])
        @include('components.flash-alerts')

        {{-- Header Master Indikator & Kontrol Pencarian (SATUSEHAT Card Surface) --}}
        <header class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
            <div class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-ttdk-24 leading-ttdk-heading font-extrabold tracking-tight text-ttdk-text-primary">
                        Master 12 Indikator SPM
                    </h1>
                    <span class="inline-flex items-center gap-1.5 rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1 text-ttdk-12 font-semibold text-ttdk-brand-700">
                        <i class="fa-solid fa-lock text-[10px]" aria-hidden="true"></i>
                        <span>Kode Baku Permenkes Terkunci</span>
                    </span>
                    @if (! $canEditMaster)
                        <span class="inline-flex items-center gap-1.5 rounded-ttdk-full border border-ttdk-stroke-divider bg-ttdk-neutral-100 px-3 py-1 text-ttdk-12 font-semibold text-ttdk-text-secondary">
                            <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i>
                            <span>Mode Baca Saja</span>
                        </span>
                    @endif
                </div>
                <p class="max-w-2xl text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                    Atur Klaster ILP pengampu, Penanggung Jawab (PJ), satuan sasaran, dan panduan operasional tiap indikator Puskesmas Merdeka.
                </p>
            </div>

            @if ($totalCount > 0)
                <div class="mt-5 flex flex-col gap-3 border-t border-ttdk-stroke-subtle pt-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="relative flex-1 lg:max-w-sm">
                        <label for="master_search_input" class="sr-only">Cari indikator master SPM</label>
                        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-ttdk-text-secondary" aria-hidden="true"></i>
                        <input
                            id="master_search_input"
                            type="search"
                            x-model="searchQuery"
                            placeholder="Cari indikator, klaster, atau nama PJ..."
                            class="spm-input pl-9 text-ttdk-14"
                        >
                    </div>

                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Saring daftar indikator master">
                        <span class="mr-1 text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">Filter:</span>
                        @foreach ([
                            ['key' => 'all', 'label' => 'Semua (' . $totalCount . ')'],
                            ['key' => 'active', 'label' => 'Aktif (' . $activeCount . ')'],
                            ['key' => 'no_pj', 'label' => 'Belum Ada PJ (' . $missingPjCount . ')'],
                            ['key' => 'inactive', 'label' => 'Nonaktif (' . ($totalCount - $activeCount) . ')'],
                        ] as $pill)
                            <button
                                type="button"
                                @click="quickFilter = @js($pill['key'])"
                                :aria-pressed="(quickFilter === @js($pill['key'])).toString()"
                                :class="quickFilter === @js($pill['key']) ? 'border-ttdk-brand-700 bg-ttdk-brand-700 text-white' : 'border-ttdk-stroke-divider bg-ttdk-bg-card text-ttdk-text-secondary hover:border-ttdk-brand-700 hover:text-ttdk-brand-700'"
                                class="min-h-11 rounded-ttdk-full border px-4 py-2 text-ttdk-12 font-semibold transition-colors tabular-nums"
                            >
                                {{ $pill['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </header>

        @if ($indikatorList->isEmpty())
            <section class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card px-6 py-14 text-center shadow-ttdk-sm">
                <div class="mx-auto max-w-lg space-y-3">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-ttdk-md bg-ttdk-brand-subtle text-ttdk-brand-700">
                        <i class="fa-solid fa-clipboard-list text-lg" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">Belum ada data indikator SPM</h2>
                    <p class="text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                        Daftar 12 indikator SPM Bidang Kesehatan Puskesmas Merdeka belum dimuat ke basis data. Hubungi administrator sistem untuk inisialisasi.
                    </p>
                </div>
            </section>
        @else
            {{-- Ringkasan KPI Master Indikator (4 Kartu) --}}
            <section class="grid grid-cols-2 gap-4 xl:grid-cols-4" aria-label="Ringkasan master indikator SPM">
                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Total Indikator
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-brand-700 tabular-nums">
                        {{ $totalCount }}
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                        {{ $groupedMaster->count() }} klaster ILP pengampu
                    </p>
                </article>

                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Indikator Aktif
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-primary tabular-nums">
                        {{ $activeCount }}
                        <span class="text-ttdk-16 font-semibold text-ttdk-text-disabled">/ {{ $totalCount }}</span>
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                        {{ $totalCount - $activeCount }} indikator nonaktif
                    </p>
                </article>

                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Sudah Ada PJ
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-success-strong tabular-nums">
                        {{ $totalCount - $missingPjCount }}
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                        Penanggung jawab telah ditetapkan
                    </p>
                </article>

                <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                    <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                        Belum Ada PJ
                    </p>
                    <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold tabular-nums {{ $missingPjCount > 0 ? 'text-ttdk-text-warning-strong' : 'text-ttdk-text-primary' }}">
                        {{ $missingPjCount }}
                    </p>
                    <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                        {{ $missingPjCount > 0 ? 'Perlu penugasan petugas PJ' : 'Semua indikator sudah memiliki PJ' }}
                    </p>
                </article>
            </section>

            {{-- Daftar Kartu Master Dikelompokkan per Klaster ILP --}}
            <div class="flex flex-col gap-6">
                @foreach ($groupedMaster as $klasterNama => $itemsInKlaster)
                    <section x-show="visibleInKlaster(@js($klasterNama)) > 0" class="flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-2 px-1">
                            <div class="flex items-center gap-2.5">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-ttdk-md bg-ttdk-brand-subtle text-ttdk-brand-700">
                                    <i class="fa-solid fa-sitemap text-xs" aria-hidden="true"></i>
                                </span>
                                <h2 class="text-ttdk-18 leading-ttdk-heading font-bold text-ttdk-text-primary">{{ $klasterNama }}</h2>
                            </div>
                            <span class="rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-0.5 text-ttdk-12 font-semibold text-ttdk-brand-700 tabular-nums" x-text="visibleInKlaster(@js($klasterNama)) + ' indikator'">{{ $itemsInKlaster->count() }} indikator</span>
                        </div>

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            @foreach ($itemsInKlaster as $indikator)
                                @php
                                    $payload = [
                                        'id' => $indikator->id,
                                        'kode' => $indikator->kode,
                                        'nama_indikator' => $indikator->nama_indikator,
                                        'unit_id' => $indikator->unit_id,
                                        'pj_user_id' => $indikator->pj_user_id,
                                        'satuan_sasaran' => $indikator->satuan_sasaran,
                                        'definisi_operasional' => $indikator->definisi_operasional,
                                        'is_active' => $indikator->is_active,
                                        'action' => route("{$routePrefix}.master.indikator.update", $indikator),
                                    ];
                                    $searchStr = $indikator->kode . ' ' . $indikator->nama_indikator . ' ' . ($indikator->unit?->nama_unit ?? '') . ' ' . ($indikator->pjUser?->name ?? '');
                                    $pjInitial = $indikator->pjUser ? strtoupper(substr($indikator->pjUser->name, 0, 1)) : '?';
                                @endphp
                                <article
                                    x-show="matchesItem(@js((bool) $indikator->is_active), @js($indikator->pj_user_id !== null), @js($searchStr))"
                                    class="flex flex-col justify-between gap-4 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm transition-colors hover:border-ttdk-brand-700/60"
                                >
                                    <div class="space-y-3">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="inline-flex items-center rounded-ttdk-sm bg-ttdk-brand-700 px-2.5 py-0.5 font-mono text-ttdk-12 font-bold text-white tabular-nums">
                                                    {{ $indikator->kode }}
                                                </span>
                                                <span class="text-ttdk-12 font-medium text-ttdk-text-secondary">
                                                    Satuan: {{ $indikator->satuan_sasaran }}
                                                </span>
                                            </div>
                                            @if ($indikator->is_active)
                                                <span class="inline-flex items-center gap-1 rounded-ttdk-full border border-ttdk-success-200 bg-ttdk-success-100 px-2.5 py-0.5 text-ttdk-12 font-semibold text-ttdk-text-success-strong">
                                                    <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                                    <span>Aktif</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-ttdk-full border border-ttdk-stroke-divider bg-ttdk-neutral-100 px-2.5 py-0.5 text-ttdk-12 font-semibold text-ttdk-text-secondary">
                                                    <i class="fa-solid fa-circle-minus text-[10px]" aria-hidden="true"></i>
                                                    <span>Nonaktif</span>
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="text-ttdk-16 font-bold leading-snug text-ttdk-text-primary">
                                            {{ $indikator->nama_indikator }}
                                        </h3>

                                        <p class="text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                                            {{ $indikator->definisi_operasional ?: 'Belum ada definisi operasional.' }}
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ttdk-stroke-subtle pt-4">
                                        <div>
                                            @if ($indikator->pjUser)
                                                <span class="inline-flex items-center gap-2.5 text-ttdk-12">
                                                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-ttdk-full bg-ttdk-brand-subtle text-ttdk-12 font-bold text-ttdk-brand-700" aria-hidden="true">{{ $pjInitial }}</span>
                                                    <span>
                                                        <span class="block text-ttdk-12 leading-none text-ttdk-text-secondary">Penanggung Jawab</span>
                                                        <strong class="mt-0.5 block text-ttdk-14 font-semibold text-ttdk-text-primary">{{ $indikator->pjUser->name }}</strong>
                                                    </span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 rounded-ttdk-full border border-ttdk-warning-200 bg-ttdk-warning-100 px-3 py-1 text-ttdk-12 font-semibold text-ttdk-text-warning-strong">
                                                    <i class="fa-solid fa-user-clock text-[10px]" aria-hidden="true"></i>
                                                    <span>PJ Belum Ditentukan</span>
                                                </span>
                                            @endif
                                        </div>

                                        @if ($canEditMaster)
                                            <button
                                                type="button"
                                                @click="openEdit(@js($payload))"
                                                aria-label="Ubah indikator {{ $indikator->kode }}"
                                                class="spm-btn-subtle text-ttdk-12"
                                            >
                                                <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                                                <span>Ubah Indikator</span>
                                            </button>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <section x-show="totalVisibleCount === 0" x-cloak class="space-y-3 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card px-6 py-12 text-center shadow-ttdk-sm">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-ttdk-md bg-ttdk-neutral-100 text-ttdk-text-secondary">
                        <i class="fa-solid fa-magnifying-glass text-base" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">Tidak ada indikator yang cocok</h2>
                    <p class="mx-auto max-w-md text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">Coba ubah kata kunci pencarian atau pilih filter status lainnya.</p>
                    <button type="button" @click="resetFilters()" class="spm-btn-secondary text-ttdk-14">
                        Tampilkan Semua Indikator
                    </button>
                </section>
            </div>
        @endif

        {{-- Modal Ubah Indikator --}}
        @if ($canEditMaster)
            <div x-show="modalOpen" x-modal-trap="modalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="modal-edit-indikator-title" class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4">
                <div x-show="modalOpen" x-transition.opacity @click="closeEdit()" class="fixed inset-0 bg-ttdk-bg-overlay" aria-hidden="true"></div>

                <div
                    x-show="modalOpen"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-10 max-h-[92vh] w-full overflow-y-auto rounded-t-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-lg sm:max-w-xl sm:rounded-ttdk-lg"
                >
                    <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-ttdk-stroke-subtle bg-ttdk-bg-card px-5 py-4">
                        <div>
                            <h2 id="modal-edit-indikator-title" class="text-ttdk-18 leading-ttdk-heading font-bold text-ttdk-text-primary">
                                Ubah Indikator SPM (<span x-text="form.kode" class="font-mono text-ttdk-brand-700"></span>)
                            </h2>
                            <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">Atur identitas, penugasan klaster dan PJ, serta panduan operasional.</p>
                        </div>
                        <button type="button" @click="closeEdit()" aria-label="Tutup dialog ubah indikator" class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-ttdk-md text-ttdk-text-secondary transition-colors hover:bg-ttdk-bg-subtle hover:text-ttdk-text-primary">
                            <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                        </button>
                    </div>

                    <form method="POST" :action="form.action" class="space-y-5 p-5">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="indikator_id" :value="form.id">

                        <div class="space-y-4">
                            <p class="text-ttdk-12 font-bold uppercase tracking-wider text-ttdk-brand-700">1. Identitas Indikator</p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="edit_kode" class="form-label mb-1.5 block text-ttdk-14">Kode Baku</label>
                                    <input type="text" id="edit_kode" :value="form.kode" readonly disabled class="spm-input font-mono font-bold">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="edit_satuan_sasaran" class="form-label mb-1.5 block text-ttdk-14">Satuan Sasaran <span class="text-ttdk-text-error" aria-hidden="true">*</span></label>
                                    <input type="text" id="edit_satuan_sasaran" name="satuan_sasaran" x-model="form.satuan_sasaran" required maxlength="100" class="spm-input {{ $errors->has('satuan_sasaran') ? 'border-ttdk-error-600' : '' }}">
                                </div>
                            </div>
                            <div>
                                <label for="edit_nama_indikator" class="form-label mb-1.5 block text-ttdk-14">Nama Indikator <span class="text-ttdk-text-error" aria-hidden="true">*</span></label>
                                <input x-ref="namaIndikatorInput" type="text" id="edit_nama_indikator" name="nama_indikator" x-model="form.nama_indikator" required maxlength="200" class="spm-input {{ $errors->has('nama_indikator') ? 'border-ttdk-error-600' : '' }}">
                            </div>
                        </div>

                        <div class="space-y-4 border-t border-ttdk-stroke-subtle pt-4">
                            <p class="text-ttdk-12 font-bold uppercase tracking-wider text-ttdk-brand-700">2. Penugasan Klaster &amp; Petugas</p>
                            <div>
                                <label for="edit_unit_id" class="form-label mb-1.5 block text-ttdk-14">Klaster ILP Pengampu</label>
                                <select id="edit_unit_id" name="unit_id" x-model="form.unit_id" class="spm-select w-full font-normal">
                                    <option value="">Belum dipetakan ke Klaster</option>
                                    @foreach ($klasterOptions as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="edit_pj_user_id" class="form-label mb-1.5 block text-ttdk-14">Penanggung Jawab (PJ) Indikator</label>
                                <select id="edit_pj_user_id" name="pj_user_id" x-model="form.pj_user_id" class="spm-select w-full font-normal">
                                    <option value="">Belum ditentukan</option>
                                    @foreach ($pjOptions as $pjUser)
                                        <option value="{{ $pjUser->id }}">{{ $pjUser->pegawai?->nama ?? $pjUser->name }} ({{ $pjUser->role?->nama ?? $pjUser->username }})</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">Petugas yang ditunjuk otomatis mendapat akses mengisi capaian dan mengunggah bukti untuk indikator ini.</p>
                            </div>
                        </div>

                        <div class="space-y-4 border-t border-ttdk-stroke-subtle pt-4">
                            <p class="text-ttdk-12 font-bold uppercase tracking-wider text-ttdk-brand-700">3. Panduan &amp; Status Aktif</p>
                            <div>
                                <label for="edit_definisi_operasional" class="form-label mb-1.5 block text-ttdk-14">Definisi Operasional</label>
                                <textarea id="edit_definisi_operasional" name="definisi_operasional" x-model="form.definisi_operasional" rows="3" maxlength="2000" class="spm-input min-h-24"></textarea>
                            </div>
                            <fieldset>
                                <legend class="form-label mb-2 block text-ttdk-14">Status Indikator <span class="text-ttdk-text-error" aria-hidden="true">*</span></legend>
                                <div class="grid grid-cols-2 gap-3">
                                    <label class="flex min-h-11 items-center gap-2.5 rounded-ttdk-md border border-ttdk-stroke-strong px-3.5 py-2.5 transition-colors hover:border-ttdk-brand-700">
                                        <input type="radio" name="is_active" value="1" x-model="form.is_active" class="text-ttdk-brand-700 focus:ring-ttdk-brand-700">
                                        <span class="text-ttdk-14 font-semibold text-ttdk-text-primary">Aktif</span>
                                    </label>
                                    <label class="flex min-h-11 items-center gap-2.5 rounded-ttdk-md border border-ttdk-stroke-strong px-3.5 py-2.5 transition-colors hover:border-ttdk-brand-700">
                                        <input type="radio" name="is_active" value="0" x-model="form.is_active" class="text-ttdk-brand-700 focus:ring-ttdk-brand-700">
                                        <span class="text-ttdk-14 font-semibold text-ttdk-text-primary">Nonaktif</span>
                                    </label>
                                </div>
                            </fieldset>
                        </div>

                        <div class="flex flex-col-reverse gap-2.5 border-t border-ttdk-stroke-subtle pt-4 sm:flex-row sm:justify-end">
                            <button type="button" @click="closeEdit()" class="spm-btn-secondary text-ttdk-14">Batal</button>
                            <button type="submit" class="spm-btn-primary text-ttdk-14">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
