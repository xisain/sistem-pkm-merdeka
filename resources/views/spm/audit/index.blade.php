@extends('layouts.app')

@section('title', 'Audit Log SPM - PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'spm';
        $hasActiveFilter = request()->hasAny(['tipe_event', 'indikator_id', 'tanggal_dari', 'tanggal_sampai', 'search']);

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
    @endphp

    <div
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-6"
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
                if (val === null || val === undefined || val === '') return '-';
                if (typeof val === 'boolean') return val ? 'Ya' : 'Tidak';
                if (typeof val === 'number') return val.toLocaleString('id-ID');
                return String(val);
            }
        }"
        @keydown.escape.window="closeDetail()"
    >
        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'audit'])

        {{-- Executive Hero Band --}}
        <section class="spm-hero space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Audit Log SPM
                    </h1>
                    <p class="text-sm text-ttdk-brand-100 max-w-2xl">
                        Riwayat otomatis seluruh perubahan angka capaian, target tahunan, kunci periode, berkas bukti, dan pengaturan master indikator.
                    </p>
                </div>

                <button
                    type="button"
                    @click="filterOpen = !filterOpen"
                    :aria-expanded="filterOpen.toString()"
                    class="md:hidden spm-hero-control inline-flex items-center justify-center gap-2 self-start"
                >
                    <i class="fa-solid fa-sliders text-xs" aria-hidden="true"></i>
                    <span>Saring Riwayat</span>
                </button>
            </div>

            <div class="pt-4 border-t border-white/15 grid grid-cols-2 lg:grid-cols-4 gap-3 tabular-nums">
                <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Total Catatan</p>
                    <p class="text-2xl font-extrabold text-white mt-0.5">{{ number_format($summary['total_event'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Aktivitas Hari Ini</p>
                    <p class="text-2xl font-extrabold text-white mt-0.5">{{ number_format($summary['hari_ini'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Input Capaian</p>
                    <p class="text-2xl font-extrabold text-white mt-0.5">{{ number_format($summary['perubahan_capaian'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-brand-200">Ubah Master</p>
                    <p class="text-2xl font-extrabold text-white mt-0.5">{{ number_format($summary['perubahan_master'], 0, ',', '.') }}</p>
                </div>
            </div>
        </section>

        @include('components.flash-alerts')

        {{-- Filter & Timeline Aktivitas --}}
        <section class="spm-surface overflow-hidden">
            <div x-show="filterOpen" class="md:block! px-5 py-4 border-b border-ttdk-neutral-200 bg-ttdk-neutral-50/70">
                <form method="GET" action="{{ route("{$routePrefix}.audit.index") }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3">
                    <div class="lg:min-w-48 lg:flex-1 lg:max-w-xs">
                        <label for="search" class="block text-xs font-bold text-ttdk-neutral-700 mb-1">Cari Nama / Keterangan</label>
                        <input type="text" id="search" name="search" value="{{ request('search') }}" placeholder="Nama petugas atau kegiatan..." class="spm-input py-2">
                    </div>

                    <div>
                        <label for="tipe_event" class="block text-xs font-bold text-ttdk-neutral-700 mb-1">Jenis Aktivitas</label>
                        <select id="tipe_event" name="tipe_event" class="spm-select w-full font-normal">
                            <option value="">Semua Jenis</option>
                            @foreach ($tipeOptions as $tipeOption)
                                <option value="{{ $tipeOption->value }}" @selected(request('tipe_event') === $tipeOption->value)>{{ $tipeOption->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="indikator_id" class="block text-xs font-bold text-ttdk-neutral-700 mb-1">Indikator</label>
                        <select id="indikator_id" name="indikator_id" class="spm-select w-full font-normal">
                            <option value="">Semua Indikator</option>
                            @foreach ($indikatorOptions as $indikatorOption)
                                <option value="{{ $indikatorOption->id }}" @selected(request('indikator_id') === $indikatorOption->id)>{{ $indikatorOption->kode }} - {{ \Illuminate\Support\Str::limit($indikatorOption->nama_indikator, 35) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="tanggal_dari" class="block text-xs font-bold text-ttdk-neutral-700 mb-1">Dari Tanggal</label>
                        <input type="date" id="tanggal_dari" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="spm-input py-2">
                    </div>

                    <div>
                        <label for="tanggal_sampai" class="block text-xs font-bold text-ttdk-neutral-700 mb-1">Sampai Tanggal</label>
                        <input type="date" id="tanggal_sampai" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="spm-input py-2">
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="min-h-11 px-4 py-2 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-white text-sm font-bold transition-colors">Tampilkan</button>
                        @if ($hasActiveFilter)
                            <a href="{{ route("{$routePrefix}.audit.index") }}" class="min-h-11 px-3.5 py-2 rounded-xl bg-ttdk-neutral-100 hover:bg-ttdk-neutral-200 text-ttdk-neutral-800 text-sm font-semibold inline-flex items-center transition-colors">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($logs->isEmpty())
                <div class="px-6 py-14 text-center space-y-2">
                    <p class="text-sm font-bold text-ttdk-black">Belum ada catatan audit SPM</p>
                    <p class="text-xs text-ttdk-neutral-600">Aktivitas pengisian capaian, pengaturan target, kunci periode, bukti, dan perubahan master indikator akan tercatat otomatis di sini.</p>
                </div>
            @else
                <div class="divide-y divide-ttdk-neutral-100">
                    @foreach ($logs as $log)
                        @php
                            $waktuWib = $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i');
                            $periodeText = $log->tahun !== null
                                ? ($log->bulan !== null ? ($monthNames[$log->bulan] ?? $log->bulan).' '.$log->tahun : (string) $log->tahun)
                                : null;
                            $meta = is_array($log->metadata) ? $log->metadata : [];
                            $changesList = is_array($meta['changes'] ?? null) ? $meta['changes'] : [];

                            if ($changesList === [] && is_array($meta['before'] ?? null) && is_array($meta['after'] ?? null)) {
                                foreach (array_unique(array_merge(array_keys($meta['before']), array_keys($meta['after']))) as $k) {
                                    $oldV = $meta['before'][$k] ?? null;
                                    $newV = $meta['after'][$k] ?? null;
                                    if ($oldV !== $newV) {
                                        $changesList[] = [
                                            'label' => \Illuminate\Support\Str::headline((string) $k),
                                            'before' => $oldV,
                                            'after' => $newV,
                                        ];
                                    }
                                }
                            }

                            $detailPayload = [
                                'id' => $log->id,
                                'waktu_wib' => $waktuWib ? "{$waktuWib} WIB" : '-',
                                'actor_name' => $log->actor?->name ?? 'Sistem',
                                'actor_role' => $log->actor?->role?->nama ?? null,
                                'event_label' => $log->tipe_event->label(),
                                'event_badge' => $log->tipe_event->badgeClasses(),
                                'indikator_kode' => $log->indikator?->kode,
                                'indikator_nama' => $log->indikator?->nama_indikator,
                                'periode' => $periodeText,
                                'deskripsi' => $log->deskripsi,
                                'ip_address' => $log->ip_address,
                                'user_agent' => $log->user_agent,
                                'changes' => $changesList,
                                'catatan_kunci' => $meta['catatan_kunci'] ?? null,
                                'nama_file' => isset($meta['nama_file'])
                                    ? (is_array($meta['nama_file']) ? $meta['nama_file'] : [$meta['nama_file']])
                                    : [],
                                'source_tahun' => $meta['source_tahun'] ?? null,
                                'target_tahun' => $meta['target_tahun'] ?? null,
                                'copied_count' => $meta['copied_count'] ?? null,
                            ];
                            $actorInitial = strtoupper(substr((string) ($log->actor?->name ?? 'S'), 0, 1));
                        @endphp
                        <article class="p-4 sm:px-6 sm:py-4 hover:bg-ttdk-neutral-50/70 transition-colors flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="flex items-start gap-3.5 min-w-0">
                                <span class="w-10 h-10 rounded-full bg-ttdk-brand-subtle text-ttdk-brand-800 font-extrabold text-sm inline-flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                    {{ $actorInitial }}
                                </span>

                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-bold text-ttdk-black">{{ $log->actor?->name ?? 'Sistem' }}</span>
                                        @if ($log->actor?->role?->nama)
                                            <span class="text-ttdk-neutral-600">({{ $log->actor->role->nama }})</span>
                                        @endif
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-bold {{ $log->tipe_event->badgeClasses() }}">
                                            {{ $log->tipe_event->label() }}
                                        </span>
                                        @if ($log->indikator)
                                            <span class="inline-flex items-center rounded-md bg-ttdk-brand-subtle px-2 py-0.5 font-mono font-bold text-ttdk-brand-800 tabular-nums">
                                                {{ $log->indikator->kode }}
                                            </span>
                                        @endif
                                        @if ($periodeText)
                                            <span class="font-semibold text-ttdk-neutral-700 tabular-nums">{{ $periodeText }}</span>
                                        @endif
                                    </div>

                                    <p class="text-sm text-ttdk-black leading-snug">{{ $log->deskripsi }}</p>

                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ttdk-neutral-600 tabular-nums">
                                        <span><i class="fa-regular fa-clock mr-1" aria-hidden="true"></i>{{ $waktuWib }} WIB</span>
                                        @if (count($changesList) > 0)
                                            <span class="font-bold text-ttdk-brand-700">
                                                <i class="fa-solid fa-code-compare mr-1 text-[10px]" aria-hidden="true"></i>{{ count($changesList) }} perubahan nilai
                                            </span>
                                        @endif
                                        @if ($log->ip_address)
                                            <span class="font-mono">IP: {{ $log->ip_address }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="shrink-0">
                                <button
                                    type="button"
                                    @click="openDetail(@js($detailPayload))"
                                    class="w-full lg:w-auto min-h-11 px-4 py-2 inline-flex items-center justify-center gap-1.5 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-bold text-ttdk-neutral-800 hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 transition-colors"
                                >
                                    <i class="fa-solid fa-eye text-[11px]" aria-hidden="true"></i>
                                    <span>Lihat Detail</span>
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($logs->hasPages())
                    <div class="px-5 py-3.5 border-t border-ttdk-neutral-100">{{ $logs->links() }}</div>
                @endif
            @endif
        </section>

        {{-- Modal Detail Perubahan Audit SPM --}}
        <div x-show="detailOpen" x-modal-trap="detailOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="modal-spm-audit-detail-title" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div x-show="detailOpen" x-transition.opacity @click="closeDetail()" class="fixed inset-0 bg-ttdk-black/45" aria-hidden="true"></div>

            <div
                x-show="detailOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative z-10 w-full sm:max-w-2xl bg-white border border-ttdk-neutral-200 rounded-t-2xl sm:rounded-2xl shadow-ttdk-lg max-h-[90vh] flex flex-col overflow-hidden"
            >
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-start justify-between gap-3 bg-white">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold" :class="detail?.event_badge" x-text="detail?.event_label"></span>
                            <span class="text-xs font-semibold text-ttdk-neutral-600 tabular-nums" x-text="detail?.waktu_wib"></span>
                        </div>
                        <h2 id="modal-spm-audit-detail-title" class="text-base font-bold text-ttdk-black">Detail Perubahan Audit SPM</h2>
                    </div>
                    <button type="button" @click="closeDetail()" aria-label="Tutup dialog detail audit SPM" class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 hover:text-ttdk-black shrink-0">
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="p-5 space-y-4 overflow-y-auto">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-4 text-xs">
                        <div>
                            <dt class="font-semibold text-ttdk-neutral-600">Petugas</dt>
                            <dd class="font-bold text-ttdk-black mt-0.5">
                                <span x-text="detail?.actor_name"></span>
                                <template x-if="detail?.actor_role"><span class="font-medium text-ttdk-neutral-600" x-text="' (' + detail.actor_role + ')'"></span></template>
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-ttdk-neutral-600">Periode / Indikator</dt>
                            <dd class="font-semibold text-ttdk-black mt-0.5">
                                <template x-if="detail?.indikator_kode"><span class="font-mono text-ttdk-brand-700 mr-1" x-text="detail.indikator_kode"></span></template>
                                <span x-text="detail?.periode || detail?.indikator_nama || '-'"></span>
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="font-semibold text-ttdk-neutral-600">Deskripsi</dt>
                            <dd class="text-sm text-ttdk-neutral-800 mt-0.5 leading-relaxed" x-text="detail?.deskripsi"></dd>
                        </div>
                    </dl>

                    <div class="space-y-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-700">Rincian Perubahan Data</h3>
                        <template x-if="detail?.changes && detail.changes.length > 0">
                            <div class="border border-ttdk-neutral-200 rounded-xl overflow-hidden">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs text-left">
                                        <thead>
                                            <tr class="bg-ttdk-neutral-50 border-b border-ttdk-neutral-200 text-ttdk-neutral-700 uppercase tracking-wider font-bold">
                                                <th scope="col" class="px-3.5 py-2.5">Bagian Diubah</th>
                                                <th scope="col" class="px-3.5 py-2.5">Sebelum</th>
                                                <th scope="col" class="px-3.5 py-2.5">Sesudah</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-ttdk-neutral-100">
                                            <template x-for="(change, idx) in detail.changes" :key="idx">
                                                <tr class="align-top">
                                                    <td class="px-3.5 py-2.5 font-semibold text-ttdk-black" x-text="change.label"></td>
                                                    <td class="px-3.5 py-2.5 text-ttdk-neutral-700 bg-ttdk-error-50/50 break-words" x-text="formatVal(change.before)"></td>
                                                    <td class="px-3.5 py-2.5 font-semibold text-ttdk-black bg-ttdk-success-50/60 break-words" x-text="formatVal(change.after)"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </template>
                        <template x-if="!detail?.changes || detail.changes.length === 0">
                            <p class="text-xs text-ttdk-neutral-700 rounded-xl border border-dashed border-ttdk-neutral-300 px-4 py-3">Tidak ada perbedaan nilai kolom yang tercatat pada aktivitas ini.</p>
                        </template>
                    </div>

                    <template x-if="detail?.catatan_kunci || (detail?.nama_file && detail.nama_file.length > 0) || detail?.source_tahun">
                        <div class="space-y-2 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-4 text-xs">
                            <template x-if="detail?.catatan_kunci">
                                <div><span class="font-semibold text-ttdk-neutral-700">Catatan Penguncian:</span><p class="text-ttdk-black mt-0.5" x-text="detail.catatan_kunci"></p></div>
                            </template>
                            <template x-if="detail?.source_tahun">
                                <div><span class="font-semibold text-ttdk-neutral-700">Salin Target:</span><span class="font-semibold text-ttdk-black ml-1" x-text="'Tahun ' + detail.source_tahun + ' ke ' + detail.target_tahun + ' (' + (detail.copied_count ?? 0) + ' indikator)'"></span></div>
                            </template>
                            <template x-if="detail?.nama_file && detail.nama_file.length > 0">
                                <div>
                                    <span class="font-semibold text-ttdk-neutral-700">Berkas Bukti:</span>
                                    <ul class="list-disc list-inside mt-1 space-y-0.5 text-ttdk-black">
                                        <template x-for="(fname, fidx) in detail.nama_file" :key="fidx"><li x-text="fname"></li></template>
                                    </ul>
                                </div>
                            </template>
                        </div>
                    </template>

                    <div class="pt-2 border-t border-ttdk-neutral-100 text-[11px] text-ttdk-neutral-600 space-y-1">
                        <p><span class="font-semibold">IP Address:</span> <span class="font-mono" x-text="detail?.ip_address || '-'"></span></p>
                        <p class="break-all"><span class="font-semibold">Perangkat / Browser:</span> <span x-text="detail?.user_agent || '-'"></span></p>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50 flex justify-end">
                    <button type="button" @click="closeDetail()" class="min-h-11 px-4 py-2 rounded-xl bg-ttdk-brand-800 hover:bg-ttdk-brand-900 text-xs font-bold text-white transition-colors">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection
