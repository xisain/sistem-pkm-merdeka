@extends('layouts.app')

@section('title', 'Input Capaian Bulanan SPM — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $spmPrefix = str_contains($currentRouteName, '.spm.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route($spmPrefix . '.capaian.index') }}"
                aria-label="Kembali ke daftar capaian bulanan SPM"
                class="w-10 h-10 rounded-xl border border-ttdk-neutral-200 bg-white flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-brand-700 hover:border-ttdk-brand-200 hover:bg-ttdk-brand-subtle/40 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong shrink-0">
                <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
            </a>

            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Input Capaian Bulanan SPM
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                    Catat realisasi bulanan indikator SPM secara terpusat beserta catatan dan bukti dukung.
                </p>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert"
                aria-labelledby="error-summary-title"
                class="mb-6 flex gap-3 px-4 py-3.5 bg-ttdk-error-100 border border-(--ttdk-stroke-status-error)/30 rounded-xl text-sm">
                <div class="shrink-0 pt-0.5">
                    <i class="fa-solid fa-circle-exclamation text-ttdk-error-500 text-base" aria-hidden="true"></i>
                </div>
                <div>
                    <p id="error-summary-title" class="font-semibold text-ttdk-error-700 mb-1">
                        Terdapat {{ $errors->count() }} kesalahan yang perlu diperbaiki:
                    </p>
                    <ul class="list-disc list-inside space-y-0.5 text-ttdk-error-700/90">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="bg-white border border-ttdk-neutral-200 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center gap-2.5">
                <i class="fa-solid fa-chart-line text-ttdk-brand-600 text-sm" aria-hidden="true"></i>
                <div>
                    <h2 class="text-sm font-bold text-ttdk-neutral-700">
                        Formulir Data Bulanan SPM
                    </h2>
                    <p class="text-xs text-ttdk-neutral-500 mt-0.5">
                        Data disimpan sebagai draft dan persentase capaian dihitung otomatis terhadap sasaran tahunan.
                    </p>
                </div>
            </div>

            <form
                action="{{ route($spmPrefix . '.capaian.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="divide-y divide-ttdk-neutral-100">
                @csrf

                <div class="p-6 space-y-5">
                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-calendar-days text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Indikator &amp; Periode Pelaporan
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div class="md:col-span-2">
                            <label for="target_id"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Target Indikator SPM
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <div class="relative">
                                <select id="target_id"
                                    name="target_id"
                                    required
                                    aria-invalid="{{ $errors->has('target_id') ? 'true' : 'false' }}"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('target_id') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                    <option value="">-- Pilih Target Indikator --</option>
                                    @foreach ($targets as $target)
                                        <option value="{{ $target->id }}" {{ (string) old('target_id', $selectedTargetId) === (string) $target->id ? 'selected' : '' }}>
                                            [{{ $target->tahun }}] {{ $target->indikator?->kode_indikator }} — {{ $target->indikator?->nama_indikator }} (Sasaran: {{ number_format($target->jumlah_sasaran) }} {{ $target->indikator?->satuan }})
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-400">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>
                            @error('target_id')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="bulan"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Bulan
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <div class="relative">
                                <select id="bulan"
                                    name="bulan"
                                    required
                                    aria-invalid="{{ $errors->has('bulan') ? 'true' : 'false' }}"
                                    class="w-full appearance-none px-3.5 py-2.5 pr-10 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('bulan') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                                    <option value="">-- Pilih Bulan --</option>
                                    @foreach ($daftarBulan as $nomorBulan => $namaBulan)
                                        <option value="{{ $nomorBulan }}" {{ (string) old('bulan', $selectedBulan) === (string) $nomorBulan ? 'selected' : '' }}>
                                            {{ $namaBulan }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-ttdk-neutral-400">
                                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                </span>
                            </div>
                            @error('bulan')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    <div class="flex items-center gap-2 pb-1">
                        <i class="fa-solid fa-clipboard-check text-ttdk-brand-600" aria-hidden="true"></i>
                        <h3 class="text-sm font-bold text-ttdk-neutral-800">
                            Realisasi &amp; Bukti Dukung
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="jumlah_terlayani"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Jumlah Terlayani
                                <span class="text-ttdk-error-500 ml-0.5" aria-hidden="true">*</span>
                            </label>
                            <input type="number"
                                id="jumlah_terlayani"
                                name="jumlah_terlayani"
                                min="0"
                                required
                                value="{{ old('jumlah_terlayani') }}"
                                placeholder="Masukkan jumlah sasaran terlayani"
                                aria-invalid="{{ $errors->has('jumlah_terlayani') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('jumlah_terlayani') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">
                            @error('jumlah_terlayani')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="bukti_dukung"
                                class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                                Bukti Dukung (PDF / Gambar / Excel, maks. 5 MB)
                            </label>
                            <input type="file"
                                id="bukti_dukung"
                                name="bukti_dukung"
                                accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls"
                                aria-invalid="{{ $errors->has('bukti_dukung') ? 'true' : 'false' }}"
                                class="w-full px-3.5 py-2 text-sm border rounded-xl transition file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-ttdk-brand-subtle file:text-ttdk-brand-700 hover:file:bg-ttdk-brand-100 focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('bukti_dukung') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black hover:border-ttdk-neutral-300' }}">
                            @error('bukti_dukung')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="catatan"
                            class="block text-sm font-semibold text-ttdk-neutral-800 mb-1.5">
                            Catatan Pelaporan
                        </label>
                        <textarea
                            id="catatan"
                            name="catatan"
                            rows="3"
                            maxlength="1000"
                            placeholder="Tambahkan keterangan pendukung capaian bulan ini"
                            aria-invalid="{{ $errors->has('catatan') ? 'true' : 'false' }}"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-xl transition focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 focus:border-ttdk-brand-strong {{ $errors->has('catatan') ? 'border-ttdk-error-500 bg-ttdk-error-100/30' : 'border-ttdk-neutral-200 bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 hover:border-ttdk-neutral-300' }}">{{ old('catatan') }}</textarea>
                        @error('catatan')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-ttdk-error-500 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

                <div class="px-6 py-4 bg-ttdk-neutral-50/60 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                    <a href="{{ route($spmPrefix . '.capaian.index') }}"
                        class="px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition text-center">
                        <i class="fa-solid fa-xmark mr-1.5" aria-hidden="true"></i>
                        Batal
                    </a>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-ttdk-brand-600 text-white text-sm font-semibold hover:bg-ttdk-brand-700 transition focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong cursor-pointer">
                        <i class="fa-solid fa-save mr-1.5" aria-hidden="true"></i>
                        Simpan Capaian
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
