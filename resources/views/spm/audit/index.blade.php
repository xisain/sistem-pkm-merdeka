@extends('layouts.app')

@section('title', 'Audit Log SPM — PKM Merdeka')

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
        class="px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5"
        x-data="{ filterOpen: @js($hasActiveFilter) }"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Audit Log SPM
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Riwayat perubahan capaian, target tahunan, kunci periode, bukti laporan, dan master indikator SPM.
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

        @include('spm.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'audit'])
        @include('components.flash-alerts')

        {{-- Ringkasan KPI --}}
        <section aria-label="Ringkasan Audit Log SPM" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 tabular-nums">
            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Total Event</p>
                <p class="text-2xl font-extrabold text-ttdk-black mt-1">{{ number_format($summary['total_event'], 0, ',', '.') }}</p>
            </article>
            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Aktivitas Hari Ini</p>
                <p class="text-2xl font-extrabold text-ttdk-brand-700 mt-1">{{ number_format($summary['hari_ini'], 0, ',', '.') }}</p>
            </article>
            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Input Capaian</p>
                <p class="text-2xl font-extrabold text-ttdk-black mt-1">{{ number_format($summary['perubahan_capaian'], 0, ',', '.') }}</p>
            </article>
            <article class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">Ubah Master</p>
                <p class="text-2xl font-extrabold text-ttdk-black mt-1">{{ number_format($summary['perubahan_master'], 0, ',', '.') }}</p>
            </article>
        </section>

        {{-- Filter & Daftar Log --}}
        <section class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div
                x-show="filterOpen"
                class="md:block! px-4 sm:px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60"
            >
                <form
                    method="GET"
                    action="{{ route("{$routePrefix}.audit.index") }}"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end gap-3"
                >
                    <div class="lg:min-w-48 lg:flex-1 lg:max-w-xs">
                        <label for="search" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Pencarian</label>
                        <input
                            type="text"
                            id="search"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Nama aktor atau deskripsi..."
                            class="w-full min-h-11 sm:min-h-10 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                    </div>

                    <div>
                        <label for="tipe_event" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Tipe Event</label>
                        <select
                            id="tipe_event"
                            name="tipe_event"
                            class="w-full min-h-11 sm:min-h-10 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                            <option value="">Semua Tipe</option>
                            @foreach ($tipeOptions as $tipeOption)
                                <option value="{{ $tipeOption->value }}" @selected(request('tipe_event') === $tipeOption->value)>
                                    {{ $tipeOption->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="indikator_id" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Indikator</label>
                        <select
                            id="indikator_id"
                            name="indikator_id"
                            class="w-full min-h-11 sm:min-h-10 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                            <option value="">Semua Indikator</option>
                            @foreach ($indikatorOptions as $indikatorOption)
                                <option value="{{ $indikatorOption->id }}" @selected(request('indikator_id') === $indikatorOption->id)>
                                    {{ $indikatorOption->kode }} — {{ \Illuminate\Support\Str::limit($indikatorOption->nama_indikator, 35) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="tanggal_dari" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Dari Tanggal</label>
                        <input
                            type="date"
                            id="tanggal_dari"
                            name="tanggal_dari"
                            value="{{ request('tanggal_dari') }}"
                            class="w-full min-h-11 sm:min-h-10 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                    </div>

                    <div>
                        <label for="tanggal_sampai" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Sampai Tanggal</label>
                        <input
                            type="date"
                            id="tanggal_sampai"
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
                                href="{{ route("{$routePrefix}.audit.index") }}"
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
                    <p class="text-sm font-bold text-ttdk-black">Belum ada catatan audit SPM</p>
                    <p class="text-xs text-ttdk-neutral-600">
                        Aktivitas pengisian capaian, pengaturan target, kunci periode, bukti, dan perubahan master indikator akan tercatat otomatis di sini.
                    </p>
                </div>
            @else
                <div class="md:overflow-x-auto">
                    <table class="block md:table w-full text-sm text-left">
                        <thead class="hidden md:table-header-group">
                            <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                                <th scope="col" class="px-5 py-3 w-40">Waktu (WIB)</th>
                                <th scope="col" class="px-4 py-3 w-44">Pelaku</th>
                                <th scope="col" class="px-4 py-3 w-48">Event</th>
                                <th scope="col" class="px-4 py-3 w-36">Periode / Kode</th>
                                <th scope="col" class="px-5 py-3">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody class="block md:table-row-group divide-y divide-ttdk-neutral-100">
                            @foreach ($logs as $log)
                                @php
                                    $waktuWib = $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i');
                                    $periodeText = $log->tahun !== null
                                        ? ($log->bulan !== null ? ($monthNames[$log->bulan] ?? $log->bulan).' '.$log->tahun : (string) $log->tahun)
                                        : null;
                                @endphp
                                <tr class="block md:table-row p-4 md:p-0 space-y-2 md:space-y-0 hover:bg-ttdk-neutral-50 transition-colors align-top">
                                    <td class="block md:table-cell md:px-5 md:py-3.5 text-xs font-semibold text-ttdk-neutral-700 tabular-nums whitespace-nowrap">
                                        {{ $waktuWib }} WIB
                                    </td>
                                    <td class="block md:table-cell md:px-4 md:py-3.5">
                                        <p class="font-semibold text-ttdk-black leading-snug">
                                            {{ $log->actor?->name ?? 'Sistem' }}
                                        </p>
                                        @if ($log->actor?->role?->nama)
                                            <p class="text-xs text-ttdk-neutral-600">{{ $log->actor->role->nama }}</p>
                                        @endif
                                    </td>
                                    <td class="block md:table-cell md:px-4 md:py-3.5">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $log->tipe_event->badgeClasses() }}">
                                            {{ $log->tipe_event->label() }}
                                        </span>
                                    </td>
                                    <td class="block md:table-cell md:px-4 md:py-3.5 text-xs tabular-nums">
                                        @if ($log->indikator)
                                            <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 font-mono font-bold text-ttdk-brand-700">
                                                {{ $log->indikator->kode }}
                                            </span>
                                        @endif
                                        @if ($periodeText)
                                            <p class="text-ttdk-neutral-700 font-semibold {{ $log->indikator ? 'mt-1' : '' }}">
                                                {{ $periodeText }}
                                            </p>
                                        @elseif (! $log->indikator)
                                            <span class="text-ttdk-neutral-600">—</span>
                                        @endif
                                    </td>
                                    <td class="block md:table-cell md:px-5 md:py-3.5 text-ttdk-neutral-800">
                                        <p class="leading-snug">{{ $log->deskripsi }}</p>
                                        @if ($log->ip_address)
                                            <p class="text-xs text-ttdk-neutral-600 font-mono mt-1">IP: {{ $log->ip_address }}</p>
                                        @endif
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
    </div>
@endsection
