@extends('layouts.app')

@section('title', 'Audit & Anomali Absensi — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';
        $hasActiveFilter = request()->hasAny(['tipe_event', 'tingkat', 'sudah_ditinjau', 'tanggal_dari', 'tanggal_sampai']);
    @endphp

    <div
        class="max-w-7xl mx-auto px-0 sm:px-2 lg:px-4 py-1 sm:py-4 pb-24 md:pb-6 space-y-3 sm:space-y-6"
        x-data="{ filterOpen: @js($hasActiveFilter) }"
    >
        @include('components.flash-alerts')

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="text-lg sm:text-2xl font-bold text-ttdk-black tracking-tight">
                        Audit &amp; Anomali Absensi
                    </h1>
                    <p class="hidden sm:block text-xs sm:text-sm text-ttdk-neutral-600 mt-1">
                        Pemantauan percobaan presensi gagal, indikasi multi-akun perangkat, dan riwayat persetujuan pengajuan.
                    </p>
                </div>

                <button
                    type="button"
                    @click="filterOpen = !filterOpen"
                    :aria-expanded="filterOpen.toString()"
                    class="md:hidden min-h-11 px-3.5 inline-flex items-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 active:bg-ttdk-neutral-50 shrink-0 cursor-pointer"
                >
                    <i class="fa-solid fa-sliders text-xs text-ttdk-brand-600" aria-hidden="true"></i>
                    <span>Filter</span>
                </button>
            </div>
        </div>

        {{-- Ringkasan KPI --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-3 sm:p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-ttdk-neutral-600">Belum Ditinjau</p>
                <p class="text-xl sm:text-2xl font-extrabold text-ttdk-black tabular-nums mt-0.5 sm:mt-1">{{ $summary['belum_ditinjau'] }}</p>
            </div>
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-3 sm:p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-ttdk-error-600">Kritis</p>
                <p class="text-xl sm:text-2xl font-extrabold text-ttdk-error-700 tabular-nums mt-0.5 sm:mt-1">{{ $summary['kritis_belum_ditinjau'] }}</p>
            </div>
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-3 sm:p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-(--ttdk-text-icon-status-warning-strong)">Peringatan</p>
                <p class="text-xl sm:text-2xl font-extrabold text-(--ttdk-text-icon-status-warning-strong) tabular-nums mt-0.5 sm:mt-1">{{ $summary['peringatan_belum_ditinjau'] }}</p>
            </div>
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-3 sm:p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-ttdk-brand-700">Total Event</p>
                <p class="text-xl sm:text-2xl font-extrabold text-ttdk-brand-700 tabular-nums mt-0.5 sm:mt-1">{{ $summary['total_event'] }}</p>
            </div>
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
                <h2 class="text-sm font-bold text-ttdk-black">Daftar Log Audit &amp; Anomali</h2>

                @if ($summary['belum_ditinjau'] > 0)
                    <form method="POST" action="{{ route("{$routePrefix}.audit.review-all") }}" class="w-full sm:w-auto">
                        @csrf
                        <button
                            type="submit"
                            class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-check-double text-xs" aria-hidden="true"></i>
                            <span>Tandai Semua Sudah Ditinjau</span>
                        </button>
                    </form>
                @endif
            </div>

            <div
                x-show="filterOpen"
                x-transition
                class="md:block! px-4 sm:px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/30"
            >
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.audit.index") }}"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3"
                >
                    <div>
                        <label for="tipe_event" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Tipe Event</label>
                        <select
                            id="tipe_event"
                            name="tipe_event"
                            class="w-full min-h-11 py-2 pl-3 pr-8 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                            <option value="">Semua Tipe</option>
                            @foreach ($tipeOptions as $tipeOption)
                                <option value="{{ $tipeOption->value }}" {{ request('tipe_event') === $tipeOption->value ? 'selected' : '' }}>
                                    {{ $tipeOption->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="tingkat" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Tingkat</label>
                        <select
                            id="tingkat"
                            name="tingkat"
                            class="w-full min-h-11 py-2 pl-3 pr-8 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                            <option value="">Semua Tingkat</option>
                            @foreach ($tingkatOptions as $tingkatOption)
                                <option value="{{ $tingkatOption->value }}" {{ request('tingkat') === $tingkatOption->value ? 'selected' : '' }}>
                                    {{ $tingkatOption->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="sudah_ditinjau" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Status Tinjau</label>
                        <select
                            id="sudah_ditinjau"
                            name="sudah_ditinjau"
                            class="w-full min-h-11 py-2 pl-3 pr-8 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                            <option value="">Semua</option>
                            <option value="0" {{ request('sudah_ditinjau') === '0' ? 'selected' : '' }}>Belum Ditinjau</option>
                            <option value="1" {{ request('sudah_ditinjau') === '1' ? 'selected' : '' }}>Sudah Ditinjau</option>
                        </select>
                    </div>

                    <div>
                        <label for="tanggal_dari" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Dari</label>
                        <input
                            type="date"
                            id="tanggal_dari"
                            name="tanggal_dari"
                            value="{{ request('tanggal_dari') }}"
                            class="w-full min-h-11 py-2 px-3 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                    </div>

                    <div>
                        <label for="tanggal_sampai" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Sampai</label>
                        <input
                            type="date"
                            id="tanggal_sampai"
                            name="tanggal_sampai"
                            value="{{ request('tanggal_sampai') }}"
                            class="w-full min-h-11 py-2 px-3 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 cursor-pointer"
                        >
                            <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                            <span>Filter</span>
                        </button>
                        @if ($hasActiveFilter)
                            <a
                                href="{{ route("{$routePrefix}.audit.index") }}"
                                class="min-h-11 inline-flex items-center justify-center px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Mobile Cards --}}
            <div class="md:hidden divide-y divide-ttdk-neutral-100">
                @forelse ($logs as $log)
                    @php
                        $tingkatBadge = match ($log->tingkat->value) {
                            'kritis' => 'bg-ttdk-error-100 text-ttdk-error-700',
                            'peringatan' => 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)',
                            default => 'bg-ttdk-blue-100 text-ttdk-blue-700',
                        };
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ttdk-black truncate">
                                    {{ $log->pegawai?->nama ?? $log->user?->name ?? 'Sistem' }}
                                </p>
                                <p class="text-xs text-ttdk-neutral-600">
                                    {{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB &bull; {{ $log->tipe_event->label() }}
                                </p>
                            </div>
                            <span class="shrink-0 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $tingkatBadge }}">
                                {{ $log->tingkat->label() }}
                            </span>
                        </div>
                        <p class="text-xs text-ttdk-neutral-700 leading-relaxed">{{ $log->deskripsi }}</p>
                        <div class="flex items-center justify-between gap-2 pt-1">
                            <span class="text-xs font-mono text-ttdk-neutral-600">{{ $log->ip_address ?? '-' }}</span>
                            @if (! $log->sudah_ditinjau)
                                <form method="POST" action="{{ route("{$routePrefix}.audit.review", $log) }}">
                                    @csrf
                                    <button type="submit" class="min-h-11 px-3.5 py-2 rounded-xl bg-ttdk-brand-700 text-white text-xs font-semibold cursor-pointer">
                                        Tandai Ditinjau
                                    </button>
                                </form>
                            @else
                                <span class="text-xs font-semibold text-ttdk-brand-700">
                                    Ditinjau {{ $log->peninjau?->name ? "oleh {$log->peninjau->name}" : '' }}
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center text-sm text-ttdk-neutral-600">
                        Belum ada log audit yang tercatat.
                    </div>
                @endforelse
            </div>

            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase">Waktu</th>
                            <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase">Pegawai</th>
                            <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase">Event &amp; Tingkat</th>
                            <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase">Deskripsi</th>
                            <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase">IP / GPS</th>
                            <th scope="col" class="px-4 py-3 text-xs font-bold text-ttdk-neutral-600 uppercase text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($logs as $log)
                            @php
                                $tingkatBadge = match ($log->tingkat->value) {
                                    'kritis' => 'bg-ttdk-error-100 text-ttdk-error-700',
                                    'peringatan' => 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)',
                                    default => 'bg-ttdk-blue-100 text-ttdk-blue-700',
                                };
                            @endphp
                            <tr class="hover:bg-ttdk-neutral-50/60">
                                <td class="px-4 py-3.5 text-xs text-ttdk-neutral-600 whitespace-nowrap tabular-nums">
                                    {{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-ttdk-black">{{ $log->pegawai?->nama ?? $log->user?->name ?? 'Sistem' }}</p>
                                    @if ($log->pegawai?->nip)
                                        <p class="text-xs font-mono text-ttdk-neutral-600">{{ $log->pegawai->nip }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <p class="text-xs font-semibold text-ttdk-black">{{ $log->tipe_event->label() }}</p>
                                    <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold {{ $tingkatBadge }}">
                                        {{ $log->tingkat->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-ttdk-neutral-700 max-w-sm">
                                    {{ $log->deskripsi }}
                                </td>
                                <td class="px-4 py-3.5 text-xs font-mono text-ttdk-neutral-600 whitespace-nowrap">
                                    <p>{{ $log->ip_address ?? '-' }}</p>
                                    @if ($log->akurasi_gps !== null)
                                        <p class="text-[11px] text-ttdk-neutral-600">GPS ±{{ round($log->akurasi_gps) }}m</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    @if (! $log->sudah_ditinjau)
                                        <form method="POST" action="{{ route("{$routePrefix}.audit.review", $log) }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="min-h-9 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-ttdk-brand-700 text-white text-xs font-semibold hover:bg-ttdk-brand-800 cursor-pointer"
                                            >
                                                <i class="fa-solid fa-check" aria-hidden="true"></i>
                                                <span>Tandai Ditinjau</span>
                                            </button>
                                        </form>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-ttdk-success-100 px-2.5 py-1 text-[11px] font-semibold text-(--ttdk-text-icon-status-success-strong)">
                                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                            <span>Ditinjau</span>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-14 text-center text-sm text-ttdk-neutral-600">
                                    Belum ada log audit yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="px-4 sm:px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                    {{ $logs->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'audit', 'placement' => 'bottom'])
@endsection
