@extends('layouts.app')

@section('title', 'Backup SQL & Storage — PKM Merdeka')

@section('content')
    <div
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5"
        x-data="{
            busy: false,
            busyLabel: '',
            confirmDeleteOpen: false,
            deleteFilename: '',
            deleteAction: '',
            startAction(label) {
                this.busy = true;
                this.busyLabel = label;
            },
            openDeleteModal(filename, actionUrl) {
                this.deleteFilename = filename;
                this.deleteAction = actionUrl;
                this.confirmDeleteOpen = true;
            },
            closeDeleteModal() {
                this.confirmDeleteOpen = false;
                this.deleteFilename = '';
                this.deleteAction = '';
            }
        }"
        @keydown.escape.window="closeDeleteModal()"
    >
        {{-- Header --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Backup Database SQL &amp; Storage
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Kelola pencadangan database {{ $summary['database_driver'] }} dan arsip file storage aplikasi secara manual maupun terjadwal.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form
                    method="POST"
                    action="{{ route('admin.backup.store') }}"
                    @submit="startAction('Membuat backup lengkap...')"
                >
                    @csrf
                    <input type="hidden" name="type" value="full">
                    <button
                        type="submit"
                        :disabled="busy"
                        class="min-h-11 sm:min-h-10 px-4 py-2 inline-flex items-center justify-center gap-2 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-box-archive text-xs" aria-hidden="true"></i>
                        <span>Backup Lengkap</span>
                    </button>
                </form>

                <form
                    method="POST"
                    action="{{ route('admin.backup.store') }}"
                    @submit="startAction('Membuat backup SQL...')"
                >
                    @csrf
                    <input type="hidden" name="type" value="database">
                    <button
                        type="submit"
                        :disabled="busy"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 inline-flex items-center justify-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50 disabled:opacity-60 text-ttdk-neutral-800 text-sm font-semibold transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-database text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                        <span>SQL Saja</span>
                    </button>
                </form>

                <form
                    method="POST"
                    action="{{ route('admin.backup.store') }}"
                    @submit="startAction('Membuat backup storage...')"
                >
                    @csrf
                    <input type="hidden" name="type" value="storage">
                    <button
                        type="submit"
                        :disabled="busy"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 inline-flex items-center justify-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50 disabled:opacity-60 text-ttdk-neutral-800 text-sm font-semibold transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-folder-open text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                        <span>Storage Saja</span>
                    </button>
                </form>

                <form
                    method="POST"
                    action="{{ route('admin.backup.prune') }}"
                    @submit="startAction('Membersihkan backup lama...')"
                >
                    @csrf
                    <button
                        type="submit"
                        :disabled="busy"
                        class="min-h-11 sm:min-h-10 px-3.5 py-2 inline-flex items-center justify-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50 disabled:opacity-60 text-ttdk-neutral-700 text-sm font-semibold transition-colors cursor-pointer"
                        title="Hapus backup lebih lama dari {{ $summary['retention_days'] }} hari"
                    >
                        <i class="fa-solid fa-broom text-xs text-ttdk-neutral-600" aria-hidden="true"></i>
                        <span>Bersihkan Lama</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Status proses saat tombol diklik --}}
        <div
            x-show="busy"
            x-cloak
            role="status"
            aria-live="polite"
            class="flex items-center gap-3 px-4 py-3 rounded-2xl bg-ttdk-info-100/70 border border-ttdk-info-200 text-ttdk-info-700 text-sm font-medium"
        >
            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
            <span x-text="busyLabel + ' Mohon tunggu hingga proses selesai.'"></span>
        </div>

        @include('components.flash-alerts')

        {{-- Ringkasan KPI --}}
        <section aria-label="Ringkasan Backup Sistem" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 tabular-nums">
            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Total Arsip</p>
                <p class="text-2xl font-extrabold text-ttdk-black mt-1">{{ number_format($summary['total_backups'], 0, ',', '.') }}</p>
                <p class="text-xs text-ttdk-neutral-600 mt-1">Minimal {{ $summary['min_keep'] }} arsip dipertahankan</p>
            </article>

            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Total Ukuran</p>
                <p class="text-2xl font-extrabold text-ttdk-black mt-1">{{ $summary['total_size_formatted'] }}</p>
                <p class="text-xs text-ttdk-neutral-600 mt-1 truncate" title="{{ $summary['backup_location'] }}">
                    {{ $summary['backup_location'] }}
                </p>
            </article>

            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Backup Terakhir</p>
                <p class="text-base sm:text-lg font-extrabold text-ttdk-brand-700 mt-1.5 leading-snug">
                    {{ $summary['latest_backup_at'] }}
                </p>
                <p class="text-xs text-ttdk-neutral-600 mt-1">
                    {{ $summary['latest_backup_type'] ?? 'Belum pernah dijalankan' }}
                </p>
            </article>

            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Jadwal &amp; Retensi</p>
                <p class="text-base sm:text-lg font-extrabold text-ttdk-black mt-1.5 leading-snug">
                    @if ($summary['schedule_enabled'])
                        Harian {{ $summary['schedule_time'] }} WIB
                    @else
                        Manual
                    @endif
                </p>
                <p class="text-xs text-ttdk-neutral-600 mt-1">
                    Auto-hapus &gt; {{ $summary['retention_days'] }} hari
                </p>
            </article>
        </section>

        {{-- Informasi Cakupan Sumber Backup --}}
        <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4 sm:p-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Database Aktif</p>
                    <p class="font-semibold text-ttdk-black mt-1">
                        {{ $summary['database_driver'] }}
                        <span class="text-xs font-normal text-ttdk-neutral-600">({{ $summary['database_connection'] }})</span>
                    </p>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Sumber Storage Dicakup</p>
                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                        @foreach ($summary['storage_sources'] as $sourceLabel)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-ttdk-neutral-100 text-ttdk-neutral-800">
                                {{ $sourceLabel }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Perintah CLI / Cron</p>
                    <code class="block mt-1 px-2.5 py-1.5 rounded-lg bg-ttdk-neutral-50 border border-ttdk-neutral-100 text-xs text-ttdk-neutral-800 font-mono overflow-x-auto">
                        php artisan backup:run --type=full --prune
                    </code>
                </div>
            </div>
        </section>

        {{-- Daftar Arsip Backup --}}
        <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-4 border-b border-ttdk-neutral-100 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-ttdk-black">Daftar Arsip Backup</h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Arsip tersimpan privat di server dalam format ZIP berisi dump SQL, file storage, dan <code>manifest.json</code>.
                    </p>
                </div>
            </div>

            @if ($backups === [])
                <div class="px-6 py-12 text-center">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-ttdk-neutral-100 text-ttdk-neutral-600 flex items-center justify-center mb-3">
                        <i class="fa-solid fa-box-open text-lg" aria-hidden="true"></i>
                    </div>
                    <p class="text-sm font-semibold text-ttdk-black">Belum ada arsip backup tersimpan</p>
                    <p class="text-xs text-ttdk-neutral-600 mt-1 max-w-md mx-auto">
                        Klik tombol <strong>Backup Lengkap</strong> di atas untuk membuat arsip pertama database SQL dan file storage.
                    </p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/70 text-[11px] font-bold uppercase tracking-wider text-ttdk-neutral-600">
                                <th class="px-5 py-3">Arsip</th>
                                <th class="px-4 py-3">Tipe</th>
                                <th class="px-4 py-3">Isi Backup</th>
                                <th class="px-4 py-3">Waktu &amp; Pelaku</th>
                                <th class="px-4 py-3 text-right">Ukuran</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ttdk-neutral-100 text-sm">
                            @foreach ($backups as $backup)
                                @php
                                    $typeBadge = match ($backup['type']) {
                                        'full' => 'bg-ttdk-brand-subtle text-ttdk-brand-700',
                                        'database' => 'bg-ttdk-info-100 text-ttdk-info-700',
                                        'storage' => 'bg-ttdk-warning-100 text-ttdk-warning-700',
                                        default => 'bg-ttdk-neutral-100 text-ttdk-neutral-800',
                                    };
                                @endphp
                                <tr class="hover:bg-ttdk-neutral-50/60 transition-colors">
                                    <td class="px-5 py-3.5 align-top">
                                        <p class="font-mono text-xs font-semibold text-ttdk-black break-all">
                                            {{ $backup['filename'] }}
                                        </p>
                                        @if (! empty($backup['warnings']))
                                            <p class="text-xs text-ttdk-warning-700 mt-1">
                                                <i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>
                                                {{ implode(' | ', $backup['warnings']) }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $typeBadge }}">
                                            {{ $backup['type_label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-xs text-ttdk-neutral-700 space-y-1">
                                        @if ($backup['database_included'])
                                            <p>
                                                <i class="fa-solid fa-database w-4 text-ttdk-brand-700" aria-hidden="true"></i>
                                                SQL: {{ strtoupper((string) ($backup['database']['driver'] ?? $summary['database_driver'])) }}
                                            </p>
                                        @endif
                                        @if ($backup['storage_included'])
                                            <p>
                                                <i class="fa-solid fa-folder-open w-4 text-ttdk-brand-700" aria-hidden="true"></i>
                                                Storage: {{ number_format((int) ($backup['storage']['files_count'] ?? 0), 0, ',', '.') }} berkas
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                        <p class="font-medium text-ttdk-black text-xs">{{ $backup['created_at_formatted'] }}</p>
                                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">{{ $backup['created_by'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-right font-semibold text-ttdk-black tabular-nums whitespace-nowrap">
                                        {{ $backup['size_formatted'] }}
                                    </td>
                                    <td class="px-5 py-3.5 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <a
                                                href="{{ route('admin.backup.download', $backup['filename']) }}"
                                                class="min-h-9 px-3 py-1.5 inline-flex items-center gap-1.5 rounded-lg bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-xs font-semibold transition-colors"
                                            >
                                                <i class="fa-solid fa-download" aria-hidden="true"></i>
                                                <span>Unduh</span>
                                            </a>
                                            <button
                                                type="button"
                                                @click="openDeleteModal(@js($backup['filename']), @js(route('admin.backup.destroy', $backup['filename'])))"
                                                class="min-h-9 px-3 py-1.5 inline-flex items-center gap-1.5 rounded-lg border border-ttdk-error-200 bg-white hover:bg-ttdk-error-50 text-ttdk-error-700 text-xs font-semibold transition-colors cursor-pointer"
                                            >
                                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden divide-y divide-ttdk-neutral-100">
                    @foreach ($backups as $backup)
                        @php
                            $typeBadge = match ($backup['type']) {
                                'full' => 'bg-ttdk-brand-subtle text-ttdk-brand-700',
                                'database' => 'bg-ttdk-info-100 text-ttdk-info-700',
                                'storage' => 'bg-ttdk-warning-100 text-ttdk-warning-700',
                                default => 'bg-ttdk-neutral-100 text-ttdk-neutral-800',
                            };
                        @endphp
                        <article class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $typeBadge }}">
                                        {{ $backup['type_label'] }}
                                    </span>
                                    <p class="font-mono text-xs font-semibold text-ttdk-black break-all mt-1.5">
                                        {{ $backup['filename'] }}
                                    </p>
                                </div>
                                <span class="text-xs font-bold text-ttdk-black tabular-nums shrink-0">
                                    {{ $backup['size_formatted'] }}
                                </span>
                            </div>

                            <div class="text-xs text-ttdk-neutral-600 space-y-1">
                                <p>{{ $backup['created_at_formatted'] }} &middot; {{ $backup['created_by'] }}</p>
                                <p>
                                    @if ($backup['database_included'])
                                        SQL ({{ strtoupper((string) ($backup['database']['driver'] ?? $summary['database_driver'])) }})
                                    @endif
                                    @if ($backup['database_included'] && $backup['storage_included'])
                                        &middot;
                                    @endif
                                    @if ($backup['storage_included'])
                                        {{ number_format((int) ($backup['storage']['files_count'] ?? 0), 0, ',', '.') }} berkas storage
                                    @endif
                                </p>
                            </div>

                            @if (! empty($backup['warnings']))
                                <p class="text-xs text-ttdk-warning-700">
                                    <i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>
                                    {{ implode(' | ', $backup['warnings']) }}
                                </p>
                            @endif

                            <div class="flex items-center gap-2 pt-1">
                                <a
                                    href="{{ route('admin.backup.download', $backup['filename']) }}"
                                    class="flex-1 min-h-11 px-3 py-2 inline-flex items-center justify-center gap-2 rounded-xl bg-ttdk-brand-700 text-white text-xs font-semibold"
                                >
                                    <i class="fa-solid fa-download" aria-hidden="true"></i>
                                    <span>Unduh ZIP</span>
                                </a>
                                <button
                                    type="button"
                                    @click="openDeleteModal(@js($backup['filename']), @js(route('admin.backup.destroy', $backup['filename'])))"
                                    class="min-h-11 px-4 py-2 inline-flex items-center justify-center gap-1.5 rounded-xl border border-ttdk-error-200 bg-white text-ttdk-error-700 text-xs font-semibold cursor-pointer"
                                >
                                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Modal Konfirmasi Hapus --}}
        <div
            x-show="confirmDeleteOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-backup-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-[1px]"
        >
            <div
                @click.outside="closeDeleteModal()"
                class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-ttdk-neutral-100 p-5 space-y-4"
            >
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-ttdk-error-100 text-ttdk-error-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 id="delete-backup-title" class="text-base font-bold text-ttdk-black">
                            Hapus Arsip Backup?
                        </h3>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            File <span class="font-mono font-semibold text-ttdk-black break-all" x-text="deleteFilename"></span> akan dihapus permanen dari server dan tidak dapat dikembalikan.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="closeDeleteModal()"
                        class="min-h-10 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50 text-ttdk-neutral-800 text-sm font-semibold cursor-pointer"
                    >
                        Batal
                    </button>
                    <form method="POST" :action="deleteAction">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="min-h-10 px-4 py-2 rounded-xl bg-ttdk-error-600 hover:bg-ttdk-error-700 text-white text-sm font-semibold cursor-pointer"
                        >
                            Ya, Hapus Permanen
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
