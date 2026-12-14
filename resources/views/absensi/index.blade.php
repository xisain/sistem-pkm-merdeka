@extends('layouts.app')

@section('title', 'Data Absensi — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';
        $hasActiveFilter = request()->hasAny(['search', 'unit_id', 'tanggal_dari', 'tanggal_sampai']);
    @endphp

    <div
        class="mx-auto px-0 sm:px-2 lg:px-4 py-2 sm:py-4 pb-24 md:pb-6 space-y-4 sm:space-y-6"
        x-data="{
            filterOpen: @js($hasActiveFilter),
            lastTrigger: null,
            fotoModalOpen: false,
            fotoModalTitle: '',
            fotoModalUrl: '',
            kegiatanModalOpen: false,
            kegiatanModalTitle: '',
            kegiatanModalText: '',
            openFoto(url, title) {
                this.lastTrigger = document.activeElement;
                this.fotoModalUrl = url;
                this.fotoModalTitle = title;
                this.fotoModalOpen = true;
                this.$nextTick(() => this.$refs.fotoCloseBtn?.focus());
            },
            closeFoto() {
                this.fotoModalOpen = false;
                this.$nextTick(() => this.lastTrigger?.focus?.());
            },
            openKegiatan(text, title) {
                this.lastTrigger = document.activeElement;
                this.kegiatanModalText = text;
                this.kegiatanModalTitle = title;
                this.kegiatanModalOpen = true;
                this.$nextTick(() => this.$refs.kegiatanCloseBtn?.focus());
            },
            closeKegiatan() {
                this.kegiatanModalOpen = false;
                this.$nextTick(() => this.lastTrigger?.focus?.());
            }
        }"
    >
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                        Data Absensi
                    </h1>
                    <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-0.5 sm:mt-1">
                        {{ $canViewAll ? 'Riwayat kehadiran seluruh pegawai Puskesmas Merdeka Bogor.' : 'Riwayat pencatatan kehadiran pribadi Anda.' }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="filterOpen = !filterOpen"
                    :aria-expanded="filterOpen"
                    class="md:hidden min-h-11 px-3.5 inline-flex items-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 active:bg-ttdk-neutral-50 shrink-0 cursor-pointer"
                >
                    <i class="fa-solid fa-sliders text-xs text-ttdk-brand-600" aria-hidden="true"></i>
                    <span>Filter</span>
                </button>
            </div>
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div
                x-show="filterOpen"
                x-transition
                class="md:block! px-4 sm:px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50"
            >
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.index") }}"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3"
                >
                    @if ($canViewAll)
                        <div class="sm:col-span-2 lg:flex-1 lg:min-w-52 lg:max-w-xs">
                            <label for="search" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Cari Pegawai
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none text-ttdk-neutral-400">
                                    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                                </span>
                                <input
                                    type="text"
                                    id="search"
                                    name="search"
                                    value="{{ request('search') }}"
                                    placeholder="Nama atau NIP pegawai..."
                                    class="w-full min-h-11 pl-9 pr-4 py-2 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="unit_id" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Klaster
                            </label>
                            <div class="relative">
                                <select
                                    id="unit_id"
                                    name="unit_id"
                                    class="w-full min-h-11 appearance-none py-2 pl-3 pr-8 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                                >
                                    <option value="">Semua Klaster</option>
                                    @foreach ($units as $unitOption)
                                        <option
                                            value="{{ $unitOption->id }}"
                                            {{ request('unit_id') === $unitOption->id ? 'selected' : '' }}
                                        >
                                            {{ $unitOption->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                    <i class="fa-solid fa-chevron-down text-[11px]"></i>
                                </span>
                            </div>
                        </div>
                    @endif

                    <div>
                        <label for="tanggal_dari" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Dari Tanggal
                        </label>
                        <input
                            type="date"
                            id="tanggal_dari"
                            name="tanggal_dari"
                            value="{{ request('tanggal_dari') }}"
                            class="w-full min-h-11 py-2 px-3 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                        >
                    </div>

                    <div>
                        <label for="tanggal_sampai" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Sampai Tanggal
                        </label>
                        <input
                            type="date"
                            id="tanggal_sampai"
                            name="tanggal_sampai"
                            value="{{ request('tanggal_sampai') }}"
                            class="w-full min-h-11 py-2 px-3 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                        >
                    </div>

                    <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-1">
                        <button
                            type="submit"
                            class="flex-1 lg:flex-initial min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                            <span>Filter</span>
                        </button>

                        @if ($hasActiveFilter)
                            <a
                                href="{{ route("{$routePrefix}.index") }}"
                                class="min-h-11 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200 transition-colors"
                            >
                                <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="md:hidden divide-y divide-ttdk-neutral-100">
                @forelse ($data as $item)
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ttdk-black truncate">
                                    {{ $item->pegawai?->nama ?? $item->user?->name ?? '-' }}
                                </p>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    {{ $item->tanggal->locale('id')->translatedFormat('d M Y') }}
                                    @if ($item->pegawai?->unit?->nama_unit)
                                        &bull; {{ $item->pegawai->unit->nama_unit }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if ($item->is_anomali)
                                    <span
                                        title="{{ $item->catatan_anomali }}"
                                        class="inline-flex items-center gap-1 rounded-full bg-ttdk-warning-100 px-2.5 py-1 text-xs font-bold text-(--ttdk-text-icon-status-warning-strong)"
                                    >
                                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                                        <span>Anomali</span>
                                    </span>
                                @endif
                                <span class="inline-flex items-center rounded-full bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-semibold text-ttdk-brand-700">
                                    {{ $item->status }}
                                </span>
                            </div>
                        </div>

                        @if ($item->is_anomali && $item->catatan_anomali)
                            <p class="text-xs text-(--ttdk-text-icon-status-warning-strong) bg-ttdk-warning-100/60 rounded-lg px-2.5 py-1.5">
                                {{ $item->catatan_anomali }}
                            </p>
                        @endif

                        <div class="grid grid-cols-3 gap-2 rounded-xl bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 p-2.5 text-center">
                            <div>
                                <p class="text-xs font-semibold uppercase text-ttdk-neutral-600">Masuk</p>
                                <p class="text-xs font-bold text-ttdk-brand-700 tabular-nums mt-0.5">
                                    {{ $item->jam_masuk ? substr((string) $item->jam_masuk, 0, 5) : '--:--' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase text-ttdk-neutral-600">Keluar</p>
                                <p class="text-xs font-bold text-ttdk-neutral-800 tabular-nums mt-0.5">
                                    {{ $item->jam_keluar ? substr((string) $item->jam_keluar, 0, 5) : '--:--' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase text-ttdk-neutral-600">Durasi</p>
                                <p class="text-xs font-bold text-ttdk-neutral-700 tabular-nums mt-0.5">
                                    {{ $item->durasiKerja() ?? '-' }}
                                </p>
                            </div>
                        </div>

                        @if ($item->kegiatan_harian)
                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 px-3 py-2.5 flex items-center justify-between gap-2.5">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-ttdk-neutral-600">Kinerja Harian</p>
                                    <p class="text-xs text-ttdk-neutral-800 line-clamp-2 mt-0.5">{{ $item->kegiatan_harian }}</p>
                                </div>
                                <button
                                    type="button"
                                    @click="openKegiatan(@js($item->kegiatan_harian), @js('Kinerja Harian — ' . ($item->pegawai?->nama ?? $item->user?->name ?? '') . ' (' . $item->tanggal->locale('id')->translatedFormat('d M Y') . ')'))"
                                    class="min-h-11 shrink-0 inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-subtle cursor-pointer"
                                >
                                    <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
                                    <span>Detail</span>
                                </button>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs text-ttdk-neutral-600 flex items-center gap-1.5 min-w-0">
                                <i class="fa-solid fa-location-dot text-xs text-ttdk-brand-700 shrink-0" aria-hidden="true"></i>
                                <span class="truncate">{{ $item->lokasiMasuk?->nama_lokasi ?? 'Area Fleksibel' }}</span>
                            </p>

                            @if ($item->foto_masuk_path || $item->foto_keluar_path)
                                <div class="flex items-center gap-2 shrink-0">
                                    @if ($item->foto_masuk_path)
                                        <button
                                            type="button"
                                            @click="openFoto(@js(route("{$routePrefix}.foto", [$item, 'masuk'])), 'Foto Selfie Masuk')"
                                            class="min-h-11 inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-subtle cursor-pointer"
                                        >
                                            <i class="fa-solid fa-image" aria-hidden="true"></i>
                                            <span>Masuk</span>
                                        </button>
                                    @endif
                                    @if ($item->foto_keluar_path)
                                        <button
                                            type="button"
                                            @click="openFoto(@js(route("{$routePrefix}.foto", [$item, 'keluar'])), 'Foto Selfie Keluar')"
                                            class="min-h-11 inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 cursor-pointer"
                                        >
                                            <i class="fa-solid fa-image" aria-hidden="true"></i>
                                            <span>Keluar</span>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center">
                        <div class="w-12 h-12 mx-auto rounded-full bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-600 mb-3">
                            <i class="fa-solid fa-clipboard-user text-lg" aria-hidden="true"></i>
                        </div>
                        <p class="text-sm font-semibold text-ttdk-neutral-800">Belum ada catatan kehadiran</p>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">Silakan lakukan presensi masuk pada tab Presensi terlebih dahulu.</p>
                    </div>
                @endforelse
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider w-12">#</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Tanggal</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Pegawai</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Jam Masuk</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Jam Keluar</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Durasi</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Lokasi</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Kinerja Harian</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Bukti Foto</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($data as $index => $item)
                            <tr class="hover:bg-ttdk-brand-subtle/35 transition-colors">
                                <td class="px-5 py-4 text-xs font-medium text-ttdk-neutral-600">
                                    {{ $data->firstItem() + $index }}
                                </td>
                                <td class="px-5 py-4 font-semibold text-ttdk-black whitespace-nowrap">
                                    {{ $item->tanggal->locale('id')->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-ttdk-black">
                                        {{ $item->pegawai?->nama ?? $item->user?->name ?? '-' }}
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                        {{ $item->pegawai?->unit?->nama_unit ?? ($item->pegawai?->jabatan?->nama_jabatan ?? '-') }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 font-semibold text-ttdk-brand-700 tabular-nums whitespace-nowrap">
                                    {{ $item->jam_masuk ? substr((string) $item->jam_masuk, 0, 5).' WIB' : '--:--' }}
                                </td>
                                <td class="px-5 py-4 font-semibold text-ttdk-neutral-800 tabular-nums whitespace-nowrap">
                                    {{ $item->jam_keluar ? substr((string) $item->jam_keluar, 0, 5).' WIB' : '--:--' }}
                                </td>
                                <td class="px-5 py-4 text-ttdk-neutral-700 tabular-nums whitespace-nowrap">
                                    {{ $item->durasiKerja() ?? '-' }}
                                </td>
                                <td class="px-5 py-4 text-xs text-ttdk-neutral-600">
                                    {{ $item->lokasiMasuk?->nama_lokasi ?? 'Area Fleksibel' }}
                                </td>
                                <td class="px-5 py-4 max-w-60">
                                    @if ($item->kegiatan_harian)
                                        <div class="flex items-center gap-2">
                                            <p class="text-xs text-ttdk-neutral-700 truncate flex-1" title="{{ $item->kegiatan_harian }}">
                                                {{ \Illuminate\Support\Str::limit($item->kegiatan_harian, 60) }}
                                            </p>
                                            <button
                                                type="button"
                                                @click="openKegiatan(@js($item->kegiatan_harian), @js('Kinerja Harian — ' . ($item->pegawai?->nama ?? $item->user?->name ?? '') . ' (' . $item->tanggal->locale('id')->translatedFormat('d M Y') . ')'))"
                                                class="shrink-0 inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-ttdk-neutral-200 bg-white text-[11px] font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-subtle transition cursor-pointer"
                                            >
                                                <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
                                                <span>Lihat</span>
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-xs text-ttdk-neutral-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if ($item->foto_masuk_path || $item->foto_keluar_path)
                                        <div class="inline-flex items-center gap-1.5">
                                            @if ($item->foto_masuk_path)
                                                <button
                                                    type="button"
                                                    @click="openFoto(@js(route("{$routePrefix}.foto", [$item, 'masuk'])), 'Foto Selfie Masuk — ' + @js($item->pegawai?->nama ?? $item->user?->name ?? ''))"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-subtle transition cursor-pointer"
                                                >
                                                    <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                                    <span>Masuk</span>
                                                </button>
                                            @endif
                                            @if ($item->foto_keluar_path)
                                                <button
                                                    type="button"
                                                    @click="openFoto(@js(route("{$routePrefix}.foto", [$item, 'keluar'])), 'Foto Selfie Keluar — ' + @js($item->pegawai?->nama ?? $item->user?->name ?? ''))"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition cursor-pointer"
                                                >
                                                    <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                                    <span>Keluar</span>
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-ttdk-neutral-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center rounded-full bg-ttdk-brand-subtle px-2.5 py-1 text-xs font-semibold text-ttdk-brand-700">
                                            {{ $item->status }}
                                        </span>
                                        @if ($item->is_anomali)
                                            <span
                                                title="{{ $item->catatan_anomali }}"
                                                class="inline-flex items-center gap-1 rounded-full bg-ttdk-warning-100 px-2 py-0.5 text-[11px] font-bold text-(--ttdk-text-icon-status-warning-strong)"
                                            >
                                                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                                                <span>Anomali</span>
                                            </span>
                                        @endif
                                    </div>
                                    @if ($item->is_anomali && $item->catatan_anomali)
                                        <p class="text-[11px] text-(--ttdk-text-icon-status-warning-strong) mt-1 max-w-52">
                                            {{ $item->catatan_anomali }}
                                        </p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center gap-3">
                                        <div class="w-14 h-14 rounded-full bg-ttdk-brand-subtle flex items-center justify-center text-ttdk-brand-600">
                                            <i class="fa-solid fa-clipboard-user text-xl" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-ttdk-neutral-800">
                                                Belum ada catatan kehadiran
                                            </p>
                                            <p class="text-xs text-ttdk-neutral-600 mt-1">
                                                Silakan lakukan presensi masuk pada tab Presensi terlebih dahulu.
                                            </p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($data->hasPages())
                <div class="px-4 sm:px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-ttdk-neutral-600">
                        Menampilkan <span class="font-semibold text-ttdk-neutral-800">{{ $data->firstItem() }}–{{ $data->lastItem() }}</span>
                        dari <span class="font-semibold text-ttdk-neutral-800">{{ $data->total() }}</span> catatan kehadiran
                    </p>
                    <div>
                        {{ $data->withQueryString()->links() }}
                    </div>
                </div>
            @endif
        </div>

        {{-- Modal Preview Foto Selfie --}}
        <div
            x-show="fotoModalOpen"
            x-cloak
            x-transition.opacity
            @keydown.escape.window="if (fotoModalOpen) closeFoto()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="foto-modal-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/60"
        >
            <div
                @click.outside="closeFoto()"
                class="w-full max-w-md rounded-2xl bg-white shadow-xl border border-ttdk-neutral-100 overflow-hidden"
            >
                <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50">
                    <h3 id="foto-modal-title" class="text-sm font-bold text-ttdk-black truncate" x-text="fotoModalTitle"></h3>
                    <button
                        type="button"
                        x-ref="fotoCloseBtn"
                        @click="closeFoto()"
                        class="min-w-11 min-h-11 rounded-xl flex items-center justify-center text-ttdk-neutral-700 hover:bg-ttdk-neutral-200 cursor-pointer shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                        aria-label="Tutup pratinjau foto"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="p-4 bg-ttdk-neutral-900 flex items-center justify-center">
                    <img :src="fotoModalUrl" :alt="fotoModalTitle" class="max-h-96 rounded-xl object-contain">
                </div>
            </div>
        </div>

        {{-- Modal Detail Kinerja Harian --}}
        <div
            x-show="kegiatanModalOpen"
            x-cloak
            x-transition.opacity
            @keydown.escape.window="if (kegiatanModalOpen) closeKegiatan()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="kegiatan-modal-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/60"
        >
            <div
                @click.outside="closeKegiatan()"
                class="w-full max-w-lg rounded-2xl bg-white shadow-xl border border-ttdk-neutral-100 overflow-hidden"
            >
                <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50">
                    <h3 id="kegiatan-modal-title" class="text-sm font-bold text-ttdk-black truncate" x-text="kegiatanModalTitle"></h3>
                    <button
                        type="button"
                        x-ref="kegiatanCloseBtn"
                        @click="closeKegiatan()"
                        class="min-w-11 min-h-11 rounded-xl flex items-center justify-center text-ttdk-neutral-700 hover:bg-ttdk-neutral-200 cursor-pointer shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                        aria-label="Tutup detail kinerja harian"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="p-4 sm:p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-ttdk-neutral-600 mb-2">
                        Kegiatan Hari Ini
                    </p>
                    <p class="text-sm text-ttdk-neutral-800 whitespace-pre-line leading-relaxed break-words" x-text="kegiatanModalText"></p>
                </div>
            </div>
        </div>
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'index', 'placement' => 'bottom'])
@endsection
