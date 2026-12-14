{{-- Mode Formulir Terpandu (Fokus per Indikator di dalam Langkah 2) --}}
<div x-show="viewMode === 'guided'" x-cloak class="p-4 sm:p-6 space-y-5">
    {{-- Navigasi Chip Indikator --}}
    <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-semibold text-ttdk-neutral-700">
                Pilih Indikator (<span class="tabular-nums" x-text="(activeIndikatorIndex + 1) + ' dari ' + rows.length">1 dari {{ $rowsPrepared->count() }}</span>)
            </p>
            <p class="text-xs text-ttdk-neutral-600 tabular-nums">
                Terisi: <span class="font-bold text-ttdk-brand-700" x-text="filledCount">0</span> / {{ $rowsPrepared->count() }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Daftar indikator SPM">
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
                    :aria-selected="activeIndikatorIndex === {{ $index }}"
                    @click="activeIndikatorIndex = {{ $index }}"
                    :class="activeIndikatorIndex === {{ $index }}
                        ? 'bg-ttdk-brand-700 text-white border-ttdk-brand-700'
                        : 'bg-white text-ttdk-neutral-800 border-ttdk-neutral-200 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700'"
                    class="min-h-11 sm:min-h-9 px-3 py-1.5 rounded-xl border text-xs font-bold inline-flex items-center gap-1.5 transition-colors tabular-nums cursor-pointer"
                >
                    <span>{{ $indikator->kode }}</span>
                    <template x-if="sanitizedValue(rows[{{ $index }}]?.jumlah_dilayani) > 0">
                        <i
                            class="fa-solid fa-circle-check text-[11px]"
                            :class="activeIndikatorIndex === {{ $index }} ? 'text-ttdk-brand-100' : 'text-ttdk-success-700'"
                            aria-hidden="true"
                        ></i>
                    </template>
                    @if ($rowHasError)
                        <span class="w-2 h-2 rounded-full bg-ttdk-error-600" aria-label="Memiliki kesalahan validasi"></span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    {{-- Kartu Fokus per Indikator --}}
    @foreach ($rowsPrepared as $row)
        @php
            $indikator = $row['indikator'];
            $index = $row['index'];
            $jumlahErrorKey = "items.{$index}.jumlah_dilayani";
            $kendalaErrorKey = "items.{$index}.kendala";
            $rtlErrorKey = "items.{$index}.rencana_tindak_lanjut";
        @endphp
        <article
            x-show="activeIndikatorIndex === {{ $index }}"
            class="rounded-2xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/40 overflow-hidden"
        >
            {{-- Header Kartu Indikator --}}
            <div class="px-4 sm:px-6 py-4 bg-white border-b border-ttdk-neutral-100 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                            {{ $indikator->kode }}
                        </span>
                        <span class="text-xs font-semibold text-ttdk-neutral-600">
                            {{ $indikator->satuan_sasaran }}
                        </span>
                    </div>
                    <span class="text-xs font-medium text-ttdk-neutral-600">
                        {{ $indikator->unit?->nama_unit ?? 'Belum dipetakan ke Klaster ILP' }}
                        <span class="mx-1" aria-hidden="true">·</span>
                        PJ: {{ $indikator->pjUser?->name ?? 'Belum ditentukan' }}
                    </span>
                </div>
                <h3 class="text-base font-bold text-ttdk-black leading-snug">
                    {{ $indikator->nama_indikator }}
                </h3>
            </div>

            {{-- Isi Formulir Indikator --}}
            <div class="p-4 sm:p-6 space-y-5 bg-white">
                <input
                    type="hidden"
                    name="items[{{ $index }}][indikator_id]"
                    value="{{ $indikator->id }}"
                    :disabled="viewMode !== 'guided'"
                >

                {{-- Ringkasan Angka Acuan + Live YTD --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 px-4 py-3">
                        <p class="text-xs font-semibold text-ttdk-neutral-600">Target Tahunan ({{ $tahun }})</p>
                        <p class="text-lg font-extrabold text-ttdk-black tabular-nums mt-0.5">
                            {{ $row['target_tahunan'] > 0 ? number_format($row['target_tahunan'], 0, ',', '.') : 'Belum ada' }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 px-4 py-3">
                        <p class="text-xs font-semibold text-ttdk-neutral-600">Akumulasi s.d. Bulan Lalu</p>
                        <p class="text-lg font-extrabold text-ttdk-neutral-800 tabular-nums mt-0.5">
                            {{ number_format($row['ytd_sebelumnya'], 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-ttdk-brand-200 bg-ttdk-brand-subtle/50 px-4 py-3" aria-live="polite">
                        <p class="text-xs font-semibold text-ttdk-brand-800">Total &amp; % Kumulatif YTD</p>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span
                                class="text-lg font-extrabold text-ttdk-brand-800 tabular-nums"
                                x-text="totalYtd({{ $index }}).toLocaleString('id-ID')"
                            >
                                {{ number_format($row['initial_total_ytd'], 0, ',', '.') }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-bold tabular-nums"
                                :class="isOverTarget({{ $index }}) ? 'bg-ttdk-warning-100 text-ttdk-text-warning-strong' : 'bg-white text-ttdk-brand-700'"
                                x-text="formatPersenYtd({{ $index }})"
                            >
                                {{ $row['initial_persen_formatted'] }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Input Jumlah Dilayani Bulan Ini --}}
                <div class="max-w-md">
                    <label
                        for="guided_jumlah_{{ $index }}"
                        class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5"
                    >
                        Jumlah Dilayani Bulan {{ $namaBulan }} {{ $tahun }}
                        <span class="text-ttdk-error-600 ml-0.5" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="guided_jumlah_{{ $index }}"
                        type="number"
                        name="items[{{ $index }}][jumlah_dilayani]"
                        x-model.number="rows[{{ $index }}].jumlah_dilayani"
                        min="0"
                        max="10000000"
                        step="1"
                        inputmode="numeric"
                        value="{{ $row['jumlah_dilayani'] }}"
                        :disabled="{{ $isLocked ? 'true' : "viewMode !== 'guided'" }}"
                        aria-invalid="{{ $errors->has($jumlahErrorKey) ? 'true' : 'false' }}"
                        @error($jumlahErrorKey) aria-describedby="guided_jumlah_error_{{ $index }}" @enderror
                        class="w-full min-h-11 px-4 py-2.5 text-base font-bold tabular-nums border rounded-xl transition focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $isLocked ? 'bg-ttdk-neutral-100 text-ttdk-neutral-600 cursor-not-allowed' : 'bg-white text-ttdk-black' }} {{ $errors->has($jumlahErrorKey) ? 'border-ttdk-error-600' : 'border-ttdk-neutral-200' }}"
                    >
                    <p
                        x-show="isOverTarget({{ $index }})"
                        x-cloak
                        class="mt-1.5 text-xs font-semibold text-ttdk-text-warning-strong flex items-center gap-1"
                    >
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                        <span>Akumulasi melebihi 100% target tahunan — pastikan angka sudah sesuai.</span>
                    </p>
                    @error($jumlahErrorKey)
                        <p id="guided_jumlah_error_{{ $index }}" role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-700 flex items-center gap-1">
                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                {{-- Kendala & RTL (Langsung Terbuka) --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-ttdk-neutral-100">
                    <div>
                        <label
                            for="guided_kendala_{{ $index }}"
                            class="block text-xs font-semibold text-ttdk-neutral-800 mb-1.5"
                        >
                            Kendala Pelaksanaan ({{ $indikator->kode }})
                        </label>
                        <textarea
                            id="guided_kendala_{{ $index }}"
                            name="items[{{ $index }}][kendala]"
                            x-model="rows[{{ $index }}].kendala"
                            rows="3"
                            maxlength="2000"
                            :disabled="{{ $isLocked ? 'true' : "viewMode !== 'guided'" }}"
                            placeholder="Catat hambatan pelayanan di lapangan atau logistik (opsional)"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $isLocked ? 'bg-ttdk-neutral-100 text-ttdk-neutral-600 cursor-not-allowed' : 'bg-white text-ttdk-black' }} {{ $errors->has($kendalaErrorKey) ? 'border-ttdk-error-600' : 'border-ttdk-neutral-200' }}"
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
                            for="guided_rtl_{{ $index }}"
                            class="block text-xs font-semibold text-ttdk-neutral-800 mb-1.5"
                        >
                            Rencana Tindak Lanjut ({{ $indikator->kode }})
                        </label>
                        <textarea
                            id="guided_rtl_{{ $index }}"
                            name="items[{{ $index }}][rencana_tindak_lanjut]"
                            x-model="rows[{{ $index }}].rencana_tindak_lanjut"
                            rows="3"
                            maxlength="2000"
                            :disabled="{{ $isLocked ? 'true' : "viewMode !== 'guided'" }}"
                            placeholder="Catat langkah perbaikan untuk bulan berikutnya (opsional)"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $isLocked ? 'bg-ttdk-neutral-100 text-ttdk-neutral-600 cursor-not-allowed' : 'bg-white text-ttdk-black' }} {{ $errors->has($rtlErrorKey) ? 'border-ttdk-error-600' : 'border-ttdk-neutral-200' }}"
                        >{{ $row['rencana_tindak_lanjut'] }}</textarea>
                        @error($rtlErrorKey)
                            <p role="alert" class="mt-1 text-xs font-medium text-ttdk-error-700 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

                {{-- Footer Navigasi Antar Indikator --}}
                <div class="pt-4 border-t border-ttdk-neutral-100 flex flex-wrap items-center justify-between gap-3">
                    <button
                        type="button"
                        @click="prevIndikator()"
                        :disabled="activeIndikatorIndex === 0"
                        class="min-h-11 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 disabled:opacity-45 disabled:cursor-not-allowed inline-flex items-center gap-2 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                        <span>Indikator Sebelumnya</span>
                    </button>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-if="activeIndikatorIndex < rows.length - 1">
                            <button
                                type="button"
                                @click="nextIndikator()"
                                class="min-h-11 px-4 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle hover:bg-ttdk-brand-100 text-sm font-semibold text-ttdk-brand-700 inline-flex items-center gap-2 transition-colors cursor-pointer"
                            >
                                <span>Indikator Berikutnya</span>
                                <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                            </button>
                        </template>
                        <template x-if="activeIndikatorIndex === rows.length - 1">
                            <button
                                type="button"
                                @click="setStep(3)"
                                class="min-h-11 px-4 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle hover:bg-ttdk-brand-100 text-sm font-semibold text-ttdk-brand-700 inline-flex items-center gap-2 transition-colors cursor-pointer"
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
