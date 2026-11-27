@extends('layouts.app')

@section('title', 'Riwayat Perubahan SPM — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $spmPrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                Riwayat Perubahan Data SPM
            </h1>
            <p class="text-sm text-ttdk-neutral-600 mt-1">
                Log audit setiap input, revisi, pengajuan, verifikasi, dan penolakan capaian bulanan SPM.
            </p>
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                <form method="GET" action="{{ route($spmPrefix . '.riwayat.index') }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="tahun" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Tahun</label>
                        <input
                            type="number"
                            id="tahun"
                            name="tahun"
                            min="2020"
                            max="2100"
                            value="{{ $tahun }}"
                            placeholder="Semua"
                            class="w-24 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black"
                        >
                    </div>

                    <div>
                        <label for="aksi" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Jenis Aksi</label>
                        <div class="relative">
                            <select id="aksi" name="aksi" class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black">
                                <option value="">Semua Aksi</option>
                                @foreach ($aksiOptions as $opt)
                                    <option value="{{ $opt->value }}" {{ $aksi === $opt->value ? 'selected' : '' }}>{{ $opt->label() }}</option>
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
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Waktu</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Indikator &amp; Bulan</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Aksi</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Pelaku &amp; Alasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($riwayat as $log)
                            <tr class="hover:bg-ttdk-brand-subtle/25 transition-colors">
                                <td class="px-5 py-4 text-xs text-ttdk-neutral-600 whitespace-nowrap tabular-nums">
                                    {{ $log->created_at?->format('d M Y, H:i') }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-mono text-xs font-bold text-ttdk-brand-700">{{ $log->dataBulanan?->target?->indikator?->kode_indikator }}</span>
                                    <p class="font-semibold text-ttdk-black mt-0.5">{{ $log->dataBulanan?->target?->indikator?->nama_indikator }}</p>
                                    <p class="text-xs text-ttdk-neutral-500">Tahun {{ $log->dataBulanan?->target?->tahun }} · Bulan {{ $log->dataBulanan?->bulan }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-full bg-ttdk-neutral-100 px-2.5 py-1 text-xs font-semibold text-ttdk-neutral-800">
                                        {{ $log->aksi?->label() ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-xs">
                                    <p class="font-semibold text-ttdk-black">{{ $log->changedBy?->name ?? 'Sistem' }}</p>
                                    @if ($log->alasan_perubahan)
                                        <p class="text-ttdk-neutral-600 mt-0.5">{{ $log->alasan_perubahan }}</p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-16 text-center">
                                    <p class="text-sm font-semibold text-ttdk-neutral-800">Belum ada riwayat perubahan data</p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-1">Setiap perubahan dan verifikasi capaian bulanan akan tercatat otomatis di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($riwayat->hasPages())
                <div class="px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                    {{ $riwayat->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
