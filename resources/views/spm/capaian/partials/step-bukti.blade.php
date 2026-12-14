{{-- Langkah 3: Kelengkapan & Unggah Bukti Dukung --}}
<section
    x-show="activeStep === 3"
    x-cloak
    aria-labelledby="step-bukti-heading"
    class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden"
>
    <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 id="step-bukti-heading" class="text-base font-bold text-ttdk-black">
                Langkah 3: Unggah &amp; Kelola Bukti Dukung
            </h2>
            <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                Lampirkan berkas pendukung (PDF, Excel, CSV, atau gambar maks. 5 MB) untuk setiap indikator periode {{ $namaBulan }} {{ $tahun }}.
            </p>
        </div>
        <span class="inline-flex items-center rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-bold text-ttdk-brand-700 tabular-nums shrink-0">
            <span x-text="buktiReadyCount + ' dari ' + rows.length + ' indikator berbukti'">
                {{ $rowsPrepared->filter(fn (array $r): bool => $r['bukti_count'] > 0)->count() }} dari {{ $rowsPrepared->count() }} indikator berbukti
            </span>
        </span>
    </div>

    {{-- Pengingat Perubahan Belum Tersimpan Sebelum Upload Bukti --}}
    @if (! $isLocked)
        <div
            x-show="hasUnsavedChanges"
            x-cloak
            role="status"
            class="mx-4 sm:mx-6 mt-4 rounded-xl border border-ttdk-stroke-warning bg-ttdk-warning-100 px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
            <div class="flex items-start gap-2.5">
                <i class="fa-solid fa-triangle-exclamation text-ttdk-text-warning-strong mt-0.5 shrink-0" aria-hidden="true"></i>
                <p class="text-xs font-semibold text-ttdk-text-warning-strong">
                    Anda memiliki perubahan angka atau catatan capaian di Langkah 2 yang belum disimpan. Simpan terlebih dahulu sebelum mengunggah bukti agar perubahan tidak hilang.
                </p>
            </div>
            <button
                type="button"
                @click="submitCapaianForm()"
                class="min-h-11 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-xs font-semibold text-white inline-flex items-center justify-center gap-1.5 shrink-0 transition-colors cursor-pointer"
            >
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                <span>Simpan Capaian Dulu</span>
            </button>
        </div>
    @endif

    <div class="divide-y divide-ttdk-neutral-100">
        @foreach ($rowsPrepared as $row)
            @php
                $indikator = $row['indikator'];
                $index = $row['index'];
            @endphp
            <div class="p-4 sm:px-6 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-ttdk-neutral-50/60 transition-colors">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-xs font-bold text-ttdk-brand-700 tabular-nums">
                            {{ $indikator->kode }}
                        </span>
                        @if ($row['bukti_count'] > 0)
                            <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-success-100 px-2.5 py-0.5 text-xs font-bold text-ttdk-success-700 tabular-nums">
                                <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                <span>{{ $row['bukti_count'] }} berkas</span>
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-ttdk-neutral-100 px-2.5 py-0.5 text-xs font-semibold text-ttdk-neutral-700">
                                Belum ada bukti
                            </span>
                        @endif
                    </div>
                    <p class="text-sm font-semibold text-ttdk-black leading-snug">
                        {{ $indikator->nama_indikator }}
                    </p>
                    @if ($row['bukti_count'] > 0)
                        <p class="text-xs text-ttdk-neutral-600 truncate">
                            Berkas terakhir: {{ $row['bukti_items'][0]['nama_file_asli'] ?? '' }}
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="openBuktiModal({{ $index }})"
                        class="w-full md:w-auto min-h-11 px-4 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle hover:bg-ttdk-brand-100 text-xs font-bold text-ttdk-brand-700 inline-flex items-center justify-center gap-2 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid {{ $isLocked ? 'fa-folder-open' : 'fa-upload' }}" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Lihat Bukti' : ($row['bukti_count'] > 0 ? 'Kelola Bukti' : 'Unggah Bukti') }}</span>
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <div class="px-4 sm:px-6 py-4 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <button
            type="button"
            @click="setStep(2)"
            class="w-full sm:w-auto min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50 text-sm font-semibold text-ttdk-neutral-800 inline-flex items-center justify-center gap-2 transition-colors cursor-pointer"
        >
            <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
            <span>Kembali ke Isi Capaian</span>
        </button>

        <button
            type="button"
            @click="setStep(4)"
            class="w-full sm:w-auto min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center justify-center gap-2 transition-colors cursor-pointer"
        >
            <span>Lanjut ke Tinjau &amp; Selesai</span>
            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
        </button>
    </div>
</section>
