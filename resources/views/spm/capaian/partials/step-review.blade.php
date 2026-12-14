{{-- Langkah 4: Tinjau Ringkasan Akhir & Penguncian Periode --}}
<section
    x-show="activeStep === 4"
    x-cloak
    aria-labelledby="step-review-heading"
    class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden"
>
    <div class="px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 id="step-review-heading" class="text-base font-bold text-ttdk-black">
                Langkah 4: Tinjau &amp; Selesaikan Pelaporan {{ $namaBulan }} {{ $tahun }}
            </h2>
            <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                Periksa kembali kelengkapan angka capaian, catatan kendala/RTL, dan bukti dukung sebelum menutup atau mengunci periode.
            </p>
        </div>

        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold shrink-0 {{ $isLocked ? 'bg-ttdk-warning-100 text-ttdk-text-warning-strong' : 'bg-ttdk-success-100 text-ttdk-text-success-strong' }}">
            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-lock-open' }} text-[10px]" aria-hidden="true"></i>
            <span>{{ $isLocked ? 'Periode Terkunci' : 'Periode Terbuka' }}</span>
        </span>
    </div>

    <div class="p-4 sm:p-6 space-y-5">
        {{-- Kartu Ringkasan Kesiapan --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-4">
                <p class="text-xs font-semibold text-ttdk-neutral-600">Indikator Terisi</p>
                <p class="text-xl font-extrabold text-ttdk-black tabular-nums mt-1">
                    <span x-text="filledCount">0</span> / {{ $rowsPrepared->count() }}
                </p>
            </div>
            <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-4">
                <p class="text-xs font-semibold text-ttdk-neutral-600">Total Dilayani</p>
                <p class="text-xl font-extrabold text-ttdk-brand-700 tabular-nums mt-1" x-text="totalBulanIni.toLocaleString('id-ID')">
                    0
                </p>
            </div>
            <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-4">
                <p class="text-xs font-semibold text-ttdk-neutral-600">Ada Catatan Kendala/RTL</p>
                <p class="text-xl font-extrabold text-ttdk-black tabular-nums mt-1">
                    <span x-text="notesCount">0</span> / {{ $rowsPrepared->count() }}
                </p>
            </div>
            <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-4">
                <p class="text-xs font-semibold text-ttdk-neutral-600">Indikator Berbukti</p>
                <p class="text-xl font-extrabold text-ttdk-black tabular-nums mt-1">
                    <span x-text="buktiReadyCount">0</span> / {{ $rowsPrepared->count() }}
                </p>
            </div>
        </div>

        {{-- Tabel Ringkasan Kesiapan per Indikator --}}
        <div class="overflow-x-auto border border-ttdk-neutral-100 rounded-xl">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                        <th scope="col" class="px-4 py-3">Indikator</th>
                        <th scope="col" class="px-4 py-3 text-right">Bulan Ini</th>
                        <th scope="col" class="px-4 py-3 text-right">% YTD</th>
                        <th scope="col" class="px-4 py-3 text-center">Catatan</th>
                        <th scope="col" class="px-4 py-3 text-center">Bukti</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ttdk-neutral-100">
                    @foreach ($rowsPrepared as $row)
                        @php
                            $indikator = $row['indikator'];
                            $index = $row['index'];
                        @endphp
                        <tr class="hover:bg-ttdk-neutral-50/60">
                            <td class="px-4 py-3">
                                <span class="font-mono text-xs font-bold text-ttdk-brand-700">{{ $indikator->kode }}</span>
                                <p class="text-xs font-semibold text-ttdk-black mt-0.5">{{ $indikator->nama_indikator }}</p>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-ttdk-black tabular-nums" x-text="sanitizedValue(rows[{{ $index }}]?.jumlah_dilayani).toLocaleString('id-ID')">
                                {{ number_format($row['jumlah_dilayani'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-ttdk-brand-700 tabular-nums" x-text="formatPersenYtd({{ $index }})">
                                {{ $row['initial_persen_formatted'] }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold"
                                    :class="hasNotes({{ $index }}) ? 'bg-ttdk-success-100 text-ttdk-success-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700'"
                                    x-text="hasNotes({{ $index }}) ? 'Ada' : 'Kosong'"
                                >
                                    {{ $row['has_notes'] ? 'Ada' : 'Kosong' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center tabular-nums">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $row['bukti_count'] > 0 ? 'bg-ttdk-success-100 text-ttdk-success-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700' }}">
                                    {{ $row['bukti_count'] > 0 ? $row['bukti_count'].' berkas' : 'Belum' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    type="button"
                                    @click="jumpToIndikator({{ $index }})"
                                    class="min-h-11 sm:min-h-9 px-3 py-1 rounded-lg border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors cursor-pointer"
                                >
                                    Ubah
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Aksi Final --}}
        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route("{$routePrefix}.dashboard", ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                    class="min-h-11 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 text-sm font-semibold text-ttdk-neutral-800 inline-flex items-center gap-2 transition-colors"
                >
                    <i class="fa-solid fa-chart-line text-xs" aria-hidden="true"></i>
                    <span>Buka Dashboard SPM</span>
                </a>
                <a
                    href="{{ route("{$routePrefix}.laporan.index", ['tahun' => $tahun, 'bulan' => $bulan]) }}"
                    class="min-h-11 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 text-sm font-semibold text-ttdk-neutral-800 inline-flex items-center gap-2 transition-colors"
                >
                    <i class="fa-solid fa-file-lines text-xs" aria-hidden="true"></i>
                    <span>Lihat Laporan Indikator</span>
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if (! $isLocked)
                    <button
                        type="button"
                        x-show="hasUnsavedChanges"
                        x-cloak
                        @click="submitCapaianForm()"
                        class="min-h-11 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-sm font-semibold text-white inline-flex items-center gap-2 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i>
                        <span>Simpan Perubahan Capaian</span>
                    </button>
                @endif

                @if ($canLockPeriode)
                    <button
                        type="button"
                        @click="openPeriodeModal()"
                        class="min-h-11 px-5 py-2.5 rounded-xl {{ $isLocked ? 'border border-ttdk-stroke-warning bg-ttdk-warning-100 text-ttdk-text-warning-strong hover:bg-ttdk-warning-50' : 'bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white' }} text-sm font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid {{ $isLocked ? 'fa-lock-open' : 'fa-lock' }} text-xs" aria-hidden="true"></i>
                        <span>{{ $isLocked ? 'Buka Kunci Periode' : 'Kunci Periode Bulan Ini' }}</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    <div class="px-4 sm:px-6 py-4 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50 flex items-center justify-between gap-3">
        <button
            type="button"
            @click="setStep(3)"
            class="min-h-11 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50 text-sm font-semibold text-ttdk-neutral-800 inline-flex items-center gap-2 transition-colors cursor-pointer"
        >
            <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
            <span>Kembali ke Bukti Dukung</span>
        </button>
    </div>
</section>
