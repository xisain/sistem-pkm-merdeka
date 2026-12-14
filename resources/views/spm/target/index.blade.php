@extends('layouts.app')

@section('title', "Target Sasaran Tahunan SPM {$tahun} - PKM Merdeka")

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $targetsInitialState = $indikatorList->values()->map(function ($indikator, int $index) use ($targetsByIndikator): array {
            $existing = $targetsByIndikator->get($indikator->id);
            $rawValue = old("targets.{$index}.jumlah_sasaran", $existing?->jumlah_sasaran ?? 0);

            return [
                'jumlah_sasaran' => is_numeric($rawValue) ? max(0, (int) $rawValue) : 0,
            ];
        })->all();

        $hasCopyErrors = $errors->hasAny(['source_tahun', 'target_tahun', 'overwrite_existing']);
        $defaultSourceTahun = (int) old('source_tahun', max(2020, $tahun - 1));
        $defaultTargetTahun = (int) old('target_tahun', $tahun);
        $defaultOverwrite = filter_var(old('overwrite_existing', false), FILTER_VALIDATE_BOOLEAN);
    @endphp

    <div
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5"
        x-data="{
            targets: @js($targetsInitialState),
            copyModalOpen: @js($hasCopyErrors),
            get totalIndicators() {
                return this.targets.length;
            },
            get targetedCount() {
                return this.targets.filter((item) => Number(item.jumlah_sasaran) > 0).length;
            },
            get totalSasaran() {
                return this.targets.reduce((sum, item) => {
                    const value = Number(item.jumlah_sasaran);
                    return sum + (Number.isFinite(value) && value > 0 ? value : 0);
                }, 0);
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
        {{-- Header Halaman --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Target Sasaran Tahunan SPM
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Tetapkan proyeksi jumlah sasaran tahunan Puskesmas Merdeka (acuan 100% capaian) untuk setiap indikator SPM aktif tahun <span class="font-semibold text-ttdk-black tabular-nums">{{ $tahun }}</span>.
                </p>
            </div>

            {{-- Filter Tahun & Aksi Salin Tahun Sebelumnya --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.target.index") }}"
                    class="flex items-center gap-2"
                >
                    <label for="filter_tahun" class="text-xs font-semibold text-ttdk-neutral-700 whitespace-nowrap">
                        Tahun Sasaran
                    </label>
                    <select
                        id="filter_tahun"
                        name="tahun"
                        class="min-h-11 sm:min-h-10 px-3 py-2 text-sm font-semibold border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black tabular-nums focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                    >
                        @foreach ($yearOptions as $yearOption)
                            <option value="{{ $yearOption }}" @selected((int) $yearOption === (int) $tahun)>
                                {{ $yearOption }}
                            </option>
                        @endforeach
                    </select>
                    <button
                        type="submit"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors cursor-pointer"
                    >
                        Tampilkan
                    </button>
                </form>

                @if ($canEditTarget)
                    <button
                        type="button"
                        @click="openCopyModal()"
                        class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-sm font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                    >
                        <i class="fa-solid fa-copy text-xs shrink-0" aria-hidden="true"></i>
                        <span>Salin Target dari Tahun Sebelumnya</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- Sub-navigasi Modul SPM --}}
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'target'])

        {{-- Flash & Validation Alerts --}}
        @include('components.flash-alerts')

        @if ($indikatorList->isNotEmpty())
            {{-- Ringkasan Live Target Sasaran --}}
            <section
                aria-live="polite"
                class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-bullseye text-base" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-ttdk-neutral-600 uppercase tracking-wider">
                            Ringkasan Target Tahun {{ $tahun }}
                        </p>
                        <p class="text-sm sm:text-base font-bold text-ttdk-black mt-0.5 tabular-nums">
                            Jumlah Indikator Bertarget (&gt; 0):
                            <span class="text-ttdk-brand-700" x-text="targetedCount"></span>
                            dari
                            <span>{{ $indikatorList->count() }}</span>
                            indikator aktif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 px-3 py-1.5 text-xs font-semibold text-ttdk-neutral-700 tabular-nums">
                        <span>Total Sasaran:</span>
                        <span class="text-ttdk-black font-bold" x-text="totalSasaran.toLocaleString('id-ID')"></span>
                    </span>

                    <template x-if="targetedCount === totalIndicators">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-3 py-1 text-xs font-semibold text-ttdk-text-success-strong">
                            <i class="fa-solid fa-circle-check text-[11px]" aria-hidden="true"></i>
                            <span>Seluruh Indikator Bertarget</span>
                        </span>
                    </template>
                    <template x-if="targetedCount < totalIndicators">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-warning-100 px-3 py-1 text-xs font-semibold text-(--ttdk-text-icon-status-warning-strong)">
                            <i class="fa-solid fa-triangle-exclamation text-[11px]" aria-hidden="true"></i>
                            <span>Sebagian Target Masih Nol</span>
                        </span>
                    </template>
                </div>
            </section>
        @endif

        {{-- Form & Tabel Target Sasaran Tahunan --}}
        <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black">
                        Daftar Target Sasaran Puskesmas Merdeka ({{ $tahun }})
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Nilai sasaran bernilai 0 akan ditandai sebagai belum bertarget pada dashboard capaian hingga sasaran tahunan diisi.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                    @if (! $canEditTarget)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-semibold text-ttdk-brand-700">
                            <i class="fa-solid fa-eye text-[11px]" aria-hidden="true"></i>
                            <span>Mode Baca Saja</span>
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-3 py-1 text-xs font-semibold text-ttdk-neutral-700 tabular-nums">
                        <i class="fa-solid fa-hospital text-[11px] text-ttdk-brand-700" aria-hidden="true"></i>
                        <span>Agregat Terpusat PKM Merdeka</span>
                    </span>
                </div>
            </div>

            @if ($indikatorList->isEmpty())
                <div class="px-6 py-12 text-center max-w-lg mx-auto space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-bullseye text-lg" aria-hidden="true"></i>
                    </div>
                    <h3 class="text-base font-bold text-ttdk-black">
                        Belum ada indikator SPM aktif
                    </h3>
                    <p class="text-sm text-ttdk-neutral-600">
                        Saat ini belum tersedia indikator SPM aktif untuk penetapan target sasaran tahun {{ $tahun }}. Aktifkan indikator melalui menu Master Indikator atau jalankan seeder SpmSeeder.
                    </p>
                </div>
            @else
                @if ($canEditTarget)
                    <form method="POST" action="{{ route("{$routePrefix}.target.upsert") }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                @endif

                    <div class="md:overflow-x-auto">
                        <table class="block md:table w-full text-sm text-left">
                            <thead class="hidden md:table-header-group">
                                <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                    <th scope="col" class="px-5 py-3.5 w-28">Kode</th>
                                    <th scope="col" class="px-5 py-3.5">Nama Indikator &amp; Klaster</th>
                                    <th scope="col" class="px-5 py-3.5 w-48">Satuan Sasaran</th>
                                    <th scope="col" class="px-5 py-3.5 w-52">Jumlah Sasaran</th>
                                    <th scope="col" class="px-5 py-3.5 w-72">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="block md:table-row-group divide-y divide-ttdk-neutral-100">
                                @foreach ($indikatorList->values() as $index => $indikator)
                                    @php
                                        $existingTarget = $targetsByIndikator->get($indikator->id);
                                        $sasaranErrorKey = "targets.{$index}.jumlah_sasaran";
                                        $catatanErrorKey = "targets.{$index}.catatan";
                                    @endphp
                                    <tr class="block md:table-row p-4 md:p-0 space-y-3 md:space-y-0 hover:bg-ttdk-neutral-50 transition-colors align-top">
                                        {{-- Kode --}}
                                        <td class="block md:table-cell md:px-5 md:py-4 whitespace-nowrap">
                                            @if ($canEditTarget)
                                                <input
                                                    type="hidden"
                                                    name="targets[{{ $index }}][indikator_id]"
                                                    value="{{ $indikator->id }}"
                                                >
                                            @endif
                                            <div class="flex items-center justify-between md:block">
                                                <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-1 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                                    {{ $indikator->kode }}
                                                </span>
                                                <span class="md:hidden text-xs font-medium text-ttdk-neutral-600">
                                                    {{ $indikator->satuan_sasaran }}
                                                </span>
                                            </div>
                                        </td>

                                        {{-- Nama Indikator & Klaster --}}
                                        <td class="block md:table-cell md:px-5 md:py-4">
                                            <p class="font-semibold text-ttdk-black leading-snug">
                                                {{ $indikator->nama_indikator }}
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-600 mt-1">
                                                <i class="fa-solid fa-sitemap text-[10px] mr-1 text-ttdk-brand-700" aria-hidden="true"></i>
                                                <span>{{ $indikator->unit?->nama_unit ?? 'Belum dipetakan ke Klaster ILP' }}</span>
                                            </p>
                                        </td>

                                        {{-- Satuan Sasaran (Desktop) --}}
                                        <td class="hidden md:table-cell md:px-5 md:py-4 text-ttdk-neutral-700">
                                            {{ $indikator->satuan_sasaran }}
                                        </td>

                                        {{-- Input / Nilai Jumlah Sasaran --}}
                                        <td class="block md:table-cell md:px-5 md:py-4">
                                            @if ($canEditTarget)
                                                <label
                                                    for="target_sasaran_{{ $index }}"
                                                    class="block md:hidden text-xs font-semibold text-ttdk-neutral-700 mb-1"
                                                >
                                                    Jumlah Sasaran ({{ $indikator->satuan_sasaran }})
                                                </label>
                                                <input
                                                    id="target_sasaran_{{ $index }}"
                                                    type="number"
                                                    name="targets[{{ $index }}][jumlah_sasaran]"
                                                    x-model.number="targets[{{ $index }}].jumlah_sasaran"
                                                    value="{{ old("targets.{$index}.jumlah_sasaran", $existingTarget?->jumlah_sasaran ?? 0) }}"
                                                    min="0"
                                                    step="1"
                                                    inputmode="numeric"
                                                    required
                                                    aria-label="Jumlah sasaran {{ $indikator->kode }} {{ $indikator->nama_indikator }}"
                                                    class="w-full min-h-11 px-3.5 py-2 text-sm font-semibold border rounded-xl bg-white text-ttdk-black tabular-nums focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has($sasaranErrorKey) ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                                                >
                                                @error($sasaranErrorKey)
                                                    <p role="alert" class="mt-1 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                        <span>{{ $message }}</span>
                                                    </p>
                                                @enderror
                                            @else
                                                <p class="block md:hidden text-xs font-semibold text-ttdk-neutral-600 mb-0.5">
                                                    Jumlah Sasaran ({{ $indikator->satuan_sasaran }})
                                                </p>
                                                <p class="text-sm font-bold text-ttdk-black tabular-nums">
                                                    {{ number_format((int) ($existingTarget?->jumlah_sasaran ?? 0), 0, ',', '.') }}
                                                </p>
                                            @endif
                                        </td>

                                        {{-- Input / Nilai Catatan --}}
                                        <td class="block md:table-cell md:px-5 md:py-4">
                                            @if ($canEditTarget)
                                                <label
                                                    for="target_catatan_{{ $index }}"
                                                    class="block md:hidden text-xs font-semibold text-ttdk-neutral-700 mb-1"
                                                >
                                                    Catatan Sasaran
                                                </label>
                                                <input
                                                    id="target_catatan_{{ $index }}"
                                                    type="text"
                                                    name="targets[{{ $index }}][catatan]"
                                                    value="{{ old("targets.{$index}.catatan", $existingTarget?->catatan ?? '') }}"
                                                    maxlength="1000"
                                                    placeholder="Sumber estimasi / catatan (opsional)"
                                                    aria-label="Catatan sasaran {{ $indikator->kode }}"
                                                    class="w-full min-h-11 px-3.5 py-2 text-sm border rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has($catatanErrorKey) ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                                                >
                                                @error($catatanErrorKey)
                                                    <p role="alert" class="mt-1 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                        <span>{{ $message }}</span>
                                                    </p>
                                                @enderror
                                            @else
                                                <p class="block md:hidden text-xs font-semibold text-ttdk-neutral-600 mb-0.5">
                                                    Catatan Sasaran
                                                </p>
                                                <p class="text-sm text-ttdk-neutral-700">
                                                    {{ $existingTarget?->catatan ?: '—' }}
                                                </p>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Sticky Footer Action Bar --}}
                    <div class="px-4 sm:px-6 py-4 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        @if ($canEditTarget)
                            <p class="text-xs text-ttdk-neutral-600">
                                Pastikan angka proyeksi sasaran sesuai data penduduk wilayah kerja Puskesmas Merdeka tahun <span class="font-semibold text-ttdk-black tabular-nums">{{ $tahun }}</span>.
                            </p>
                            <button
                                type="submit"
                                class="w-full sm:w-auto min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                            >
                                <i class="fa-solid fa-floppy-disk text-xs shrink-0" aria-hidden="true"></i>
                                <span>Simpan Target Tahunan {{ $tahun }}</span>
                            </button>
                        @else
                            <p class="text-xs text-ttdk-neutral-600">
                                Penetapan dan perubahan target sasaran tahunan hanya dapat dilakukan oleh Kepala Puskesmas, Kepala TU, atau Administrator.
                            </p>
                        @endif
                    </div>
                @if ($canEditTarget)
                    </form>
                @endif
            @endif
        </section>

        {{-- Modal Konfirmasi Salin Target dari Tahun Sebelumnya --}}
        @if ($canEditTarget)
        <div
            x-show="copyModalOpen"
            x-modal-trap="copyModalOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-copy-target-title"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
        >
            <div
                x-show="copyModalOpen"
                x-transition.opacity
                @click="closeCopyModal()"
                class="fixed inset-0 bg-ttdk-black/40"
                aria-hidden="true"
            ></div>

            <div
                x-show="copyModalOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative z-10 w-full sm:max-w-lg bg-white border border-ttdk-neutral-100 rounded-t-2xl sm:rounded-2xl shadow-ttdk-lg max-h-[92vh] overflow-y-auto"
            >
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-center justify-between gap-3 sticky top-0 bg-white">
                    <div>
                        <h2 id="modal-copy-target-title" class="text-base font-bold text-ttdk-black">
                            Salin Target dari Tahun Sebelumnya
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Salin angka sasaran dan catatan dari tahun acuan ke tahun tujuan yang dipilih.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeCopyModal()"
                        aria-label="Tutup dialog salin target tahunan"
                        class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-600 hover:bg-ttdk-neutral-50 hover:text-ttdk-black transition-colors cursor-pointer shrink-0"
                    >
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>

                <form
                    method="POST"
                    action="{{ route("{$routePrefix}.target.copy") }}"
                    class="p-5 space-y-4"
                >
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="copy_source_tahun" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tahun Sumber <span class="text-ttdk-error-600" aria-hidden="true">*</span>
                            </label>
                            <input
                                x-ref="sourceTahunInput"
                                id="copy_source_tahun"
                                type="number"
                                name="source_tahun"
                                value="{{ $defaultSourceTahun }}"
                                min="2020"
                                max="2100"
                                step="1"
                                inputmode="numeric"
                                required
                                class="w-full min-h-11 px-3.5 py-2.5 text-sm font-semibold border rounded-xl bg-white text-ttdk-black tabular-nums focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('source_tahun') ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                            >
                            @error('source_tahun')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="copy_target_tahun" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Tahun Tujuan <span class="text-ttdk-error-600" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="copy_target_tahun"
                                type="number"
                                name="target_tahun"
                                value="{{ $defaultTargetTahun }}"
                                min="2020"
                                max="2100"
                                step="1"
                                inputmode="numeric"
                                required
                                class="w-full min-h-11 px-3.5 py-2.5 text-sm font-semibold border rounded-xl bg-white text-ttdk-black tabular-nums focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('target_tahun') ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                            >
                            @error('target_tahun')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-3.5">
                        <input type="hidden" name="overwrite_existing" value="0">
                        <label for="copy_overwrite_existing" class="min-h-11 flex items-start gap-3 cursor-pointer">
                            <input
                                id="copy_overwrite_existing"
                                type="checkbox"
                                name="overwrite_existing"
                                value="1"
                                @checked($defaultOverwrite)
                                class="mt-1 w-4 h-4 rounded border-ttdk-neutral-300 text-ttdk-brand-700 focus:ring-ttdk-brand-600 shrink-0"
                            >
                            <span class="text-sm">
                                <span class="font-semibold text-ttdk-black block">
                                    Timpa target sasaran yang sudah ada
                                </span>
                                <span class="text-xs text-ttdk-neutral-600 block mt-0.5">
                                    Jika tidak dicentang, sistem hanya mengisi indikator di tahun tujuan yang belum memiliki target tersimpan.
                                </span>
                            </span>
                        </label>
                        @error('overwrite_existing')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-600 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-ttdk-neutral-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                        <button
                            type="button"
                            @click="closeCopyModal()"
                            class="min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                        >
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
