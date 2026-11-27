@extends('layouts.app')

@section('title', 'Target Tahunan SPM — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $spmPrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    @endphp

    <div
        class="max-w-7xl mx-auto px-2 sm:px-4 py-4"
        x-data="{
            copyModalOpen: false,
            deleteModalOpen: false,
            deleteAction: '',
            deleteLabel: '',
            confirmDelete(action, label) {
                this.deleteAction = action;
                this.deleteLabel = label;
                this.deleteModalOpen = true;
            }
        }"
        @keydown.escape.window="copyModalOpen = false; deleteModalOpen = false"
    >
        @if (session('success'))
            <div role="status" class="mb-5 flex items-center gap-3 px-4 py-3.5 bg-ttdk-success-100 border border-(--ttdk-stroke-status-success)/30 rounded-xl text-sm">
                <i class="fa-solid fa-circle-check text-ttdk-success-500 text-base shrink-0" aria-hidden="true"></i>
                <p class="font-semibold text-(--ttdk-text-icon-status-success-strong)">{{ session('success') }}</p>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Target Tahunan SPM ({{ $tahun }})
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Penetapan jumlah sasaran dan target persentase capaian per indikator untuk tahun anggaran {{ $tahun }}.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    @click="copyModalOpen = true"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors cursor-pointer"
                >
                    <i class="fa-solid fa-copy text-xs" aria-hidden="true"></i>
                    <span>Salin Tahun Lain</span>
                </button>

                <a
                    href="{{ route($spmPrefix . '.target.create', ['tahun' => $tahun]) }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors"
                >
                    <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                    <span>Tambah Target</span>
                </a>
            </div>
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                <form method="GET" action="{{ route($spmPrefix . '.target.index') }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="tahun" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Tahun</label>
                        <input
                            type="number"
                            id="tahun"
                            name="tahun"
                            min="2020"
                            max="2100"
                            value="{{ $tahun }}"
                            class="w-28 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                        >
                    </div>

                    <div class="min-w-60">
                        <label for="indikator_id" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Indikator</label>
                        <div class="relative">
                            <select
                                id="indikator_id"
                                name="indikator_id"
                                class="w-full appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                            >
                                <option value="">Semua Indikator</option>
                                @foreach ($indikators as $ind)
                                    <option value="{{ $ind->id }}" {{ request('indikator_id') === (string) $ind->id ? 'selected' : '' }}>
                                        {{ $ind->kode_indikator }} — {{ $ind->nama_indikator }}
                                    </option>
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
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Indikator</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-right">Sasaran</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-right">Target (%)</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-right">Kumulatif Verifikasi</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($targets as $item)
                            <tr class="hover:bg-ttdk-brand-subtle/30 transition-colors">
                                <td class="px-5 py-4">
                                    <span class="font-mono text-xs font-bold text-ttdk-brand-700">{{ $item->indikator?->kode_indikator }}</span>
                                    <p class="font-semibold text-ttdk-black mt-0.5">{{ $item->indikator?->nama_indikator }}</p>
                                    @if ($item->keterangan)
                                        <p class="text-xs text-ttdk-neutral-500 mt-0.5">{{ $item->keterangan }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums font-semibold text-ttdk-black">
                                    {{ number_format($item->jumlah_sasaran) }} {{ $item->indikator?->satuan }}
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums text-ttdk-neutral-700">
                                    {{ number_format((float) $item->target_persentase, 2) }}%
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums">
                                    <span class="font-semibold text-ttdk-black">{{ number_format($item->totalTerlayani(true)) }}</span>
                                    <span class="text-xs text-ttdk-neutral-500 ml-1">({{ number_format($item->persentaseKumulatif(true), 1) }}%)</span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <button
                                        type="button"
                                        @click="confirmDelete('{{ route($spmPrefix . '.target.destroy', $item) }}', @js(($item->indikator?->nama_indikator ?? 'target').' ('.$item->tahun.')'))"
                                        aria-label="Hapus target"
                                        class="p-2 rounded-lg text-ttdk-neutral-500 hover:text-ttdk-error-500 hover:bg-ttdk-error-100 transition-colors cursor-pointer"
                                    >
                                        <i class="fa-solid fa-trash text-xs" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-16 text-center">
                                    <p class="text-sm font-semibold text-ttdk-neutral-800">Belum ada target SPM untuk tahun {{ $tahun }}</p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-1">Tambahkan target baru atau salin dari tahun anggaran sebelumnya.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($targets->hasPages())
                <div class="px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                    {{ $targets->withQueryString()->links() }}
                </div>
            @endif
        </div>

        <div x-show="copyModalOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/45" role="dialog" aria-modal="true" aria-labelledby="copy-target-title">
            <div @click.outside="copyModalOpen = false" class="w-full max-w-md rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-lg p-6">
                <h2 id="copy-target-title" class="text-base font-bold text-ttdk-black">Salin Target dari Tahun Lain</h2>
                <p class="text-xs text-ttdk-neutral-600 mt-1">Indikator yang sudah memiliki target di tahun tujuan tidak akan ditimpa.</p>
                <form action="{{ route($spmPrefix . '.target.copy-previous-year') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="tahun_sumber" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Tahun Sumber</label>
                            <input type="number" id="tahun_sumber" name="tahun_sumber" min="2020" max="2100" value="{{ $tahun - 1 }}" required class="w-full px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl">
                        </div>
                        <div>
                            <label for="tahun_tujuan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Tahun Tujuan</label>
                            <input type="number" id="tahun_tujuan" name="tahun_tujuan" min="2020" max="2100" value="{{ $tahun }}" required class="w-full px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2.5 pt-2">
                        <button type="button" @click="copyModalOpen = false" class="px-4 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 cursor-pointer">Salin Target</button>
                    </div>
                </form>
            </div>
        </div>

        <div x-show="deleteModalOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/45" role="dialog" aria-modal="true" aria-labelledby="delete-target-title">
            <div @click.outside="deleteModalOpen = false" class="w-full max-w-md rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-lg p-6">
                <h2 id="delete-target-title" class="text-base font-bold text-ttdk-black">Hapus Target SPM?</h2>
                <p class="text-sm text-ttdk-neutral-600 mt-1.5">Anda yakin ingin menghapus target <span class="font-semibold text-ttdk-black" x-text="deleteLabel"></span>?</p>
                <form :action="deleteAction" method="POST" class="mt-6 flex items-center justify-end gap-2.5">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-ttdk-error-500 rounded-xl hover:opacity-90 cursor-pointer">Ya, Hapus</button>
                </form>
            </div>
        </div>
    </div>
@endsection
