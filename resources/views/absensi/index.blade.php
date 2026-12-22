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
            detailModalOpen: false,
            detailData: {
                nama: '',
                tanggal: '',
                unit: '',
                status: '',
                jamMasuk: '',
                jamKeluar: '',
                durasi: '',
                lokasi: '',
                kegiatan: '',
                keterangan: '',
                catatanAnomali: '',
                fotoMasukUrl: '',
                fotoKeluarUrl: '',
            },
            openDetail(data) {
                this.detailData = { ...this.detailData, ...data };
                this.detailModalOpen = true;
            },
            closeDetail() {
                this.detailModalOpen = false;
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

            @if ((auth()->user()?->hasRole('admin') ?? false) && Route::has("{$routePrefix}.generator.index"))
                <a
                    href="{{ route("{$routePrefix}.generator.index") }}"
                    class="w-full sm:w-auto min-h-11 sm:min-h-10 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors shrink-0"
                >
                    <i class="fa-solid fa-wand-magic-sparkles text-xs" aria-hidden="true"></i>
                    <span>Generator Presensi</span>
                </a>
            @endif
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

                        @php
                            $mobileDetailPayload = [
                                'nama' => $item->pegawai?->nama ?? $item->user?->name ?? '-',
                                'tanggal' => $item->tanggal->locale('id')->translatedFormat('d M Y'),
                                'unit' => $item->pegawai?->unit?->nama_unit ?? ($item->pegawai?->jabatan?->nama_jabatan ?? ''),
                                'status' => $item->status,
                                'jamMasuk' => $item->jam_masuk ? substr((string) $item->jam_masuk, 0, 5).' WIB' : '--:--',
                                'jamKeluar' => $item->jam_keluar ? substr((string) $item->jam_keluar, 0, 5).' WIB' : '--:--',
                                'durasi' => $item->durasiKerja() ?? '-',
                                'lokasi' => $item->lokasiMasuk?->nama_lokasi ?? 'Area Fleksibel',
                                'kegiatan' => $item->kegiatan_harian ?? '',
                                'keterangan' => $item->keterangan ?? '',
                                'catatanAnomali' => $item->is_anomali ? ($item->catatan_anomali ?? '') : '',
                                'fotoMasukUrl' => $item->foto_masuk_path ? route("{$routePrefix}.foto", [$item, 'masuk']) : '',
                                'fotoKeluarUrl' => $item->foto_keluar_path ? route("{$routePrefix}.foto", [$item, 'keluar']) : '',
                            ];
                        @endphp

                        @if ($item->kegiatan_harian)
                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100 px-3 py-2.5">
                                <p class="text-xs font-semibold uppercase tracking-wide text-ttdk-neutral-600">Kinerja Harian</p>
                                <p class="text-xs text-ttdk-neutral-800 line-clamp-2 mt-0.5">{{ $item->kegiatan_harian }}</p>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs text-ttdk-neutral-600 flex items-center gap-1.5 min-w-0">
                                <i class="fa-solid fa-location-dot text-xs text-ttdk-brand-700 shrink-0" aria-hidden="true"></i>
                                <span class="truncate">{{ $item->lokasiMasuk?->nama_lokasi ?? 'Area Fleksibel' }}</span>
                            </p>

                            <button
                                type="button"
                                @click="openDetail(@js($mobileDetailPayload))"
                                class="min-h-11 shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-100 transition-colors cursor-pointer"
                            >
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                <span>Lihat Detail</span>
                            </button>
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
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Kinerja Harian &amp; Foto</th>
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
                                @php
                                    $desktopDetailPayload = [
                                        'nama' => $item->pegawai?->nama ?? $item->user?->name ?? '-',
                                        'tanggal' => $item->tanggal->locale('id')->translatedFormat('d M Y'),
                                        'unit' => $item->pegawai?->unit?->nama_unit ?? ($item->pegawai?->jabatan?->nama_jabatan ?? ''),
                                        'status' => $item->status,
                                        'jamMasuk' => $item->jam_masuk ? substr((string) $item->jam_masuk, 0, 5).' WIB' : '--:--',
                                        'jamKeluar' => $item->jam_keluar ? substr((string) $item->jam_keluar, 0, 5).' WIB' : '--:--',
                                        'durasi' => $item->durasiKerja() ?? '-',
                                        'lokasi' => $item->lokasiMasuk?->nama_lokasi ?? 'Area Fleksibel',
                                        'kegiatan' => $item->kegiatan_harian ?? '',
                                        'keterangan' => $item->keterangan ?? '',
                                        'catatanAnomali' => $item->is_anomali ? ($item->catatan_anomali ?? '') : '',
                                        'fotoMasukUrl' => $item->foto_masuk_path ? route("{$routePrefix}.foto", [$item, 'masuk']) : '',
                                        'fotoKeluarUrl' => $item->foto_keluar_path ? route("{$routePrefix}.foto", [$item, 'keluar']) : '',
                                    ];
                                @endphp
                                <td class="px-5 py-4 max-w-72">
                                    <div class="flex items-center justify-between gap-2.5">
                                        <div class="min-w-0 flex-1 space-y-1">
                                            @if ($item->kegiatan_harian)
                                                <p class="text-xs text-ttdk-neutral-800 truncate" title="{{ $item->kegiatan_harian }}">
                                                    {{ \Illuminate\Support\Str::limit($item->kegiatan_harian, 55) }}
                                                </p>
                                            @else
                                                <p class="text-xs text-ttdk-neutral-600 italic">Belum ada catatan</p>
                                            @endif
                                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                                                @if ($item->foto_masuk_path)
                                                    <span class="inline-flex items-center gap-1 text-ttdk-brand-700">
                                                        <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                                        <span>Masuk</span>
                                                    </span>
                                                @endif
                                                @if ($item->foto_keluar_path)
                                                    <span class="inline-flex items-center gap-1 text-ttdk-neutral-700">
                                                        <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                                        <span>Keluar</span>
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            @click="openDetail(@js($desktopDetailPayload))"
                                            class="shrink-0 min-h-9 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-ttdk-brand-600 bg-ttdk-brand-subtle text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-100 transition-colors cursor-pointer"
                                        >
                                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            <span>Lihat Detail</span>
                                        </button>
                                    </div>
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
                                <td colspan="9" class="px-5 py-16 text-center">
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

        @include('absensi.partials.detail-modal')
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'index', 'placement' => 'bottom'])
@endsection
