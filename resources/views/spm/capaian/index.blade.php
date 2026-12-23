@extends('layouts.app')

@section('title', "Input Capaian Bulanan SPM {$monthOptions[$bulan]} {$tahun} - PKM Merdeka")

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.') . '.spm'
            : 'spm';

        $namaBulan = $monthOptions[$bulan] ?? (string) $bulan;
        $prevMonthDate = \Illuminate\Support\Carbon::create((int) $tahun, (int) $bulan, 1)->subMonth();
        $nextMonthDate = \Illuminate\Support\Carbon::create((int) $tahun, (int) $bulan, 1)->addMonth();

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
                $initialPersenFormatted = 'Belum ada target';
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
            'klaster_nama' => $row['indikator']->unit?->nama_unit ?? '',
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
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5 pb-24 sm:pb-8"
        x-data="{
            rows: @js($rowsAlpineState),
            initialSnapshot: @js($initialSnapshot),
            targetProporsional: @js((float) $targetProporsionalPersen),
            activeStep: @js($initialStep),
            viewMode: @js($defaultViewMode ?? 'table'),
            activeIndikatorIndex: @js($hasItemErrors ? (int) $firstErrorIndikatorIndex : 0),
            tableSearch: '',
            tableFilter: 'all',
            periodeModalOpen: @js($hasPeriodeModalErrors),
            buktiModalOpen: @js($reopenBuktiIndex !== false),
            activeBuktiIndex: @js($reopenBuktiIndex !== false ? (int) $reopenBuktiIndex : 0),
            selectedUploadFiles: [],
            setStep(step) {
                this.activeStep = step;
                window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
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
            adjustValue(index, delta) {
                const row = this.rows[index];
                if (!row) return;
                row.jumlah_dilayani = Math.max(0, this.sanitizedValue(row.jumlah_dilayani) + delta);
            },
            appendPreset(index, field, text) {
                const row = this.rows[index];
                if (!row) return;
                const current = String(row[field] || '').trim();
                if (current === '') {
                    row[field] = text;
                } else if (!current.toLowerCase().includes(text.toLowerCase())) {
                    row[field] = current + '; ' + text;
                }
            },
            matchesTableFilter(index) {
                const row = this.rows[index];
                if (!row) return false;
                const val = this.sanitizedValue(row.jumlah_dilayani);
                if (this.tableFilter === 'empty' && val > 0) return false;
                if (this.tableFilter === 'filled' && val <= 0) return false;
                const q = this.tableSearch.trim().toLowerCase();
                if (q === '') return true;
                return (row.kode + ' ' + row.nama_indikator + ' ' + row.klaster_nama).toLowerCase().includes(q);
            },
            get visibleTableCount() {
                return this.rows.filter((_, idx) => this.matchesTableFilter(idx)).length;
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
                this.selectedUploadFiles = [];
                this.buktiModalOpen = true;
            },
            closeBuktiModal() {
                this.buktiModalOpen = false;
            },
            handleFileSelection(event) {
                const files = Array.from(event.target?.files || []);
                this.selectedUploadFiles = files.map((file) => ({
                    name: file.name,
                    sizeLabel: file.size >= 1048576
                        ? (file.size / 1048576).toFixed(2) + ' MB'
                        : Math.max(1, Math.round(file.size / 1024)) + ' KB',
                    tooLarge: file.size > 5 * 1024 * 1024,
                }));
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
            progressWidth(index) {
                const pct = this.persenYtd(index);
                if (pct === null) return 0;
                return Math.min(100, Math.max(0, pct));
            },
            formatPersenYtd(index) {
                const pct = this.persenYtd(index);
                if (pct === null) return 'Belum ada target';
                return pct.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 }) + '%';
            },
            isOverTarget(index) {
                const pct = this.persenYtd(index);
                return pct !== null && pct > 100;
            },
            liveStatusText(index) {
                const pct = this.persenYtd(index);
                if (pct === null) return 'Target tahunan belum diisi';
                if (pct >= this.targetProporsional) return 'Memenuhi patokan bulan ini';
                if (pct >= this.targetProporsional * 0.8) return 'Hampir memenuhi patokan';
                return 'Masih di bawah patokan bulan ini';
            },
            liveStatusBadgeClass(index) {
                const pct = this.persenYtd(index);
                if (pct === null) return 'bg-ttdk-neutral-100 text-ttdk-neutral-700';
                if (pct >= this.targetProporsional) return 'bg-ttdk-success-100 text-ttdk-success-700';
                if (pct >= this.targetProporsional * 0.8) return 'bg-ttdk-warning-100 text-ttdk-warning-700';
                return 'bg-ttdk-error-100 text-ttdk-error-700';
            },
            liveBarClass(index) {
                const pct = this.persenYtd(index);
                if (pct === null) return 'bg-ttdk-neutral-300';
                if (pct >= this.targetProporsional) return 'bg-ttdk-brand-700';
                if (pct >= this.targetProporsional * 0.8) return 'bg-ttdk-warning-500';
                return 'bg-ttdk-error-500';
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
            get completionPercent() {
                if (this.rows.length === 0) return 0;
                return Math.round((this.filledCount / this.rows.length) * 100);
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
        {{-- Navigasi Modul SPM --}}
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'capaian'])

        {{-- Hero Workspace Band (SATUSEHAT Deep Teal) --}}
        <section class="spm-hero space-y-5" aria-label="Ringkasan Pengisian Capaian SPM" aria-live="polite">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700' : 'bg-ttdk-success-100 text-ttdk-success-700' }}">
                            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
                            <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
                        </span>
                        <span class="text-xs font-semibold text-ttdk-brand-100 tabular-nums">
                            Patokan bulan {{ $namaBulan }}: <strong class="text-white">{{ number_format($targetProporsionalPersen, 1, ',', '.') }}%</strong>
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Input Capaian Bulanan SPM
                    </h1>

                    @if ($isLocked)
                        <p class="text-sm text-ttdk-brand-100">
                            Dikunci oleh <strong class="text-white">{{ $periode?->pengunci?->name ?? 'Pengguna' }}</strong> pada <strong class="text-white">{{ $dikunciPadaWib }} WIB</strong>.
                            @if ($periode?->catatan_kunci)
                                Catatan: {{ $periode->catatan_kunci }}.
                            @endif
                        </p>
                    @else
                        <p class="text-sm text-ttdk-brand-100">
                            Isi angka layanan bulan <strong class="text-white">{{ $namaBulan }} {{ $tahun }}</strong>. Semua persentase dan akumulasi tahunan dihitung otomatis oleh sistem.
                        </p>
                    @endif
                </div>

                {{-- Kontrol Cepat Periode & Kunci --}}
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route("{$routePrefix}.capaian.index", ['tahun' => $prevMonthDate->year, 'bulan' => $prevMonthDate->month, 'step' => 2]) }}"
                        aria-label="Bulan sebelumnya"
                        class="spm-hero-control min-w-11 inline-flex items-center justify-center px-3"
                    >
                        <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                    </a>

                    <button
                        type="button"
                        @click="setStep(1)"
                        class="spm-hero-control inline-flex items-center gap-2"
                    >
                        <i class="fa-regular fa-calendar text-xs" aria-hidden="true"></i>
                        <span>{{ $namaBulan }} {{ $tahun }}</span>
                    </button>

                    <a
                        href="{{ route("{$routePrefix}.capaian.index", ['tahun' => $nextMonthDate->year, 'bulan' => $nextMonthDate->month, 'step' => 2]) }}"
                        aria-label="Bulan berikutnya"
                        class="spm-hero-control min-w-11 inline-flex items-center justify-center px-3"
                    >
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </a>

                    @if ($canLockPeriode)
                        <button
                            type="button"
                            @click="openPeriodeModal()"
                            class="min-h-11 px-4 py-2 rounded-xl text-sm font-bold inline-flex items-center justify-center gap-2 transition-colors {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-warning-700 hover:bg-ttdk-warning-200' : 'bg-white text-ttdk-brand-900 hover:bg-ttdk-brand-100' }}"
                        >
                            <i class="fa-solid {{ $isLocked ? 'fa-lock-open' : 'fa-lock' }} text-xs" aria-hidden="true"></i>
                            <span>{{ $isLocked ? 'Buka Kunci Periode' : 'Kunci Periode' }}</span>
                        </button>
                    @endif
                </div>
            </div>

            @if ($indikatorList->isNotEmpty())
                <div class="pt-4 border-t border-white/15 grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                    <div class="md:col-span-8 space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-semibold text-ttdk-brand-100 tabular-nums">
                            <span>Kemajuan Pengisian {{ $namaBulan }} {{ $tahun }}</span>
                            <span class="text-white font-bold">
                                <span x-text="filledCount">{{ $rowsPrepared->filter(fn (array $row): bool => $row['jumlah_dilayani'] > 0)->count() }}</span> dari {{ $indikatorList->count() }} indikator terisi (<span x-text="completionPercent">0</span>%)
                            </span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-white/15 overflow-hidden">
                            <div class="h-full rounded-full bg-ttdk-brand-300 transition-all" :style="'width: ' + completionPercent + '%'"></div>
                        </div>
                    </div>

                    <div class="md:col-span-4 flex items-center justify-between md:justify-end gap-4 text-xs tabular-nums">
                        <div class="text-left md:text-right">
                            <span class="block text-ttdk-brand-200">Total Bulan Ini</span>
                            <strong class="text-lg font-extrabold text-white" x-text="totalBulanIni.toLocaleString('id-ID')">{{ number_format($rowsPrepared->sum('jumlah_dilayani'), 0, ',', '.') }}</strong>
                        </div>
                        <div class="text-left md:text-right pl-4 border-l border-white/15">
                            <span class="block text-ttdk-brand-200">Bukti Terlampir</span>
                            <strong class="text-lg font-extrabold text-white"><span x-text="buktiReadyCount">0</span>/{{ $indikatorList->count() }}</strong>
                        </div>
                    </div>
                </div>
            @endif
        </section>

        {{-- Stepper 4 Langkah --}}
        @if ($indikatorList->isNotEmpty())
            @include('spm.capaian.partials.stepper')
        @endif

        @include('components.flash-alerts')

        {{-- Langkah 1: Pilih Periode --}}
        @if ($indikatorList->isNotEmpty())
            @include('spm.capaian.partials.step-periode')
        @endif

        {{-- Langkah 2: Form & Tabel Input Capaian --}}
        <section
            @if ($indikatorList->isNotEmpty()) x-show="activeStep === 2" @endif
            class="spm-surface overflow-hidden"
        >
            <div class="px-5 sm:px-6 py-4 border-b border-ttdk-neutral-200 bg-ttdk-neutral-50/70 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-ttdk-black">
                        {{ $canFillAllIndikators ? 'Realisasi 12 Indikator SPM' : 'Realisasi Indikator SPM Tugas Anda' }} ({{ $namaBulan }} {{ $tahun }})
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Gunakan <strong>Formulir Terpandu</strong> untuk mengisi satu indikator per layar dengan panduan lengkap, atau <strong>Tabel Cepat</strong> untuk mengisi banyak baris sekaligus.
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
                            :class="viewMode === 'guided' ? 'bg-ttdk-brand-800 text-white' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50'"
                            class="min-h-11 px-3.5 py-2 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition-colors"
                        >
                            <i class="fa-solid fa-list-check text-xs" aria-hidden="true"></i>
                            <span>Formulir Terpandu</span>
                        </button>
                        <button
                            type="button"
                            @click="setViewMode('table')"
                            :aria-pressed="(viewMode === 'table').toString()"
                            :class="viewMode === 'table' ? 'bg-ttdk-brand-800 text-white' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50'"
                            class="min-h-11 px-3.5 py-2 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition-colors"
                        >
                            <i class="fa-solid fa-table-cells text-xs" aria-hidden="true"></i>
                            <span>Tabel Cepat</span>
                        </button>
                    </div>
                @endif
            </div>

            @if ($indikatorList->isEmpty())
                <div class="px-6 py-14 text-center max-w-lg mx-auto space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-pen-to-square text-xl" aria-hidden="true"></i>
                    </div>
                    @if (! $canFillAllIndikators)
                        <h3 class="text-base font-bold text-ttdk-black">
                            Belum ada indikator SPM yang ditugaskan kepada Anda
                        </h3>
                        <p class="text-sm text-ttdk-neutral-600">
                            Anda hanya dapat mengisi capaian untuk indikator SPM yang ditugaskan kepada Anda sebagai Penanggung Jawab (PJ). Hubungi Admin atau Kepala TU jika penugasan belum diatur.
                        </p>
                    @else
                        <h3 class="text-base font-bold text-ttdk-black">
                            Belum ada indikator SPM aktif
                        </h3>
                        <p class="text-sm text-ttdk-neutral-600">
                            Saat ini belum tersedia indikator SPM aktif untuk periode {{ $namaBulan }} {{ $tahun }}. Aktifkan indikator melalui menu Master Indikator terlebih dahulu.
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
                    <div x-show="viewMode === 'table'">
                        <div class="px-5 sm:px-6 py-3.5 border-b border-ttdk-neutral-100 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="relative flex-1 max-w-sm">
                                <label for="capaian_table_search" class="sr-only">Cari indikator SPM</label>
                                <i class="fa-solid fa-magnifying-glass text-xs text-ttdk-neutral-600 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                                <input
                                    id="capaian_table_search"
                                    type="search"
                                    x-model="tableSearch"
                                    placeholder="Cari kode atau nama indikator..."
                                    class="spm-input pl-9 py-2 text-sm"
                                >
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Saring baris indikator">
                                <button
                                    type="button"
                                    @click="tableFilter = 'all'"
                                    :aria-pressed="(tableFilter === 'all').toString()"
                                    :class="tableFilter === 'all' ? 'bg-ttdk-brand-800 text-white border-ttdk-brand-800' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                                    class="min-h-11 px-3.5 py-1.5 rounded-xl border text-xs font-bold transition-colors"
                                >
                                    Semua ({{ $rowsPrepared->count() }})
                                </button>
                                <button
                                    type="button"
                                    @click="tableFilter = 'empty'"
                                    :aria-pressed="(tableFilter === 'empty').toString()"
                                    :class="tableFilter === 'empty' ? 'bg-ttdk-brand-800 text-white border-ttdk-brand-800' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                                    class="min-h-11 px-3.5 py-1.5 rounded-xl border text-xs font-bold transition-colors tabular-nums"
                                >
                                    Belum Diisi (<span x-text="rows.length - filledCount">0</span>)
                                </button>
                                <button
                                    type="button"
                                    @click="tableFilter = 'filled'"
                                    :aria-pressed="(tableFilter === 'filled').toString()"
                                    :class="tableFilter === 'filled' ? 'bg-ttdk-brand-800 text-white border-ttdk-brand-800' : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-700'"
                                    class="min-h-11 px-3.5 py-1.5 rounded-xl border text-xs font-bold transition-colors tabular-nums"
                                >
                                    Sudah Diisi (<span x-text="filledCount">0</span>)
                                </button>
                            </div>
                        </div>

                        <div x-show="visibleTableCount === 0" x-cloak class="px-6 py-10 text-center space-y-2">
                            <p class="text-sm font-bold text-ttdk-black">Tidak ada indikator yang cocok dengan pencarian Anda</p>
                            <button
                                type="button"
                                @click="tableSearch = ''; tableFilter = 'all'"
                                class="min-h-11 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-brand-700 hover:border-ttdk-brand-700"
                            >
                                Tampilkan Semua Indikator
                            </button>
                        </div>

                        {{-- Kartu Baris Terstruktur (Lebih Lega daripada Tabel Sempit) --}}
                        <div x-show="visibleTableCount > 0" class="divide-y divide-ttdk-neutral-200">
                            @foreach ($rowsPrepared as $row)
                                @php
                                    $indikator = $row['indikator'];
                                    $index = $row['index'];
                                    $jumlahErrorKey = "items.{$index}.jumlah_dilayani";
                                    $kendalaErrorKey = "items.{$index}.kendala";
                                    $rtlErrorKey = "items.{$index}.rencana_tindak_lanjut";
                                @endphp
                                <div
                                    x-show="matchesTableFilter({{ $index }})"
                                    class="transition-colors"
                                >
                                    <div class="p-4 sm:px-6 sm:py-5 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center hover:bg-ttdk-neutral-50/60">
                                        {{-- Info Indikator --}}
                                        <div class="lg:col-span-5 space-y-1">
                                            <input
                                                type="hidden"
                                                name="items[{{ $index }}][indikator_id]"
                                                value="{{ $indikator->id }}"
                                                :disabled="viewMode !== 'table'"
                                            >
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-xs font-bold text-ttdk-brand-800 tabular-nums">
                                                    {{ $indikator->kode }}
                                                </span>
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold"
                                                    :class="sanitizedValue(rows[{{ $index }}]?.jumlah_dilayani) > 0 ? 'bg-ttdk-success-100 text-ttdk-success-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700'"
                                                    x-text="sanitizedValue(rows[{{ $index }}]?.jumlah_dilayani) > 0 ? 'Terisi' : 'Belum diisi'"
                                                ></span>
                                            </div>
                                            <p class="text-sm sm:text-base font-bold text-ttdk-black leading-snug">
                                                {{ $indikator->nama_indikator }}
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-600">
                                                {{ $indikator->unit?->nama_unit ?? 'Belum dipetakan' }} | PJ: <strong class="text-ttdk-neutral-800">{{ $indikator->pjUser?->name ?? 'Belum ditentukan' }}</strong>
                                            </p>
                                        </div>

                                        {{-- Input Angka Bulan Ini --}}
                                        <div class="lg:col-span-3 space-y-1">
                                            <label for="capaian_jumlah_{{ $index }}" class="block text-xs font-bold text-ttdk-neutral-800">
                                                Dilayani Bulan {{ $namaBulan }} ({{ $indikator->satuan_sasaran }})
                                            </label>
                                            <input
                                                id="capaian_jumlah_{{ $index }}"
                                                type="number"
                                                name="items[{{ $index }}][jumlah_dilayani]"
                                                x-model.number="rows[{{ $index }}].jumlah_dilayani"
                                                @focus="$event.target.select()"
                                                @wheel.prevent
                                                value="{{ $row['jumlah_dilayani'] }}"
                                                min="0"
                                                step="1"
                                                inputmode="numeric"
                                                required
                                                :disabled="{{ $isLocked ? 'true' : "viewMode !== 'table'" }}"
                                                class="spm-input min-h-12 text-base font-extrabold tabular-nums {{ $errors->has($jumlahErrorKey) ? 'border-ttdk-error-600' : '' }}"
                                            >
                                            @error($jumlahErrorKey)
                                                <p role="alert" class="text-xs font-semibold text-ttdk-error-700 flex items-center gap-1">
                                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                    <span>{{ $message }}</span>
                                                </p>
                                            @enderror
                                        </div>

                                        {{-- Live YTD Progress --}}
                                        <div class="lg:col-span-2 space-y-1.5 tabular-nums" aria-live="polite">
                                            <div class="flex items-baseline justify-between gap-1 text-xs">
                                                <span class="font-extrabold text-ttdk-black text-sm" x-text="totalYtd({{ $index }}).toLocaleString('id-ID')">
                                                    {{ number_format($row['initial_total_ytd'], 0, ',', '.') }}
                                                </span>
                                                <span class="font-bold text-ttdk-brand-700" x-text="formatPersenYtd({{ $index }})">
                                                    {{ $row['initial_persen_formatted'] }}
                                                </span>
                                            </div>
                                            <div class="h-2 w-full rounded-full bg-ttdk-neutral-100 overflow-hidden">
                                                <div class="h-full rounded-full transition-all" :class="liveBarClass({{ $index }})" :style="'width: ' + progressWidth({{ $index }}) + '%'"></div>
                                            </div>
                                            <p class="text-[11px] text-ttdk-neutral-600">
                                                Lalu: {{ number_format($row['ytd_sebelumnya'], 0, ',', '.') }} | Target: {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : '-' }}
                                            </p>
                                            <span
                                                x-show="isOverTarget({{ $index }})"
                                                @if (! $row['initial_melebihi_target']) x-cloak @endif
                                                class="inline-flex items-center gap-1 rounded-full bg-ttdk-info-100 px-2 py-0.5 text-[11px] font-bold text-ttdk-info-700"
                                            >
                                                <i class="fa-solid fa-circle-info text-[10px]" aria-hidden="true"></i>
                                                <span x-text="isOverTarget({{ $index }}) ? 'Melebihi Target' : ''">{{ $row['initial_melebihi_target'] ? 'Melebihi Target' : '' }}</span>
                                            </span>
                                        </div>

                                        {{-- Tombol Bukti & Catatan --}}
                                        <div class="lg:col-span-2 flex flex-row lg:flex-col gap-2">
                                            <button
                                                type="button"
                                                @click="openBuktiModal({{ $index }})"
                                                class="flex-1 min-h-11 px-3 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 text-xs font-bold text-ttdk-neutral-800 inline-flex items-center justify-center gap-1.5 transition-colors"
                                            >
                                                <i class="fa-solid fa-paperclip text-xs shrink-0" aria-hidden="true"></i>
                                                <span>Bukti</span>
                                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold tabular-nums {{ $row['bukti_count'] > 0 ? 'bg-ttdk-info-100 text-ttdk-info-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700' }}">
                                                    {{ $row['bukti_count'] }}
                                                </span>
                                            </button>

                                            <button
                                                type="button"
                                                @click="toggleNotes({{ $index }})"
                                                :aria-expanded="rows[{{ $index }}].expanded.toString()"
                                                aria-controls="kendala-rtl-panel-{{ $index }}"
                                                class="flex-1 min-h-11 px-3 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 text-xs font-bold text-ttdk-neutral-800 inline-flex items-center justify-center gap-1.5 transition-colors"
                                            >
                                                <i class="fa-solid fa-comment-medical text-xs shrink-0" aria-hidden="true"></i>
                                                <span>Kendala &amp; RTL</span>
                                                <span
                                                    x-show="hasNotes({{ $index }})"
                                                    @if (! $row['has_notes']) x-cloak @endif
                                                    class="w-2 h-2 rounded-full bg-ttdk-brand-700"
                                                    aria-label="Terisi"
                                                ></span>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Panel Expandable Kendala & RTL --}}
                                    <div
                                        id="kendala-rtl-panel-{{ $index }}"
                                        x-show="rows[{{ $index }}].expanded"
                                        @if (! $row['has_note_errors']) x-cloak @endif
                                        class="px-4 sm:px-6 pb-5 pt-4 bg-ttdk-neutral-50 border-t border-ttdk-neutral-100"
                                    >
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label for="capaian_kendala_{{ $index }}" class="block text-xs font-bold text-ttdk-neutral-800 mb-1.5">
                                                    Kendala Pelaksanaan ({{ $indikator->kode }})
                                                </label>
                                                <textarea
                                                    id="capaian_kendala_{{ $index }}"
                                                    name="items[{{ $index }}][kendala]"
                                                    x-model="rows[{{ $index }}].kendala"
                                                    rows="2"
                                                    maxlength="2000"
                                                    :disabled="{{ $isLocked ? 'true' : "viewMode !== 'table'" }}"
                                                    placeholder="Catat hambatan pelayanan di lapangan (opsional)"
                                                    class="spm-input min-h-20 {{ $errors->has($kendalaErrorKey) ? 'border-ttdk-error-600' : '' }}"
                                                >{{ $row['kendala'] }}</textarea>
                                                @error($kendalaErrorKey)
                                                    <p role="alert" class="mt-1 text-xs font-semibold text-ttdk-error-700 flex items-center gap-1">
                                                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                        <span>{{ $message }}</span>
                                                    </p>
                                                @enderror
                                            </div>

                                            <div>
                                                <label for="capaian_rtl_{{ $index }}" class="block text-xs font-bold text-ttdk-neutral-800 mb-1.5">
                                                    Rencana Tindak Lanjut ({{ $indikator->kode }})
                                                </label>
                                                <textarea
                                                    id="capaian_rtl_{{ $index }}"
                                                    name="items[{{ $index }}][rencana_tindak_lanjut]"
                                                    x-model="rows[{{ $index }}].rencana_tindak_lanjut"
                                                    rows="2"
                                                    maxlength="2000"
                                                    :disabled="{{ $isLocked ? 'true' : "viewMode !== 'table'" }}"
                                                    placeholder="Catat langkah perbaikan untuk bulan depan (opsional)"
                                                    class="spm-input min-h-20 {{ $errors->has($rtlErrorKey) ? 'border-ttdk-error-600' : '' }}"
                                                >{{ $row['rencana_tindak_lanjut'] }}</textarea>
                                                @error($rtlErrorKey)
                                                    <p role="alert" class="mt-1 text-xs font-semibold text-ttdk-error-700 flex items-center gap-1">
                                                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                                        <span>{{ $message }}</span>
                                                    </p>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Action Bar Bawah Form --}}
                    <div class="px-5 sm:px-6 py-4 border-t border-ttdk-neutral-200 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        @if ($isLocked)
                            <div class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-ttdk-warning-700">
                                <i class="fa-solid fa-lock shrink-0" aria-hidden="true"></i>
                                <span>
                                    Periode {{ $namaBulan }} {{ $tahun }} sudah dikunci. Buka kunci periode terlebih dahulu untuk mengubah angka.
                                </span>
                            </div>
                        @else
                            <p class="text-xs sm:text-sm text-ttdk-neutral-700">
                                Klik <strong>Simpan Capaian Bulan Ini</strong> agar data langsung tercatat di Dashboard dan Laporan.
                            </p>
                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full sm:w-auto justify-end">
                                <button
                                    type="button"
                                    @click="setStep(3)"
                                    class="min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 text-sm font-semibold text-ttdk-neutral-800 inline-flex items-center justify-center gap-2 shrink-0 transition-colors"
                                >
                                    <span>Lanjut ke Bukti</span>
                                    <i class="fa-solid fa-arrow-right text-xs shrink-0" aria-hidden="true"></i>
                                </button>
                                <button
                                    type="submit"
                                    class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-sm font-bold text-white inline-flex items-center justify-center gap-2 shrink-0 transition-colors"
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

        {{-- Langkah 3 & 4 --}}
        @if ($indikatorList->isNotEmpty())
            @include('spm.capaian.partials.step-bukti')
            @include('spm.capaian.partials.step-review')
        @endif

        {{-- Bilah Simpan Mengambang --}}
        @if (! $isLocked && $indikatorList->isNotEmpty())
            <div
                x-show="hasUnsavedChanges && activeStep === 2"
                x-cloak
                role="status"
                class="fixed bottom-4 left-3 right-3 sm:left-auto sm:right-6 sm:max-w-lg z-30 rounded-2xl border-2 border-ttdk-brand-800 bg-white shadow-ttdk-lg px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-ttdk-warning-500 shrink-0" aria-hidden="true"></span>
                    <p class="text-xs sm:text-sm font-bold text-ttdk-black">
                        Ada perubahan angka yang belum disimpan.
                    </p>
                </div>
                <button
                    type="button"
                    @click="submitCapaianForm()"
                    class="min-h-11 px-4 py-2 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-xs sm:text-sm font-bold text-white inline-flex items-center justify-center gap-2 shrink-0 transition-colors"
                >
                    <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i>
                    <span>Simpan Sekarang</span>
                </button>
            </div>
        @endif

        {{-- Modal Bukti Laporan --}}
        <div
            x-show="buktiModalOpen"
            x-modal-trap="buktiModalOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-bukti-title"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
        >
            <div x-show="buktiModalOpen" x-transition.opacity @click="closeBuktiModal()" class="fixed inset-0 bg-ttdk-black/45" aria-hidden="true"></div>

            <div
                x-show="buktiModalOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative z-10 w-full sm:max-w-2xl bg-white border border-ttdk-neutral-200 rounded-t-2xl sm:rounded-2xl shadow-ttdk-lg max-h-[92vh] overflow-y-auto"
            >
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-center justify-between gap-3 sticky top-0 bg-white z-10">
                    <div>
                        <h2 id="modal-bukti-title" class="text-base font-bold text-ttdk-black">
                            Bukti Laporan (<span x-text="activeBuktiRow.kode" class="font-mono text-ttdk-brand-700"></span>): {{ $namaBulan }} {{ $tahun }}
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5" x-text="activeBuktiRow.nama_indikator"></p>
                    </div>
                    <button
                        type="button"
                        @click="closeBuktiModal()"
                        aria-label="Tutup dialog bukti laporan"
                        class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 hover:text-ttdk-black shrink-0"
                    >
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="p-5 space-y-5">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold text-ttdk-black">
                                Berkas Terunggah (<span class="tabular-nums" x-text="activeBuktiRow.bukti_items.length"></span>)
                            </h3>
                            <span class="text-xs text-ttdk-neutral-600">Opsional, tersimpan di penyimpanan privat</span>
                        </div>

                        <template x-if="activeBuktiRow.bukti_items.length === 0">
                            <div class="rounded-xl border border-dashed border-ttdk-neutral-300 bg-ttdk-neutral-50 px-4 py-6 text-center text-xs text-ttdk-neutral-700">
                                Belum ada berkas bukti untuk indikator ini pada periode {{ $namaBulan }} {{ $tahun }}.
                            </div>
                        </template>

                        <div class="divide-y divide-ttdk-neutral-100 border border-ttdk-neutral-200 rounded-xl overflow-hidden" x-show="activeBuktiRow.bukti_items.length > 0">
                            <template x-for="bukti in activeBuktiRow.bukti_items" :key="bukti.id">
                                <div class="p-3.5 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-1">
                                        <p class="text-sm font-semibold text-ttdk-black truncate" x-text="bukti.nama_file_asli"></p>
                                        <p class="text-xs text-ttdk-neutral-600 tabular-nums">
                                            <span x-text="bukti.ukuran"></span> | Diunggah oleh <span class="font-semibold text-ttdk-neutral-800" x-text="bukti.pengunggah"></span> pada <span x-text="bukti.waktu_wib"></span> WIB
                                        </p>
                                        <p class="text-xs text-ttdk-neutral-700" x-show="bukti.keterangan" x-text="bukti.keterangan"></p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        @if ($canDownloadBukti)
                                            <template x-if="bukti.is_previewable">
                                                <a :href="bukti.preview_url" target="_blank" rel="noopener noreferrer" class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 inline-flex items-center gap-1.5">
                                                    <i class="fa-solid fa-eye text-[11px]" aria-hidden="true"></i>
                                                    <span>Pratinjau</span>
                                                </a>
                                            </template>
                                            <a :href="bukti.download_url" class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg border border-ttdk-brand-700 bg-ttdk-brand-subtle text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-100 inline-flex items-center gap-1.5">
                                                <i class="fa-solid fa-download text-[11px]" aria-hidden="true"></i>
                                                <span>Unduh</span>
                                            </a>
                                        @endif

                                        @if (! $isLocked)
                                            <form method="POST" :action="bukti.destroy_url" class="inline-flex items-center gap-1.5" x-data="{ confirmingDelete: false }" @click.outside="confirmingDelete = false">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" x-show="!confirmingDelete" @click="confirmingDelete = true" class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg border border-ttdk-error-200 bg-ttdk-error-50 text-xs font-semibold text-ttdk-error-700 hover:bg-ttdk-error-100 inline-flex items-center gap-1.5">
                                                    <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                                    <span>Hapus</span>
                                                </button>
                                                <template x-if="confirmingDelete">
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <button type="submit" class="min-h-11 sm:min-h-10 px-3 py-1.5 rounded-lg bg-ttdk-error-600 text-white text-xs font-semibold hover:bg-ttdk-error-700 inline-flex items-center gap-1.5">
                                                            <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                                            <span>Ya, Hapus</span>
                                                        </button>
                                                        <button type="button" @click="confirmingDelete = false" class="min-h-11 sm:min-h-10 px-2.5 py-1.5 rounded-lg border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 inline-flex items-center">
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

                    @if (! $isLocked)
                        <form method="POST" :action="activeBuktiRow.bukti_store_url" enctype="multipart/form-data" class="pt-4 border-t border-ttdk-neutral-100 space-y-4">
                            @csrf
                            <input type="hidden" name="tahun" value="{{ $tahun }}">
                            <input type="hidden" name="bulan" value="{{ $bulan }}">
                            <input type="hidden" name="bukti_indikator_id" :value="activeBuktiRow.id">

                            <div class="space-y-2">
                                <label for="bukti_files_input" class="block text-sm font-semibold text-ttdk-neutral-800">
                                    Pilih Berkas Bukti (Bisa Lebih dari Satu)
                                </label>
                                <label for="bukti_files_input" class="block rounded-2xl border-2 border-dashed border-ttdk-stroke-strong bg-ttdk-neutral-50/70 hover:border-ttdk-brand-700 hover:bg-ttdk-brand-subtle/30 p-5 text-center transition-colors">
                                    <div class="w-11 h-11 rounded-xl bg-white border border-ttdk-neutral-200 text-ttdk-brand-700 flex items-center justify-center mx-auto mb-2">
                                        <i class="fa-solid fa-cloud-arrow-up text-lg" aria-hidden="true"></i>
                                    </div>
                                    <p class="text-sm font-bold text-ttdk-black">Klik di sini untuk memilih foto, PDF, atau Excel</p>
                                    <p class="text-xs text-ttdk-neutral-600 mt-1">PDF, XLSX, XLS, CSV, JPG, PNG (maks. 5 MB per file, maks. 10 file).</p>
                                    <input id="bukti_files_input" type="file" name="files[]" multiple required @change="handleFileSelection($event)" accept=".pdf,.xlsx,.xls,.csv,.jpg,.jpeg,.png" class="sr-only">
                                </label>

                                <template x-if="selectedUploadFiles.length > 0">
                                    <ul class="rounded-xl border border-ttdk-neutral-200 bg-white divide-y divide-ttdk-neutral-100 text-xs">
                                        <template x-for="(file, fidx) in selectedUploadFiles" :key="fidx">
                                            <li class="px-3.5 py-2 flex items-center justify-between gap-2">
                                                <span class="font-semibold text-ttdk-black truncate" x-text="file.name"></span>
                                                <span class="shrink-0 font-bold tabular-nums" :class="file.tooLarge ? 'text-ttdk-error-700' : 'text-ttdk-neutral-700'" x-text="file.tooLarge ? file.sizeLabel + ' (Melebihi 5 MB)' : file.sizeLabel"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </template>

                                @if ($errors->has('files') || $errors->has('files.*'))
                                    <p role="alert" class="text-xs font-semibold text-ttdk-error-700 flex items-center gap-1">
                                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                        <span>{{ $errors->first('files') ?: $errors->first('files.*') }}</span>
                                    </p>
                                @endif
                            </div>

                            <div>
                                <label for="bukti_keterangan_input" class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">Keterangan Berkas (Opsional)</label>
                                <input id="bukti_keterangan_input" type="text" name="keterangan" value="{{ old('keterangan', '') }}" maxlength="255" placeholder="Contoh: Register Kohort Ibu Hamil {{ $namaBulan }} {{ $tahun }}" class="spm-input">
                            </div>

                            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                                <button type="button" @click="closeBuktiModal()" class="min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50">Tutup</button>
                                <button type="submit" class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-sm font-bold text-white inline-flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-cloud-arrow-up text-xs" aria-hidden="true"></i>
                                    <span>Unggah Bukti</span>
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="rounded-xl bg-ttdk-warning-100 border border-ttdk-stroke-warning px-4 py-3 text-xs font-semibold text-ttdk-warning-700">
                            Periode {{ $namaBulan }} {{ $tahun }} sudah dikunci. Berkas bukti tidak dapat ditambah atau dihapus.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Modal Kunci / Buka Kunci Periode --}}
        @if ($canLockPeriode)
            <div x-show="periodeModalOpen" x-modal-trap="periodeModalOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="modal-periode-title" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
                <div x-show="periodeModalOpen" x-transition.opacity @click="closePeriodeModal()" class="fixed inset-0 bg-ttdk-black/45" aria-hidden="true"></div>

                <div
                    x-show="periodeModalOpen"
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
                            <h2 id="modal-periode-title" class="text-base font-bold text-ttdk-black">
                                {{ $isLocked ? "Buka Kunci Periode {$namaBulan} {$tahun}" : "Kunci Periode {$namaBulan} {$tahun}" }}
                            </h2>
                            <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                {{ $isLocked ? 'Membuka kunci mengizinkan pembaruan angka capaian dan catatan pada bulan ini.' : 'Setelah dikunci, angka bulan ini bersifat baca saja hingga kunci dibuka kembali.' }}
                            </p>
                        </div>
                        <button type="button" @click="closePeriodeModal()" aria-label="Tutup dialog status periode" class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 hover:text-ttdk-black shrink-0">
                            <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route($isLocked ? "{$routePrefix}.periode.unlock" : "{$routePrefix}.periode.lock") }}" class="p-5 space-y-4">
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
                                placeholder="{{ $isLocked ? 'Contoh: Dibuka kembali untuk koreksi angka kunjungan' : 'Contoh: Verifikasi akhir bulan selesai dan siap dilaporkan' }}"
                                class="spm-input min-h-24 {{ $errors->has('catatan_kunci') ? 'border-ttdk-error-600' : '' }}"
                            >{{ old('catatan_kunci', '') }}</textarea>
                            @error('catatan_kunci')
                                <p role="alert" class="mt-1.5 text-xs font-semibold text-ttdk-error-700 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div class="pt-3 border-t border-ttdk-neutral-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                            <button type="button" @click="closePeriodeModal()" class="min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50">Batal</button>
                            <button type="submit" class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-sm font-bold text-white inline-flex items-center justify-center gap-2">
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
