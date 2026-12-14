@extends('layouts.app')

@section('title', "Input Capaian Bulanan SPM {$monthOptions[$bulan]} {$tahun} - PKM Merdeka")

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $namaBulan = $monthOptions[$bulan] ?? (string) $bulan;

        $rowsPrepared = $indikatorList->values()->map(function ($indikator, int $index) use ($targetsByIndikator, $ytdSebelumnyaByIndikator, $capaianByIndikator, $errors, $routePrefix): array {
            $targetTahunan = max(0, (int) ($targetsByIndikator->get($indikator->id) ?? 0));
            $ytdSebelumnya = max(0, (int) ($ytdSebelumnyaByIndikator->get($indikator->id) ?? 0));
            $existing = $capaianByIndikator->get($indikator->id);

            $rawJumlah = old("items.{$index}.jumlah_dilayani", $existing?->jumlah_dilayani ?? 0);
            $jumlahBulanIni = is_numeric($rawJumlah) ? max(0, (int) $rawJumlah) : 0;

            $kendala = (string) old("items.{$index}.kendala", $existing?->kendala ?? '');
            $rtl = (string) old("items.{$index}.rencana_tindak_lanjut", $existing?->rencana_tindak_lanjut ?? '');

            $hasNoteErrors = $errors->has("items.{$index}.kendala")
                || $errors->has("items.{$index}.rencana_tindak_lanjut");
            $hasNotes = trim($kendala) !== '' || trim($rtl) !== '';

            $initialTotalYtd = $ytdSebelumnya + $jumlahBulanIni;
            $initialPersenYtd = $targetTahunan > 0
                ? round(($initialTotalYtd / $targetTahunan) * 100, 2)
                : null;
            $initialMelebihiTarget = $initialPersenYtd !== null && $initialPersenYtd > 100.0;

            if ($initialPersenYtd === null) {
                $initialPersenFormatted = '—';
            } else {
                $decimals = abs(($initialPersenYtd * 10) - round($initialPersenYtd * 10)) > 0.001 ? 2 : 1;
                $initialPersenFormatted = number_format($initialPersenYtd, $decimals, ',', '.') . '%';
            }

            $buktiItems = ($existing?->bukti ?? collect())->map(fn (\App\Models\Spm\SpmCapaianBukti $bukti) => [
                'id' => $bukti->id,
                'nama_file_asli' => $bukti->nama_file_asli,
                'ukuran' => $bukti->formattedSize(),
                'mime_type' => $bukti->mime_type,
                'is_previewable' => $bukti->isPreviewable(),
                'keterangan' => $bukti->keterangan,
                'pengunggah' => $bukti->pengunggah?->name ?? 'Petugas',
                'waktu_wib' => $bukti->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'download_url' => route("{$routePrefix}.capaian.bukti.download", $bukti),
                'preview_url' => route("{$routePrefix}.capaian.bukti.preview", $bukti),
                'destroy_url' => route("{$routePrefix}.capaian.bukti.destroy", $bukti),
            ])->values()->all();

            return [
                'indikator' => $indikator,
                'index' => $index,
                'target_tahunan' => $targetTahunan,
                'ytd_sebelumnya' => $ytdSebelumnya,
                'jumlah_dilayani' => $jumlahBulanIni,
                'kendala' => $kendala,
                'rencana_tindak_lanjut' => $rtl,
                'has_note_errors' => $hasNoteErrors,
                'has_notes' => $hasNotes,
                'bukti_items' => $buktiItems,
                'bukti_count' => count($buktiItems),
                'bukti_store_url' => route("{$routePrefix}.capaian.bukti.store", $indikator),
                'initial_total_ytd' => $initialTotalYtd,
                'initial_persen_formatted' => $initialPersenFormatted,
                'initial_melebihi_target' => $initialMelebihiTarget,
            ];
        });

        $rowsAlpineState = $rowsPrepared->map(fn (array $row): array => [
            'id' => $row['indikator']->id,
            'kode' => $row['indikator']->kode,
            'nama_indikator' => $row['indikator']->nama_indikator,
            'target_tahunan' => $row['target_tahunan'],
            'ytd_sebelumnya' => $row['ytd_sebelumnya'],
            'jumlah_dilayani' => $row['jumlah_dilayani'],
            'kendala' => $row['kendala'],
            'rencana_tindak_lanjut' => $row['rencana_tindak_lanjut'],
            'expanded' => $row['has_note_errors'],
            'bukti_items' => $row['bukti_items'],
            'bukti_store_url' => $row['bukti_store_url'],
        ])->all();

        $hasPeriodeModalErrors = $errors->has('catatan_kunci');
        $hasBuktiModalErrors = $errors->has('files') || $errors->has('files.*') || $errors->has('keterangan');
        $reopenBuktiIndikatorId = $hasBuktiModalErrors ? (string) old('bukti_indikator_id', '') : '';
        $reopenBuktiIndex = $reopenBuktiIndikatorId !== ''
            ? $rowsPrepared->search(fn (array $row): bool => $row['indikator']->id === $reopenBuktiIndikatorId)
            : false;
        $firstErrorIndikatorIndex = $rowsPrepared->search(function (array $row) use ($errors): bool {
            $idx = $row['index'];

            return $errors->has("items.{$idx}.jumlah_dilayani")
                || $errors->has("items.{$idx}.kendala")
                || $errors->has("items.{$idx}.rencana_tindak_lanjut");
        });
        $hasItemErrors = $firstErrorIndikatorIndex !== false;
        $initialStep = match (true) {
            $hasItemErrors => 2,
            $hasBuktiModalErrors => 3,
            $hasPeriodeModalErrors => 4,
            ($requestedStep ?? null) !== null => (int) $requestedStep,
            ($hasExplicitPeriod ?? false) => 2,
            ($defaultViewMode ?? 'table') === 'guided' => 1,
            default => 2,
        };
        $initialSnapshot = $rowsPrepared->map(fn (array $row): array => [
            'jumlah_dilayani' => (int) $row['jumlah_dilayani'],
            'kendala' => (string) $row['kendala'],
            'rencana_tindak_lanjut' => (string) $row['rencana_tindak_lanjut'],
        ])->all();
        $dikunciPadaWib = $periode?->dikunci_pada?->timezone('Asia/Jakarta')->format('d M Y H:i');
    @endphp

    <div
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5"
        x-data="{
            rows: @js($rowsAlpineState),
            initialSnapshot: @js($initialSnapshot),
            activeStep: @js($initialStep),
            viewMode: @js($defaultViewMode ?? 'table'),
            activeIndikatorIndex: @js($hasItemErrors ? (int) $firstErrorIndikatorIndex : 0),
            periodeModalOpen: @js($hasPeriodeModalErrors),
            buktiModalOpen: @js($reopenBuktiIndex !== false),
            activeBuktiIndex: @js($reopenBuktiIndex !== false ? (int) $reopenBuktiIndex : 0),
            setStep(step) {
                this.activeStep = step;
            },
            setViewMode(mode) {
                this.viewMode = mode === 'guided' ? 'guided' : 'table';
            },
            nextIndikator() {
                if (this.activeIndikatorIndex < this.rows.length - 1) {
                    this.activeIndikatorIndex++;
                }
            },
            prevIndikator() {
                if (this.activeIndikatorIndex > 0) {
                    this.activeIndikatorIndex--;
                }
            },
            jumpToIndikator(index) {
                this.activeIndikatorIndex = index;
                this.activeStep = 2;
            },
            submitCapaianForm() {
                const form = document.getElementById('spm-capaian-form');
                if (form) {
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }
            },
            get hasUnsavedChanges() {
                return this.rows.some((row, idx) => {
                    const snap = this.initialSnapshot[idx];
                    if (!snap) return false;
                    return this.sanitizedValue(row.jumlah_dilayani) !== snap.jumlah_dilayani
                        || String(row.kendala || '') !== snap.kendala
                        || String(row.rencana_tindak_lanjut || '') !== snap.rencana_tindak_lanjut;
                });
            },
            get notesCount() {
                return this.rows.filter((_, idx) => this.hasNotes(idx)).length;
            },
            get buktiReadyCount() {
                return this.rows.filter((row) => Array.isArray(row.bukti_items) && row.bukti_items.length > 0).length;
            },
            get activeBuktiRow() {
                return this.rows[this.activeBuktiIndex] || { id: '', kode: '', nama_indikator: '', bukti_items: [], bukti_store_url: '' };
            },
            openBuktiModal(index) {
                this.activeBuktiIndex = index;
                this.buktiModalOpen = true;
            },
            closeBuktiModal() {
                this.buktiModalOpen = false;
            },
            sanitizedValue(value) {
                const num = Number(value);
                return Number.isFinite(num) && num >= 0 ? Math.trunc(num) : 0;
            },
            totalYtd(index) {
                const row = this.rows[index];
                if (!row) return 0;
                return row.ytd_sebelumnya + this.sanitizedValue(row.jumlah_dilayani);
            },
            persenYtd(index) {
                const row = this.rows[index];
                if (!row || row.target_tahunan <= 0) return null;
                return Math.round((this.totalYtd(index) / row.target_tahunan) * 10000) / 100;
            },
            formatPersenYtd(index) {
                const pct = this.persenYtd(index);
                if (pct === null) return '\u2014';
                return pct.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 }) + '%';
            },
            isOverTarget(index) {
                const pct = this.persenYtd(index);
                return pct !== null && pct > 100;
            },
            hasNotes(index) {
                const row = this.rows[index];
                if (!row) return false;
                return String(row.kendala || '').trim().length > 0 || String(row.rencana_tindak_lanjut || '').trim().length > 0;
            },
            toggleNotes(index) {
                if (this.rows[index]) {
                    this.rows[index].expanded = !this.rows[index].expanded;
                }
            },
            get filledCount() {
                return this.rows.filter((row) => this.sanitizedValue(row.jumlah_dilayani) > 0).length;
            },
            get totalBulanIni() {
                return this.rows.reduce((sum, row) => sum + this.sanitizedValue(row.jumlah_dilayani), 0);
            },
            openPeriodeModal() {
                this.periodeModalOpen = true;
                this.$nextTick(() => this.$refs.catatanKunciInput?.focus());
            },
            closePeriodeModal() {
                this.periodeModalOpen = false;
            }
        }"
        @keydown.escape.window="closePeriodeModal(); closeBuktiModal()"
    >
        {{-- Header Halaman & Filter Periode --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Input Capaian Bulanan SPM
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Catat realisasi jumlah dilayani, kendala lapangan, dan rencana tindak lanjut Puskesmas Merdeka untuk periode
                    <span class="font-semibold text-ttdk-black">{{ $namaBulan }} {{ $tahun }}</span>
                    (target proporsional <span class="font-semibold text-ttdk-black tabular-nums">{{ number_format($targetProporsionalPersen, 1, ',', '.') }}%</span>).
                </p>
            </div>


        </div>

        {{-- Sub-navigasi Modul SPM --}}
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'capaian'])

        {{-- Stepper 4 Langkah Hybrid --}}
        @if ($indikatorList->isNotEmpty())
            @include('spm.capaian.partials.stepper')
        @endif

        {{-- Flash & Validation Alerts --}}
        @include('components.flash-alerts')

        {{-- Banner Status Periode & Kontrol Kunci --}}
        @if ($isLocked)
            <section
                aria-label="Status penguncian periode"
                class="rounded-2xl border border-(--ttdk-stroke-status-warning) bg-ttdk-warning-100 px-4 sm:px-6 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4"
            >
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white border border-(--ttdk-stroke-status-warning) text-(--ttdk-text-icon-status-warning-strong) flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-lock text-base" aria-hidden="true"></i>
                    </div>
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-(--ttdk-text-icon-status-warning-strong) border border-(--ttdk-stroke-status-warning)">
                                <i class="fa-solid fa-lock text-[10px]" aria-hidden="true"></i>
                                <span>Periode Terkunci</span>
                            </span>
                            <span class="text-xs font-semibold text-(--ttdk-text-icon-status-warning-strong)">
                                {{ $namaBulan }} {{ $tahun }}
                            </span>
                        </div>
                        <p class="text-sm font-semibold text-ttdk-black">
                            Periode Terkunci oleh {{ $periode?->pengunci?->name ?? 'Pengguna' }} pada {{ $dikunciPadaWib }} WIB.
                        </p>
                        <p class="text-xs text-ttdk-neutral-700">
                            Seluruh isian jumlah dilayani, kendala, dan rencana tindak lanjut bersifat baca saja hingga kunci periode dibuka kembali.
                        </p>
                        @if ($periode?->catatan_kunci)
                            <p class="text-xs font-medium text-(--ttdk-text-icon-status-warning-strong) pt-0.5">
                                Catatan penguncian: {{ $periode->catatan_kunci }}
                            </p>
                        @endif
                    </div>
                </div>

                @if ($canLockPeriode)
                    <button
                        type="button"
                        @click="openPeriodeModal()"
                        class="w-full lg:w-auto min-h-11 px-4 py-2.5 rounded-xl border border-(--ttdk-stroke-status-warning) bg-white hover:bg-ttdk-warning-50 text-sm font-semibold text-(--ttdk-text-icon-status-warning-strong) inline-flex items-center justify-center gap-2 shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                    >
                        <i class="fa-solid fa-lock-open text-xs shrink-0" aria-hidden="true"></i>
                        <span>Buka Kunci Periode</span>
                    </button>
                @endif
            </section>
        @else
            <section
                aria-label="Status keterbukaan periode"
                class="rounded-2xl border border-ttdk-neutral-100 bg-white shadow-ttdk-sm px-4 sm:px-6 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4"
            >
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-ttdk-success-100 text-(--ttdk-text-icon-status-success-strong) flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-lock-open text-base" aria-hidden="true"></i>
                    </div>
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 py-0.5 text-xs font-bold text-(--ttdk-text-icon-status-success-strong)">
                                <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                <span>Periode Terbuka</span>
                            </span>
                            <span class="text-xs font-semibold text-ttdk-neutral-600">
                                {{ $namaBulan }} {{ $tahun }}
                            </span>
                        </div>
                        <p class="text-sm text-ttdk-neutral-700">
                            Pelaporan bulan {{ $namaBulan }} {{ $tahun }} aktif untuk pencatatan capaian bulanan, kendala, dan rencana tindak lanjut. Kunci periode setelah verifikasi akhir bulan selesai.
                        </p>
                        @if ($periode?->catatan_kunci)
                            <p class="text-xs text-ttdk-neutral-600">
                                Catatan periode: {{ $periode->catatan_kunci }}
                            </p>
                        @endif
                    </div>
                </div>

                @if ($canLockPeriode)
                    <button
                        type="button"
                        @click="openPeriodeModal()"
                        class="w-full lg:w-auto min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 text-sm font-semibold text-ttdk-neutral-800 inline-flex items-center justify-center gap-2 shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                    >
                        <i class="fa-solid fa-lock text-xs shrink-0" aria-hidden="true"></i>
                        <span>Kunci Periode</span>
                    </button>
                @endif
            </section>
        @endif

        @if ($indikatorList->isNotEmpty())
            {{-- Ringkasan Live Capaian Bulan Ini --}}
            <section
                aria-live="polite"
                class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chart-line text-base" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-ttdk-neutral-600 uppercase tracking-wider">
                            Ringkasan Input {{ $namaBulan }} {{ $tahun }}
                        </p>
                        <p class="text-sm sm:text-base font-bold text-ttdk-black mt-0.5 tabular-nums">
                            Indikator Terisi (&gt; 0):
                            <span class="text-ttdk-brand-700" x-text="filledCount">{{ $rowsPrepared->filter(fn (array $row): bool => $row['jumlah_dilayani'] > 0)->count() }}</span>
                            dari
                            <span>{{ $indikatorList->count() }}</span>
                            indikator aktif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 px-3 py-1.5 text-xs font-semibold text-ttdk-neutral-700 tabular-nums">
                        <span>Total Dilayani Bulan Ini:</span>
                        <span class="text-ttdk-black font-bold" x-text="totalBulanIni.toLocaleString('id-ID')">{{ number_format($rowsPrepared->sum('jumlah_dilayani'), 0, ',', '.') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-ttdk-brand-subtle px-3 py-1.5 text-xs font-semibold text-ttdk-brand-700 tabular-nums">
                        <span>Acuan Proporsional:</span>
                        <span class="font-bold">{{ number_format($targetProporsionalPersen, 1, ',', '.') }}%</span>
                    </span>
                </div>
            </section>
        @endif

        {{-- Langkah 1: Pilih Periode --}}
        @if ($indikatorList->isNotEmpty())
            @include('spm.capaian.partials.step-periode')
        @endif

        {{-- Langkah 2: Form & Tabel Input Capaian Bulanan --}}
        <section
            @if ($indikatorList->isNotEmpty()) x-show="activeStep === 2" @endif
            class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden"
        >
            <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black">
                        {{ $canFillAllIndikators ? 'Realisasi 12 Indikator SPM' : 'Realisasi Indikator SPM Tugas Anda' }} ({{ $namaBulan }} {{ $tahun }})
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Total YTD dan persentase YTD diperbarui langsung saat angka layanan bulan ini diisi. Nilai lebih dari 100% tetap diterima apabila realisasi melampaui proyeksi sasaran tahunan.
                    </p>
                </div>

                @if ($indikatorList->isNotEmpty())
                    <div
                        role="group"
                        aria-label="Pilih mode tampilan input capaian"
                        class="inline-flex items-center self-start lg:self-center rounded-xl border border-ttdk-neutral-200 bg-white p-1 shrink-0"
                    >
                        <button
                            type="button"
                            @click="setViewMode('guided')"
                            :aria-pressed="(viewMode === 'guided').toString()"
                            :class="viewMode === 'guided' ? 'bg-ttdk-brand-700 text-white shadow-xs' : 'text-ttdk-neutral-700 hover:bg-ttdk-neutral-100'"
                            class="min-h-11 sm:min-h-9 px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-list-check text-[11px]" aria-hidden="true"></i>
                            <span>Formulir Terpandu</span>
                        </button>
                        <button
                            type="button"
                            @click="setViewMode('table')"
                            :aria-pressed="(viewMode === 'table').toString()"
                            :class="viewMode === 'table' ? 'bg-ttdk-brand-700 text-white shadow-xs' : 'text-ttdk-neutral-700 hover:bg-ttdk-neutral-100'"
                            class="min-h-11 sm:min-h-9 px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-table-cells text-[11px]" aria-hidden="true"></i>
                            <span>Tabel Cepat</span>
                        </button>
                    </div>
                @endif
            </div>

            @if ($indikatorList->isEmpty())
                <div class="px-6 py-12 text-center max-w-lg mx-auto space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-pen-to-square text-lg" aria-hidden="true"></i>
                    </div>
                    @if (! $canFillAllIndikators)
                        <h3 class="text-base font-bold text-ttdk-black">
                            Belum ada indikator SPM yang ditugaskan kepada Anda
                        </h3>
                        <p class="text-sm text-ttdk-neutral-600">
                            Anda hanya dapat mengisi capaian untuk indikator SPM yang ditugaskan kepada Anda sebagai Penanggung Jawab (PJ).
                        </p>
                    @else
                        <h3 class="text-base font-bold text-ttdk-black">
                            Belum ada indikator SPM aktif
                        </h3>
                        <p class="text-sm text-ttdk-neutral-600">
                            Saat ini belum tersedia indikator SPM aktif untuk pengisian capaian periode {{ $namaBulan }} {{ $tahun }}. Aktifkan indikator melalui menu Master Indikator atau jalankan seeder SpmSeeder.
                        </p>
                    @endif
                </div>
            @else
                <form id="spm-capaian-form" method="POST" action="{{ route("{$routePrefix}.capaian.upsert") }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <input type="hidden" name="bulan" value="{{ $bulan }}">

                    {{-- Mode Formulir Terpandu --}}
                    @include('spm.capaian.partials.step-guided-form')

                    {{-- Mode Tabel Cepat --}}
                    <div x-show="viewMode === 'table'" class="md:overflow-x-auto">
                        <table class="block md:table w-full text-sm text-left">
                            <thead class="hidden md:table-header-group">
                                <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                    <th scope="col" class="px-5 py-3.5">Indikator &amp; Klaster</th>
                                    <th scope="col" class="px-4 py-3.5 w-36">Target Tahunan</th>
                                    <th scope="col" class="px-4 py-3.5 w-36">s.d. Bulan Lalu</th>
                                    <th scope="col" class="px-4 py-3.5 w-44">Dilayani Bulan Ini</th>
                                    <th scope="col" class="px-4 py-3.5 w-44">Total &amp; % YTD</th>
                                    <th scope="col" class="px-5 py-3.5 w-60 text-right">Kendala, RTL &amp; Bukti</th>
                                </tr>
                            </thead>

                            @foreach ($rowsPrepared as $row)
                                @php
                                    $indikator = $row['indikator'];
                                    $index = $row['index'];
                                    $jumlahErrorKey = "items.{$index}.jumlah_dilayani";
                                    $kendalaErrorKey = "items.{$index}.kendala";
                                    $rtlErrorKey = "items.{$index}.rencana_tindak_lanjut";
                                @endphp
                                <tbody class="block md:table-row-group border-b border-ttdk-neutral-100 last:border-b-0">
                                    <tr class="block md:table-row p-4 md:p-0 space-y-3 md:space-y-0 hover:bg-ttdk-neutral-50 transition-colors align-top">
                                        {{-- Kode, Nama Indikator & Klaster --}}
                                        <td class="block md:table-cell md:px-5 md:py-4">
                                            <input
                                                type="hidden"
                                                name="items[{{ $index }}][indikator_id]"
                                                value="{{ $indikator->id }}"
                                                :disabled="viewMode !== 'table'"
                                            >
                                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                                <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                                                    {{ $indikator->kode }}
                                                </span>
                                                <span class="text-xs font-medium text-ttdk-neutral-600">
                                                    {{ $indikator->satuan_sasaran }}
                                                </span>
                                            </div>
                                            <p class="font-semibold text-ttdk-black leading-snug">
                                                {{ $indikator->nama_indikator }}
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-600 mt-1">
                                                <i class="fa-solid fa-sitemap text-[10px] mr-1 text-ttdk-brand-700" aria-hidden="true"></i>
                                                <span>{{ $indikator->unit?->nama_unit ?? 'Belum dipetakan ke Klaster ILP' }}</span>
                                                <span class="mx-1.5 text-ttdk-neutral-300">·</span>
                                                <i class="fa-solid fa-user-check text-[10px] mr-1 text-ttdk-brand-700" aria-hidden="true"></i>
                                                <span>PJ: {{ $indikator->pjUser?->name ?? 'Belum ditentukan' }}</span>
                                            </p>
                                        </td>

                                        {{-- Target Tahunan (Read-only) --}}
                                        <td class="block md:table-cell md:px-4 md:py-4">
                                            <span class="block md:hidden text-xs font-semibold text-ttdk-neutral-600 mb-0.5">
                                                Target Tahunan ({{ $tahun }})
                                            </span>
                                            @if ($row['target_tahunan'] > 0)
                                                <p class="font-semibold text-ttdk-black tabular-nums">
                                                    {{ number_format($row['target_tahunan'], 0, ',', '.') }}
                                                </p>
                                                <p class="text-xs text-ttdk-neutral-600">
                                                    {{ $indikator->satuan_sasaran }}
                                                </p>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-neutral-100 px-2.5 py-0.5 text-xs font-semibold text-ttdk-neutral-700">
                                                    <i class="fa-solid fa-circle-minus text-[10px]" aria-hidden="true"></i>
                                                    <span>Belum ada target</span>
                                                </span>
                                            @endif
                                        </td>

                                        {{-- Kumulatif s.d. Bulan Lalu (Read-only) --}}
                                        <td class="block md:table-cell md:px-4 md:py-4">
                                            <span class="block md:hidden text-xs font-semibold text-ttdk-neutral-600 mb-0.5">
                                                Kumulatif s.d. Bulan Lalu
                                            </span>
                                            <p class="font-semibold text-ttdk-neutral-800 tabular-nums">
                                                {{ number_format($row['ytd_sebelumnya'], 0, ',', '.') }}
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-600">
                                                {{ $bulan > 1 ? 'Jan s.d. ' . ($monthOptions[$bulan - 1] ?? '') : 'Awal tahun' }}
                                            </p>
                                        </td>

                                        {{-- Input Dilayani Bulan Ini --}}
                                        <td class="block md:table-cell md:px-4 md:py-4">
                                            <label
                                                for="capaian_jumlah_{{ $index }}"
                                                class="block md:sr-only text-xs font-semibold text-ttdk-neutral-700 mb-1"
                                            >
                                                Jumlah dilayani bulan {{ $namaBulan }} untuk {{ $indikator->kode }} {{ $indikator->nama_indikator }}
                                            </label>
                                            <input
                                                id="capaian_jumlah_{{ $index }}"
                                                type="number"
                                                name="items[{{ $index }}][jumlah_dilayani]"
                                                x-model.number="rows[{{ $index }}].jumlah_dilayani"
                                                value="{{ $row['jumlah_dilayani'] }}"
                                                min="0"
                                                step="1"
                                                inputmode="numeric"
                                                required
                                                :disabled="{{ $isLocked ? 'true' : "viewMode !== 'table'" }}"
                                                class="w-full min-h-11 px-3.5 py-2 text-sm font-semibold border rounded-xl tabular-nums focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $isLocked ? 'bg-ttdk-neutral-50 text-ttdk-neutral-600 cursor-not-allowed' : 'bg-white text-ttdk-black' }} {{ $errors->has($jumlahErrorKey) ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                                            >
                                            @error($jumlahErrorKey)
                                                <p role="alert" class="mt-1 text-xs font-medium text-ttdk-error-700 flex items-center gap-1">
                                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                    <span>{{ $message }}</span>
                                                </p>
                                            @enderror
                                        </td>

                                        {{-- Live Total YTD & % YTD --}}
                                        <td class="block md:table-cell md:px-4 md:py-4" aria-live="polite">
                                            <span class="block md:hidden text-xs font-semibold text-ttdk-neutral-600 mb-0.5">
                                                Total YTD &amp; Persentase
                                            </span>
                                            <div class="flex flex-col items-start gap-1">
                                                <p class="font-bold text-ttdk-black tabular-nums">
                                                    <span x-text="totalYtd({{ $index }}).toLocaleString('id-ID')">{{ number_format($row['initial_total_ytd'], 0, ',', '.') }}</span>
                                                    <span class="text-xs font-semibold text-ttdk-neutral-600 ml-1">
                                                        (<span x-text="formatPersenYtd({{ $index }})">{{ $row['initial_persen_formatted'] }}</span>)
                                                    </span>
                                                </p>

                                                <span
                                                    x-show="isOverTarget({{ $index }})"
                                                    @if (! $row['initial_melebihi_target']) x-cloak @endif
                                                    class="inline-flex items-center gap-1 rounded-full bg-ttdk-info-100 px-2.5 py-0.5 text-[11px] font-semibold text-ttdk-info-700"
                                                >
                                                    <i class="fa-solid fa-circle-info text-[10px]" aria-hidden="true"></i>
                                                    <span x-text="isOverTarget({{ $index }}) ? 'Melebihi Target' : ''">{{ $row['initial_melebihi_target'] ? 'Melebihi Target' : '' }}</span>
                                                </span>
                                            </div>
                                        </td>

                                        {{-- Tombol Expandable Kendala & RTL + Kelola Bukti --}}
                                        <td class="block md:table-cell md:px-5 md:py-4 md:text-right">
                                            <div class="flex flex-col sm:flex-row md:justify-end gap-2">
                                                <button
                                                    type="button"
                                                    @click="openBuktiModal({{ $index }})"
                                                    class="w-full sm:w-auto min-h-11 px-3 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 text-xs font-semibold text-ttdk-neutral-800 inline-flex items-center justify-center gap-1.5 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                                                >
                                                    <i class="fa-solid fa-paperclip text-xs shrink-0" aria-hidden="true"></i>
                                                    <span>Bukti</span>
                                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold tabular-nums {{ $row['bukti_count'] > 0 ? 'bg-ttdk-info-100 text-ttdk-info-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600' }}">
                                                        {{ $row['bukti_count'] }}
                                                    </span>
                                                </button>

                                                <button
                                                    type="button"
                                                    @click="toggleNotes({{ $index }})"
                                                    :aria-expanded="rows[{{ $index }}].expanded.toString()"
                                                    aria-controls="kendala-rtl-panel-{{ $index }}"
                                                    class="w-full sm:w-auto min-h-11 px-3 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 text-xs font-semibold text-ttdk-neutral-800 inline-flex items-center justify-center gap-1.5 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                                                >
                                                    <i class="fa-solid fa-comment-medical text-xs shrink-0" aria-hidden="true"></i>
                                                    <span>Kendala &amp; RTL</span>
                                                    <span
                                                        x-show="hasNotes({{ $index }})"
                                                        @if (! $row['has_notes']) x-cloak @endif
                                                        class="inline-flex items-center rounded-full bg-ttdk-brand-subtle px-2 py-0.5 text-[10px] font-bold text-ttdk-brand-700"
                                                        x-text="hasNotes({{ $index }}) ? 'Terisi' : ''"
                                                    >{{ $row['has_notes'] ? 'Terisi' : '' }}</span>
                                                    <i
                                                        class="fa-solid fa-chevron-down text-[10px] transition-transform"
                                                        :class="rows[{{ $index }}].expanded ? 'rotate-180' : ''"
                                                        aria-hidden="true"
                                                    ></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- Panel Expandable Kendala & Rencana Tindak Lanjut --}}
                                    <tr
                                        id="kendala-rtl-panel-{{ $index }}"
                                        x-show="rows[{{ $index }}].expanded"
                                        @if (! $row['has_note_errors']) x-cloak @endif
                                        class="block md:table-row bg-ttdk-neutral-50"
                                    >
                                        <td colspan="6" class="block md:table-cell px-4 pb-4 pt-3 md:px-5 md:py-4 border-t border-ttdk-neutral-100">
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <div>
                                                    <label
                                                        for="capaian_kendala_{{ $index }}"
                                                        class="block text-xs font-semibold text-ttdk-neutral-800 mb-1.5"
                                                    >
                                                        Kendala Pelaksanaan ({{ $indikator->kode }})
                                                    </label>
                                                    <textarea
                                                        id="capaian_kendala_{{ $index }}"
                                                        name="items[{{ $index }}][kendala]"
                                                        x-model="rows[{{ $index }}].kendala"
                                                        rows="2"
                                                        maxlength="2000"
                                                        :disabled="{{ $isLocked ? 'true' : "viewMode !== 'table'" }}"
                                                        placeholder="Catat hambatan pelayanan di lapangan atau logistik (opsional)"
                                                        class="w-full px-3.5 py-2 text-sm border rounded-xl placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $isLocked ? 'bg-ttdk-neutral-100 text-ttdk-neutral-600 cursor-not-allowed' : 'bg-white text-ttdk-black' }} {{ $errors->has($kendalaErrorKey) ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                                                    >{{ $row['kendala'] }}</textarea>
                                                    @error($kendalaErrorKey)
                                                        <p role="alert" class="mt-1 text-xs font-medium text-ttdk-error-700 flex items-center gap-1">
                                                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                            <span>{{ $message }}</span>
                                                        </p>
                                                    @enderror
                                                </div>

                                                <div>
                                                    <label
                                                        for="capaian_rtl_{{ $index }}"
                                                        class="block text-xs font-semibold text-ttdk-neutral-800 mb-1.5"
                                                    >
                                                        Rencana Tindak Lanjut ({{ $indikator->kode }})
                                                    </label>
                                                    <textarea
                                                        id="capaian_rtl_{{ $index }}"
                                                        name="items[{{ $index }}][rencana_tindak_lanjut]"
                                                        x-model="rows[{{ $index }}].rencana_tindak_lanjut"
                                                        rows="2"
                                                        maxlength="2000"
                                                        :disabled="{{ $isLocked ? 'true' : "viewMode !== 'table'" }}"
                                                        placeholder="Catat langkah perbaikan untuk bulan berikutnya (opsional)"
                                                        class="w-full px-3.5 py-2 text-sm border rounded-xl placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $isLocked ? 'bg-ttdk-neutral-100 text-ttdk-neutral-600 cursor-not-allowed' : 'bg-white text-ttdk-black' }} {{ $errors->has($rtlErrorKey) ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                                                    >{{ $row['rencana_tindak_lanjut'] }}</textarea>
                                                    @error($rtlErrorKey)
                                                        <p role="alert" class="mt-1 text-xs font-medium text-ttdk-error-700 flex items-center gap-1">
                                                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                            <span>{{ $message }}</span>
                                                        </p>
                                                    @enderror
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            @endforeach
                        </table>
                    </div>

                    {{-- Action Bar Bawah --}}
                    <div class="px-4 sm:px-6 py-4 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        @if ($isLocked)
                            <div class="flex items-center gap-2 text-xs font-semibold text-(--ttdk-text-icon-status-warning-strong)">
                                <i class="fa-solid fa-lock shrink-0" aria-hidden="true"></i>
                                <span>
                                    Periode {{ $namaBulan }} {{ $tahun }} sudah dikunci. Buka kunci periode terlebih dahulu untuk menyimpan perubahan capaian.
                                </span>
                            </div>
                        @else
                            <p class="text-xs text-ttdk-neutral-600">
                                Perubahan capaian bulan <span class="font-semibold text-ttdk-black">{{ $namaBulan }} {{ $tahun }}</span> langsung memperbarui dashboard monitoring dan rekap matriks tahunan.
                            </p>
                            <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto justify-end">
                                <button
                                    type="button"
                                    @click="setStep(3)"
                                    class="w-full sm:w-auto min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 text-sm font-semibold text-ttdk-neutral-800 inline-flex items-center justify-center gap-2 shrink-0 transition-colors cursor-pointer"
                                >
                                    <span>Lanjut ke Bukti</span>
                                    <i class="fa-solid fa-arrow-right text-xs shrink-0" aria-hidden="true"></i>
                                </button>
                                <button
                                    type="submit"
                                    class="w-full sm:w-auto min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 shrink-0 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                                >
                                    <i class="fa-solid fa-floppy-disk text-xs shrink-0" aria-hidden="true"></i>
                                    <span>Simpan Capaian Bulan Ini</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </form>
            @endif
        </section>

        {{-- Langkah 3: Unggah & Kelola Bukti Dukung --}}
        @if ($indikatorList->isNotEmpty())
            @include('spm.capaian.partials.step-bukti')

            {{-- Langkah 4: Tinjau & Kunci Periode --}}
            @include('spm.capaian.partials.step-review')
        @endif

        {{-- Modal Kelola Bukti Laporan Bulanan (Di luar form capaian agar valid HTML5) --}}
        <div
            x-show="buktiModalOpen"
            x-modal-trap="buktiModalOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-bukti-title"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
        >
            <div
                x-show="buktiModalOpen"
                x-transition.opacity
                @click="closeBuktiModal()"
                class="fixed inset-0 bg-ttdk-black/40"
                aria-hidden="true"
            ></div>

            <div
                x-show="buktiModalOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative z-10 w-full sm:max-w-2xl bg-white border border-ttdk-neutral-100 rounded-t-2xl sm:rounded-2xl shadow-ttdk-lg max-h-[92vh] overflow-y-auto"
            >
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-center justify-between gap-3 sticky top-0 bg-white">
                    <div>
                        <h2 id="modal-bukti-title" class="text-base font-bold text-ttdk-black">
                            Bukti Laporan (<span x-text="activeBuktiRow.kode" class="font-mono text-ttdk-brand-700"></span>) — {{ $namaBulan }} {{ $tahun }}
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5" x-text="activeBuktiRow.nama_indikator"></p>
                    </div>
                    <button
                        type="button"
                        @click="closeBuktiModal()"
                        aria-label="Tutup dialog bukti laporan"
                        class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-600 hover:bg-ttdk-neutral-50 hover:text-ttdk-black transition-colors cursor-pointer shrink-0"
                    >
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="p-5 space-y-5">
                    {{-- Daftar Berkas Terunggah --}}
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold text-ttdk-black">
                                Berkas Terunggah (<span class="tabular-nums" x-text="activeBuktiRow.bukti_items.length"></span>)
                            </h3>
                            <span class="text-xs text-ttdk-neutral-600">
                                Opsional · Tersimpan di penyimpanan privat
                            </span>
                        </div>

                        <template x-if="activeBuktiRow.bukti_items.length === 0">
                            <div class="rounded-xl border border-dashed border-ttdk-neutral-200 bg-ttdk-neutral-50 px-4 py-6 text-center text-xs text-ttdk-neutral-600">
                                Belum ada berkas bukti yang diunggah untuk indikator ini pada periode {{ $namaBulan }} {{ $tahun }}.
                            </div>
                        </template>

                        <div class="divide-y divide-ttdk-neutral-100 border border-ttdk-neutral-100 rounded-xl overflow-hidden" x-show="activeBuktiRow.bukti_items.length > 0">
                            <template x-for="bukti in activeBuktiRow.bukti_items" :key="bukti.id">
                                <div class="p-3.5 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-1">
                                        <p class="text-sm font-semibold text-ttdk-black truncate" x-text="bukti.nama_file_asli"></p>
                                        <p class="text-xs text-ttdk-neutral-600 tabular-nums">
                                            <span x-text="bukti.ukuran"></span>
                                            <span> · Diunggah oleh </span>
                                            <span class="font-medium text-ttdk-neutral-800" x-text="bukti.pengunggah"></span>
                                            <span> pada </span>
                                            <span x-text="bukti.waktu_wib"></span>
                                            <span> WIB</span>
                                        </p>
                                        <p class="text-xs text-ttdk-neutral-700" x-show="bukti.keterangan" x-text="bukti.keterangan"></p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        @if ($canDownloadBukti)
                                            <template x-if="bukti.is_previewable">
                                                <a
                                                    :href="bukti.preview_url"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 inline-flex items-center gap-1.5"
                                                >
                                                    <i class="fa-solid fa-eye text-[11px]" aria-hidden="true"></i>
                                                    <span>Pratinjau</span>
                                                </a>
                                            </template>
                                            <a
                                                :href="bukti.download_url"
                                                class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5"
                                            >
                                                <i class="fa-solid fa-download text-[11px]" aria-hidden="true"></i>
                                                <span>Unduh</span>
                                            </a>
                                        @endif

                                        @if (! $isLocked)
                                            <form
                                                method="POST"
                                                :action="bukti.destroy_url"
                                                class="inline-flex items-center gap-1.5"
                                                x-data="{ confirmingDelete: false }"
                                                @click.outside="confirmingDelete = false"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="button"
                                                    x-show="!confirmingDelete"
                                                    @click="confirmingDelete = true"
                                                    class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg border border-ttdk-error-200 bg-ttdk-error-50 text-xs font-semibold text-ttdk-error-700 hover:bg-ttdk-error-100 inline-flex items-center gap-1.5 cursor-pointer"
                                                >
                                                    <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                                    <span>Hapus</span>
                                                </button>
                                                <template x-if="confirmingDelete">
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <button
                                                            type="submit"
                                                            class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg bg-ttdk-error-600 text-white text-xs font-semibold hover:bg-ttdk-error-700 inline-flex items-center gap-1.5 cursor-pointer"
                                                        >
                                                            <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                                            <span>Ya, Hapus</span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            @click="confirmingDelete = false"
                                                            class="min-h-11 sm:min-h-10 px-2.5 py-1.5 rounded-lg border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 inline-flex items-center cursor-pointer"
                                                        >
                                                            Batal
                                                        </button>
                                                    </span>
                                                </template>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Form Unggah Banyak File --}}
                    @if (! $isLocked)
                        <form
                            method="POST"
                            :action="activeBuktiRow.bukti_store_url"
                            enctype="multipart/form-data"
                            class="pt-4 border-t border-ttdk-neutral-100 space-y-3.5"
                        >
                            @csrf
                            <input type="hidden" name="tahun" value="{{ $tahun }}">
                            <input type="hidden" name="bulan" value="{{ $bulan }}">
                            <input type="hidden" name="bukti_indikator_id" :value="activeBuktiRow.id">

                            <div>
                                <label for="bukti_files_input" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                    Unggah Berkas Bukti (Bisa Pilih Banyak File)
                                </label>
                                <input
                                    id="bukti_files_input"
                                    type="file"
                                    name="files[]"
                                    multiple
                                    required
                                    accept=".pdf,.xlsx,.xls,.csv,.jpg,.jpeg,.png"
                                    class="block w-full text-sm text-ttdk-neutral-700 file:mr-3 file:min-h-10 file:px-4 file:py-2 file:rounded-xl file:border-0 file:bg-ttdk-brand-subtle file:text-xs file:font-semibold file:text-ttdk-brand-700 hover:file:bg-ttdk-brand-100 border border-ttdk-neutral-200 rounded-xl p-1.5"
                                >
                                <p class="text-xs text-ttdk-neutral-600 mt-1">
                                    Format: PDF, XLSX, XLS, CSV, JPG, atau PNG (maks. 5 MB per file, maks. 10 file per unggahan).
                                </p>
                                @if ($errors->has('files') || $errors->has('files.*'))
                                    <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-700 flex items-center gap-1">
                                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                        <span>{{ $errors->first('files') ?: $errors->first('files.*') }}</span>
                                    </p>
                                @endif
                            </div>

                            <div>
                                <label for="bukti_keterangan_input" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                    Keterangan Berkas (Opsional)
                                </label>
                                <input
                                    id="bukti_keterangan_input"
                                    type="text"
                                    name="keterangan"
                                    value="{{ old('keterangan', '') }}"
                                    maxlength="255"
                                    placeholder="Misal: Register Kohort Ibu Hamil Juni {{ $tahun }}"
                                    class="w-full min-h-11 px-3.5 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                                >
                            </div>

                            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                                <button
                                    type="button"
                                    @click="closeBuktiModal()"
                                    class="min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 cursor-pointer"
                                >
                                    Tutup
                                </button>
                                <button
                                    type="submit"
                                    class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 cursor-pointer"
                                >
                                    <i class="fa-solid fa-cloud-arrow-up text-xs" aria-hidden="true"></i>
                                    <span>Unggah Bukti</span>
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="rounded-xl bg-ttdk-warning-100 border border-(--ttdk-stroke-status-warning) px-4 py-3 text-xs font-semibold text-(--ttdk-text-icon-status-warning-strong)">
                            Periode {{ $namaBulan }} {{ $tahun }} sudah dikunci. Berkas bukti tidak dapat ditambah atau dihapus.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Modal Konfirmasi Kunci / Buka Kunci Periode --}}
        @if ($canLockPeriode)
            <div
            x-show="periodeModalOpen"
            x-modal-trap="periodeModalOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-periode-title"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
        >
            <div
                x-show="periodeModalOpen"
                x-transition.opacity
                @click="closePeriodeModal()"
                class="fixed inset-0 bg-ttdk-black/40"
                aria-hidden="true"
            ></div>

            <div
                x-show="periodeModalOpen"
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
                        <h2 id="modal-periode-title" class="text-base font-bold text-ttdk-black">
                            {{ $isLocked ? "Buka Kunci Periode {$namaBulan} {$tahun}" : "Kunci Periode {$namaBulan} {$tahun}" }}
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            {{ $isLocked ? 'Membuka kunci akan mengizinkan pembaruan kembali angka capaian dan catatan pada periode ini.' : 'Mengunci periode akan menonaktifkan pengubahan data capaian hingga kunci dibuka kembali.' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closePeriodeModal()"
                        aria-label="Tutup dialog status periode"
                        class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-600 hover:bg-ttdk-neutral-50 hover:text-ttdk-black transition-colors cursor-pointer shrink-0"
                    >
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>

                <form
                    method="POST"
                    action="{{ route($isLocked ? "{$routePrefix}.periode.unlock" : "{$routePrefix}.periode.lock") }}"
                    class="p-5 space-y-4"
                >
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <input type="hidden" name="bulan" value="{{ $bulan }}">

                    <div>
                        <label for="catatan_kunci_input" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Catatan {{ $isLocked ? 'Pembukaan Kunci' : 'Penguncian' }} (Opsional)
                        </label>
                        <textarea
                            x-ref="catatanKunciInput"
                            id="catatan_kunci_input"
                            name="catatan_kunci"
                            rows="3"
                            maxlength="1000"
                            placeholder="{{ $isLocked ? 'Misal: Dibuka kembali untuk koreksi angka kunjungan' : 'Misal: Verifikasi akhir bulan selesai dan siap dilaporkan' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('catatan_kunci') ? 'border-ttdk-error-500' : 'border-ttdk-neutral-200' }}"
                        >{{ old('catatan_kunci', '') }}</textarea>
                        @error('catatan_kunci')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-700 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-ttdk-neutral-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                        <button
                            type="button"
                            @click="closePeriodeModal()"
                            class="min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                        >
                            <i class="fa-solid {{ $isLocked ? 'fa-lock-open' : 'fa-lock' }} text-xs shrink-0" aria-hidden="true"></i>
                            <span>{{ $isLocked ? 'Buka Kunci Periode' : 'Kunci Periode' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
@endsection
