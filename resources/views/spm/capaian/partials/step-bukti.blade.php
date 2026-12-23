<section
    x-show="activeStep === 3"
    x-cloak
    aria-labelledby="step-bukti-heading"
    class="spm-surface overflow-hidden"
>
    <div class="px-5 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 id="step-bukti-heading" class="text-base font-bold text-ttdk-black">
                Bukti Dukung Bulanan (Opsional)
            </h2>
            <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-0.5">
                Lampirkan foto register, PDF, atau Excel (maks. 5 MB per file) untuk periode {{ $namaBulan }} {{ $tahun }}. Jika belum ada berkas, Anda dapat langsung lanjut ke ringkasan.
            </p>
        </div>
        <span class="inline-flex items-center rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-bold text-ttdk-brand-800 tabular-nums shrink-0 self-start sm:self-center">
            <span x-text="buktiReadyCount + ' dari ' + rows.length + ' indikator berbukti'">
                {{ $rowsPrepared->filter(fn (array $r): bool => $r['bukti_count'] > 0)->count() }} dari {{ $rowsPrepared->count() }} indikator berbukti
            </span>
        </span>
    </div>

    <div class="divide-y divide-ttdk-neutral-100">
        @foreach ($rowsPrepared as $row)
            @php
                $indikator = $row['indikator'];
                $index = $row['index'];
            @endphp
            <div class="p-4 sm:px-6 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-ttdk-neutral-50/70 transition-colors">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2.5 py-0.5 font-mono text-xs font-bold text-ttdk-brand-800 tabular-nums">
                            {{ $indikator->kode }}
                        </span>
                        @if ($row['bukti_count'] > 0)
                            <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-success-100 px-2.5 py-0.5 text-xs font-bold text-ttdk-success-700 tabular-nums">
                                <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                <span>{{ $row['bukti_count'] }} berkas terunggah</span>
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-ttdk-neutral-100 px-2.5 py-0.5 text-xs font-semibold text-ttdk-neutral-700">
                                Belum ada bukti
                            </span>
                        @endif
                    </div>
                    <p class="text-sm font-semibold text-ttdk-black leading-snug">{{ $indikator->nama_indikator }}</p>
                    @if ($row['bukti_count'] > 0)
                        <p class="text-xs text-ttdk-neutral-600 truncate">Berkas terbaru: {{ $row['bukti_items'][0]['nama_file_asli'] ?? '' }}</p>
                    @endif
                </div>

                <div class="shrink-0">
                    <button
                        type="button"
                        @click="openBuktiModal({{ $index }})"
                        class="w-full md:w-auto spm-btn-subtle text-xs"
                    >
                        <i class="fa-solid {{ $isLocked ? 'fa-folder-open' : 'fa-upload' }}" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Lihat Bukti' : ($row['bukti_count'] > 0 ? 'Kelola Bukti' : 'Unggah Bukti') }}</span>
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <div class="px-5 sm:px-6 py-4 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <button type="button" @click="setStep(2)" class="w-full sm:w-auto spm-btn-secondary">
            <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
            <span>Kembali ke Isi Capaian</span>
        </button>

        <button type="button" @click="setStep(4)" class="w-full sm:w-auto spm-btn-primary">
            <span>Lanjut ke Tinjau &amp; Selesai</span>
            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
        </button>
    </div>
</section>
