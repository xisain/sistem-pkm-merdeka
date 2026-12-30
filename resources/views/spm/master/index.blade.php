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
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-6"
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

        {{-- Header Master Indikator --}}
        <header class="spm-surface p-5 sm:p-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-0.5 text-xs font-bold text-ttdk-brand-800">
                            <i class="fa-solid fa-lock text-[10px]" aria-hidden="true"></i>
                            <span>Kode Baku Permenkes Terkunci</span>
                        </span>
                        @if (! $canEditMaster)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-3 py-0.5 text-xs font-bold text-ttdk-neutral-700">
                                <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i>
                                <span>Mode Baca Saja</span>
                            </span>
                        @endif
                    </div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-ttdk-black tracking-tight">
                        Master 12 Indikator SPM
                    </h1>
                    <p class="text-sm text-ttdk-neutral-600 max-w-2xl">
                        Atur Klaster ILP pengampu, Penanggung Jawab (PJ), satuan sasaran, dan panduan operasional tiap indikator Puskesmas Merdeka.
                    </p>
                </div>

                @if ($totalCount > 0)
                    <div class="grid grid-cols-3 gap-2.5 tabular-nums shrink-0">
                        <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 px-3.5 py-2.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-neutral-600">Aktif</p>
                            <p class="text-xl font-extrabold text-ttdk-black mt-0.5">{{ $activeCount }}/{{ $totalCount }}</p>
                        </div>
                        <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 px-3.5 py-2.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-neutral-600">Ada PJ</p>
                            <p class="text-xl font-extrabold text-ttdk-success-700 mt-0.5">{{ $totalCount - $missingPjCount }}</p>
                        </div>
                        <div class="rounded-xl {{ $missingPjCount > 0 ? 'bg-ttdk-warning-50 border border-ttdk-warning-200 text-ttdk-warning-700' : 'bg-ttdk-neutral-50 border border-ttdk-neutral-200 text-ttdk-black' }} px-3.5 py-2.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider {{ $missingPjCount > 0 ? 'text-ttdk-warning-700' : 'text-ttdk-neutral-600' }}">Tanpa PJ</p>
                            <p class="text-xl font-extrabold mt-0.5">{{ $missingPjCount }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </header>

        @include('components.flash-alerts')

        @if ($indikatorList->isEmpty())
            <section class="spm-surface px-6 py-14 text-center">
                <div class="max-w-lg mx-auto space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-clipboard-list text-xl" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-base font-bold text-ttdk-black">Belum ada data indikator SPM</h2>
                    <p class="text-sm text-ttdk-neutral-600">
                        Daftar 12 indikator SPM Bidang Kesehatan Puskesmas Merdeka belum dimuat ke basis data. Hubungi administrator sistem untuk inisialisasi.
                    </p>
                </div>
            </section>
        @else
            {{-- Filter & Pencarian --}}
            <section class="spm-surface px-4 sm:px-5 py-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="relative flex-1 max-w-sm">
                    <label for="master_search_input" class="sr-only">Cari indikator master SPM</label>
                    <i class="fa-solid fa-magnifying-glass text-xs text-ttdk-neutral-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                    <input id="master_search_input" type="search" x-model="searchQuery" placeholder="Cari indikator, klaster, atau nama PJ..." class="spm-input pl-9 py-2 text-sm">
                </div>

                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Saring daftar indikator master">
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
                            :class="quickFilter === @js($pill['key']) ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                            class="min-h-11 px-3.5 py-1.5 rounded-xl border text-xs font-bold transition-colors tabular-nums"
                        >
                            {{ $pill['label'] }}
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- Daftar Kartu Master Dikelompokkan per Klaster ILP --}}
            <div class="space-y-5">
                @foreach ($groupedMaster as $klasterNama => $itemsInKlaster)
                    <section x-show="visibleInKlaster(@js($klasterNama)) > 0" class="space-y-3">
                        <div class="flex items-center justify-between gap-2 px-1">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-800 inline-flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-sitemap text-xs" aria-hidden="true"></i>
                                </span>
                                <h2 class="text-base font-bold text-ttdk-black">{{ $klasterNama }}</h2>
                            </div>
                            <span class="text-xs font-bold text-ttdk-brand-700 tabular-nums" x-text="visibleInKlaster(@js($klasterNama)) + ' indikator'">{{ $itemsInKlaster->count() }} indikator</span>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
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
                                    class="spm-surface p-5 flex flex-col justify-between gap-4 hover:border-ttdk-brand-700/60 transition-colors"
                                >
                                    <div class="space-y-3">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="inline-flex items-center rounded-lg bg-ttdk-brand-700 px-2.5 py-0.5 font-mono text-xs font-bold text-white tabular-nums">
                                                    {{ $indikator->kode }}
                                                </span>
                                                <span class="text-xs font-semibold text-ttdk-neutral-600">
                                                    Satuan: {{ $indikator->satuan_sasaran }}
                                                </span>
                                            </div>
                                            @if ($indikator->is_active)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-success-100 px-2.5 py-0.5 text-xs font-bold text-ttdk-success-700">
                                                    <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                                    <span>Aktif</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-neutral-100 px-2.5 py-0.5 text-xs font-bold text-ttdk-neutral-700">
                                                    <i class="fa-solid fa-circle-minus text-[10px]" aria-hidden="true"></i>
                                                    <span>Nonaktif</span>
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="text-base font-bold text-ttdk-black leading-snug">
                                            {{ $indikator->nama_indikator }}
                                        </h3>

                                        <p class="text-xs sm:text-sm text-ttdk-neutral-700 leading-relaxed">
                                            {{ $indikator->definisi_operasional ?: 'Belum ada definisi operasional.' }}
                                        </p>
                                    </div>

                                    <div class="pt-3.5 border-t border-ttdk-neutral-100 flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            @if ($indikator->pjUser)
                                                <span class="inline-flex items-center gap-2 text-xs">
                                                    <span class="w-7 h-7 rounded-full bg-ttdk-brand-subtle text-ttdk-brand-800 font-bold text-xs inline-flex items-center justify-center shrink-0" aria-hidden="true">{{ $pjInitial }}</span>
                                                    <span>
                                                        <span class="block text-[11px] text-ttdk-neutral-600 leading-none">Penanggung Jawab</span>
                                                        <strong class="text-ttdk-black font-bold">{{ $indikator->pjUser->name }}</strong>
                                                    </span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-warning-100 px-3 py-1 text-xs font-bold text-ttdk-warning-700">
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
                                                class="spm-btn-subtle text-xs"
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

                <section x-show="totalVisibleCount === 0" x-cloak class="spm-surface px-6 py-12 text-center space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-ttdk-neutral-100 text-ttdk-neutral-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-magnifying-glass text-base" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-base font-bold text-ttdk-black">Tidak ada indikator yang cocok</h2>
                    <p class="text-sm text-ttdk-neutral-600 max-w-md mx-auto">Coba ubah kata kunci pencarian atau pilih filter status lainnya.</p>
                    <button type="button" @click="resetFilters()" class="spm-btn-secondary text-sm">
                        Tampilkan Semua Indikator
                    </button>
                </section>
            </div>
        @endif

        {{-- Modal Ubah Indikator --}}
        @if ($canEditMaster)
            <div x-show="modalOpen" x-modal-trap="modalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="modal-edit-indikator-title" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
                <div x-show="modalOpen" x-transition.opacity @click="closeEdit()" class="fixed inset-0 bg-ttdk-black/45" aria-hidden="true"></div>

                <div
                    x-show="modalOpen"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-10 w-full sm:max-w-xl bg-white border border-ttdk-neutral-200 rounded-t-2xl sm:rounded-2xl shadow-ttdk-lg max-h-[92vh] overflow-y-auto"
                >
                    <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-center justify-between gap-3 sticky top-0 bg-white z-10">
                        <div>
                            <h2 id="modal-edit-indikator-title" class="text-base font-bold text-ttdk-black">
                                Ubah Indikator SPM (<span x-text="form.kode" class="font-mono text-ttdk-brand-700"></span>)
                            </h2>
                            <p class="text-xs text-ttdk-neutral-600 mt-0.5">Atur identitas, penugasan klaster dan PJ, serta panduan operasional.</p>
                        </div>
                        <button type="button" @click="closeEdit()" aria-label="Tutup dialog ubah indikator" class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 hover:text-ttdk-black shrink-0">
                            <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                        </button>
                    </div>

                    <form method="POST" :action="form.action" class="p-5 space-y-5">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="indikator_id" :value="form.id">

                        <div class="space-y-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-700">1. Identitas Indikator</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label for="edit_kode" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">Kode Baku</label>
                                    <input type="text" id="edit_kode" :value="form.kode" readonly disabled class="spm-input font-mono font-bold">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="edit_satuan_sasaran" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">Satuan Sasaran <span class="text-ttdk-error-600" aria-hidden="true">*</span></label>
                                    <input type="text" id="edit_satuan_sasaran" name="satuan_sasaran" x-model="form.satuan_sasaran" required maxlength="100" class="spm-input {{ $errors->has('satuan_sasaran') ? 'border-ttdk-error-600' : '' }}">
                                </div>
                            </div>
                            <div>
                                <label for="edit_nama_indikator" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">Nama Indikator <span class="text-ttdk-error-600" aria-hidden="true">*</span></label>
                                <input x-ref="namaIndikatorInput" type="text" id="edit_nama_indikator" name="nama_indikator" x-model="form.nama_indikator" required maxlength="200" class="spm-input {{ $errors->has('nama_indikator') ? 'border-ttdk-error-600' : '' }}">
                            </div>
                        </div>

                        <div class="space-y-4 pt-4 border-t border-ttdk-neutral-100">
                            <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-700">2. Penugasan Klaster &amp; Petugas</p>
                            <div>
                                <label for="edit_unit_id" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">Klaster ILP Pengampu</label>
                                <select id="edit_unit_id" name="unit_id" x-model="form.unit_id" class="spm-select w-full font-normal">
                                    <option value="">Belum dipetakan ke Klaster</option>
                                    @foreach ($klasterOptions as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="edit_pj_user_id" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">Penanggung Jawab (PJ) Indikator</label>
                                <select id="edit_pj_user_id" name="pj_user_id" x-model="form.pj_user_id" class="spm-select w-full font-normal">
                                    <option value="">Belum ditentukan</option>
                                    @foreach ($pjOptions as $pjUser)
                                        <option value="{{ $pjUser->id }}">{{ $pjUser->pegawai?->nama ?? $pjUser->name }} ({{ $pjUser->role?->nama ?? $pjUser->username }})</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-ttdk-neutral-600 mt-1">Petugas yang ditunjuk otomatis mendapat akses mengisi capaian dan mengunggah bukti untuk indikator ini.</p>
                            </div>
                        </div>

                        <div class="space-y-4 pt-4 border-t border-ttdk-neutral-100">
                            <p class="text-xs font-bold uppercase tracking-wider text-ttdk-brand-700">3. Panduan &amp; Status Aktif</p>
                            <div>
                                <label for="edit_definisi_operasional" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">Definisi Operasional</label>
                                <textarea id="edit_definisi_operasional" name="definisi_operasional" x-model="form.definisi_operasional" rows="3" maxlength="2000" class="spm-input min-h-24"></textarea>
                            </div>
                            <fieldset>
                                <legend class="block text-sm font-semibold text-ttdk-neutral-800 mb-2">Status Indikator <span class="text-ttdk-error-600" aria-hidden="true">*</span></legend>
                                <div class="grid grid-cols-2 gap-3">
                                    <label class="min-h-11 px-3.5 py-2.5 rounded-xl border border-ttdk-stroke-strong flex items-center gap-2.5 hover:border-ttdk-brand-700">
                                        <input type="radio" name="is_active" value="1" x-model="form.is_active" class="text-ttdk-brand-700 focus:ring-ttdk-brand-700">
                                        <span class="text-sm font-semibold text-ttdk-neutral-800">Aktif</span>
                                    </label>
                                    <label class="min-h-11 px-3.5 py-2.5 rounded-xl border border-ttdk-stroke-strong flex items-center gap-2.5 hover:border-ttdk-brand-700">
                                        <input type="radio" name="is_active" value="0" x-model="form.is_active" class="text-ttdk-brand-700 focus:ring-ttdk-brand-700">
                                        <span class="text-sm font-semibold text-ttdk-neutral-800">Nonaktif</span>
                                    </label>
                                </div>
                            </fieldset>
                        </div>

                        <div class="pt-4 border-t border-ttdk-neutral-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                            <button type="button" @click="closeEdit()" class="spm-btn-secondary text-sm">Batal</button>
                            <button type="submit" class="spm-btn-primary text-sm">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
