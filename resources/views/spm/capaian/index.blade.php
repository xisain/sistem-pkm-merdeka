@extends('layouts.app')

@section('title', "Input Capaian Bulanan SPM {$monthOptions[$bulan]} {$tahun} - PKM Merdeka")

@section('content')
    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $initialStep = 1;
        if (! empty($requestedStep) && $requestedStep >= 1 && $requestedStep <= 4) {
            $initialStep = (int) $requestedStep;
        } elseif ($errors->has('items') || $errors->has('items.*')) {
            $initialStep = 2;
        } elseif ($errors->has('files') || $errors->has('files.*') || $errors->has('keterangan')) {
            $initialStep = 3;
        } elseif ($errors->has('catatan_kunci')) {
            $initialStep = 4;
        }

        $totalIndikator = $indikatorList->count();
        $terisiCount = $indikatorList->filter(fn ($ind) => $capaianByIndikator->has($ind->id))->count();
        $denganBuktiCount = $indikatorList
            ->filter(function ($ind) use ($capaianByIndikator) {
                $cap = $capaianByIndikator->get($ind->id);

                return $cap && $cap->bukti && $cap->bukti->count() > 0;
            })
            ->count();

        $namaBulanAktif = $monthOptions[$bulan] ?? (string) $bulan;
        $initialViewMode = in_array($defaultViewMode ?? 'guided', ['guided', 'table'], true)
            ? $defaultViewMode
            : 'guided';

        $wizardItemsMeta = $indikatorList->values()->map(function ($ind, int $idx) use ($capaianByIndikator, $targetsByIndikator, $ytdSebelumnyaByIndikator): array {
            $capaian = $capaianByIndikator->get($ind->id);
            $rawJumlah = old("items.{$idx}.jumlah_dilayani", $capaian?->jumlah_dilayani ?? 0);

            return [
                'jumlah' => is_numeric($rawJumlah) ? max(0, (int) $rawJumlah) : 0,
                'target' => max(0, (int) ($targetsByIndikator->get($ind->id) ?? 0)),
                'ytdPrev' => max(0, (int) ($ytdSebelumnyaByIndikator->get($ind->id) ?? 0)),
            ];
        })->all();

        $stepsMeta = [
            1 => ['label' => 'Periode', 'desc' => 'Pilih bulan & status'],
            2 => ['label' => 'Capaian', 'desc' => 'Isi realisasi'],
            3 => ['label' => 'Bukti', 'desc' => 'Unggah berkas'],
            4 => ['label' => 'Review', 'desc' => $canLockPeriode ? 'Rekap & kunci' : 'Rekap akhir'],
        ];
    @endphp

    <div
        id="spm-capaian-wizard"
        class="flex flex-col gap-6 px-2 py-4 pb-24 font-sans text-ttdk-text-primary sm:px-4 sm:pb-8"
        x-data="{
            activeStep: {{ $initialStep }},
            viewMode: {{ Js::from($initialViewMode) }},
            activeIndikatorIdx: 0,
            selectedBuktiIdx: 0,
            proporsional: {{ (float) $targetProporsionalPersen }},
            items: {{ Js::from($wizardItemsMeta) }},
            goToStep(step) {
                const target = Number(step);
                if (target < 1 || target > 4) return;
                this.activeStep = target;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },
            prevIndikator() {
                if (this.activeIndikatorIdx > 0) this.activeIndikatorIdx--;
            },
            nextIndikator() {
                if (this.activeIndikatorIdx < this.items.length - 1) this.activeIndikatorIdx++;
            },
            sanitizeJumlah(idx) {
                const raw = parseInt(this.items[idx]?.jumlah, 10);
                return Number.isFinite(raw) && raw > 0 ? raw : 0;
            },
            ytdTotal(idx) {
                const item = this.items[idx];
                if (!item) return 0;
                return item.ytdPrev + this.sanitizeJumlah(idx);
            },
            persenYtd(idx) {
                const item = this.items[idx];
                if (!item || item.target <= 0) return null;
                return (this.ytdTotal(idx) / item.target) * 100;
            },
            progressWidth(idx) {
                const p = this.persenYtd(idx);
                if (p === null) return 0;
                return Math.min(100, Math.max(0, p));
            },
            statusTone(idx) {
                const p = this.persenYtd(idx);
                if (p === null) return 'neutral';
                if (p >= this.proporsional) return 'success';
                if (p >= this.proporsional * 0.8) return 'warning';
                return 'error';
            },
            statusText(idx) {
                const tone = this.statusTone(idx);
                if (tone === 'neutral') return 'Target tahunan belum ditetapkan';
                if (tone === 'success') return 'Memenuhi target proporsional';
                if (tone === 'warning') return 'Mendekati target proporsional';
                return 'Di bawah target proporsional';
            },
            formatInt(val) {
                return new Intl.NumberFormat('id-ID').format(Number(val || 0));
            },
            formatPercent(val) {
                if (val === null || val === undefined) return '—';
                return new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(Number(val)) + '%';
            }
        }"
    >
        {{-- Navigasi Modul SPM --}}
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'capaian'])

        {{-- Flash Alerts --}}
        @include('components.flash-alerts')

        {{-- Header Ringkas (SATUSEHAT Card Surface) --}}
        <header class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-ttdk-24 leading-ttdk-heading font-extrabold tracking-tight text-ttdk-text-primary">
                            Input Capaian SPM
                        </h1>
                        <span
                            class="inline-flex items-center rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1 text-ttdk-12 font-semibold text-ttdk-brand-700 tabular-nums">
                            {{ $namaBulanAktif }} {{ $tahun }}
                        </span>
                    </div>
                    <p class="mt-1 text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                        Target proporsional s.d. {{ $namaBulanAktif }}:
                        <strong class="font-bold text-ttdk-brand-700 tabular-nums">{{ number_format($targetProporsionalPersen, 2, ',', '.') }}%</strong>
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    @if ($isLocked)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-ttdk-full border border-ttdk-warning-200 bg-ttdk-warning-100 px-3 py-1.5 text-ttdk-12 font-semibold text-ttdk-text-warning-strong">
                            <i class="fa-solid fa-lock text-[10px]" aria-hidden="true"></i>
                            <span>Periode Terkunci</span>
                        </span>
                    @else
                        <span
                            class="inline-flex items-center gap-1.5 rounded-ttdk-full border border-ttdk-success-200 bg-ttdk-success-100 px-3 py-1.5 text-ttdk-12 font-semibold text-ttdk-text-success-strong">
                            <i class="fa-solid fa-lock-open text-[10px]" aria-hidden="true"></i>
                            <span>Periode Terbuka</span>
                        </span>
                    @endif
                </div>
            </div>

            {{-- Stepper Navigation (Alpine.js) --}}
            <nav aria-label="Tahapan Input Capaian" class="mt-5 border-t border-ttdk-stroke-subtle pt-4">
                <ol class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($stepsMeta as $stepNum => $meta)
                        <li>
                            <button
                                type="button"
                                @click="goToStep({{ $stepNum }})"
                                :aria-current="activeStep === {{ $stepNum }} ? 'step' : false"
                                :class="activeStep === {{ $stepNum }}
                                    ? 'border-ttdk-brand-700 bg-ttdk-brand-subtle text-ttdk-brand-800'
                                    : 'border-ttdk-stroke-subtle bg-ttdk-bg-card text-ttdk-text-secondary hover:border-ttdk-brand-300 hover:bg-ttdk-neutral-50'"
                                class="flex min-h-11 w-full items-center gap-2.5 rounded-ttdk-md border px-3 py-2.5 text-left transition-colors"
                            >
                                <span
                                    :class="activeStep === {{ $stepNum }}
                                        ? 'bg-ttdk-brand-700 text-white'
                                        : (activeStep > {{ $stepNum }}
                                            ? 'bg-ttdk-success-500 text-white'
                                            : 'bg-ttdk-neutral-100 text-ttdk-text-secondary')"
                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-ttdk-full text-ttdk-12 font-bold tabular-nums transition-colors"
                                >
                                    <template x-if="activeStep > {{ $stepNum }}">
                                        <i class="fa-solid fa-check text-[10px]" aria-hidden="true"></i>
                                    </template>
                                    <template x-if="activeStep <= {{ $stepNum }}">
                                        <span>{{ $stepNum }}</span>
                                    </template>
                                </span>
                                <span class="min-w-0">
                                    <span
                                        :class="activeStep === {{ $stepNum }} ? 'text-ttdk-brand-800' : 'text-ttdk-text-primary'"
                                        class="block truncate text-ttdk-14 font-semibold leading-tight"
                                    >
                                        {{ $meta['label'] }}
                                    </span>
                                    <span class="hidden truncate text-ttdk-12 text-ttdk-text-secondary md:block">
                                        {{ $meta['desc'] }}
                                    </span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ol>
            </nav>
        </header>

        {{-- Banner Peringatan Kunci Periode --}}
        @if ($isLocked)
            <section role="status"
                class="flex items-start gap-3 rounded-ttdk-lg border border-ttdk-stroke-warning bg-ttdk-warning-100 p-ttdk-md shadow-ttdk-sm">
                <i class="fa-solid fa-lock mt-0.5 text-base text-ttdk-text-warning-strong" aria-hidden="true"></i>
                <div class="space-y-1">
                    <p class="text-ttdk-14 font-bold text-ttdk-text-warning-strong">
                        Periode {{ $namaBulanAktif }} {{ $tahun }} sedang dikunci (mode baca saja).
                    </p>
                    <p class="text-ttdk-12 text-ttdk-neutral-800">
                        Dikunci oleh <strong class="font-semibold">{{ $periode?->pengunci?->name ?? 'Pengelola' }}</strong>
                        @if ($periode?->dikunci_pada)
                            pada {{ Carbon::parse($periode->dikunci_pada)->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB
                        @endif
                        @if (! empty($periode?->catatan_kunci))
                            &mdash; Catatan: "{{ $periode->catatan_kunci }}"
                        @endif
                    </p>
                </div>
            </section>
        @endif

        {{-- =================================================================
             STEP 1: PILIH PERIODE & RINGKASAN STATUS
        ================================================================== --}}
        <section x-show="activeStep === 1" x-cloak class="space-y-5">
            <div class="space-y-6 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
                <div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                        1. Tentukan Periode Pelaporan
                    </h2>
                    <p class="mt-1 text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                        Pilih bulan dan tahun untuk memuat target tahunan, akumulasi YTD, serta realisasi capaian bulan tersebut.
                    </p>
                </div>

                <form method="GET" action="{{ route("{$routePrefix}.capaian.index") }}"
                    class="grid grid-cols-1 items-end gap-4 sm:grid-cols-3">
                    <input type="hidden" name="step" value="1">
                    <div>
                        <label for="filter_bulan" class="form-label mb-1.5 block">Bulan</label>
                        <select id="filter_bulan" name="bulan" class="spm-select w-full">
                            @foreach ($monthOptions as $mVal => $mLabel)
                                <option value="{{ $mVal }}" @selected((int) $bulan === (int) $mVal)>
                                    {{ $mLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter_tahun" class="form-label mb-1.5 block">Tahun</label>
                        <select id="filter_tahun" name="tahun" class="spm-select w-full tabular-nums">
                            @foreach ($yearOptions as $yVal)
                                <option value="{{ $yVal }}" @selected((int) $tahun === (int) $yVal)>
                                    {{ $yVal }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="spm-btn-primary w-full">
                            <i class="fa-solid fa-rotate text-xs" aria-hidden="true"></i>
                            <span>Muat Periode</span>
                        </button>
                    </div>
                </form>

                {{-- Ringkasan Kesiapan Data --}}
                <div class="grid grid-cols-2 gap-3 border-t border-ttdk-stroke-subtle pt-5 sm:grid-cols-4">
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-ttdk-md">
                        <p class="text-ttdk-12 text-ttdk-text-secondary">Indikator Anda</p>
                        <p class="mt-1 text-ttdk-24 font-extrabold text-ttdk-text-primary tabular-nums">{{ $totalIndikator }}</p>
                    </div>
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-ttdk-md">
                        <p class="text-ttdk-12 text-ttdk-text-secondary">Sudah Diisi</p>
                        <p class="mt-1 text-ttdk-24 font-extrabold text-ttdk-brand-700 tabular-nums">
                            {{ $terisiCount }}<span class="text-ttdk-14 font-semibold text-ttdk-text-disabled">/{{ $totalIndikator }}</span>
                        </p>
                    </div>
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-ttdk-md">
                        <p class="text-ttdk-12 text-ttdk-text-secondary">Punya Bukti</p>
                        <p class="mt-1 text-ttdk-24 font-extrabold text-ttdk-text-success-strong tabular-nums">
                            {{ $denganBuktiCount }}<span class="text-ttdk-14 font-semibold text-ttdk-text-disabled">/{{ $totalIndikator }}</span>
                        </p>
                    </div>
                    <div class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-ttdk-md">
                        <p class="text-ttdk-12 text-ttdk-text-secondary">Target Proporsional</p>
                        <p class="mt-1 text-ttdk-24 font-extrabold text-ttdk-text-primary tabular-nums">
                            {{ number_format($targetProporsionalPersen, 1, ',', '.') }}%
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="button" @click="goToStep(2)" class="spm-btn-primary">
                    <span>Lanjut ke Input Capaian</span>
                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </button>
            </div>
        </section>

        {{-- =================================================================
             STEP 2: INPUT CAPAIAN BULANAN (MODE FOKUS / SEMUA)
        ================================================================== --}}
        <section x-show="activeStep === 2" x-cloak class="space-y-4">
            @if ($indikatorList->isEmpty())
                <div class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-8 text-center shadow-ttdk-sm">
                    @if ($canFillAllIndikators)
                        <p class="text-ttdk-14 font-semibold text-ttdk-text-primary">
                            Belum ada indikator SPM aktif
                        </p>
                        <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                            Aktifkan atau tambahkan indikator melalui menu Master Indikator terlebih dahulu.
                        </p>
                    @else
                        <p class="text-ttdk-14 font-semibold text-ttdk-text-primary">
                            Belum ada indikator SPM yang ditugaskan kepada Anda
                        </p>
                        <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                            Hubungi admin jika Anda seharusnya memiliki akses pengisian indikator.
                        </p>
                    @endif
                </div>
            @else
                {{-- Toolbar Step 2 --}}
                <div class="flex flex-col gap-3 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                            2. Input Realisasi Bulan {{ $namaBulanAktif }} {{ $tahun }}
                        </h2>
                        <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">
                            Akumulasi YTD dihitung otomatis dari realisasi Jan&ndash;{{ $bulan > 1 ? ($monthOptions[$bulan - 1] ?? '') : 'Sebelumnya' }} + input bulan ini.
                        </p>
                    </div>

                    {{-- Switcher Mode Fokus vs Semua --}}
                    <div class="inline-flex self-start rounded-ttdk-md bg-ttdk-neutral-50 p-1 ring-1 ring-ttdk-stroke-subtle sm:self-auto" role="group" aria-label="Mode tampilan form">
                        <button
                            type="button"
                            @click="viewMode = 'guided'"
                            :aria-pressed="(viewMode === 'guided').toString()"
                            :class="viewMode === 'guided' ? 'bg-ttdk-brand-700 text-white shadow-ttdk-sm' : 'text-ttdk-text-secondary hover:text-ttdk-text-primary'"
                            class="min-h-10 rounded-ttdk-sm px-3.5 py-2 text-ttdk-12 font-semibold transition-colors"
                        >
                            Mode Fokus (1/1)
                        </button>
                        <button
                            type="button"
                            @click="viewMode = 'table'"
                            :aria-pressed="(viewMode === 'table').toString()"
                            :class="viewMode === 'table' ? 'bg-ttdk-brand-700 text-white shadow-ttdk-sm' : 'text-ttdk-text-secondary hover:text-ttdk-text-primary'"
                            class="min-h-10 rounded-ttdk-sm px-3.5 py-2 text-ttdk-12 font-semibold transition-colors"
                        >
                            Tampilkan Semua
                        </button>
                    </div>
                </div>

                {{-- Navigator Khusus Mode Fokus --}}
                <div
                    x-show="viewMode === 'guided'"
                    x-cloak
                    class="space-y-3 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm"
                >
                    <div class="flex items-center justify-between gap-2">
                        <button
                            type="button"
                            @click="prevIndikator()"
                            :disabled="activeIndikatorIdx === 0"
                            class="spm-btn-secondary min-h-10 px-3 py-1.5 text-ttdk-12 disabled:opacity-40"
                        >
                            <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i>
                            <span>Sebelumnya</span>
                        </button>
                        <span class="text-ttdk-12 font-semibold text-ttdk-text-secondary tabular-nums"
                            x-text="`Indikator ${activeIndikatorIdx + 1} dari ${items.length}`"></span>
                        <button
                            type="button"
                            @click="nextIndikator()"
                            :disabled="activeIndikatorIdx >= items.length - 1"
                            class="spm-btn-secondary min-h-10 px-3 py-1.5 text-ttdk-12 disabled:opacity-40"
                        >
                            <span>Berikutnya</span>
                            <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                        </button>
                    </div>

                    <label for="guided-select" class="sr-only">Pilih indikator aktif</label>
                    <select id="guided-select" x-model.number="activeIndikatorIdx" class="spm-select w-full">
                        @foreach ($indikatorList as $idx => $ind)
                            <option value="{{ $idx }}">
                                {{ $ind->kode }} &mdash; {{ Str::limit($ind->nama_indikator, 75) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Form Batch Upsert Capaian --}}
                <form id="form-upsert-capaian" method="POST" action="{{ route("{$routePrefix}.capaian.upsert") }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <input type="hidden" name="bulan" value="{{ $bulan }}">

                    <div class="space-y-4">
                        @foreach ($indikatorList as $idx => $ind)
                            @php
                                $capaian = $capaianByIndikator->get($ind->id);
                                $targetTahunan = (int) ($targetsByIndikator->get($ind->id) ?? 0);
                                $ytdSebelumnya = (int) ($ytdSebelumnyaByIndikator->get($ind->id) ?? 0);

                                $valKendala = old("items.{$idx}.kendala", $capaian?->kendala ?? '');
                                $valRtl = old("items.{$idx}.rencana_tindak_lanjut", $capaian?->rencana_tindak_lanjut ?? '');
                                $hasNotes = trim((string) $valKendala) !== ''
                                    || trim((string) $valRtl) !== ''
                                    || $errors->has("items.{$idx}.kendala")
                                    || $errors->has("items.{$idx}.rencana_tindak_lanjut");
                            @endphp

                            <article
                                x-show="viewMode === 'table' || activeIndikatorIdx === {{ $idx }}"
                                class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg"
                            >
                                <input type="hidden" name="items[{{ $idx }}][indikator_id]" value="{{ $ind->id }}">

                                {{-- Baris Atas: Identitas Indikator + Badge Status Real-Time --}}
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span
                                                class="inline-flex items-center rounded-ttdk-xs border border-ttdk-brand-200 bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-ttdk-12 font-bold text-ttdk-brand-800">
                                                {{ $ind->kode }}
                                            </span>
                                            @if ($ind->unit?->nama_unit)
                                                <span class="text-ttdk-12 text-ttdk-text-secondary">{{ $ind->unit->nama_unit }}</span>
                                            @endif
                                            @if ($ind->pjUser?->name)
                                                <span class="text-ttdk-12 text-ttdk-text-disabled">&middot; PJ: {{ $ind->pjUser->name }}</span>
                                            @endif
                                        </div>
                                        <h3 class="text-ttdk-16 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                                            {{ $ind->nama_indikator }}
                                        </h3>
                                    </div>

                                    <div class="shrink-0">
                                        <span
                                            :class="{
                                                'border-ttdk-success-200 bg-ttdk-success-100 text-ttdk-text-success-strong': statusTone({{ $idx }}) === 'success',
                                                'border-ttdk-warning-200 bg-ttdk-warning-100 text-ttdk-text-warning-strong': statusTone({{ $idx }}) === 'warning',
                                                'border-ttdk-error-200 bg-ttdk-error-100 text-ttdk-text-error-strong': statusTone({{ $idx }}) === 'error',
                                                'border-ttdk-stroke-subtle bg-ttdk-neutral-50 text-ttdk-text-secondary': statusTone({{ $idx }}) === 'neutral'
                                            }"
                                            class="inline-flex items-center rounded-ttdk-full border px-3 py-1 text-ttdk-12 font-bold tabular-nums"
                                            x-text="formatPercent(persenYtd({{ $idx }}))"
                                        ></span>
                                    </div>
                                </div>

                                {{-- Definisi Operasional --}}
                                @if (! empty($ind->definisi_operasional))
                                    <details class="group mt-3">
                                        <summary
                                            class="inline-flex cursor-pointer list-none items-center gap-1.5 text-ttdk-12 font-semibold text-ttdk-brand-700 hover:text-ttdk-brand-800">
                                            <span>Lihat definisi operasional</span>
                                            <i class="fa-solid fa-chevron-down text-[10px] transition-transform group-open:rotate-180" aria-hidden="true"></i>
                                        </summary>
                                        <p class="mt-2 rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-3 text-ttdk-12 leading-ttdk-body text-ttdk-neutral-700">
                                            {{ $ind->definisi_operasional }}
                                        </p>
                                    </details>
                                @endif

                                {{-- Grid Input & Kalkulasi Real-Time --}}
                                <div class="mt-4 grid grid-cols-1 items-center gap-4 md:grid-cols-12">
                                    <div class="md:col-span-5">
                                        <label for="jumlah_{{ $idx }}" class="form-label mb-1.5 block">
                                            Jumlah Dilayani ({{ $namaBulanAktif }})
                                        </label>
                                        <div class="relative flex items-center">
                                            <input
                                                id="jumlah_{{ $idx }}"
                                                type="number"
                                                min="0"
                                                step="1"
                                                inputmode="numeric"
                                                name="items[{{ $idx }}][jumlah_dilayani]"
                                                x-model.number="items[{{ $idx }}].jumlah"
                                                @disabled($isLocked)
                                                required
                                                class="spm-input pr-24 font-bold tabular-nums"
                                            >
                                            <span
                                                class="pointer-events-none absolute right-3.5 max-w-[5.5rem] truncate text-ttdk-12 font-medium text-ttdk-text-secondary">
                                                {{ $ind->satuan_sasaran ?? 'orang' }}
                                            </span>
                                        </div>
                                        @error("items.{$idx}.jumlah_dilayani")
                                            <p class="mt-1 text-ttdk-12 text-ttdk-text-error">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    {{-- Ringkasan YTD & Progress Bar --}}
                                    <div class="space-y-2.5 rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-4 md:col-span-7">
                                        <div class="grid grid-cols-3 gap-2 text-ttdk-12 tabular-nums">
                                            <div>
                                                <span class="block text-ttdk-text-secondary">YTD Sblm</span>
                                                <span class="font-semibold text-ttdk-text-primary">{{ number_format($ytdSebelumnya, 0, ',', '.') }}</span>
                                            </div>
                                            <div>
                                                <span class="block text-ttdk-text-secondary">Total YTD</span>
                                                <span class="font-bold text-ttdk-brand-700" x-text="formatInt(ytdTotal({{ $idx }}))"></span>
                                            </div>
                                            <div>
                                                <span class="block text-ttdk-text-secondary">Target {{ $tahun }}</span>
                                                <span class="font-semibold text-ttdk-text-primary">{{ $targetTahunan > 0 ? number_format($targetTahunan, 0, ',', '.') : '—' }}</span>
                                            </div>
                                        </div>

                                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-ttdk-neutral-200">
                                            <div
                                                class="h-full rounded-full transition-all duration-300"
                                                :class="{
                                                    'bg-ttdk-success-500': statusTone({{ $idx }}) === 'success',
                                                    'bg-ttdk-warning-500': statusTone({{ $idx }}) === 'warning',
                                                    'bg-ttdk-error-500': statusTone({{ $idx }}) === 'error',
                                                    'bg-ttdk-neutral-300': statusTone({{ $idx }}) === 'neutral'
                                                }"
                                                :style="`width: ${progressWidth({{ $idx }})}%`"
                                            ></div>
                                        </div>

                                        <div class="flex flex-wrap items-center justify-between gap-2 text-ttdk-12 text-ttdk-text-secondary">
                                            <span x-text="statusText({{ $idx }})"></span>
                                            <span class="tabular-nums">Patokan {{ $namaBulanAktif }}: {{ number_format($targetProporsionalPersen, 1, ',', '.') }}%</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Kendala & RTL --}}
                                <details class="mt-4 border-t border-ttdk-stroke-subtle pt-3" {{ $hasNotes ? 'open' : '' }}>
                                    <summary
                                        class="flex cursor-pointer list-none items-center justify-between text-ttdk-12 font-semibold text-ttdk-text-secondary hover:text-ttdk-text-primary">
                                        <span>Kendala &amp; Rencana Tindak Lanjut (Opsional)</span>
                                        <span class="font-normal text-ttdk-text-disabled">
                                            {{ $hasNotes ? 'Terisi' : 'Klik untuk mengisi' }}
                                        </span>
                                    </summary>

                                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="kendala_{{ $idx }}" class="form-label mb-1 block text-ttdk-12">
                                                Kendala / Hambatan
                                            </label>
                                            <textarea
                                                id="kendala_{{ $idx }}"
                                                name="items[{{ $idx }}][kendala]"
                                                rows="2"
                                                maxlength="2000"
                                                @disabled($isLocked)
                                                placeholder="Tuliskan kendala pelaksanaan bulan ini (jika ada)..."
                                                class="spm-input min-h-20"
                                            >{{ $valKendala }}</textarea>
                                            @error("items.{$idx}.kendala")
                                                <p class="mt-1 text-ttdk-12 text-ttdk-text-error">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="rtl_{{ $idx }}" class="form-label mb-1 block text-ttdk-12">
                                                Rencana Tindak Lanjut (RTL)
                                            </label>
                                            <textarea
                                                id="rtl_{{ $idx }}"
                                                name="items[{{ $idx }}][rencana_tindak_lanjut]"
                                                rows="2"
                                                maxlength="2000"
                                                @disabled($isLocked)
                                                placeholder="Tuliskan langkah perbaikan bulan berikutnya..."
                                                class="spm-input min-h-20"
                                            >{{ $valRtl }}</textarea>
                                            @error("items.{$idx}.rencana_tindak_lanjut")
                                                <p class="mt-1 text-ttdk-12 text-ttdk-text-error">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </details>
                            </article>
                        @endforeach
                    </div>

                    {{-- Action Bar Step 2 (Sticky di Mobile) --}}
                    <div
                        class="fixed inset-x-0 bottom-0 z-30 border-t border-ttdk-stroke-subtle bg-ttdk-bg-card/95 px-4 py-3 shadow-ttdk-top backdrop-blur sm:static sm:border-0 sm:bg-transparent sm:p-0 sm:shadow-none">
                        <div class="flex items-center justify-between gap-2">
                            <button type="button" @click="goToStep(1)" class="spm-btn-secondary">
                                <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                                <span>Periode</span>
                            </button>

                            <div class="flex items-center gap-2">
                                @if (! $isLocked)
                                    <button type="submit" class="spm-btn-primary">
                                        <i class="fa-solid fa-check text-xs" aria-hidden="true"></i>
                                        <span>Simpan Capaian</span>
                                    </button>
                                @endif

                                <button type="button" @click="goToStep(3)" class="spm-btn-subtle">
                                    <span>Bukti</span>
                                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            @endif
        </section>

        {{-- =================================================================
             STEP 3: UNGGAH & KELOLA BUKTI DUKUNG
        ================================================================== --}}
        <section x-show="activeStep === 3" x-cloak class="space-y-4">
            @if ($indikatorList->isEmpty())
                <div class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-8 text-center shadow-ttdk-sm">
                    <p class="text-ttdk-14 text-ttdk-text-secondary">Tidak ada indikator yang tersedia.</p>
                </div>
            @else
                <div class="space-y-4 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
                    <div>
                        <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                            3. Bukti Dukung ({{ $namaBulanAktif }} {{ $tahun }})
                        </h2>
                        <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                            Pilih indikator di bawah untuk melihat atau mengunggah berkas (PDF, Excel, CSV, JPG/PNG, maks. 5 MB/file).
                        </p>
                    </div>

                    <div>
                        <label for="bukti-indikator-select" class="form-label mb-1.5 block">Pilih Indikator</label>
                        <select id="bukti-indikator-select" x-model.number="selectedBuktiIdx" class="spm-select w-full">
                            @foreach ($indikatorList as $idx => $ind)
                                @php
                                    $jmlBukti = $capaianByIndikator->get($ind->id)?->bukti?->count() ?? 0;
                                @endphp
                                <option value="{{ $idx }}">
                                    [{{ $ind->kode }}] {{ Str::limit($ind->nama_indikator, 65) }} ({{ $jmlBukti }} berkas)
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @foreach ($indikatorList as $idx => $ind)
                    @php
                        $capaian = $capaianByIndikator->get($ind->id);
                        $buktiList = $capaian?->bukti ?? collect();
                    @endphp

                    <div
                        x-show="selectedBuktiIdx === {{ $idx }}"
                        x-cloak
                        class="space-y-5 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg"
                    >
                        <div class="border-b border-ttdk-stroke-subtle pb-3">
                            <span
                                class="inline-flex items-center rounded-ttdk-xs border border-ttdk-brand-200 bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-ttdk-12 font-bold text-ttdk-brand-800">
                                {{ $ind->kode }}
                            </span>
                            <h3 class="mt-2 text-ttdk-16 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                                {{ $ind->nama_indikator }}
                            </h3>
                        </div>

                        @if (! $isLocked)
                            <form
                                method="POST"
                                action="{{ route("{$routePrefix}.capaian.bukti.store", ['indikator' => $ind->id]) }}"
                                enctype="multipart/form-data"
                                class="space-y-4 rounded-ttdk-md border border-dashed border-ttdk-stroke-strong bg-ttdk-neutral-50/70 p-4"
                            >
                                @csrf
                                <input type="hidden" name="tahun" value="{{ $tahun }}">
                                <input type="hidden" name="bulan" value="{{ $bulan }}">

                                <div>
                                    <label for="files_{{ $idx }}" class="form-label mb-1.5 block">
                                        Pilih Berkas (Maks. 10 file, @5 MB)
                                    </label>
                                    <input
                                        id="files_{{ $idx }}"
                                        type="file"
                                        name="files[]"
                                        multiple
                                        required
                                        accept=".pdf,.xlsx,.xls,.csv,.jpg,.jpeg,.png"
                                        class="block w-full text-ttdk-12 text-ttdk-text-secondary file:mr-3 file:min-h-10 file:rounded-ttdk-sm file:border-0 file:bg-ttdk-brand-700 file:px-4 file:py-2 file:text-ttdk-12 file:font-semibold file:text-white hover:file:bg-ttdk-brand-800"
                                    >
                                    @error('files')
                                        <p class="mt-1 text-ttdk-12 text-ttdk-text-error">{{ $message }}</p>
                                    @enderror
                                    @error('files.*')
                                        <p class="mt-1 text-ttdk-12 text-ttdk-text-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                    <div class="flex-1">
                                        <label for="ket_{{ $idx }}" class="form-label mb-1 block text-ttdk-12">
                                            Keterangan Berkas (Opsional)
                                        </label>
                                        <input
                                            id="ket_{{ $idx }}"
                                            type="text"
                                            name="keterangan"
                                            maxlength="255"
                                            placeholder="Contoh: Rekap register layanan bulan {{ $namaBulanAktif }}"
                                            class="spm-input"
                                        >
                                    </div>
                                    <button type="submit" class="spm-btn-primary shrink-0">
                                        <i class="fa-solid fa-cloud-arrow-up text-xs" aria-hidden="true"></i>
                                        <span>Unggah Bukti</span>
                                    </button>
                                </div>
                            </form>
                        @endif

                        {{-- Daftar Berkas Terunggah --}}
                        <div class="space-y-2.5">
                            <h4 class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                                Berkas Terunggah ({{ $buktiList->count() }})
                            </h4>

                            @if ($buktiList->isEmpty())
                                <p class="rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-neutral-50 p-4 text-center text-ttdk-12 text-ttdk-text-secondary">
                                    Belum ada berkas bukti untuk indikator ini pada {{ $namaBulanAktif }} {{ $tahun }}.
                                </p>
                            @else
                                <ul class="divide-y divide-ttdk-stroke-subtle rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-bg-card">
                                    @foreach ($buktiList as $bukti)
                                        <li class="flex flex-col justify-between gap-3 p-3.5 sm:flex-row sm:items-center">
                                            <div class="min-w-0 space-y-0.5">
                                                <p class="truncate text-ttdk-14 font-semibold text-ttdk-text-primary">
                                                    {{ $bukti->nama_file_asli }}
                                                </p>
                                                <p class="text-ttdk-12 text-ttdk-text-secondary">
                                                    {{ $bukti->formattedSize() }}
                                                    @if ($bukti->pengunggah?->name)
                                                        &middot; {{ $bukti->pengunggah->name }}
                                                    @endif
                                                    @if ($bukti->created_at)
                                                        &middot; {{ $bukti->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB
                                                    @endif
                                                </p>
                                                @if (! empty($bukti->keterangan))
                                                    <p class="text-ttdk-12 italic text-ttdk-neutral-700">"{{ $bukti->keterangan }}"</p>
                                                @endif
                                            </div>

                                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                                @if ($canDownloadBukti && $bukti->isPreviewable())
                                                    <a href="{{ route("{$routePrefix}.capaian.bukti.preview", $bukti) }}"
                                                        target="_blank" rel="noopener"
                                                        class="spm-btn-secondary min-h-9 px-3 py-1.5 text-ttdk-12">
                                                        Preview
                                                    </a>
                                                @endif

                                                @if ($canDownloadBukti)
                                                    <a href="{{ route("{$routePrefix}.capaian.bukti.download", $bukti) }}"
                                                        class="spm-btn-subtle min-h-9 px-3 py-1.5 text-ttdk-12">
                                                        Unduh
                                                    </a>
                                                @endif

                                                @if (! $isLocked)
                                                    <form method="POST"
                                                        action="{{ route("{$routePrefix}.capaian.bukti.destroy", $bukti) }}"
                                                        onsubmit="return confirm('Hapus berkas {{ addslashes($bukti->nama_file_asli) }}?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                            class="min-h-9 rounded-ttdk-sm border border-ttdk-error-200 bg-ttdk-error-100 px-3 py-1.5 text-ttdk-12 font-semibold text-ttdk-text-error-strong transition-colors hover:bg-ttdk-error-200">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="flex items-center justify-between gap-2">
                    <button type="button" @click="goToStep(2)" class="spm-btn-secondary">
                        <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                        <span>Input Capaian</span>
                    </button>
                    <button type="button" @click="goToStep(4)" class="spm-btn-primary">
                        <span>Review &amp; {{ $canLockPeriode ? 'Kunci' : 'Selesai' }}</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </button>
                </div>
            @endif
        </section>

        {{-- =================================================================
             STEP 4: REVIEW REKAP & KUNCI / BUKA KUNCI PERIODE
        ================================================================== --}}
        <section x-show="activeStep === 4" x-cloak class="space-y-5">
            <div class="space-y-4 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
                <div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                        4. Rekap Capaian {{ $namaBulanAktif }} {{ $tahun }}
                    </h2>
                    <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                        Pastikan seluruh realisasi dan berkas bukti sudah tersimpan sebelum mengakhiri pelaporan.
                    </p>
                </div>

                @if ($indikatorList->isEmpty())
                    <p class="text-ttdk-14 text-ttdk-text-secondary">Tidak ada data indikator.</p>
                @else
                    {{-- Tampilan Kartu (Mobile) --}}
                    <div class="space-y-2.5 md:hidden">
                        @foreach ($indikatorList as $ind)
                            @php
                                $cap = $capaianByIndikator->get($ind->id);
                                $target = (int) ($targetsByIndikator->get($ind->id) ?? 0);
                                $ytdPrev = (int) ($ytdSebelumnyaByIndikator->get($ind->id) ?? 0);
                                $bulanIni = (int) ($cap?->jumlah_dilayani ?? 0);
                                $ytdTotal = $ytdPrev + $bulanIni;
                                $persen = $target > 0 ? round(($ytdTotal / $target) * 100, 2) : null;
                                $jmlBukti = $cap?->bukti?->count() ?? 0;
                                $tercapai = $persen !== null && $persen >= $targetProporsionalPersen;
                            @endphp
                            <div class="space-y-2 rounded-ttdk-md border border-ttdk-stroke-subtle bg-ttdk-bg-card p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="font-mono text-ttdk-12 font-bold text-ttdk-brand-700">{{ $ind->kode }}</span>
                                        <p class="text-ttdk-14 font-semibold text-ttdk-text-primary">{{ $ind->nama_indikator }}</p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded-ttdk-full border px-2.5 py-0.5 text-ttdk-12 font-semibold tabular-nums {{ $persen === null ? 'border-ttdk-stroke-subtle bg-ttdk-neutral-50 text-ttdk-text-secondary' : ($tercapai ? 'border-ttdk-success-200 bg-ttdk-success-100 text-ttdk-text-success-strong' : 'border-ttdk-warning-200 bg-ttdk-warning-100 text-ttdk-text-warning-strong') }}">
                                        {{ $persen !== null ? number_format($persen, 1, ',', '.') . '%' : '—' }}
                                    </span>
                                </div>
                                <div class="grid grid-cols-3 gap-2 border-t border-ttdk-stroke-subtle pt-2 text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                                    <div>Bulan Ini: <strong class="text-ttdk-text-primary">{{ number_format($bulanIni, 0, ',', '.') }}</strong></div>
                                    <div>YTD/Target: <strong class="text-ttdk-text-primary">{{ number_format($ytdTotal, 0, ',', '.') }}/{{ $target > 0 ? number_format($target, 0, ',', '.') : '—' }}</strong></div>
                                    <div>Bukti: <strong class="text-ttdk-text-primary">{{ $jmlBukti }} file</strong></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Tampilan Tabel Ringkas (Desktop) --}}
                    <div class="hidden overflow-x-auto md:block">
                        <table class="min-w-full divide-y divide-ttdk-stroke-subtle text-ttdk-14">
                            <thead class="bg-ttdk-neutral-50 text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                                <tr>
                                    <th class="px-3.5 py-3 text-left">Indikator</th>
                                    <th class="px-3.5 py-3 text-right">Bulan Ini</th>
                                    <th class="px-3.5 py-3 text-right">Total YTD</th>
                                    <th class="px-3.5 py-3 text-right">Target</th>
                                    <th class="px-3.5 py-3 text-right">Capaian</th>
                                    <th class="px-3.5 py-3 text-center">Bukti</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ttdk-stroke-subtle">
                                @foreach ($indikatorList as $ind)
                                    @php
                                        $cap = $capaianByIndikator->get($ind->id);
                                        $target = (int) ($targetsByIndikator->get($ind->id) ?? 0);
                                        $ytdPrev = (int) ($ytdSebelumnyaByIndikator->get($ind->id) ?? 0);
                                        $bulanIni = (int) ($cap?->jumlah_dilayani ?? 0);
                                        $ytdTotal = $ytdPrev + $bulanIni;
                                        $persen = $target > 0 ? round(($ytdTotal / $target) * 100, 2) : null;
                                        $jmlBukti = $cap?->bukti?->count() ?? 0;
                                        $tercapai = $persen !== null && $persen >= $targetProporsionalPersen;
                                    @endphp
                                    <tr class="transition-colors hover:bg-ttdk-brand-subtle/30">
                                        <td class="px-3.5 py-3">
                                            <span class="font-mono font-bold text-ttdk-brand-700">{{ $ind->kode }}</span>
                                            <span class="text-ttdk-text-primary">&mdash; {{ Str::limit($ind->nama_indikator, 55) }}</span>
                                        </td>
                                        <td class="px-3.5 py-3 text-right font-medium text-ttdk-text-primary tabular-nums">
                                            {{ number_format($bulanIni, 0, ',', '.') }}
                                        </td>
                                        <td class="px-3.5 py-3 text-right font-bold text-ttdk-text-primary tabular-nums">
                                            {{ number_format($ytdTotal, 0, ',', '.') }}
                                        </td>
                                        <td class="px-3.5 py-3 text-right text-ttdk-text-secondary tabular-nums">
                                            {{ $target > 0 ? number_format($target, 0, ',', '.') : '—' }}
                                        </td>
                                        <td class="px-3.5 py-3 text-right">
                                            <span
                                                class="inline-flex rounded-ttdk-full border px-2.5 py-0.5 text-ttdk-12 font-semibold tabular-nums {{ $persen === null ? 'border-ttdk-stroke-subtle bg-ttdk-neutral-50 text-ttdk-text-secondary' : ($tercapai ? 'border-ttdk-success-200 bg-ttdk-success-100 text-ttdk-text-success-strong' : 'border-ttdk-warning-200 bg-ttdk-warning-100 text-ttdk-text-warning-strong') }}">
                                                {{ $persen !== null ? number_format($persen, 2, ',', '.') . '%' : '—' }}
                                            </span>
                                        </td>
                                        <td class="px-3.5 py-3 text-center text-ttdk-12 font-semibold text-ttdk-text-secondary tabular-nums">
                                            {{ $jmlBukti }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Panel Kunci / Buka Kunci Periode --}}
            @if ($canLockPeriode)
                <div class="space-y-4 rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
                    <div>
                        <h3 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                            {{ $isLocked ? 'Buka Kunci Periode' : 'Kunci Periode Pelaporan' }}
                        </h3>
                        <p class="mt-1 text-ttdk-12 text-ttdk-text-secondary">
                            {{ $isLocked
                                ? 'Membuka kunci akan mengizinkan kembali pengubahan capaian dan berkas bukti pada periode ini.'
                                : 'Mengunci periode akan menonaktifkan input capaian serta unggah/hapus bukti oleh seluruh pengguna.' }}
                        </p>
                    </div>

                    <form method="POST"
                        action="{{ route($isLocked ? "{$routePrefix}.periode.unlock" : "{$routePrefix}.periode.lock") }}"
                        class="space-y-3">
                        @csrf
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <input type="hidden" name="bulan" value="{{ $bulan }}">

                        <div>
                            <label for="catatan_kunci" class="form-label mb-1 block">
                                Catatan {{ $isLocked ? 'Pembukaan' : 'Penguncian' }} (Opsional)
                            </label>
                            <textarea
                                id="catatan_kunci"
                                name="catatan_kunci"
                                rows="2"
                                maxlength="1000"
                                placeholder="Tambahkan alasan atau catatan verifikasi..."
                                class="spm-input min-h-20"
                            >{{ old('catatan_kunci') }}</textarea>
                            @error('catatan_kunci')
                                <p class="mt-1 text-ttdk-12 text-ttdk-text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-sm font-bold text-white transition-colors {{ $isLocked ? 'bg-ttdk-success-600 hover:bg-ttdk-success-700' : 'bg-ttdk-warning-700 hover:bg-ttdk-warning-800' }}"
                            >
                                <i class="fa-solid {{ $isLocked ? 'fa-lock-open' : 'fa-lock' }} text-xs" aria-hidden="true"></i>
                                <span>{{ $isLocked ? 'Buka Kunci Periode' : 'Kunci Periode Sekarang' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div role="status"
                    class="flex items-start gap-3 rounded-ttdk-lg border border-ttdk-info-200 bg-ttdk-info-100 p-ttdk-md shadow-ttdk-sm">
                    <i class="fa-solid fa-circle-info mt-0.5 text-base text-ttdk-text-info-strong" aria-hidden="true"></i>
                    <div class="space-y-1">
                        <p class="text-ttdk-14 font-bold text-ttdk-text-info-strong">
                            Tahap Pelaporan Selesai
                        </p>
                        <p class="text-ttdk-12 leading-ttdk-body text-ttdk-neutral-800">
                            Penguncian periode pelaporan hanya dapat dilakukan oleh Kepala Puskesmas, Kepala TU, atau Admin. Pastikan seluruh capaian dan bukti dukung Anda sudah tersimpan.
                        </p>
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-between gap-2">
                <button type="button" @click="goToStep(3)" class="spm-btn-secondary">
                    <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                    <span>Bukti Dukung</span>
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" @click="goToStep(1)" class="spm-btn-secondary">
                        <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                        <span>Kembali ke Awal</span>
                    </button>
                    @if (! $canLockPeriode)
                        <a href="{{ route("{$routePrefix}.dashboard", ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                            class="spm-btn-primary">
                            <i class="fa-solid fa-check text-xs" aria-hidden="true"></i>
                            <span>Selesai</span>
                        </a>
                    @endif
                </div>
            </div>
        </section>
    </div>
@endsection
