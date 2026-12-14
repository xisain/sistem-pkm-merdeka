@extends('layouts.app')

@section('title', 'Master 12 Indikator SPM - PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $activeCount = $indikatorList->where('is_active', true)->count();
        $totalCount = $indikatorList->count();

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
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5"
        x-data="{
            modalOpen: @js($reopenIndikator !== null),
            form: @js($initialForm),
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
        {{-- Header Halaman --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Master 12 Indikator SPM
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Kelola metadata indikator Standar Pelayanan Minimal (Permenkes RI No. 6 Tahun 2024), pemetaan Klaster ILP, dan status aktif pelaporan Puskesmas Merdeka.
                </p>
            </div>

            @if ($totalCount > 0)
                <div class="inline-flex items-center gap-2 self-start md:self-auto rounded-xl bg-white border border-ttdk-neutral-100 px-3.5 py-2 text-xs font-semibold text-ttdk-neutral-700 shadow-ttdk-sm">
                    <i class="fa-solid fa-layer-group text-ttdk-brand-700" aria-hidden="true"></i>
                    <span class="tabular-nums">{{ $activeCount }} dari {{ $totalCount }} indikator aktif</span>
                </div>
            @endif
        </div>

        {{-- Sub-navigasi Modul SPM --}}
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'master'])

        {{-- Flash & Validation Alerts --}}
        @include('components.flash-alerts')

        {{-- Kartu Daftar 12 Indikator --}}
        <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black">
                        Daftar Indikator Layanan Dasar SPM
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Kode baku indikator (SPM-01 s.d. SPM-12) dikunci sistem agar integritas referensi nasional tetap terjaga.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                    @if (! $canEditMaster)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-3 py-1 text-xs font-semibold text-ttdk-neutral-700">
                            <i class="fa-solid fa-eye text-[11px]" aria-hidden="true"></i>
                            <span>Mode Baca Saja</span>
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-semibold text-ttdk-brand-700">
                        <i class="fa-solid fa-lock text-[11px]" aria-hidden="true"></i>
                        <span>Kode Baku Terkunci</span>
                    </span>
                </div>
            </div>

            @if ($indikatorList->isEmpty())
                <div class="px-6 py-12 text-center max-w-lg mx-auto space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-clipboard-list text-lg" aria-hidden="true"></i>
                    </div>
                    <h3 class="text-base font-bold text-ttdk-black">
                        Belum ada data indikator SPM
                    </h3>
                    <p class="text-sm text-ttdk-neutral-600">
                        Daftar 12 indikator SPM Bidang Kesehatan Puskesmas Merdeka belum dimuat ke basis data. Jalankan seeder SpmSeeder atau hubungi administrator sistem untuk menginisialisasi data baku.
                    </p>
                </div>
            @else
                {{-- Tabel Desktop --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                <th scope="col" class="px-5 py-3.5 w-28">Kode</th>
                                <th scope="col" class="px-5 py-3.5">Nama Indikator &amp; Definisi Operasional</th>
                                <th scope="col" class="px-5 py-3.5 w-52">Klaster ILP</th>
                                <th scope="col" class="px-5 py-3.5 w-48">Penanggung Jawab (PJ)</th>
                                <th scope="col" class="px-5 py-3.5 w-44">Satuan Sasaran</th>
                                <th scope="col" class="px-5 py-3.5 w-32">Status</th>
                                @if ($canEditMaster)
                                    <th scope="col" class="px-5 py-3.5 w-32 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ttdk-neutral-100">
                            @foreach ($indikatorList as $indikator)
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
                                @endphp
                                <tr class="hover:bg-ttdk-neutral-50 transition-colors align-top">
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-ttdk-brand-subtle px-2.5 py-1 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                            {{ $indikator->kode }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-ttdk-black">
                                            {{ $indikator->nama_indikator }}
                                        </p>
                                        <p class="text-xs text-ttdk-neutral-600 mt-1 leading-relaxed">
                                            {{ $indikator->definisi_operasional ?: 'Belum ada definisi operasional.' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 text-ttdk-neutral-700">
                                        @if ($indikator->unit)
                                            <span class="font-medium text-ttdk-neutral-800">{{ $indikator->unit->nama_unit }}</span>
                                        @else
                                            <span class="text-xs italic text-ttdk-neutral-600">Belum dipetakan</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-ttdk-neutral-700">
                                        @if ($indikator->pjUser)
                                            <span class="inline-flex items-center gap-1.5 font-semibold text-ttdk-black">
                                                <i class="fa-solid fa-user-check text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                                                <span>{{ $indikator->pjUser->name }}</span>
                                            </span>
                                        @else
                                            <span class="text-xs italic text-ttdk-neutral-600">Belum ditentukan</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-ttdk-neutral-700">
                                        {{ $indikator->satuan_sasaran }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        @if ($indikator->is_active)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 py-1 text-xs font-semibold text-ttdk-text-success-strong">
                                                <i class="fa-solid fa-circle-check text-[11px]" aria-hidden="true"></i>
                                                <span>Aktif</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-2.5 py-1 text-xs font-semibold text-ttdk-neutral-700">
                                                <i class="fa-solid fa-circle-minus text-[11px]" aria-hidden="true"></i>
                                                <span>Nonaktif</span>
                                            </span>
                                        @endif
                                    </td>
                                    @if ($canEditMaster)
                                        <td class="px-5 py-4 text-right whitespace-nowrap">
                                            <button
                                                type="button"
                                                @click="openEdit(@js($payload))"
                                                aria-label="Ubah indikator {{ $indikator->kode }}"
                                                class="min-h-10 px-3.5 py-2 inline-flex items-center justify-center gap-1.5 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                                            >
                                                <i class="fa-solid fa-pen-to-square text-[11px]" aria-hidden="true"></i>
                                                <span>Ubah</span>
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Daftar Kartu Mobile (< md) --}}
                <div class="md:hidden divide-y divide-ttdk-neutral-100">
                    @foreach ($indikatorList as $indikator)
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
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-1 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                    {{ $indikator->kode }}
                                </span>

                                @if ($indikator->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 py-1 text-xs font-semibold text-ttdk-text-success-strong">
                                        <i class="fa-solid fa-circle-check text-[11px]" aria-hidden="true"></i>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-2.5 py-1 text-xs font-semibold text-ttdk-neutral-700">
                                        <i class="fa-solid fa-circle-minus text-[11px]" aria-hidden="true"></i>
                                        <span>Nonaktif</span>
                                    </span>
                                @endif
                            </div>

                            <div>
                                <h3 class="text-sm font-bold text-ttdk-black">
                                    {{ $indikator->nama_indikator }}
                                </h3>
                                <p class="text-xs text-ttdk-neutral-600 mt-1 leading-relaxed">
                                    {{ $indikator->definisi_operasional ?: 'Belum ada definisi operasional.' }}
                                </p>
                            </div>

                            <dl class="grid grid-cols-1 gap-2 text-xs bg-ttdk-neutral-50 rounded-xl p-3">
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-ttdk-neutral-600">Klaster ILP</dt>
                                    <dd class="font-semibold text-ttdk-neutral-800 text-right">
                                        {{ $indikator->unit?->nama_unit ?? 'Belum dipetakan' }}
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-ttdk-neutral-600">Penanggung Jawab</dt>
                                    <dd class="font-semibold text-ttdk-neutral-800 text-right">
                                        {{ $indikator->pjUser?->name ?? 'Belum ditentukan' }}
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-ttdk-neutral-600">Satuan Sasaran</dt>
                                    <dd class="font-semibold text-ttdk-neutral-800 text-right">
                                        {{ $indikator->satuan_sasaran }}
                                    </dd>
                                </div>
                            </dl>

                            @if ($canEditMaster)
                                <button
                                    type="button"
                                    @click="openEdit(@js($payload))"
                                    aria-label="Ubah indikator {{ $indikator->kode }}"
                                    class="w-full min-h-11 px-4 py-2.5 inline-flex items-center justify-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors cursor-pointer"
                                >
                                    <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                                    <span>Ubah Indikator</span>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Modal Ubah Indikator --}}
        @if ($canEditMaster)
        <div
            x-show="modalOpen"
            x-modal-trap="modalOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-edit-indikator-title"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
        >
            <div
                x-show="modalOpen"
                x-transition.opacity
                @click="closeEdit()"
                class="fixed inset-0 bg-ttdk-black/40"
                aria-hidden="true"
            ></div>

            <div
                x-show="modalOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative z-10 w-full sm:max-w-xl bg-white border border-ttdk-neutral-100 rounded-t-2xl sm:rounded-2xl shadow-ttdk-lg max-h-[92vh] overflow-y-auto"
            >
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-center justify-between gap-3 sticky top-0 bg-white">
                    <div>
                        <h2 id="modal-edit-indikator-title" class="text-base font-bold text-ttdk-black">
                            Ubah Indikator SPM (<span x-text="form.kode" class="font-mono text-ttdk-brand-700"></span>)
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Sesuaikan nama tampilan, klaster ILP pengampu, satuan sasaran, atau status aktif.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeEdit()"
                        aria-label="Tutup dialog ubah indikator"
                        class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-600 hover:bg-ttdk-neutral-50 hover:text-ttdk-black transition-colors cursor-pointer shrink-0"
                    >
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>

                <form
                    method="POST"
                    :action="form.action"
                    class="p-5 space-y-4"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="indikator_id" :value="form.id">

                    <div>
                        <label for="edit_kode" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Kode Baku Indikator
                        </label>
                        <div class="relative">
                            <input
                                type="text"
                                id="edit_kode"
                                :value="form.kode"
                                readonly
                                disabled
                                class="w-full min-h-11 px-3.5 py-2.5 text-sm font-mono font-semibold border border-ttdk-neutral-200 rounded-xl bg-ttdk-neutral-50 text-ttdk-neutral-600 cursor-not-allowed"
                            >
                            <span class="absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-600" aria-hidden="true">
                                <i class="fa-solid fa-lock text-xs"></i>
                            </span>
                        </div>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Kode standar Permenkes RI No. 6 Tahun 2024 tidak dapat diubah.
                        </p>
                    </div>

                    <div>
                        <label for="edit_nama_indikator" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Nama Indikator <span class="text-ttdk-error-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            x-ref="namaIndikatorInput"
                            type="text"
                            id="edit_nama_indikator"
                            name="nama_indikator"
                            x-model="form.nama_indikator"
                            required
                            maxlength="200"
                            class="w-full min-h-11 px-3.5 py-2.5 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('nama_indikator') ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                        >
                        @error('nama_indikator')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit_unit_id" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Klaster ILP Pengampu
                        </label>
                        <select
                            id="edit_unit_id"
                            name="unit_id"
                            x-model="form.unit_id"
                            class="w-full min-h-11 px-3.5 py-2.5 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('unit_id') ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                        >
                            <option value="">-- Belum Dipetakan ke Klaster --</option>
                            @foreach ($klasterOptions as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>
                            @endforeach
                        </select>
                        @error('unit_id')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit_pj_user_id" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Penanggung Jawab (PJ) Indikator
                        </label>
                        <select
                            id="edit_pj_user_id"
                            name="pj_user_id"
                            x-model="form.pj_user_id"
                            class="w-full min-h-11 px-3.5 py-2.5 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('pj_user_id') ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                        >
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach ($pjOptions as $pjUser)
                                <option value="{{ $pjUser->id }}">
                                    {{ $pjUser->pegawai?->nama ?? $pjUser->name }} ({{ $pjUser->role?->nama ?? $pjUser->username }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Petugas yang ditunjuk dapat mengisi capaian dan mengunggah bukti bulanan khusus untuk indikator ini.
                        </p>
                        @error('pj_user_id')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit_satuan_sasaran" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Satuan Sasaran <span class="text-ttdk-error-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="text"
                            id="edit_satuan_sasaran"
                            name="satuan_sasaran"
                            x-model="form.satuan_sasaran"
                            required
                            maxlength="100"
                            class="w-full min-h-11 px-3.5 py-2.5 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('satuan_sasaran') ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                        >
                        @error('satuan_sasaran')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit_definisi_operasional" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Definisi Operasional
                        </label>
                        <textarea
                            id="edit_definisi_operasional"
                            name="definisi_operasional"
                            x-model="form.definisi_operasional"
                            rows="3"
                            maxlength="2000"
                            placeholder="Ringkasan definisi operasional dan kriteria layanan sesuai standar..."
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('definisi_operasional') ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                        ></textarea>
                        @error('definisi_operasional')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <fieldset>
                        <legend class="block text-sm font-semibold text-ttdk-neutral-800 mb-2">
                            Status Indikator <span class="text-ttdk-error-600" aria-hidden="true">*</span>
                        </legend>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="min-h-11 px-3.5 py-2.5 rounded-xl border border-ttdk-neutral-200 flex items-center gap-2.5 cursor-pointer hover:border-ttdk-brand-600 transition-colors">
                                <input
                                    type="radio"
                                    name="is_active"
                                    value="1"
                                    x-model="form.is_active"
                                    class="text-ttdk-brand-700 focus:ring-ttdk-brand-600"
                                >
                                <span class="text-sm font-semibold text-ttdk-neutral-800">Aktif</span>
                            </label>
                            <label class="min-h-11 px-3.5 py-2.5 rounded-xl border border-ttdk-neutral-200 flex items-center gap-2.5 cursor-pointer hover:border-ttdk-brand-600 transition-colors">
                                <input
                                    type="radio"
                                    name="is_active"
                                    value="0"
                                    x-model="form.is_active"
                                    class="text-ttdk-brand-700 focus:ring-ttdk-brand-600"
                                >
                                <span class="text-sm font-semibold text-ttdk-neutral-800">Nonaktif</span>
                            </label>
                        </div>
                        @error('is_active')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </fieldset>

                    <div class="pt-3 border-t border-ttdk-neutral-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                        <button
                            type="button"
                            @click="closeEdit()"
                            class="min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                        >
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
@endsection
