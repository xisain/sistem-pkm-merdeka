{{-- Modal Detail Presensi Gabungan (Catatan Kinerja Harian + Foto Masuk & Foto Keluar) --}}
<div
    x-show="detailModalOpen"
    x-modal-trap="detailModalOpen"
    x-cloak
    x-transition.opacity
    @keydown.escape.window="if (detailModalOpen) closeDetail()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="presensi-detail-modal-title"
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-ttdk-black/60"
>
    <div
        @click.outside="closeDetail()"
        class="w-full sm:max-w-2xl max-h-[92vh] flex flex-col rounded-t-2xl sm:rounded-2xl bg-white shadow-ttdk-lg border border-ttdk-neutral-100 overflow-hidden"
    >
        {{-- Header Modal --}}
        <div class="flex items-start justify-between gap-3 px-4 sm:px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 shrink-0">
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 id="presensi-detail-modal-title" class="text-base font-bold text-ttdk-black truncate" x-text="detailData.nama || 'Detail Presensi'"></h3>
                    <span
                        x-show="detailData.status"
                        class="inline-flex items-center rounded-full bg-ttdk-brand-subtle px-2.5 py-0.5 text-xs font-bold text-ttdk-brand-700"
                        x-text="detailData.status"
                    ></span>
                </div>
                <p class="text-xs text-ttdk-neutral-600">
                    <span x-text="detailData.tanggal"></span>
                    <template x-if="detailData.unit">
                        <span> &middot; <span x-text="detailData.unit"></span></span>
                    </template>
                </p>
            </div>
            <button
                type="button"
                @click="closeDetail()"
                class="min-w-11 min-h-11 rounded-xl flex items-center justify-center text-ttdk-neutral-700 hover:bg-ttdk-neutral-200 cursor-pointer shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                aria-label="Tutup detail presensi"
            >
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        {{-- Isi Modal (Scrollable) --}}
        <div class="p-4 sm:p-6 overflow-y-auto space-y-5">
            {{-- Ringkasan Waktu & Lokasi --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <div class="rounded-xl border border-ttdk-neutral-100 bg-ttdk-neutral-50/80 px-3 py-2.5">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Masuk</p>
                    <p class="text-sm font-bold text-ttdk-brand-700 tabular-nums mt-0.5" x-text="detailData.jamMasuk || '--:--'"></p>
                </div>
                <div class="rounded-xl border border-ttdk-neutral-100 bg-ttdk-neutral-50/80 px-3 py-2.5">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Keluar</p>
                    <p class="text-sm font-bold text-ttdk-neutral-900 tabular-nums mt-0.5" x-text="detailData.jamKeluar || '--:--'"></p>
                </div>
                <div class="rounded-xl border border-ttdk-neutral-100 bg-ttdk-neutral-50/80 px-3 py-2.5">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Durasi</p>
                    <p class="text-sm font-bold text-ttdk-neutral-800 tabular-nums mt-0.5" x-text="detailData.durasi || '-'"></p>
                </div>
                <div class="rounded-xl border border-ttdk-neutral-100 bg-ttdk-neutral-50/80 px-3 py-2.5">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Lokasi</p>
                    <p class="text-xs font-semibold text-ttdk-neutral-800 truncate mt-1" :title="detailData.lokasi" x-text="detailData.lokasi || 'Area Fleksibel'"></p>
                </div>
            </div>

            {{-- Peringatan Anomali (jika ada) --}}
            <template x-if="detailData.catatanAnomali">
                <div class="rounded-xl border border-ttdk-stroke-warning/50 bg-ttdk-warning-100 px-3.5 py-2.5 flex items-start gap-2.5">
                    <i class="fa-solid fa-triangle-exclamation text-ttdk-text-warning-strong mt-0.5 shrink-0" aria-hidden="true"></i>
                    <div class="text-xs text-ttdk-text-warning-strong">
                        <p class="font-bold">Catatan Anomali</p>
                        <p class="mt-0.5" x-text="detailData.catatanAnomali"></p>
                    </div>
                </div>
            </template>

            {{-- Catatan Kinerja Harian --}}
            <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/60 p-4 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wide text-ttdk-neutral-700 flex items-center gap-1.5">
                    <i class="fa-solid fa-clipboard-list text-ttdk-brand-700" aria-hidden="true"></i>
                    <span>Catatan Kinerja Harian</span>
                </p>
                <template x-if="detailData.kegiatan">
                    <p class="text-sm text-ttdk-black whitespace-pre-line leading-relaxed break-words" x-text="detailData.kegiatan"></p>
                </template>
                <template x-if="!detailData.kegiatan">
                    <p class="text-xs text-ttdk-neutral-600 italic">Belum ada catatan kegiatan harian.</p>
                </template>
                <template x-if="detailData.keterangan">
                    <p class="text-xs text-ttdk-neutral-700 pt-2 border-t border-ttdk-neutral-200/70">
                        <span class="font-semibold">Keterangan:</span>
                        <span x-text="detailData.keterangan"></span>
                    </p>
                </template>
            </div>

            {{-- Foto Selfie Masuk & Foto Selfie Keluar --}}
            <div class="space-y-2.5">
                <p class="text-xs font-bold uppercase tracking-wide text-ttdk-neutral-700 flex items-center gap-1.5">
                    <i class="fa-solid fa-camera text-ttdk-brand-700" aria-hidden="true"></i>
                    <span>Bukti Foto Presensi</span>
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Foto Masuk --}}
                    <div class="rounded-xl border border-ttdk-neutral-200 overflow-hidden bg-white flex flex-col">
                        <div class="px-3.5 py-2 bg-ttdk-neutral-50 border-b border-ttdk-neutral-100 flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-ttdk-brand-700">Foto Selfie Masuk</span>
                            <span class="text-xs font-semibold text-ttdk-neutral-600 tabular-nums" x-text="detailData.jamMasuk || '--:--'"></span>
                        </div>
                        <div class="p-3 bg-ttdk-neutral-900 flex-1 flex items-center justify-center min-h-48">
                            <template x-if="detailData.fotoMasukUrl">
                                <img
                                    :src="detailData.fotoMasukUrl"
                                    :alt="'Foto Selfie Masuk — ' + (detailData.nama || '')"
                                    class="max-h-64 w-full rounded-lg object-contain"
                                >
                            </template>
                            <template x-if="!detailData.fotoMasukUrl">
                                <div class="text-center text-ttdk-neutral-300 space-y-1.5 py-6">
                                    <i class="fa-solid fa-image text-2xl opacity-60" aria-hidden="true"></i>
                                    <p class="text-xs font-medium">Belum ada foto masuk</p>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Foto Keluar --}}
                    <div class="rounded-xl border border-ttdk-neutral-200 overflow-hidden bg-white flex flex-col">
                        <div class="px-3.5 py-2 bg-ttdk-neutral-50 border-b border-ttdk-neutral-100 flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-ttdk-neutral-800">Foto Selfie Keluar</span>
                            <span class="text-xs font-semibold text-ttdk-neutral-600 tabular-nums" x-text="detailData.jamKeluar || '--:--'"></span>
                        </div>
                        <div class="p-3 bg-ttdk-neutral-900 flex-1 flex items-center justify-center min-h-48">
                            <template x-if="detailData.fotoKeluarUrl">
                                <img
                                    :src="detailData.fotoKeluarUrl"
                                    :alt="'Foto Selfie Keluar — ' + (detailData.nama || '')"
                                    class="max-h-64 w-full rounded-lg object-contain"
                                >
                            </template>
                            <template x-if="!detailData.fotoKeluarUrl">
                                <div class="text-center text-ttdk-neutral-300 space-y-1.5 py-6">
                                    <i class="fa-solid fa-image text-2xl opacity-60" aria-hidden="true"></i>
                                    <p class="text-xs font-medium">Belum ada foto keluar</p>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer Modal --}}
        <div class="px-4 sm:px-6 py-3 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50 flex justify-end shrink-0">
            <button
                type="button"
                @click="closeDetail()"
                class="min-h-11 px-5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-100 text-sm font-semibold text-ttdk-neutral-800 transition-colors cursor-pointer"
            >
                Tutup
            </button>
        </div>
    </div>
</div>
