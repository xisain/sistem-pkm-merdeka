@extends('layouts.app')

@section('title', 'Generator Bagan Organisasi | PKM Merdeka')
@section('header', 'Generator Bagan Organisasi')

@push('styles')
<style>
    #org-chart-print-area {
        display: none;
    }

    .org-a4-sheet svg {
        width: 100%;
        height: 100%;
        display: block;
    }

    @media print {
        html,
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: auto !important;
            height: auto !important;
            min-height: 0 !important;
            overflow: hidden !important;
            background: #ffffff !important;
            display: block !important;
        }

        body > *:not(#org-chart-print-area) {
            display: none !important;
        }

        #org-chart-print-area {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin: 0 auto !important;
            padding: 0 !important;
            background: #ffffff !important;
            overflow: hidden !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        #org-chart-print-area svg {
            max-width: 100% !important;
            max-height: 100% !important;
            display: block !important;
            flex-shrink: 0 !important;
        }
    }
</style>
@endpush

@section('content')
<div
    x-data="orgChartApp(@js([
        'charts' => $charts,
        'templates' => $templates,
        'endpoints' => $endpoints,
        'csrfToken' => csrf_token(),
    ]))"
    @keydown.escape.window="exportMenuOpen = false; templateModalOpen = false; importModalOpen = false"
    class="space-y-4"
