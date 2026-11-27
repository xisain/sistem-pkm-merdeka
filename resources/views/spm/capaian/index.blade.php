@extends('layouts.app')

@section('title', 'Capaian Bulanan SPM — PKM Merdeka')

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
            rejectModalOpen: false,
            rejectAction: '',
            rejectLabel: '',
            openReject(action, label) {
                this.rejectAction = action;
                this.rejectLabel = label;
                this.rejectModalOpen = true;
            }
        }"
        @keydown.escape.window="rejectModalOpen = false"
    >
        @if ($errors->any())
            <div role="alert" class="mb-5 flex gap-3 px-4 py-3.5 bg-ttdk-error-100 border border-(--ttdk-stroke-status-error)/30 rounded-xl text-sm">
                <i class="fa-solid fa-circle-exclamation text-ttdk-error-500 text-base shrink-0 pt-0.5" aria-hidden="true"></i>
                <ul class="list-disc list-inside space-y-0.5 text-ttdk-error-700/90">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('success'))
            <div role="status" class="mb-5 flex items-center gap-3 px-4 py-3.5 bg-ttdk-success-100 border border-(--ttdk-stroke-status-success)/30 rounded-xl text-sm">
                <i class="fa-solid fa-circle-check text-ttdk-success-500 text-base shrink-0" aria-hidden="true"></i>
                <p class="font-semibold text-(--ttdk-text-icon-status-success-strong)">{{ session('success') }}</p>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Capaian Bulanan SPM ({{ $tahun }})
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Daftar realisasi bulanan indikator SPM beserta status pengajuan dan verifikasi.
                </p>
            </div>

            <a
                href="{{ route($spmPrefix . '.capaian.create') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors shrink-0"
            >
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                <span>Input Capaian</span>
            </a>
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                <form method="GET" action="{{ route($spmPrefix . '.capaian.index') }}" class="flex flex-wrap items-end gap-3">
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
                        <label for="bulan" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Bulan</label>
                        <div class="relative">
                            <select
                                id="bulan"
                                name="bulan"
                                class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                            >
                                <option value="">Semua Bulan</option>
                                @foreach ($daftarBulan as $nomor => $nama)
                                    <option value="{{ $nomor }}" {{ $bulan === $nomor ? 'selected' : '' }}>{{ $nama }}</option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-ttdk-neutral-400" aria-hidden="true">
                                <i class="fa-solid fa-chevron-down text-[11px]"></i>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">Status</label>
                        <div class="relative">
                            <select
                                id="status"
                                name="status"
                                class="appearance-none py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 transition"
                            >
                                <option value="">Semua Status</option>
                                @foreach ($statusOptions as $opt)
                                    <option value="{{ $opt->value }}" {{ $status === $opt->value ? 'selected' : '' }}>{{ $opt->label() }}</option>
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

                    @if ($bulan !== null || $status !== '')
                        <a href="{{ route($spmPrefix . '.capaian.index', ['tahun' => $tahun]) }}" class="px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200 transition-colors">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-left">
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Bulan</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">Indikator</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-right">Terlayani</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-right">Capaian</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-center">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ttdk-neutral-100">
                        @forelse ($capaian as $item)
                            @php
                                $statusBadge = match ($item->status?->value) {
                                    'diverifikasi' => 'bg-ttdk-success-100 text-(--ttdk-text-icon-status-success-strong)',
                                    'diajukan' => 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)',
                                    'ditolak' => 'bg-ttdk-error-100 text-ttdk-error-700',
                                    default => 'bg-ttdk-neutral-100 text-ttdk-neutral-700',
                                };
                            @endphp
                            <tr class="hover:bg-ttdk-brand-subtle/30 transition-colors">
                                <td class="px-5 py-4 font-semibold text-ttdk-black whitespace-nowrap">
                                    {{ $daftarBulan[$item->bulan] ?? $item->bulan }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-mono text-xs font-bold text-ttdk-brand-700">{{ $item->target?->indikator?->kode_indikator }}</span>
                                    <p class="font-semibold text-ttdk-black mt-0.5">{{ $item->target?->indikator?->nama_indikator }}</p>
                                    @if ($item->catatan_verifikasi)
                                        <p class="text-xs text-ttdk-error-700 mt-0.5">Catatan verifikasi: {{ $item->catatan_verifikasi }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums font-semibold text-ttdk-black">
                                    {{ number_format($item->jumlah_terlayani) }}
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums text-ttdk-neutral-700">
                                    {{ number_format((float) $item->capaian_persentase, 2) }}%
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusBadge }}">
                                        {{ $item->status?->label() ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if ($item->isEditable())
                                            <form action="{{ route($spmPrefix . '.capaian.submit', $item) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1.5 text-xs font-semibold text-ttdk-brand-700 bg-ttdk-brand-subtle rounded-lg hover:bg-ttdk-brand-100 transition-colors cursor-pointer">
                                                    Ajukan
                                                </button>
                                            </form>
                                        @elseif ($item->status?->value === 'diajukan')
                                            <form action="{{ route($spmPrefix . '.capaian.verify', $item) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1.5 text-xs font-semibold text-(--ttdk-text-icon-status-success-strong) bg-ttdk-success-100 rounded-lg hover:opacity-90 transition-opacity cursor-pointer">
                                                    Verifikasi
                                                </button>
                                            </form>
                                            <button
                                                type="button"
                                                @click="openReject('{{ route($spmPrefix . '.capaian.reject', $item) }}', @js(($item->target?->indikator?->kode_indikator ?? '').' - '.($daftarBulan[$item->bulan] ?? $item->bulan)))"
                                                class="px-2.5 py-1.5 text-xs font-semibold text-ttdk-error-700 bg-ttdk-error-100 rounded-lg hover:opacity-90 transition-opacity cursor-pointer"
                                            >
                                                Tolak
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-16 text-center">
                                    <p class="text-sm font-semibold text-ttdk-neutral-800">Belum ada data capaian bulanan SPM</p>
                                    <p class="text-xs text-ttdk-neutral-500 mt-1">Klik tombol "Input Capaian" untuk mencatat realisasi bulanan.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($capaian->hasPages())
                <div class="px-5 py-3.5 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                    {{ $capaian->withQueryString()->links() }}
                </div>
            @endif
        </div>

        <div x-show="rejectModalOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/45" role="dialog" aria-modal="true" aria-labelledby="reject-capaian-title">
            <div @click.outside="rejectModalOpen = false" class="w-full max-w-md rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-lg p-6">
                <h2 id="reject-capaian-title" class="text-base font-bold text-ttdk-black">Tolak Capaian Bulanan</h2>
                <p class="text-xs text-ttdk-neutral-600 mt-1">Berikan catatan perbaikan untuk <span class="font-semibold text-ttdk-black" x-text="rejectLabel"></span>.</p>
                <form :action="rejectAction" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="catatan_verifikasi" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">Catatan Penolakan</label>
                        <textarea id="catatan_verifikasi" name="catatan_verifikasi" rows="3" required class="w-full px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl focus:border-ttdk-brand-strong focus:outline-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-2.5">
                        <button type="button" @click="rejectModalOpen = false" class="px-4 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-ttdk-error-500 rounded-xl hover:opacity-90 cursor-pointer">Kembalikan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
