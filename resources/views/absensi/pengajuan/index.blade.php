@extends('layouts.app')

@section('title', 'Pengajuan Izin, Dinas Luar & Koreksi Absensi — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';
        $hasActiveFilter = request()->hasAny(['status', 'jenis', 'search']);
    @endphp

    <div
        class="max-w-7xl mx-auto px-0 sm:px-2 lg:px-4 py-1 sm:py-4 pb-24 md:pb-6 space-y-3 sm:space-y-6"
        x-data="{ filterOpen: @js($hasActiveFilter) }"
    >
        @include('components.flash-alerts')

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2.5 sm:gap-4">
            <div>
                <h1 class="text-lg sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Pengajuan Absensi
                </h1>
                <p class="hidden sm:block text-xs sm:text-sm text-ttdk-neutral-600 mt-1">
                    {{ $canApprove ? 'Kelola dan setujui pengajuan Izin, Sakit, Cuti, Dinas Luar, dan Koreksi Absensi.' : 'Ajukan Izin, Sakit, Cuti, Dinas Luar, atau Koreksi Jam Absensi Anda.' }}
                </p>
            </div>

            <div class="flex items-center justify-between md:justify-end gap-2">
                <a
                    href="{{ route("{$routePrefix}.pengajuan.create") }}"
                    class="flex-1 md:flex-initial min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors shrink-0"
                >
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>Buat Pengajuan</span>
                </a>

                <button
                    type="button"
                    @click="filterOpen = !filterOpen"
                    :aria-expanded="filterOpen"
                    class="md:hidden min-h-11 px-3.5 inline-flex items-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 shrink-0 cursor-pointer"
                >
                    <i class="fa-solid fa-sliders text-xs text-ttdk-brand-600" aria-hidden="true"></i>
                    <span>Filter</span>
                </button>
            </div>
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-ttdk-black">Daftar Pengajuan</h2>
                @if ($pendingCount > 0)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-warning-100 px-3 py-1 text-xs font-bold text-(--ttdk-text-icon-status-warning-strong)">
                        <span>{{ $pendingCount }} Menunggu Persetujuan</span>
                    </span>
                @endif
            </div>

            <div
                x-show="filterOpen"
                x-transition
                class="md:block! px-4 sm:px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/30"
            >
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.pengajuan.index") }}"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3"
                >
                    @if ($canApprove)
                        <div class="lg:flex-1 lg:min-w-48 lg:max-w-xs">
                            <label for="search" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Cari Pegawai</label>
                            <input
                                type="text"
                                id="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Nama atau NIP..."
                                class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                            >
                        </div>
                    @endif

                    <div>
                        <label for="jenis" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Jenis</label>
                        <select id="jenis" name="jenis" class="w-full min-h-11 py-2 pl-3 pr-8 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20">
                            <option value="">Semua Jenis</option>
                            @foreach ($jenisOptions as $jenisOption)
                                <option value="{{ $jenisOption->value }}" {{ request('jenis') === $jenisOption->value ? 'selected' : '' }}>
                                    {{ $jenisOption->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Status</label>
                        <select id="status" name="status" class="w-full min-h-11 py-2 pl-3 pr-8 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20">
                            <option value="">Semua Status</option>
                            @foreach ($statusOptions as $statusOption)
                                <option value="{{ $statusOption->value }}" {{ request('status') === $statusOption->value ? 'selected' : '' }}>
                                    {{ $statusOption->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="min-h-11 inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 cursor-pointer">
                            <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                            <span>Filter</span>
                        </button>
                        @if ($hasActiveFilter)
                            <a href="{{ route("{$routePrefix}.pengajuan.index") }}" class="min-h-11 inline-flex items-center px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Mobile Cards --}}
            <div class="md:hidden divide-y divide-ttdk-neutral-100">
                @forelse ($data as $item)
                    @php
                        $statusBadge = match ($item->status->value) {
                            'Disetujui' => 'bg-ttdk-success-100 text-(--ttdk-text-icon-status-success-strong)',
                            'Ditolak' => 'bg-ttdk-error-100 text-ttdk-error-700',
                            default => 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)',
                        };
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ttdk-black truncate">
                                    {{ $item->pegawai?->nama ?? $item->user?->name ?? '-' }}
                                </p>
                                <p class="text-xs text-ttdk-neutral-600">
                                    {{ $item->jenis->label() }} &bull;
                                    {{ $item->tanggal_mulai->format('d/m/Y') }}
                                    @if ($item->tanggal_selesai->ne($item->tanggal_mulai))
                                        – {{ $item->tanggal_selesai->format('d/m/Y') }}
                                    @endif
                                    @if ($item->jam_koreksi)
                                        ({{ substr((string) $item->jam_koreksi, 0, 5) }} WIB)
                                    @endif
                                </p>
                            </div>
                            <span class="shrink-0 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $statusBadge }}">
                                {{ $item->status->label() }}
                            </span>
                        </div>
                        <p class="text-xs text-ttdk-neutral-700 leading-relaxed">{{ $item->alasan }}</p>

                        @if ($item->lampiran_path)
                            <a
                                href="{{ route("{$routePrefix}.pengajuan.lampiran", $item) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="min-h-11 inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-ttdk-brand-200 bg-ttdk-brand-subtle/40 text-xs font-semibold text-ttdk-brand-700 hover:bg-ttdk-brand-subtle"
                            >
                                <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                                <span>Lihat Lampiran</span>
                            </a>
                        @endif

                        @if ($canApprove && $item->status->value === 'Menunggu')
                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <form method="POST" action="{{ route("{$routePrefix}.pengajuan.approve", $item) }}">
                                    @csrf
                                    <button type="submit" class="w-full min-h-11 px-3 py-2 rounded-xl bg-ttdk-brand-700 text-white text-xs font-semibold cursor-pointer">
                                        Setujui
                                    </button>
                                </form>
                                <form method="POST" action="{{ route("{$routePrefix}.pengajuan.reject", $item) }}">
                                    @csrf
                                    <button type="submit" class="w-full min-h-11 px-3 py-2 rounded-xl bg-ttdk-error-100 text-ttdk-error-700 text-xs font-semibold cursor-pointer">
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-12 text-center text-sm text-ttdk-neutral-600">
                        Belum ada pengajuan absensi.
                    </div>
                @endforelse
            </div>

            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase">Pegawai</th>
                            <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase">Jenis &amp; Tanggal</th>
                            <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase">Alasan &amp; Lampiran</th>
                            <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase">Status</th>
                            @if ($canApprove)
                                <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase text-right">Persetujuan</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($data as $item)
                            @php
                                $statusBadge = match ($item->status->value) {
                                    'Disetujui' => 'bg-ttdk-success-100 text-(--ttdk-text-icon-status-success-strong)',
                                    'Ditolak' => 'bg-ttdk-error-100 text-ttdk-error-700',
                                    default => 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)',
                                };
                            @endphp
                            <tr class="hover:bg-ttdk-neutral-50/60">
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-ttdk-black">{{ $item->pegawai?->nama ?? $item->user?->name ?? '-' }}</p>
                                    <p class="text-xs text-ttdk-neutral-600">{{ $item->pegawai?->unit?->nama_unit ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md bg-ttdk-brand-subtle px-2 py-0.5 text-xs font-semibold text-ttdk-brand-700">
                                        {{ $item->jenis->label() }}
                                    </span>
                                    <p class="text-xs text-ttdk-neutral-700 mt-1">
                                        {{ $item->tanggal_mulai->locale('id')->translatedFormat('d M Y') }}
                                        @if ($item->tanggal_selesai->ne($item->tanggal_mulai))
                                            – {{ $item->tanggal_selesai->locale('id')->translatedFormat('d M Y') }}
                                        @endif
                                    </p>
                                    @if ($item->jam_koreksi)
                                        <p class="text-xs font-mono text-ttdk-neutral-600">Jam: {{ substr((string) $item->jam_koreksi, 0, 5) }} WIB</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-ttdk-neutral-700 max-w-sm">
                                    <p>{{ $item->alasan }}</p>
                                    @if ($item->lampiran_path)
                                        <a
                                            href="{{ route("{$routePrefix}.pengajuan.lampiran", $item) }}"
                                            target="_blank"
                                            class="mt-1.5 inline-flex items-center gap-1 font-semibold text-ttdk-brand-700 hover:underline"
                                        >
                                            <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                                            <span>Unduh Lampiran</span>
                                        </a>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold {{ $statusBadge }}">
                                        {{ $item->status->label() }}
                                    </span>
                                    @if ($item->pemroses)
                                        <p class="text-xs text-ttdk-neutral-600 mt-1">oleh {{ $item->pemroses->name }}</p>
                                    @endif
                                    @if ($item->catatan_penyetuju)
                                        <p class="text-[11px] text-ttdk-neutral-600 mt-0.5">{{ $item->catatan_penyetuju }}</p>
                                    @endif
                                </td>
                                @if ($canApprove)
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        @if ($item->status->value === 'Menunggu')
                                            <div class="inline-flex items-center gap-1.5">
                                                <form method="POST" action="{{ route("{$routePrefix}.pengajuan.approve", $item) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="min-h-9 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-ttdk-brand-700 text-white text-xs font-semibold hover:bg-ttdk-brand-800 cursor-pointer"
                                                    >
                                                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                                                        <span>Setujui</span>
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route("{$routePrefix}.pengajuan.reject", $item) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="min-h-9 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-ttdk-error-100 text-ttdk-error-700 text-xs font-semibold hover:bg-ttdk-error-200 cursor-pointer"
                                                    >
                                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                                        <span>Tolak</span>
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-xs text-ttdk-neutral-400">Selesai</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canApprove ? 5 : 4 }}" class="px-5 py-14 text-center text-sm text-ttdk-neutral-600">
                                    Belum ada pengajuan absensi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($data->hasPages())
                <div class="px-4 sm:px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                    {{ $data->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'pengajuan', 'placement' => 'bottom'])
@endsection
