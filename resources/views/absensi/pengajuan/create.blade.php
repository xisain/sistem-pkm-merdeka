@extends('layouts.app')

@section('title', 'Buat Pengajuan Absensi — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';
        $defaultJenis = old('jenis', 'Izin');
    @endphp

    <div
        class="max-w-3xl mx-auto px-0 sm:px-2 lg:px-4 py-1 sm:py-4 pb-24 md:pb-6 space-y-3 sm:space-y-6"
        x-data="{
            jenis: @js($defaultJenis),
            get isKoreksi() {
                return this.jenis === 'Koreksi Masuk' || this.jenis === 'Koreksi Keluar';
            }
        }"
    >
        @include('components.flash-alerts')

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2.5 sm:gap-4">
            <div>
                <h1 class="text-lg sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Buat Pengajuan Absensi
                </h1>
                <p class="hidden sm:block text-xs sm:text-sm text-ttdk-neutral-600 mt-1">
                    Ajukan Izin, Sakit, Cuti, Dinas Luar, atau Koreksi Jam Masuk/Keluar.
                </p>
            </div>

            <a
                href="{{ route("{$routePrefix}.pengajuan.index") }}"
                class="min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors self-start"
            >
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Daftar</span>
            </a>
        </div>

        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <form
                method="POST"
                action="{{ route("{$routePrefix}.pengajuan.store") }}"
                enctype="multipart/form-data"
                class="p-4 sm:p-6 space-y-4 sm:space-y-5"
            >
                @csrf

                <div>
                    <label for="jenis" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                        Jenis Pengajuan <span class="text-ttdk-error-700" aria-hidden="true">*</span><span class="sr-only"> (wajib diisi)</span>
                    </label>
                    <select
                        id="jenis"
                        name="jenis"
                        x-model="jenis"
                        required
                        @error('jenis') aria-invalid="true" aria-describedby="jenis-error" @enderror
                        class="w-full min-h-11 py-2 pl-3 pr-8 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jenis') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                    >
                        @foreach ($jenisOptions as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    @error('jenis')
                        <p id="jenis-error" class="mt-1 text-xs font-medium text-ttdk-error-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tanggal_mulai" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            <span x-text="isKoreksi ? 'Tanggal Koreksi' : 'Tanggal Mulai'">Tanggal Mulai</span>
                            <span class="text-ttdk-error-700" aria-hidden="true">*</span><span class="sr-only"> (wajib diisi)</span>
                        </label>
                        <input
                            type="date"
                            id="tanggal_mulai"
                            name="tanggal_mulai"
                            value="{{ old('tanggal_mulai', now('Asia/Jakarta')->toDateString()) }}"
                            required
                            @error('tanggal_mulai') aria-invalid="true" aria-describedby="tanggal_mulai-error" @enderror
                            class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('tanggal_mulai') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                        >
                        @error('tanggal_mulai')
                            <p id="tanggal_mulai-error" class="mt-1 text-xs font-medium text-ttdk-error-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-show="!isKoreksi">
                        <label for="tanggal_selesai" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Tanggal Selesai <span class="text-ttdk-error-700" aria-hidden="true">*</span><span class="sr-only"> (wajib diisi)</span>
                        </label>
                        <input
                            type="date"
                            id="tanggal_selesai"
                            name="tanggal_selesai"
                            value="{{ old('tanggal_selesai', now('Asia/Jakarta')->toDateString()) }}"
                            :required="!isKoreksi"
                            @error('tanggal_selesai') aria-invalid="true" aria-describedby="tanggal_selesai-error" @enderror
                            class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('tanggal_selesai') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                        >
                        @error('tanggal_selesai')
                            <p id="tanggal_selesai-error" class="mt-1 text-xs font-medium text-ttdk-error-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-show="isKoreksi" x-cloak>
                        <label for="jam_koreksi" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Jam Koreksi (WIB) <span class="text-ttdk-error-700" aria-hidden="true">*</span><span class="sr-only"> (wajib diisi)</span>
                        </label>
                        <input
                            type="time"
                            id="jam_koreksi"
                            name="jam_koreksi"
                            value="{{ old('jam_koreksi') }}"
                            :required="isKoreksi"
                            @error('jam_koreksi') aria-invalid="true" aria-describedby="jam_koreksi-error" @enderror
                            class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jam_koreksi') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                        >
                        @error('jam_koreksi')
                            <p id="jam_koreksi-error" class="mt-1 text-xs font-medium text-ttdk-error-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="alasan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                        Alasan / Keterangan <span class="text-ttdk-error-700" aria-hidden="true">*</span><span class="sr-only"> (wajib diisi)</span>
                    </label>
                    <textarea
                        id="alasan"
                        name="alasan"
                        rows="3"
                        required
                        @error('alasan') aria-invalid="true" aria-describedby="alasan-error" @enderror
                        placeholder="Contoh: Kegiatan Posyandu / Surat Tugas / Lupa klik presensi keluar..."
                        class="w-full px-3 py-2.5 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('alasan') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                    >{{ old('alasan') }}</textarea>
                    @error('alasan')
                        <p id="alasan-error" class="mt-1 text-xs font-medium text-ttdk-error-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="lampiran" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                        Lampiran Surat Tugas / Surat Sakit (Opsional, PDF/JPG/PNG maks 2 MB)
                    </label>
                    <input
                        type="file"
                        id="lampiran"
                        name="lampiran"
                        accept=".pdf,.jpg,.jpeg,.png"
                        @error('lampiran') aria-invalid="true" aria-describedby="lampiran-error" @enderror
                        class="block w-full min-h-11 text-sm text-ttdk-neutral-700 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-ttdk-brand-subtle file:text-ttdk-brand-700 hover:file:bg-ttdk-brand-100 border border-ttdk-neutral-200 rounded-xl p-1.5 bg-white"
                    >
                    @error('lampiran')
                        <p id="lampiran-error" class="mt-1 text-xs font-medium text-ttdk-error-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                    <a
                        href="{{ route("{$routePrefix}.pengajuan.index") }}"
                        class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200 transition-colors"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-paper-plane text-xs" aria-hidden="true"></i>
                        <span>Kirim Pengajuan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'pengajuan', 'placement' => 'bottom'])
@endsection