>
    {{-- Page Header & Primary Actions --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between bg-white rounded-2xl border border-ttdk-neutral-200 px-4 sm:px-5 py-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-lg sm:text-xl font-bold text-ttdk-black tracking-tight">
                    Generator Bagan Organisasi
                </h1>
                <template x-if="draft && dirty">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-ttdk-warning-100 px-2.5 py-0.5 text-xs font-semibold text-ttdk-warning-900">
                        <span class="w-1.5 h-1.5 rounded-full bg-ttdk-warning-600" aria-hidden="true"></span>
                        Belum disimpan
                    </span>
                </template>
            </div>
            <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-0.5">
                Susun struktur organisasi secara bebas, kelola banyak versi bagan, lalu ekspor ke PNG, SVG, PDF/Cetak, atau JSON.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="templateModalOpen = true"
                class="min-h-11 inline-flex items-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 transition cursor-pointer"
            >
                <i class="fa-solid fa-plus text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                <span>Bagan Baru</span>
            </button>

            <button
                type="button"
                @click="openImportModal()"
                class="min-h-11 inline-flex items-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 transition cursor-pointer"
            >
                <i class="fa-solid fa-file-import text-xs text-ttdk-neutral-600" aria-hidden="true"></i>
                <span>Import JSON</span>
            </button>

            {{-- Export Dropdown --}}
            <div class="relative" x-show="draft" x-cloak>
                <button
                    type="button"
                    @click="exportMenuOpen = !exportMenuOpen"
                    @click.outside="exportMenuOpen = false"
                    :aria-expanded="exportMenuOpen.toString()"
                    aria-haspopup="menu"
                    class="min-h-11 inline-flex items-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 transition cursor-pointer"
                >
                    <i class="fa-solid fa-download text-xs text-ttdk-neutral-600" aria-hidden="true"></i>
                    <span>Ekspor</span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-ttdk-neutral-500" aria-hidden="true"></i>
                </button>

                <div
                    role="menu"
                    x-show="exportMenuOpen"
                    x-cloak
                    x-transition.opacity.duration.120ms
                    class="absolute right-0 mt-2 w-52 rounded-xl bg-white border border-ttdk-neutral-200 shadow-(--ttdk-shadow-lg) py-1.5 z-30"
                >
                    <button
                        type="button"
                        role="menuitem"
                        @click="exportPng()"
                        class="w-full min-h-11 px-3.5 py-2 text-left text-sm font-medium text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 flex items-center gap-2.5 cursor-pointer"
                    >
                        <i class="fa-solid fa-image w-4 text-center text-ttdk-brand-700" aria-hidden="true"></i>
                        <span>Unduh PNG Cetak (3x HD)</span>
                    </button>
                    <button
                        type="button"
                        role="menuitem"
                        @click="exportSvg()"
                        class="w-full min-h-11 px-3.5 py-2 text-left text-sm font-medium text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 flex items-center gap-2.5 cursor-pointer"
                    >
                        <i class="fa-solid fa-bezier-curve w-4 text-center text-ttdk-brand-700" aria-hidden="true"></i>
                        <span>Unduh SVG (Vektor)</span>
                    </button>
                    <button
                        type="button"
                        role="menuitem"
                        @click="printChart('landscape')"
                        class="w-full min-h-11 px-3.5 py-2 text-left text-sm font-medium text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 flex items-center gap-2.5 cursor-pointer"
                    >
                        <i class="fa-solid fa-print w-4 text-center text-ttdk-brand-700" aria-hidden="true"></i>
                        <span>Cetak A4 Landscape / PDF</span>
                    </button>
                    <button
                        type="button"
                        role="menuitem"
                        @click="printChart('portrait')"
                        class="w-full min-h-11 px-3.5 py-2 text-left text-sm font-medium text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 flex items-center gap-2.5 cursor-pointer"
                    >
                        <i class="fa-regular fa-file-pdf w-4 text-center text-ttdk-brand-700" aria-hidden="true"></i>
                        <span>Cetak A4 Portrait / PDF</span>
                    </button>
                    <div class="my-1 border-t border-ttdk-neutral-100"></div>
                    <button
                        type="button"
                        role="menuitem"
                        @click="exportJson()"
                        class="w-full min-h-11 px-3.5 py-2 text-left text-sm font-medium text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 flex items-center gap-2.5 cursor-pointer"
                    >
                        <i class="fa-solid fa-file-code w-4 text-center text-ttdk-neutral-600" aria-hidden="true"></i>
                        <span>Ekspor Data JSON</span>
                    </button>
                </div>
            </div>

            <button
                type="button"
                x-show="draft"
                x-cloak
                @click="saveChart()"
                :disabled="saving"
                class="min-h-11 inline-flex items-center gap-2 rounded-xl bg-ttdk-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-ttdk-brand-800 disabled:opacity-60 disabled:cursor-not-allowed transition cursor-pointer"
            >
                <i class="fa-solid" :class="saving ? 'fa-spinner fa-spin' : 'fa-floppy-disk'" aria-hidden="true"></i>
                <span x-text="saving ? 'Menyimpan...' : 'Simpan Bagan'"></span>
            </button>
        </div>
    </div>

    {{-- Feedback Banners --}}
    <div
        x-show="errorMessage"
        x-cloak
        role="alert"
        class="flex items-center justify-between gap-3 rounded-xl border border-ttdk-error-200 bg-ttdk-error-50 px-4 py-3 text-sm font-medium text-ttdk-error-800"
    >
        <div class="flex items-center gap-2.5">
            <i class="fa-solid fa-circle-exclamation shrink-0" aria-hidden="true"></i>
            <span x-text="errorMessage"></span>
        </div>
        <button
            type="button"
            @click="errorMessage = ''"
            aria-label="Tutup pesan error"
            class="min-h-8 min-w-8 inline-flex items-center justify-center rounded-lg hover:bg-ttdk-error-100 cursor-pointer"
        >
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    <div
        x-show="statusMessage"
        x-cloak
        role="status"
        class="flex items-center justify-between gap-3 rounded-xl border border-ttdk-success-200 bg-ttdk-success-50 px-4 py-3 text-sm font-medium text-ttdk-success-800"
    >
        <div class="flex items-center gap-2.5">
            <i class="fa-solid fa-circle-check shrink-0" aria-hidden="true"></i>
            <span x-text="statusMessage"></span>
        </div>
        <button
            type="button"
            @click="statusMessage = ''"
            aria-label="Tutup notifikasi"
            class="min-h-8 min-w-8 inline-flex items-center justify-center rounded-lg hover:bg-ttdk-success-100 cursor-pointer"
        >
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    {{-- Main Workspace Grid --}}
    <div class="grid grid-cols-1 xl:grid-cols-[340px_minmax(0,1fr)] gap-4 items-start">
        {{-- Left Control Panel --}}
        <section
            aria-label="Panel kontrol bagan organisasi"
            class="bg-white rounded-2xl border border-ttdk-neutral-200 overflow-hidden"
        >
            {{-- Panel Tabs --}}
            <div role="tablist" aria-label="Menu editor bagan" class="grid grid-cols-3 border-b border-ttdk-neutral-200 bg-ttdk-neutral-50/70">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="(activeTab === 'charts').toString()"
                    @click="activeTab = 'charts'"
                    class="min-h-11 px-2 py-2.5 text-xs font-bold transition cursor-pointer border-b-2"
                    :class="activeTab === 'charts' ? 'border-ttdk-brand-700 text-ttdk-brand-700 bg-white' : 'border-transparent text-ttdk-neutral-600 hover:text-ttdk-black'"
                >
                    Bagan (<span x-text="charts.length"></span>)
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="(activeTab === 'editor').toString()"
                    @click="activeTab = 'editor'"
                    :disabled="!draft"
                    class="min-h-11 px-2 py-2.5 text-xs font-bold transition cursor-pointer border-b-2 disabled:opacity-40 disabled:cursor-not-allowed"
                    :class="activeTab === 'editor' ? 'border-ttdk-brand-700 text-ttdk-brand-700 bg-white' : 'border-transparent text-ttdk-neutral-600 hover:text-ttdk-black'"
                >
                    Editor Node
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="(activeTab === 'settings').toString()"
                    @click="activeTab = 'settings'"
                    :disabled="!draft"
                    class="min-h-11 px-2 py-2.5 text-xs font-bold transition cursor-pointer border-b-2 disabled:opacity-40 disabled:cursor-not-allowed"
                    :class="activeTab === 'settings' ? 'border-ttdk-brand-700 text-ttdk-brand-700 bg-white' : 'border-transparent text-ttdk-neutral-600 hover:text-ttdk-black'"
                >
                    Pengaturan
                </button>
            </div>

            {{-- Tab 1: Daftar Bagan --}}
            <div x-show="activeTab === 'charts'" class="p-4 space-y-3 max-h-[680px] overflow-y-auto">
                <template x-if="charts.length === 0">
                    <div class="rounded-xl border border-dashed border-ttdk-neutral-300 bg-ttdk-neutral-50 px-4 py-6 text-center space-y-3">
                        <div class="w-10 h-10 rounded-xl bg-ttdk-brand-100 text-ttdk-brand-700 mx-auto flex items-center justify-center">
                            <i class="fa-solid fa-sitemap" aria-hidden="true"></i>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-ttdk-black">Belum ada bagan tersimpan</p>
                            <p class="text-xs text-ttdk-neutral-600 mt-1">
                                Mulai dari template Puskesmas atau impor file JSON struktur organisasi.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="templateModalOpen = true"
                            class="min-h-11 w-full rounded-xl bg-ttdk-brand-700 px-3 py-2 text-xs font-semibold text-white hover:bg-ttdk-brand-800 transition cursor-pointer"
                        >
                            Buat dari Template
                        </button>
                    </div>
                </template>

                <div class="space-y-2" x-show="charts.length > 0">
                    <template x-for="chart in charts" :key="chart.id">
                        <div
                            class="rounded-xl border p-3 transition"
                            :class="activeChartId === chart.id ? 'border-ttdk-brand-700 bg-ttdk-brand-100/40' : 'border-ttdk-neutral-200 hover:border-ttdk-neutral-300 bg-white'"
                        >
                            <button
                                type="button"
                                @click="selectChart(chart.id)"
                                class="w-full text-left cursor-pointer"
                            >
                                <p class="text-sm font-bold text-ttdk-black leading-snug line-clamp-2" x-text="chart.title"></p>
                                <p class="text-xs text-ttdk-neutral-600 mt-1">
                                    <span x-text="(chart.nodes?.length || 0) + ' node'"></span>
                                    <span>&middot;</span>
                                    <span x-text="orientationLabel(chart.orientation)"></span>
                                </p>
                                <p class="text-[11px] text-ttdk-neutral-500 mt-0.5" x-show="chart.updated_at" x-text="'Diperbarui ' + chart.updated_at"></p>
                            </button>

                            <div class="mt-2.5 pt-2 border-t border-ttdk-neutral-100 flex items-center justify-end gap-1.5">
                                <button
                                    type="button"
                                    @click="duplicateChart(chart.id)"
                                    :disabled="creating"
                                    class="min-h-9 px-2.5 rounded-lg text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-100 transition cursor-pointer"
                                    title="Duplikasi bagan"
                                >
                                    <i class="fa-regular fa-copy mr-1" aria-hidden="true"></i>
                                    Duplikat
                                </button>
                                <button
                                    type="button"
                                    @click="deleteChart(chart.id)"
                                    :disabled="deleting"
                                    class="min-h-9 px-2.5 rounded-lg text-xs font-semibold text-ttdk-error-700 hover:bg-ttdk-error-100 transition cursor-pointer"
                                    title="Hapus bagan"
                                >
                                    <i class="fa-regular fa-trash-can mr-1" aria-hidden="true"></i>
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Tab 2: Editor Node --}}
            <div x-show="activeTab === 'editor'" x-cloak class="p-4 space-y-4 max-h-[680px] overflow-y-auto">
                <template x-if="draft && !selectedNode">
                    <p class="text-sm text-ttdk-neutral-600 py-6 text-center">
                        Klik salah satu kotak pada kanvas untuk mengedit jabatan, nama pejabat, atau menambah bawahan.
                    </p>
                </template>

                <template x-if="draft && selectedNode">
                    <div class="space-y-3.5">
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-ttdk-neutral-100">
                            <span class="text-xs font-bold uppercase tracking-wide text-ttdk-neutral-600">Node Terpilih</span>
                            <button
                                type="button"
                                @click="addChildNode(selectedNode.id)"
                                class="min-h-9 inline-flex items-center gap-1.5 rounded-lg bg-ttdk-brand-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-ttdk-brand-800 transition cursor-pointer"
                            >
                                <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i>
                                Tambah Bawahan
                            </button>
                        </div>

                        <div>
                            <label for="node-title" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                Jabatan / Posisi <span class="text-ttdk-error-600">*</span>
                            </label>
                            <input
                                id="node-title"
                                type="text"
                                maxlength="150"
                                x-model="selectedNode.title"
                                @input="markDirty()"
                                class="w-full rounded-xl border border-ttdk-neutral-200 bg-white px-3 py-2.5 text-sm text-ttdk-black focus:border-ttdk-brand-700 focus:outline-none focus:ring-2 focus:ring-ttdk-brand-700/20"
                                placeholder="Contoh: Kepala Puskesmas"
                            />
                        </div>

                        <div>
                            <label for="node-name" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                Nama Pejabat / Pemegang Jabatan
                            </label>
                            <input
                                id="node-name"
                                type="text"
                                maxlength="150"
                                x-model="selectedNode.name"
                                @input="markDirty()"
                                class="w-full rounded-xl border border-ttdk-neutral-200 bg-white px-3 py-2.5 text-sm text-ttdk-black focus:border-ttdk-brand-700 focus:outline-none focus:ring-2 focus:ring-ttdk-brand-700/20"
                                placeholder="Contoh: [Nama Pejabat]"
                            />
                        </div>

                        <div>
                            <label for="node-subtitle" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                Keterangan / Unit / NIP
                            </label>
                            <input
                                id="node-subtitle"
                                type="text"
                                maxlength="200"
                                x-model="selectedNode.subtitle"
                                @input="markDirty()"
                                class="w-full rounded-xl border border-ttdk-neutral-200 bg-white px-3 py-2.5 text-sm text-ttdk-black focus:border-ttdk-brand-700 focus:outline-none focus:ring-2 focus:ring-ttdk-brand-700/20"
                                placeholder="Contoh: Kepegawaian & Umum"
                            />
                        </div>

                        <div>
                            <label for="node-badge" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                Label Kategori (Opsional)
                            </label>
                            <input
                                id="node-badge"
                                type="text"
                                maxlength="50"
                                x-model="selectedNode.badge"
                                @input="markDirty()"
                                class="w-full rounded-xl border border-ttdk-neutral-200 bg-white px-3 py-2.5 text-sm text-ttdk-black focus:border-ttdk-brand-700 focus:outline-none focus:ring-2 focus:ring-ttdk-brand-700/20"
                                placeholder="Contoh: Klaster 1, Pimpinan, UKP"
                            />
                        </div>

                        <div>
                            <label for="node-parent" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                Atasan Langsung (Parent)
                            </label>
                            <select
                                id="node-parent"
                                :value="selectedNode.parent_id || ''"
                                @change="pushHistory(); selectedNode.parent_id = $event.target.value || null"
                                class="w-full rounded-xl border border-ttdk-neutral-200 bg-white px-3 py-2.5 text-sm text-ttdk-black focus:border-ttdk-brand-700 focus:outline-none focus:ring-2 focus:ring-ttdk-brand-700/20 cursor-pointer"
                            >
                                <option value="">Tanpa Atasan (Pimpinan Utama)</option>
                                <template x-for="candidate in availableParents" :key="candidate.id">
                                    <option
                                        :value="candidate.id"
                                        :selected="candidate.id === selectedNode.parent_id"
                                        x-text="candidate.title + (candidate.name ? ' (' + candidate.name + ')' : '')"
                                    ></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <span class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">Warna Aksen Kartu</span>
                            <div class="grid grid-cols-5 gap-1.5">
                                <template x-for="opt in accentOptions" :key="opt.value">
                                    <button
                                        type="button"
                                        @click="pushHistory(); selectedNode.accent = opt.value"
                                        class="min-h-10 rounded-xl border text-[11px] font-semibold flex flex-col items-center justify-center gap-1 py-1.5 transition cursor-pointer"
                                        :class="selectedNode.accent === opt.value ? 'border-ttdk-brand-700 bg-ttdk-brand-100/50 text-ttdk-black' : 'border-ttdk-neutral-200 text-ttdk-neutral-700 hover:bg-ttdk-neutral-50'"
                                    >
                                        <span class="w-3.5 h-3.5 rounded-full" :style="'background-color:' + opt.swatch" aria-hidden="true"></span>
                                        <span x-text="opt.label"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-ttdk-neutral-100 flex flex-wrap items-center justify-between gap-2">
                            <div class="inline-flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="moveSelectedSibling(-1)"
                                    class="min-h-10 px-2.5 rounded-xl border border-ttdk-neutral-200 text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 cursor-pointer"
                                    title="Geser urutan ke kiri atau atas"
                                >
                                    <i class="fa-solid fa-arrow-up text-[11px] mr-1" aria-hidden="true"></i>
                                    Geser Awal
                                </button>
                                <button
                                    type="button"
                                    @click="moveSelectedSibling(1)"
                                    class="min-h-10 px-2.5 rounded-xl border border-ttdk-neutral-200 text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 cursor-pointer"
                                    title="Geser urutan ke kanan atau bawah"
                                >
                                    <i class="fa-solid fa-arrow-down text-[11px] mr-1" aria-hidden="true"></i>
                                    Geser Akhir
                                </button>
                            </div>

                            <button
                                type="button"
                                @click="deleteSelectedNode()"
                                class="min-h-10 px-3 rounded-xl border border-ttdk-error-200 bg-ttdk-error-50 text-xs font-semibold text-ttdk-error-700 hover:bg-ttdk-error-100 transition cursor-pointer"
                            >
                                <i class="fa-regular fa-trash-can mr-1" aria-hidden="true"></i>
                                Hapus Node
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Tab 3: Pengaturan Bagan --}}
            <div x-show="activeTab === 'settings'" x-cloak class="p-4 space-y-4">
                <template x-if="draft">
                    <div class="space-y-3.5">
                        <div>
                            <label for="chart-title" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                Judul Bagan <span class="text-ttdk-error-600">*</span>
                            </label>
                            <input
                                id="chart-title"
                                type="text"
                                maxlength="150"
                                x-model="draft.title"
                                @input="markDirty()"
                                class="w-full rounded-xl border border-ttdk-neutral-200 bg-white px-3 py-2.5 text-sm text-ttdk-black focus:border-ttdk-brand-700 focus:outline-none focus:ring-2 focus:ring-ttdk-brand-700/20"
                            />
                        </div>

                        <div>
                            <label for="chart-subtitle" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                Subjudul / Keterangan Instansi
                            </label>
                            <input
                                id="chart-subtitle"
                                type="text"
                                maxlength="255"
                                x-model="draft.subtitle"
                                @input="markDirty()"
                                class="w-full rounded-xl border border-ttdk-neutral-200 bg-white px-3 py-2.5 text-sm text-ttdk-black focus:border-ttdk-brand-700 focus:outline-none focus:ring-2 focus:ring-ttdk-brand-700/20"
                                placeholder="Contoh: UPTD Puskesmas Merdeka Tahun 2026"
                            />
                        </div>

                        <div>
                            <span class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">Orientasi Layout</span>
                            <div class="grid grid-cols-3 gap-1.5">
                                <button
                                    type="button"
                                    @click="setOrientation('hybrid-a4')"
                                    class="min-h-11 rounded-xl border px-2 py-2 text-xs font-semibold flex flex-col items-center justify-center gap-1 transition cursor-pointer"
                                    :class="draft.orientation === 'hybrid-a4' ? 'border-ttdk-brand-700 bg-ttdk-brand-100/50 text-ttdk-brand-800' : 'border-ttdk-neutral-200 text-ttdk-neutral-700 hover:bg-ttdk-neutral-50'"
                                >
                                    <i class="fa-solid fa-table-columns text-xs" aria-hidden="true"></i>
                                    <span>Klaster A4</span>
                                </button>
                                <button
                                    type="button"
                                    @click="setOrientation('vertical')"
                                    class="min-h-11 rounded-xl border px-2 py-2 text-xs font-semibold flex flex-col items-center justify-center gap-1 transition cursor-pointer"
                                    :class="draft.orientation === 'vertical' ? 'border-ttdk-brand-700 bg-ttdk-brand-100/50 text-ttdk-brand-800' : 'border-ttdk-neutral-200 text-ttdk-neutral-700 hover:bg-ttdk-neutral-50'"
                                >
                                    <i class="fa-solid fa-diagram-project text-xs" aria-hidden="true"></i>
                                    <span>Vertikal</span>
                                </button>
                                <button
                                    type="button"
                                    @click="setOrientation('horizontal')"
                                    class="min-h-11 rounded-xl border px-2 py-2 text-xs font-semibold flex flex-col items-center justify-center gap-1 transition cursor-pointer"
                                    :class="draft.orientation === 'horizontal' ? 'border-ttdk-brand-700 bg-ttdk-brand-100/50 text-ttdk-brand-800' : 'border-ttdk-neutral-200 text-ttdk-neutral-700 hover:bg-ttdk-neutral-50'"
                                >
                                    <i class="fa-solid fa-bars-staggered text-xs" aria-hidden="true"></i>
                                    <span>Horizontal</span>
                                </button>
                            </div>
                            <p class="text-[11px] text-ttdk-neutral-600 mt-1.5">
                                Mode <strong>Klaster A4</strong> menyusun PJ Klaster mendatar, sub-unit menurun, dan pelaksana di samping agar pas dicetak 1 halaman A4.
                            </p>
                        </div>

                        <div>
                            <span class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">Gaya Cetak &amp; Pameran</span>
                            <div class="space-y-2">
                                <template x-for="item in themeList" :key="item.key">
                                    <button
                                        type="button"
                                        @click="setTheme(item.key)"
                                        class="w-full text-left rounded-xl border p-2.5 transition cursor-pointer"
                                        :class="draft.theme === item.key ? 'border-ttdk-brand-700 bg-ttdk-brand-100/40' : 'border-ttdk-neutral-200 bg-white hover:border-ttdk-neutral-300 hover:bg-ttdk-neutral-50'"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-ttdk-black" x-text="item.label"></span>
                                            <span class="inline-flex items-center gap-1 shrink-0" aria-hidden="true">
                                                <template x-for="(swatch, sIdx) in item.swatches" :key="item.key + '-sw-' + sIdx">
                                                    <span class="w-3.5 h-3.5 rounded-full border border-ttdk-neutral-300" :style="'background-color:' + swatch"></span>
                                                </template>
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-ttdk-neutral-600 mt-1 leading-snug" x-text="item.description"></p>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-ttdk-neutral-100">
                            <button
                                type="button"
                                @click="addChildNode(null)"
                                class="min-h-11 w-full rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 px-3 py-2 text-xs font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-100 transition cursor-pointer"
                            >
                                <i class="fa-solid fa-plus mr-1.5" aria-hidden="true"></i>
                                Tambah Node Pimpinan Utama (Root)
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- Interactive SVG Canvas --}}
        <section
            aria-label="Kanvas bagan organisasi interaktif"
            class="bg-white rounded-2xl border border-ttdk-neutral-200 overflow-hidden flex flex-col"
        >
            {{-- Canvas Toolbar --}}
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 border-b border-ttdk-neutral-200 bg-ttdk-neutral-50/60">
                <div class="min-w-0 flex items-center gap-2">
                    <template x-if="draft">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-ttdk-black truncate" x-text="draft.title"></p>
                            <p class="text-xs text-ttdk-neutral-600 truncate" x-show="draft.subtitle" x-text="draft.subtitle"></p>
                        </div>
                    </template>
                    <template x-if="!draft">
                        <p class="text-sm font-semibold text-ttdk-neutral-600">Pilih atau buat bagan untuk memulai</p>
                    </template>
                </div>

                <div class="flex flex-wrap items-center gap-1.5" x-show="draft" x-cloak>
                    <button
                        type="button"
                        @click="undo()"
                        :disabled="history.length === 0"
                        aria-label="Urungkan perubahan terakhir"
                        title="Undo"
                        class="min-h-10 min-w-10 inline-flex items-center justify-center rounded-xl border border-ttdk-neutral-200 bg-white text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        @click="redo()"
                        :disabled="future.length === 0"
                        aria-label="Ulangi perubahan"
                        title="Redo"
                        class="min-h-10 min-w-10 inline-flex items-center justify-center rounded-xl border border-ttdk-neutral-200 bg-white text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <i class="fa-solid fa-rotate-right text-xs" aria-hidden="true"></i>
                    </button>

                    <div class="h-5 w-px bg-ttdk-neutral-200 mx-0.5 hidden sm:block" aria-hidden="true"></div>

                    <div class="inline-flex items-center rounded-xl border border-ttdk-neutral-200 bg-white overflow-hidden">
                        <button
                            type="button"
                            @click="setOrientation('hybrid-a4')"
                            class="min-h-10 px-2.5 text-xs font-semibold transition cursor-pointer"
                            :class="draft?.orientation === 'hybrid-a4' ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700 hover:bg-ttdk-neutral-50'"
                            title="Layout Klaster A4 (Kompak)"
                        >
                            Klaster A4
                        </button>
                        <button
                            type="button"
                            @click="setOrientation('vertical')"
                            class="min-h-10 px-2.5 text-xs font-semibold border-x border-ttdk-neutral-200 transition cursor-pointer"
                            :class="draft?.orientation === 'vertical' ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700 hover:bg-ttdk-neutral-50'"
                            title="Layout Pohon Vertikal"
                        >
                            Vertikal
                        </button>
                        <button
                            type="button"
                            @click="setOrientation('horizontal')"
                            class="min-h-10 px-2.5 text-xs font-semibold transition cursor-pointer"
                            :class="draft?.orientation === 'horizontal' ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700 hover:bg-ttdk-neutral-50'"
                            title="Layout Pohon Horizontal"
                        >
                            Horizontal
                        </button>
                    </div>

                    <select
                        aria-label="Pilih gaya cetak dan pameran"
                        :value="draft?.theme || 'ttdk-teal'"
                        @change="setTheme($event.target.value)"
                        class="min-h-10 rounded-xl border border-ttdk-neutral-200 bg-white px-2.5 text-xs font-semibold text-ttdk-neutral-800 focus:border-ttdk-brand-700 focus:outline-none cursor-pointer"
                    >
                        <template x-for="item in themeList" :key="'tb-' + item.key">
                            <option :value="item.key" :selected="draft?.theme === item.key" x-text="item.label"></option>
                        </template>
                    </select>

                    <button
                        type="button"
                        @click="cycleA4Preview()"
                        class="min-h-10 px-3 inline-flex items-center gap-1.5 rounded-xl border text-xs font-semibold transition cursor-pointer"
                        :class="a4Preview !== 'off' ? 'border-ttdk-brand-700 bg-ttdk-brand-100 text-ttdk-brand-800' : 'border-ttdk-neutral-200 bg-white text-ttdk-neutral-700 hover:bg-ttdk-neutral-50'"
                        title="Lihat simulasi kertas A4 sebelum mencetak"
                    >
                        <i class="fa-regular fa-file-lines text-xs" aria-hidden="true"></i>
                        <span x-text="a4Preview === 'off' ? 'Preview A4' : (a4Preview === 'landscape' ? 'A4 Landscape' : 'A4 Portrait')"></span>
                    </button>

                    <button
                        type="button"
                        @click="expandAll()"
                        class="min-h-10 px-2.5 inline-flex items-center gap-1 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 cursor-pointer"
                        title="Buka semua cabang"
                    >
                        <i class="fa-solid fa-maximize text-[11px]" aria-hidden="true"></i>
                        <span class="hidden md:inline">Buka Semua</span>
                    </button>
                    <button
                        type="button"
                        @click="collapseAll()"
                        class="min-h-10 px-2.5 inline-flex items-center gap-1 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 cursor-pointer"
                        title="Lipat cabang bawahan"
                    >
                        <i class="fa-solid fa-minimize text-[11px]" aria-hidden="true"></i>
                        <span class="hidden md:inline">Lipat Cabang</span>
                    </button>

                    <div class="h-5 w-px bg-ttdk-neutral-200 mx-0.5 hidden sm:block" aria-hidden="true"></div>

                    <div class="inline-flex items-center rounded-xl border border-ttdk-neutral-200 bg-white overflow-hidden">
                        <button
                            type="button"
                            @click="zoomOut()"
                            aria-label="Perkecil tampilan"
                            class="min-h-10 min-w-10 inline-flex items-center justify-center text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 cursor-pointer"
                        >
                            <i class="fa-solid fa-minus text-xs" aria-hidden="true"></i>
                        </button>
                        <button
                            type="button"
                            @click="resetZoom()"
                            class="min-h-10 px-2 text-xs font-bold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 border-x border-ttdk-neutral-200 cursor-pointer tabular-nums"
                            title="Reset zoom ke 100%"
                            x-text="Math.round(zoom * 100) + '%'"
                        ></button>
                        <button
                            type="button"
                            @click="zoomIn()"
                            aria-label="Perbesar tampilan"
                            class="min-h-10 min-w-10 inline-flex items-center justify-center text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 cursor-pointer"
                        >
                            <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="fitToView()"
                        aria-label="Sesuaikan bagan ke layar"
                        title="Pas ke layar"
                        class="min-h-10 px-2.5 inline-flex items-center gap-1.5 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 cursor-pointer"
                    >
                        <i class="fa-solid fa-compress text-xs" aria-hidden="true"></i>
                        <span class="hidden sm:inline">Pas Layar</span>
                    </button>
                </div>
            </div>

            {{-- Canvas Viewport --}}
            <div
                x-ref="canvasViewport"
                @wheel.prevent="onWheel($event)"
                @pointerdown="startPan($event)"
                @pointermove="onPan($event)"
                @pointerup="endPan()"
                @pointercancel="endPan()"
                @pointerleave="endPan()"
                class="relative w-full h-[540px] sm:h-[620px] bg-ttdk-neutral-50 overflow-hidden select-none touch-none"
                :class="isPanning ? 'cursor-grabbing' : (draft ? 'cursor-grab' : 'cursor-default')"
            >
                {{-- Empty State --}}
                <template x-if="!draft">
                    <div class="absolute inset-0 flex flex-col items-center justify-center p-6 text-center">
                        <div class="w-14 h-14 rounded-2xl bg-ttdk-brand-100 text-ttdk-brand-700 flex items-center justify-center mb-4">
                            <i class="fa-solid fa-sitemap text-2xl" aria-hidden="true"></i>
                        </div>
                        <h2 class="text-base sm:text-lg font-bold text-ttdk-black">
                            Mulai Susun Bagan Organisasi
                        </h2>
                        <p class="text-sm text-ttdk-neutral-600 max-w-md mt-1">
                            Pilih template struktur Puskesmas Merdeka, buat bagan kosong, atau impor file JSON yang sudah ada.
                        </p>
                        <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                            <button
                                type="button"
                                @click="templateModalOpen = true"
                                class="min-h-11 inline-flex items-center gap-2 rounded-xl bg-ttdk-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ttdk-brand-800 transition cursor-pointer"
                            >
                                <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                                Pilih Template Bagan
                            </button>
                            <button
                                type="button"
                                @click="openImportModal()"
                                class="min-h-11 inline-flex items-center gap-2 rounded-xl border border-ttdk-neutral-300 bg-white px-4 py-2.5 text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 transition cursor-pointer"
                            >
                                <i class="fa-solid fa-file-import" aria-hidden="true"></i>
                                Import File JSON
                            </button>
                        </div>
                    </div>
                </template>

                {{-- Interactive SVG Tree Layer --}}
                <template x-if="draft && a4Preview === 'off'">
                    <div
                        class="origin-top-left will-change-transform"
                        :style="`transform: translate(${panX}px, ${panY}px) scale(${zoom}); width: ${layout.width}px; height: ${layout.height}px;`"
                        @click="handleCanvasClick($event)"
                        @dblclick="handleCanvasDoubleClick($event)"
                        x-html="interactiveSvg"
                    ></div>
                </template>

                {{-- A4 Paper Preview Layer --}}
                <template x-if="draft && a4Preview !== 'off'">
                    <div class="absolute inset-0 flex flex-col items-center justify-center p-4 sm:p-6 overflow-auto bg-ttdk-neutral-200/70">
                        <div
                            class="org-a4-sheet bg-white border border-ttdk-neutral-300 shadow-(--ttdk-shadow-lg) p-3 sm:p-4 flex items-center justify-center"
                            :style="a4Preview === 'landscape'
                                ? 'width: min(100%, 820px); aspect-ratio: 297 / 210;'
                                : 'height: min(100%, 560px); aspect-ratio: 210 / 297;'"
                            x-html="a4PreviewSvg"
                        ></div>
                        <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                            <span class="text-xs font-semibold text-ttdk-neutral-700 bg-white/90 border border-ttdk-neutral-200 rounded-lg px-2.5 py-1">
                                Simulasi Kertas <span x-text="a4Preview === 'landscape' ? 'A4 Landscape (297 x 210 mm)' : 'A4 Portrait (210 x 297 mm)'"></span>
                            </span>
                            <button
                                type="button"
                                @click="printChart(a4Preview)"
                                class="min-h-9 inline-flex items-center gap-1.5 rounded-lg bg-ttdk-brand-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-ttdk-brand-800 cursor-pointer"
                            >
                                <i class="fa-solid fa-print text-[11px]" aria-hidden="true"></i>
                                Cetak A4 Sekarang
                            </button>
                            <button
                                type="button"
                                @click="a4Preview = 'off'; $nextTick(() => fitToView())"
                                class="min-h-9 inline-flex items-center gap-1.5 rounded-lg border border-ttdk-neutral-300 bg-white px-3 py-1.5 text-xs font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 cursor-pointer"
                            >
                                Kembali ke Mode Edit
                            </button>
                        </div>
                    </div>
                </template>

                {{-- Canvas Hint Footer --}}
                <div
                    x-show="draft"
                    x-cloak
                    class="pointer-events-none absolute bottom-3 left-3 right-3 flex flex-wrap items-center justify-between gap-2 text-[11px] font-medium text-ttdk-neutral-600"
                >
                    <span class="rounded-lg bg-white/90 border border-ttdk-neutral-200 px-2.5 py-1">
                        Seret area kosong untuk menggeser &middot; Scroll untuk zoom &middot; Klik kotak untuk edit &middot; Klik 2x untuk tambah bawahan
                    </span>
                    <span class="rounded-lg bg-white/90 border border-ttdk-neutral-200 px-2.5 py-1 tabular-nums" x-text="(draft?.nodes?.length || 0) + ' total node'"></span>
                </div>
            </div>
        </section>
    </div>

    {{-- Modal: Pilih Template Bagan Baru --}}
    <div
        x-show="templateModalOpen"
        x-cloak
        x-modal-trap="templateModalOpen"
        role="dialog"
        aria-modal="true"
        aria-labelledby="template-modal-title"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/50"
    >
        <div
            @click.outside="templateModalOpen = false"
            class="w-full max-w-2xl rounded-2xl bg-white border border-ttdk-neutral-200 shadow-(--ttdk-shadow-lg) overflow-hidden"
        >
            <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-ttdk-neutral-100">
                <div>
                    <h2 id="template-modal-title" class="text-base font-bold text-ttdk-black">
                        Buat Bagan Organisasi Baru
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Pilih template siap pakai untuk memulai lebih cepat. Semua nama dan jabatan dapat diubah bebas.
                    </p>
                </div>
                <button
                    type="button"
                    @click="templateModalOpen = false"
                    aria-label="Tutup modal template"
                    class="min-h-10 min-w-10 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-600 hover:bg-ttdk-neutral-100 cursor-pointer"
                >
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-[70vh] overflow-y-auto">
                <template x-for="tpl in templates" :key="tpl.key">
                    <button
                        type="button"
                        @click="createFromTemplate(tpl.key)"
                        :disabled="creating"
                        class="text-left rounded-xl border border-ttdk-neutral-200 p-4 hover:border-ttdk-brand-700 hover:bg-ttdk-brand-100/30 transition cursor-pointer disabled:opacity-50"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-bold text-ttdk-black" x-text="tpl.name"></p>
                            <span class="shrink-0 rounded-md bg-ttdk-neutral-100 px-2 py-0.5 text-[11px] font-semibold text-ttdk-neutral-700" x-text="tpl.nodes.length + ' node'"></span>
                        </div>
                        <p class="text-xs text-ttdk-neutral-600 mt-1.5 leading-relaxed" x-text="tpl.description"></p>
                        <p class="text-[11px] font-semibold text-ttdk-brand-700 mt-3">
                            Layout: <span x-text="orientationLabel(tpl.orientation)"></span>
                        </p>
                    </button>
                </template>
            </div>
        </div>
    </div>

    {{-- Modal: Import JSON --}}
    <div
        x-show="importModalOpen"
        x-cloak
        x-modal-trap="importModalOpen"
        role="dialog"
        aria-modal="true"
        aria-labelledby="import-modal-title"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/50"
    >
        <div
            @click.outside="importModalOpen = false"
            class="w-full max-w-lg rounded-2xl bg-white border border-ttdk-neutral-200 shadow-(--ttdk-shadow-lg) overflow-hidden"
        >
            <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-ttdk-neutral-100">
                <div>
                    <h2 id="import-modal-title" class="text-base font-bold text-ttdk-black">
                        Import Struktur Organisasi (JSON)
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Unggah file .json hasil ekspor dari generator ini atau file JSON dengan format nodes yang sesuai.
                    </p>
                </div>
                <button
                    type="button"
                    @click="importModalOpen = false"
                    aria-label="Tutup modal import JSON"
                    class="min-h-10 min-w-10 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-600 hover:bg-ttdk-neutral-100 cursor-pointer"
                >
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div class="p-5 space-y-4">
                <div>
                    <label for="org-json-file" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                        Pilih File JSON
                    </label>
                    <input
                        id="org-json-file"
                        type="file"
                        accept=".json,application/json"
                        @change="handleImportFile($event)"
                        class="w-full rounded-xl border border-ttdk-neutral-200 bg-white px-3 py-2.5 text-sm text-ttdk-neutral-800 file:mr-3 file:rounded-lg file:border-0 file:bg-ttdk-brand-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-ttdk-brand-800 cursor-pointer"
                    />
                </div>

                <div
                    x-show="importError"
                    x-cloak
                    role="alert"
                    class="rounded-xl border border-ttdk-error-200 bg-ttdk-error-50 px-3.5 py-2.5 text-xs font-medium text-ttdk-error-800"
                    x-text="importError"
                ></div>

                <template x-if="importPreview">
                    <div class="rounded-xl border border-ttdk-success-200 bg-ttdk-success-50 p-3.5 space-y-2">
                        <p class="text-xs font-bold text-ttdk-success-900">File JSON valid dan siap diimpor</p>
                        <p class="text-xs text-ttdk-success-800">
                            Judul: <strong x-text="importPreview.title"></strong> &middot;
                            <strong x-text="importPreview.nodes.length + ' node'"></strong>
                        </p>

                        <div class="pt-1 space-y-1.5" x-show="draft">
                            <label class="flex items-center gap-2 text-xs font-medium text-ttdk-neutral-800 cursor-pointer">
                                <input type="radio" value="new" x-model="importMode" class="accent-ttdk-brand-700" />
                                Simpan sebagai bagan baru di database
                            </label>
                            <label class="flex items-center gap-2 text-xs font-medium text-ttdk-neutral-800 cursor-pointer">
                                <input type="radio" value="replace" x-model="importMode" class="accent-ttdk-brand-700" />
                                Timpa isi bagan yang sedang dibuka
                            </label>
                        </div>
                    </div>
                </template>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-ttdk-neutral-100">
                    <button
                        type="button"
                        @click="importModalOpen = false"
                        class="min-h-11 px-4 rounded-xl border border-ttdk-neutral-200 text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="confirmImport()"
                        :disabled="!importPreview || creating"
                        class="min-h-11 px-4 rounded-xl bg-ttdk-brand-700 text-sm font-semibold text-white hover:bg-ttdk-brand-800 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <span x-text="creating ? 'Mengimpor...' : 'Terapkan Import'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Hidden Print Container --}}
    <div id="org-chart-print-area" aria-hidden="true"></div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/org-chart.js')
@endpush
