{{-- Mode Formulir Terpandu: 2-Kolom Split Workspace (Checklist Kiri + Lembar Fokus Kanan) --}}
<div x-show="viewMode === 'guided'" x-cloak class="p-4 sm:p-6">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Panel Kiri: Checklist Daftar Indikator (Desktop Sticky, Mobile Horizontal Chips) --}}
        <aside class="lg:col-span-4 lg:sticky lg:top-20 space-y-3" aria-label="Daftar indikator SPM">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-700">
                    Daftar Indikator (<span class="tabular-nums text-ttdk-brand-700" x-text="filledCount">0</span>/{{ $rowsPrepared->count() }})
                </p>
                <span class="text-xs font-semibold text-ttdk-neutral-600 tabular-nums">
                    No. <span x-text="activeIndikatorIndex + 1">1</span>/{{ $rowsPrepared->count() }}
                </span>
            </div>

            {{-- Mobile: Horizontal Chip Selector --}}
            <div class="flex lg:hidden gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Pilih indikator SPM">
                @foreach ($rowsPrepared as $row)
                    @php
                        $index = $row['index'];
                        $indikator = $row['indikator'];
                        $rowHasError = $errors->has("items.{$index}.jumlah_dilayani")
                            || $errors->has("items.{$index}.kendala")
                            || $errors->has("items.{$index}.rencana_tindak_lanjut");
                    @endphp
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(activeIndikatorIndex === {{ $index }}).toString()"
                        @click="activeIndikatorIndex = {{ $index }}"
                        :class="activeIndikatorIndex === {{ $index }}
                            ? 'bg-ttdk-brand-800 text-white border-ttdk-brand-800'
                            : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200'"
                        class="min-h-11 px-3.5 py-2 rounded-xl border text-xs font-bold inline-flex items-center gap-1.5 shrink-0 tabular-nums transition-colors"
                    >
                        <span>{{ $indikator->kode }}</span>
                        <template x-if="sanitizedValue(rows[{{ $index }}]?.jumlah_dilayani) > 0">
                            <i class="fa-solid fa-circle-check text-[11px]" :class="activeIndikatorIndex === {{ $index }} ? 'text-ttdk-brand-200' : 'text-ttdk-success-700'" aria-hidden="true"></i>
                        </template>
                        @if ($rowHasError)
                            <span class="w-2 h-2 rounded-full bg-ttdk-error-600" aria-label="Ada kesalahan validasi"></span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- Desktop: Vertical Interactive Checklist --}}
            <div class="hidden lg:block rounded-2xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/60 p-2 space-y-1 max-h-[72vh] overflow-y-auto" role="tablist" aria-label="Checklist indikator SPM">
                @foreach ($rowsPrepared as $row)
                    @php
                        $index = $row['index'];
                        $indikator = $row['indikator'];
                        $rowHasError = $errors->has("items.{$index}.jumlah_dilayani")
                            || $errors->has("items.{$index}.kendala")
                            || $errors->has("items.{$index}.rencana_tindak_lanjut");
                    @endphp
                    <button
                        type="button"
                        role="tab"
                        id="guided-tab-{{ $index }}"
                        aria-controls="guided-panel-{{ $index }}"
                        :aria-selected="(activeIndikatorIndex === {{ $index }}).toString()"
                        @click="activeIndikatorIndex = {{ $index }}"
                        :class="activeIndikatorIndex === {{ $index }}
                            ? 'bg-ttdk-brand-800 text-white border-ttdk-brand-800'
                            : 'bg-white text-ttdk-neutral-800 border-transparent hover:border-ttdk-neutral-200'"
                        class="w-full min-h-12 px-3 py-2.5 rounded-xl border text-left flex items-start gap-2.5 transition-colors"
                    >
                        <span class="mt-0.5 shrink-0" aria-hidden="true">
                            <template x-if="sanitizedValue(rows[{{ $index }}]?.jumlah_dilayani) > 0">
                                <i class="fa-solid fa-circle-check text-sm" :class="activeIndikatorIndex === {{ $index }} ? 'text-ttdk-brand-200' : 'text-ttdk-success-700'"></i>
                            </template>
                            <template x-if="sanitizedValue(rows[{{ $index }}]?.jumlah_dilayani) <= 0">
                                <i class="fa-regular fa-circle text-sm" :class="activeIndikatorIndex === {{ $index }} ? 'text-ttdk-brand-200' : 'text-ttdk-neutral-400'"></i>
                            </template>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold tabular-nums" :class="activeIndikatorIndex === {{ $index }} ? 'text-ttdk-brand-100' : 'text-ttdk-brand-700'">
                                    {{ $indikator->kode }}
                                </span>
                                <span class="text-xs font-bold tabular-nums" :class="activeIndikatorIndex === {{ $index }} ? 'text-white' : 'text-ttdk-neutral-700'" x-text="sanitizedValue(rows[{{ $index }}]?.jumlah_dilayani).toLocaleString('id-ID')">
                                    {{ number_format($row['jumlah_dilayani'], 0, ',', '.') }}
                                </span>
                            </span>
                            <span class="block text-xs font-semibold leading-snug line-clamp-2 mt-0.5" :class="activeIndikatorIndex === {{ $index }} ? 'text-white' : 'text-ttdk-black'">
                                {{ $indikator->nama_indikator }}
                            </span>
                        </span>
                        @if ($rowHasError)
                            <span class="w-2.5 h-2.5 rounded-full bg-ttdk-error-600 mt-1 shrink-0" aria-label="Ada kesalahan validasi"></span>
                        @endif
                    </button>
                @endforeach
            </div>
        </aside>

        {{-- Panel Kanan: Lembar Fokus Pengisian 1 Indikator --}}
        <div class="lg:col-span-8">
            @foreach ($rowsPrepared as $row)
                @php
                    $indikator = $row['indikator'];
                    $index = $row['index'];
                    $jumlahErrorKey = "items.{$index}.jumlah_dilayani";
                    $kendalaErrorKey = "items.{$index}.kendala";
                    $rtlErrorKey = "items.{$index}.rencana_tindak_lanjut";
                @endphp
                <article
                    id="guided-panel-{{ $index }}"
                    role="tabpanel"
                    aria-labelledby="guided-tab-{{ $index }}"
                    x-show="activeIndikatorIndex === {{ $index }}"
                    class="rounded-2xl border border-ttdk-neutral-200 bg-white overflow-hidden"
                >
                    {{-- Header Lembar Indikator --}}
                    <div class="px-5 sm:px-7 py-5 bg-ttdk-neutral-50/80 border-b border-ttdk-neutral-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-lg bg-ttdk-brand-800 px-2.5 py-1 font-mono text-xs font-bold text-white tabular-nums">
                                    {{ $indikator->kode }}
                                </span>
                                <span class="text-xs font-bold text-ttdk-neutral-700">
                                    Indikator {{ $index + 1 }} dari {{ $rowsPrepared->count() }}
                                </span>
                            </div>
                            <span class="text-xs font-medium text-ttdk-neutral-700">
                                {{ $indikator->unit?->nama_unit ?? 'Belum dipetakan' }} | PJ: <strong class="text-ttdk-black">{{ $indikator->pjUser?->name ?? 'Belum ditentukan' }}</strong>
                            </span>
                        </div>

                        <h3 class="text-lg sm:text-xl font-extrabold text-ttdk-black leading-snug">
                            {{ $indikator->nama_indikator }}
                        </h3>

                        @if (filled($indikator->definisi_operasional))
                            <details class="group rounded-xl bg-white border border-ttdk-neutral-200 px-4 py-2.5">
                                <summary class="text-xs font-bold text-ttdk-brand-700 flex items-center justify-between gap-2 list-none">
                                    <span class="inline-flex items-center gap-2">
                                        <i class="fa-solid fa-circle-question text-xs" aria-hidden="true"></i>
                                        <span>Panduan: Apa saja yang dihitung untuk indikator ini?</span>
                                    </span>
                                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform group-open:rotate-180" aria-hidden="true"></i>
                                </summary>
                                <p class="text-xs sm:text-sm text-ttdk-neutral-700 leading-relaxed mt-2.5 pt-2.5 border-t border-ttdk-neutral-100">
                                    {{ $indikator->definisi_operasional }}
                                </p>
                            </details>
                        @endif
                    </div>

                    {{-- Tubuh Formulir Fokus --}}
                    <div class="p-5 sm:p-7 space-y-6">
                        <input
                            type="hidden"
                            name="items[{{ $index }}][indikator_id]"
                            value="{{ $indikator->id }}"
                            :disabled="viewMode !== 'guided'"
                        >

                        {{-- BLOK 1: Kotak Input Angka Utama yang Besar & Anti Salah Ketik --}}
                        <div class="rounded-2xl border-2 border-ttdk-brand-200 bg-ttdk-brand-subtle/30 p-5 sm:p-6 space-y-4">
                            <div class="space-y-1">
                                <label
                                    for="guided_jumlah_{{ $index }}"
                                    class="block text-base font-extrabold text-ttdk-black"
                                >
                                    Jumlah dilayani khusus bulan {{ $namaBulan }} {{ $tahun }}
                                    <span class="text-ttdk-error-600 ml-0.5" aria-hidden="true">*</span>
                                </label>
                                <p class="text-xs sm:text-sm text-ttdk-neutral-700">
                                    Ketik angka layanan bulan {{ $namaBulan }} saja (satuan: <strong>{{ $indikator->satuan_sasaran }}</strong>). Total dari Januari dihitung otomatis oleh sistem.
                                </p>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                                <div class="flex items-stretch gap-2 flex-1 max-w-md">
                                    @if (! $isLocked)
                                        <button
                                            type="button"
                                            @click="adjustValue({{ $index }}, -1)"
                                            aria-label="Kurangi 1 untuk {{ $indikator->kode }}"
                                            class="min-w-12 min-h-14 px-3.5 rounded-xl border border-ttdk-stroke-strong bg-white text-ttdk-black font-bold hover:bg-ttdk-neutral-50 active:bg-ttdk-neutral-100 transition-colors shrink-0"
                                        >
                                            <i class="fa-solid fa-minus text-sm" aria-hidden="true"></i>
                                        </button>
                                    @endif

                                    <input
                                        id="guided_jumlah_{{ $index }}"
                                        type="number"
                                        name="items[{{ $index }}][jumlah_dilayani]"
                                        x-model.number="rows[{{ $index }}].jumlah_dilayani"
                                        @focus="$event.target.select()"
                                        @wheel.prevent
                                        min="0"
                                        max="10000000"
                                        step="1"
                                        inputmode="numeric"
                                        value="{{ $row['jumlah_dilayani'] }}"
                                        :disabled="{{ $isLocked ? 'true' : "viewMode !== 'guided'" }}"
                                        aria-invalid="{{ $errors->has($jumlahErrorKey) ? 'true' : 'false' }}"
                                        @error($jumlahErrorKey) aria-describedby="guided_jumlah_error_{{ $index }}" @enderror
                                        class="w-full min-h-14 px-4 py-2 text-2xl sm:text-3xl font-extrabold text-center tabular-nums border-2 rounded-xl transition-colors focus:border-ttdk-brand-700 focus:outline-none focus:ring-2 focus:ring-ttdk-brand-700/25 {{ $isLocked ? 'bg-ttdk-neutral-50 border-ttdk-neutral-200 text-ttdk-neutral-700' : 'bg-white text-ttdk-black' }} {{ $errors->has($jumlahErrorKey) ? 'border-ttdk-error-600' : 'border-ttdk-stroke-strong' }}"
                                    >

                                    @if (! $isLocked)
                                        <button
                                            type="button"
                                            @click="adjustValue({{ $index }}, 1)"
                                            aria-label="Tambah 1 untuk {{ $indikator->kode }}"
                                            class="min-w-12 min-h-14 px-3.5 rounded-xl border border-ttdk-stroke-strong bg-white text-ttdk-black font-bold hover:bg-ttdk-neutral-50 active:bg-ttdk-neutral-100 transition-colors shrink-0"
                                        >
                                            <i class="fa-solid fa-plus text-sm" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>

                                @if (! $isLocked)
                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="adjustValue({{ $index }}, 5)"
                                            class="min-h-11 px-3 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 text-xs font-bold text-ttdk-neutral-800 tabular-nums transition-colors"
                                        >
                                            +5
                                        </button>
                                        <button
                                            type="button"
                                            @click="adjustValue({{ $index }}, 10)"
                                            class="min-h-11 px-3 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 text-xs font-bold text-ttdk-neutral-800 tabular-nums transition-colors"
                                        >
                                            +10
                                        </button>
                                    </div>
                                @endif
                            </div>

                            @error($jumlahErrorKey)
                                <p id="guided_jumlah_error_{{ $index }}" role="alert" class="text-xs font-semibold text-ttdk-error-700 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-exclamation shrink-0" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror

                            {{-- Hitung Otomatis + Status Ramah Awam --}}
                            <div class="pt-4 border-t border-ttdk-brand-200/80 space-y-3" aria-live="polite">
                                <div class="grid grid-cols-3 gap-2.5 text-center tabular-nums">
                                    <div class="rounded-xl bg-white border border-ttdk-neutral-200 px-3 py-2.5">
                                        <p class="text-[11px] font-semibold text-ttdk-neutral-600">Jan s.d. Bulan Lalu</p>
                                        <p class="text-base sm:text-lg font-extrabold text-ttdk-neutral-800 mt-0.5">
                                            {{ number_format($row['ytd_sebelumnya'], 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <div class="rounded-xl bg-white border border-ttdk-neutral-200 px-3 py-2.5">
                                        <p class="text-[11px] font-semibold text-ttdk-neutral-600">Total s.d. {{ $namaBulan }}</p>
                                        <p class="text-base sm:text-lg font-extrabold text-ttdk-brand-800 mt-0.5" x-text="totalYtd({{ $index }}).toLocaleString('id-ID')">
                                            {{ number_format($row['initial_total_ytd'], 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <div class="rounded-xl bg-white border border-ttdk-neutral-200 px-3 py-2.5">
                                        <p class="text-[11px] font-semibold text-ttdk-neutral-600">Target Setahun</p>
                                        <p class="text-base sm:text-lg font-extrabold text-ttdk-black mt-0.5">
                                            {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : 'Belum ada' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs tabular-nums">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 font-bold"
                                            :class="liveStatusBadgeClass({{ $index }})"
                                            x-text="liveStatusText({{ $index }})"
                                        ></span>
                                        <span class="text-sm font-extrabold text-ttdk-brand-900" x-text="formatPersenYtd({{ $index }})">
                                            {{ $row['initial_persen_formatted'] }}
                                        </span>
                                    </div>
                                    <div class="relative h-3 w-full rounded-full bg-white border border-ttdk-neutral-200">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="liveBarClass({{ $index }})"
                                            :style="'width: ' + progressWidth({{ $index }}) + '%'"
                                        ></div>
                                        <div
                                            class="absolute -top-1 w-0.5 h-5 bg-ttdk-black rounded-full"
                                            style="left: {{ min(100, max(0, (float) $targetProporsionalPersen)) }}%"
                                            aria-hidden="true"
                                        ></div>
                                    </div>
                                    <p class="text-[11px] text-ttdk-neutral-700 tabular-nums">
                                        Garis hitam adalah patokan wajar bulan {{ $namaBulan }} ({{ number_format($targetProporsionalPersen, 1, ',', '.') }}%).
                                    </p>
                                </div>

                                <p
                                    x-show="isOverTarget({{ $index }})"
                                    x-cloak
                                    class="rounded-xl bg-ttdk-info-100 border border-ttdk-info-200 px-3.5 py-2 text-xs font-semibold text-ttdk-info-700 flex items-start gap-2"
                                >
                                    <i class="fa-solid fa-circle-info mt-0.5 shrink-0" aria-hidden="true"></i>
                                    <span>Melebihi Target (lebih dari 100% target tahunan). Tidak masalah jika memang sesuai catatan register, pastikan angka sudah benar.</span>
                                </p>
                            </div>
                        </div>

                        {{-- BLOK 2: Catatan Kendala & RTL (Opsional + Contoh 1-Klik) --}}
                        <div class="rounded-2xl border border-ttdk-neutral-200 p-5 space-y-4">
                            <div>
                                <h4 class="text-sm font-bold text-ttdk-black">
                                    Ada kendala di lapangan bulan ini? (Opsional)
                                </h4>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    Boleh dikosongkan bila tidak ada hambatan. Klik pilihan contoh untuk membantu mengisi lebih cepat.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <label for="guided_kendala_{{ $index }}" class="block text-xs font-bold text-ttdk-neutral-800">
                                        Kendala Pelaksanaan
                                    </label>
                                    @if (! $isLocked)
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach (['Cuaca / kendala jarak', 'Sasaran belum hadir ke posyandu', 'Stok alat / logistik terbatas'] as $presetKendala)
                                                <button
                                                    type="button"
                                                    @click="appendPreset({{ $index }}, 'kendala', @js($presetKendala))"
                                                    class="min-h-9 px-2.5 py-1 rounded-lg border border-ttdk-neutral-200 bg-ttdk-neutral-50 hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 text-[11px] font-semibold text-ttdk-neutral-700 transition-colors"
                                                >
                                                    + {{ $presetKendala }}
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                    <textarea
                                        id="guided_kendala_{{ $index }}"
                                        name="items[{{ $index }}][kendala]"
                                        x-model="rows[{{ $index }}].kendala"
                                        rows="3"
                                        maxlength="2000"
                                        :disabled="{{ $isLocked ? 'true' : "viewMode !== 'guided'" }}"
                                        placeholder="Contoh: Jadwal posyandu bergeser karena hujan"
                                        class="spm-input min-h-24 {{ $errors->has($kendalaErrorKey) ? 'border-ttdk-error-600' : '' }}"
                                    >{{ $row['kendala'] }}</textarea>
                                    @error($kendalaErrorKey)
                                        <p role="alert" class="text-xs font-semibold text-ttdk-error-700 flex items-center gap-1">
                                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                            <span>{{ $message }}</span>
                                        </p>
                                    @enderror
                                </div>

                                <div class="space-y-2">
                                    <label for="guided_rtl_{{ $index }}" class="block text-xs font-bold text-ttdk-neutral-800">
                                        Rencana Perbaikan Bulan Depan (RTL)
                                    </label>
                                    @if (! $isLocked)
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach (['Koordinasi kader & kunjungan rumah', 'Jadwalkan ulang kegiatan', 'Ajukan pengadaan logistik'] as $presetRtl)
                                                <button
                                                    type="button"
                                                    @click="appendPreset({{ $index }}, 'rencana_tindak_lanjut', @js($presetRtl))"
                                                    class="min-h-9 px-2.5 py-1 rounded-lg border border-ttdk-neutral-200 bg-ttdk-neutral-50 hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 text-[11px] font-semibold text-ttdk-neutral-700 transition-colors"
                                                >
                                                    + {{ $presetRtl }}
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                    <textarea
                                        id="guided_rtl_{{ $index }}"
                                        name="items[{{ $index }}][rencana_tindak_lanjut]"
                                        x-model="rows[{{ $index }}].rencana_tindak_lanjut"
                                        rows="3"
                                        maxlength="2000"
                                        :disabled="{{ $isLocked ? 'true' : "viewMode !== 'guided'" }}"
                                        placeholder="Contoh: Kunjungan rumah bersama kader minggu depan"
                                        class="spm-input min-h-24 {{ $errors->has($rtlErrorKey) ? 'border-ttdk-error-600' : '' }}"
                                    >{{ $row['rencana_tindak_lanjut'] }}</textarea>
                                    @error($rtlErrorKey)
                                        <p role="alert" class="text-xs font-semibold text-ttdk-error-700 flex items-center gap-1">
                                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                            <span>{{ $message }}</span>
                                        </p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- BLOK 3: Strip Bukti Pendukung --}}
                        <div class="rounded-2xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/70 px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-white border border-ttdk-neutral-200 text-ttdk-brand-700 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-paperclip text-sm" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-ttdk-black">
                                        Bukti Pendukung {{ $indikator->kode }} (Opsional)
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-600 tabular-nums">
                                        {{ $row['bukti_count'] > 0 ? $row['bukti_count'] . ' berkas sudah terunggah bulan ini' : 'Belum ada berkas foto, PDF, atau Excel yang dilampirkan' }}
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="openBuktiModal({{ $index }})"
                                class="min-h-11 px-4 py-2 rounded-xl border border-ttdk-brand-700 bg-white hover:bg-ttdk-brand-subtle text-xs font-bold text-ttdk-brand-700 inline-flex items-center justify-center gap-2 shrink-0 transition-colors"
                            >
                                <i class="fa-solid {{ $isLocked ? 'fa-folder-open' : 'fa-upload' }} text-xs" aria-hidden="true"></i>
                                <span>{{ $isLocked ? 'Lihat Bukti' : ($row['bukti_count'] > 0 ? 'Kelola Bukti' : 'Unggah Foto / PDF') }}</span>
                            </button>
                        </div>

                        {{-- Footer Navigasi Antar Indikator --}}
                        <div class="pt-4 border-t border-ttdk-neutral-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <button
                                type="button"
                                @click="prevIndikator()"
                                :disabled="activeIndikatorIndex === 0"
                                class="w-full sm:w-auto min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 disabled:opacity-45 inline-flex items-center justify-center gap-2 transition-colors"
                            >
                                <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                                <span>Sebelumnya</span>
                            </button>

                            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                                <template x-if="activeIndikatorIndex < rows.length - 1">
                                    <button
                                        type="button"
                                        @click="nextIndikator()"
                                        class="w-full sm:w-auto min-h-11 px-5 py-2.5 rounded-xl border border-ttdk-brand-700 bg-ttdk-brand-subtle hover:bg-ttdk-brand-100 text-sm font-bold text-ttdk-brand-800 inline-flex items-center justify-center gap-2 transition-colors"
                                    >
                                        <span>Indikator Berikutnya</span>
                                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                    </button>
                                </template>
                                <template x-if="activeIndikatorIndex === rows.length - 1">
                                    <button
                                        type="button"
                                        @click="setStep(3)"
                                        class="w-full sm:w-auto min-h-11 px-5 py-2.5 rounded-xl border border-ttdk-brand-700 bg-ttdk-brand-subtle hover:bg-ttdk-brand-100 text-sm font-bold text-ttdk-brand-800 inline-flex items-center justify-center gap-2 transition-colors"
                                    >
                                        <span>Lanjut ke Bukti Dukung</span>
                                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</div>
