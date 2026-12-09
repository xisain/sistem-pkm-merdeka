@extends('layouts.app')

@section('title', 'Audit Log Aktivitas — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? 'audit.index';
        $auditIndexRoute = Route::has($currentRouteName) ? $currentRouteName : 'audit.index';
        $hasActiveFilter = request()->hasAny(['modul', 'aksi', 'tanggal_dari', 'tanggal_sampai', 'search']);
    @endphp

    <div
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5"
        x-data="{
            filterOpen: @js($hasActiveFilter),
            detailOpen: false,
            detail: null,
            openDetail(payload) {
                this.detail = payload;
                this.detailOpen = true;
            },
            closeDetail() {
                this.detailOpen = false;
            },
            formatVal(val) {
                if (val === null || val === undefined || val === '') return '—';
                if (typeof val === 'boolean') return val ? 'Ya' : 'Tidak';
                if (typeof val === 'number') return val.toLocaleString('id-ID');
                return String(val);
            }
        }"
        @keydown.escape.window="closeDetail()"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Audit Log Aktivitas Sistem
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Rekam jejak terpusat untuk seluruh aktivitas Autentikasi, Master Data, Absensi, dan SPM Kesehatan.
                </p>
            </div>

            <button
                type="button"
                @click="filterOpen = !filterOpen"
                :aria-expanded="filterOpen.toString()"
                class="md:hidden min-h-11 px-3.5 inline-flex items-center justify-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-800 shrink-0 cursor-pointer"
            >
                <i class="fa-solid fa-sliders text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                <span>Filter</span>
            </button>
        </div>

        @include('components.flash-alerts')

        {{-- Ringkasan KPI --}}
        <section aria-label="Ringkasan Audit Log Aktivitas" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 tabular-nums">
            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Total Aktivitas</p>
                <p class="text-2xl font-extrabold text-ttdk-black mt-1">{{ number_format($summary['total_event'], 0, ',', '.') }}</p>
            </article>
            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Aktivitas Hari Ini</p>
                <p class="text-2xl font-extrabold text-ttdk-brand-700 mt-1">{{ number_format($summary['hari_ini'], 0, ',', '.') }}</p>
            </article>
            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Perubahan Data</p>
                <p class="text-2xl font-extrabold text-ttdk-black mt-1">{{ number_format($summary['perubahan_data'], 0, ',', '.') }}</p>
            </article>
            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Event Autentikasi</p>
                <p class="text-2xl font-extrabold text-ttdk-black mt-1">{{ number_format($summary['autentikasi'], 0, ',', '.') }}</p>
            </article>
        </section>

        {{-- Filter & Tabel Aktivitas --}}
        <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div
                x-show="filterOpen"
                class="md:block! px-4 sm:px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60"
            >
                <form
                    method="GET"
                    action="{{ route($auditIndexRoute) }}"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3"
                >
                    <div class="lg:min-w-48 lg:flex-1 lg:max-w-xs">
                        <label for="audit_search" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Pencarian</label>
                        <input
                            type="text"
                            id="audit_search"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Nama pelaku, subjek, atau deskripsi..."
                            class="w-full min-h-11 sm:min-h-10 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                    </div>

                    <div>
                        <label for="audit_modul" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Modul</label>
                        <select
                            id="audit_modul"
                            name="modul"
                            class="w-full min-h-11 sm:min-h-10 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                            <option value="">Semua Modul</option>
                            @foreach ($modulOptions as $modulOption)
                                <option value="{{ $modulOption->value }}" @selected(request('modul') === $modulOption->value)>
                                    {{ $modulOption->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="audit_aksi" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Aksi</label>
                        <select
                            id="audit_aksi"
                            name="aksi"
                            class="w-full min-h-11 sm:min-h-10 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                            <option value="">Semua Aksi</option>
                            @foreach ($aksiOptions as $aksiOption)
                                <option value="{{ $aksiOption->value }}" @selected(request('aksi') === $aksiOption->value)>
                                    {{ $aksiOption->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="audit_tanggal_dari" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Dari Tanggal</label>
                        <input
                            type="date"
                            id="audit_tanggal_dari"
                            name="tanggal_dari"
                            value="{{ request('tanggal_dari') }}"
                            class="w-full min-h-11 sm:min-h-10 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                    </div>

                    <div>
                        <label for="audit_tanggal_sampai" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Sampai Tanggal</label>
                        <input
                            type="date"
                            id="audit_tanggal_sampai"
                            name="tanggal_sampai"
                            value="{{ request('tanggal_sampai') }}"
                            class="w-full min-h-11 sm:min-h-10 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-sm font-semibold transition-colors cursor-pointer"
                        >
                            Tampilkan
                        </button>

                        @if ($hasActiveFilter)
                            <a
                                href="{{ route($auditIndexRoute) }}"
                                class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl bg-ttdk-neutral-100 hover:bg-ttdk-neutral-200 text-ttdk-neutral-800 text-sm font-semibold inline-flex items-center transition-colors"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($logs->isEmpty())
                <div class="px-6 py-12 text-center space-y-1.5">
                    <p class="text-sm font-bold text-ttdk-black">Belum ada catatan aktivitas sistem</p>
                    <p class="text-xs text-ttdk-neutral-600">
                        Setiap aktivitas login, perubahan Master Data, operasional Absensi, dan SPM akan tercatat otomatis di sini.
                    </p>
                </div>
            @else
                <div class="md:overflow-x-auto">
                    <table class="block md:table w-full text-sm text-left">
                        <thead class="hidden md:table-header-group">
                            <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                <th scope="col" class="px-5 py-3 w-40">Waktu (WIB)</th>
                                <th scope="col" class="px-4 py-3 w-44">Pelaku</th>
                                <th scope="col" class="px-4 py-3 w-44">Modul &amp; Aksi</th>
                                <th scope="col" class="px-5 py-3">Deskripsi &amp; Subjek</th>
                                <th scope="col" class="px-4 py-3 w-32 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="block md:table-row-group divide-y divide-ttdk-neutral-100">
                            @foreach ($logs as $log)
                                @php
                                    $waktuWib = $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i');
                                    $changesList = is_array($log->changes) ? $log->changes : [];
                                    $meta = is_array($log->metadata) ? $log->metadata : [];

                                    $detailPayload = [
                                        'id' => $log->id,
                                        'waktu_wib' => $waktuWib ? "{$waktuWib} WIB" : '—',
                                        'actor_name' => $log->actor?->name ?? 'Tamu / Sistem',
                                        'actor_role' => $log->actor?->role?->nama ?? null,
                                        'modul_label' => $log->modul->label(),
                                        'modul_badge' => $log->modul->badgeClasses(),
                                        'aksi_label' => $log->aksi->label(),
                                        'aksi_badge' => $log->aksi->badgeClasses(),
                                        'subject_label' => $log->subject_label,
                                        'subject_type' => $log->subject_type,
                                        'deskripsi' => $log->deskripsi,
                                        'changes' => $changesList,
                                        'metadata' => $meta,
                                        'ip_address' => $log->ip_address,
                                        'user_agent' => $log->user_agent,
                                    ];
                                @endphp
                                <tr class="block md:table-row p-4 md:p-0 space-y-2 md:space-y-0 hover:bg-ttdk-neutral-50 transition-colors align-top">
                                    <td class="block md:table-cell md:px-5 md:py-3.5 text-xs font-semibold text-ttdk-neutral-700 tabular-nums whitespace-nowrap">
                                        {{ $waktuWib }} WIB
                                    </td>
                                    <td class="block md:table-cell md:px-4 md:py-3.5">
                                        <p class="font-semibold text-ttdk-black leading-snug">
                                            {{ $log->actor?->name ?? 'Tamu / Sistem' }}
                                        </p>
                                        @if ($log->actor?->role?->nama)
                                            <p class="text-xs text-ttdk-neutral-600">{{ $log->actor->role->nama }}</p>
                                        @endif
                                    </td>
                                    <td class="block md:table-cell md:px-4 md:py-3.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $log->modul->badgeClasses() }}">
                                                {{ $log->modul->label() }}
                                            </span>
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $log->aksi->badgeClasses() }}">
                                                {{ $log->aksi->label() }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="block md:table-cell md:px-5 md:py-3.5 text-ttdk-neutral-800">
                                        <p class="leading-snug">{{ $log->deskripsi }}</p>
                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">
                                            @if ($log->subject_label)
                                                <span class="text-xs font-semibold text-ttdk-neutral-700">
                                                    Subjek: {{ $log->subject_label }}
                                                </span>
                                            @endif
                                            @if (count($changesList) > 0)
                                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-ttdk-brand-700">
                                                    <i class="fa-solid fa-code-compare text-[10px]" aria-hidden="true"></i>
                                                    <span>{{ count($changesList) }} perubahan</span>
                                                </span>
                                            @endif
                                            @if ($log->ip_address)
                                                <span class="text-xs text-ttdk-neutral-600 font-mono">IP: {{ $log->ip_address }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="block md:table-cell md:px-4 md:py-3.5 md:text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="openDetail(@js($detailPayload))"
                                            class="min-h-10 px-3 py-1.5 inline-flex items-center justify-center gap-1.5 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 hover:border-ttdk-brand-600 hover:text-ttdk-brand-700 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong cursor-pointer"
                                        >
                                            <i class="fa-solid fa-eye text-[11px]" aria-hidden="true"></i>
                                            <span>Lihat Detail</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="px-5 py-3.5 border-t border-ttdk-neutral-100">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </section>

        {{-- Modal Detail Aktivitas --}}
        <div
            x-show="detailOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-activity-audit-detail-title"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
        >
            <div
                x-show="detailOpen"
                x-transition.opacity
                @click="closeDetail()"
                class="fixed inset-0 bg-ttdk-black/40"
                aria-hidden="true"
            ></div>

            <div
                x-show="detailOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative z-10 w-full sm:max-w-2xl bg-white border border-ttdk-neutral-100 rounded-t-2xl sm:rounded-2xl shadow-ttdk-lg max-h-[90vh] flex flex-col overflow-hidden"
            >
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-start justify-between gap-3 bg-white">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold"
                                :class="detail?.modul_badge"
                                x-text="detail?.modul_label"
                            ></span>
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold"
                                :class="detail?.aksi_badge"
                                x-text="detail?.aksi_label"
                            ></span>
                            <span class="text-xs font-semibold text-ttdk-neutral-600 tabular-nums" x-text="detail?.waktu_wib"></span>
                        </div>
                        <h2 id="modal-activity-audit-detail-title" class="text-base font-bold text-ttdk-black">
                            Detail Aktivitas Sistem
                        </h2>
                    </div>
                    <button
                        type="button"
                        @click="closeDetail()"
                        aria-label="Tutup dialog detail aktivitas"
                        class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-500 hover:bg-ttdk-neutral-50 hover:text-ttdk-black transition-colors cursor-pointer shrink-0"
                    >
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="p-5 space-y-4 overflow-y-auto">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 p-4 text-xs">
                        <div>
                            <dt class="font-semibold text-ttdk-neutral-600">Pelaku</dt>
                            <dd class="font-bold text-ttdk-black mt-0.5">
                                <span x-text="detail?.actor_name"></span>
                                <template x-if="detail?.actor_role">
                                    <span class="font-medium text-ttdk-neutral-600" x-text="' (' + detail.actor_role + ')'"></span>
                                </template>
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-ttdk-neutral-600">Subjek</dt>
                            <dd class="font-semibold text-ttdk-black mt-0.5" x-text="detail?.subject_label || '—'"></dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="font-semibold text-ttdk-neutral-600">Deskripsi</dt>
                            <dd class="text-sm text-ttdk-neutral-800 mt-0.5 leading-relaxed" x-text="detail?.deskripsi"></dd>
                        </div>
                    </dl>

                    {{-- Rincian Perubahan --}}
                    <div class="space-y-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                            Rincian Perubahan (Sebelum &rarr; Sesudah)
                        </h3>

                        <template x-if="detail?.changes && detail.changes.length > 0">
                            <div class="border border-ttdk-neutral-100 rounded-xl overflow-hidden">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs text-left">
                                        <thead>
                                            <tr class="bg-ttdk-neutral-50 border-b border-ttdk-neutral-100 text-ttdk-neutral-600 uppercase tracking-wider font-bold">
                                                <th scope="col" class="px-3.5 py-2.5">Bagian Diubah</th>
                                                <th scope="col" class="px-3.5 py-2.5">Sebelum</th>
                                                <th scope="col" class="px-3.5 py-2.5">Sesudah</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-ttdk-neutral-100">
                                            <template x-for="(change, idx) in detail.changes" :key="idx">
                                                <tr class="align-top">
                                                    <td class="px-3.5 py-2.5 font-semibold text-ttdk-black" x-text="change.label"></td>
                                                    <td class="px-3.5 py-2.5 text-ttdk-neutral-600 bg-ttdk-error-50/40 break-words" x-text="formatVal(change.before)"></td>
                                                    <td class="px-3.5 py-2.5 font-semibold text-ttdk-black bg-ttdk-success-50/50 break-words" x-text="formatVal(change.after)"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </template>

                        <template x-if="!detail?.changes || detail.changes.length === 0">
                            <p class="text-xs text-ttdk-neutral-600 rounded-xl border border-dashed border-ttdk-neutral-200 px-4 py-3">
                                Aktivitas ini tidak memiliki perubahan field sebelum/sesudah (misalnya login, export, atau hapus data).
                            </p>
                        </template>
                    </div>

                    {{-- Metadata Teknis --}}
                    <div class="pt-2 border-t border-ttdk-neutral-100 text-[11px] text-ttdk-neutral-600 space-y-1">
                        <p>
                            <span class="font-semibold">IP Address:</span>
                            <span class="font-mono" x-text="detail?.ip_address || '—'"></span>
                        </p>
                        <p class="break-all">
                            <span class="font-semibold">Perangkat / Browser:</span>
                            <span x-text="detail?.user_agent || '—'"></span>
                        </p>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50 flex justify-end">
                    <button
                        type="button"
                        @click="closeDetail()"
                        class="min-h-10 px-4 py-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-xs font-semibold text-white transition-colors cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
