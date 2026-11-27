@extends('layouts.app')

@section('title', 'Evaluasi & RTL SPM — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $spmPrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">
        @if (session('success'))
            <div role="status" class="mb-5 flex items-center gap-3 px-4 py-3.5 bg-ttdk-success-100 border border-(--ttdk-stroke-status-success)/30 rounded-xl text-sm">
                <i class="fa-solid fa-circle-check text-ttdk-success-500 text-base shrink-0" aria-hidden="true"></i>
                <p class="font-semibold text-(--ttdk-text-icon-status-success-strong)">{{ session('success') }}</p>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Evaluasi &amp; Rencana Tindak Lanjut ({{ $tahun }})
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Pantau analisis masalah, akar penyebab, dan progres penyelesaian RTL indikator SPM.
                </p>
            </div>

            <a
                href="{{ route($spmPrefix . '.evaluasi.create') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors shrink-0"
            >
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                <span>Tambah Evaluasi</span>
            </a>
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                <form method="GET" action="{{ route($spmPrefix . '.evaluasi.index') }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="tahun" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Tahun</label>
                        <input
                            type="number"
                            id="tahun"
                            name="tahun"
                            min="2020"
                            max="2100"
                            value="{{ $tahun }}"
                            class="w-24 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                        >
                    </div>

                    <div>
                        <label for="periode_tipe" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Periode</label>
                        <div class="relative">
                            <select id="periode_tipe" name="periode_tipe" class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black">
                                <option value="">Semua Periode</option>
                                @foreach ($periodeOptions as $opt)
                                    <option value="{{ $opt->value }}" {{ $periodeTipe === $opt->value ? 'selected' : '' }}>{{ $opt->label() }}</option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                <i class="fa-solid fa-chevron-down text-[11px]"></i>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label for="status_rtl" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Status RTL</label>
                        <div class="relative">
                            <select id="status_rtl" name="status_rtl" class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black">
                                <option value="">Semua Status</option>
                                @foreach ($statusRtlOptions as $opt)
                                    <option value="{{ $opt->value }}" {{ $statusRtl === $opt->value ? 'selected' : '' }}>{{ $opt->label() }}</option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                <i class="fa-solid fa-chevron-down text-[11px]"></i>
                            </span>
                        </div>
                    </div>

                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer">
                        <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                        <span>Filter</span>
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Indikator &amp; Periode</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Masalah &amp; RTL</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">PIC &amp; Tenggat</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center">Status RTL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($evaluasi as $item)
                            @php
                                $rtlBadge = match ($item->status_rtl?->value) {
                                    'selesai' => 'bg-ttdk-success-100 text-(--ttdk-text-icon-status-success-strong)',
                                    'berjalan' => 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)',
                                    default => 'bg-ttdk-neutral-100 text-ttdk-neutral-700',
                                };
                            @endphp
                            <tr class="hover:bg-ttdk-brand-subtle/30 transition-colors">
                                <td class="px-5 py-4 align-top">
                                    <span class="font-mono text-xs font-bold text-ttdk-brand-700">{{ $item->target?->indikator?->kode_indikator }}</span>
                                    <p class="font-semibold text-ttdk-black mt-0.5">{{ $item->target?->indikator?->nama_indikator }}</p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-1">
                                        {{ $item->periode_tipe?->label() }}{{ $item->periode_nilai ? ' '.$item->periode_nilai : '' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 align-top max-w-md">
                                    <p class="text-xs font-semibold text-ttdk-neutral-800">{{ $item->analisis_masalah }}</p>
                                    <p class="text-xs text-ttdk-neutral-600 mt-1">RTL: {{ $item->rencana_tindak_lanjut }}</p>
                                </td>
                                <td class="px-5 py-4 align-top text-xs text-ttdk-neutral-700 whitespace-nowrap">
                                    <p class="font-semibold text-ttdk-black">{{ $item->picPegawai?->nama ?? '-' }}</p>
                                    <p class="text-ttdk-neutral-500 mt-0.5">{{ $item->tenggat_waktu?->format('d M Y') ?? 'Tanpa tenggat' }}</p>
                                </td>
                                <td class="px-5 py-4 align-top text-center">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $rtlBadge }}">
                                        {{ $item->status_rtl?->label() ?? '-' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-16 text-center">
                                    <p class="text-sm font-semibold text-ttdk-neutral-800">Belum ada data evaluasi dan RTL</p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-1">Tambahkan evaluasi untuk menindaklanjuti indikator yang belum mencapai target.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($evaluasi->hasPages())
                <div class="px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                    {{ $evaluasi->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
