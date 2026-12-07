@extends('layouts.app')

@section('title', 'Dashboard Absensi — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';

        $jamMasukFormatted = $absensiHariIni?->jam_masuk ? substr((string) $absensiHariIni->jam_masuk, 0, 5) : null;
        $jamKeluarFormatted = $absensiHariIni?->jam_keluar ? substr((string) $absensiHariIni->jam_keluar, 0, 5) : null;
        $durasiFormatted = $absensiHariIni?->durasiKerja();

        $sudahMasuk = $jamMasukFormatted !== null;
        $sudahKeluar = $jamKeluarFormatted !== null;
        $presensiLengkap = $sudahMasuk && $sudahKeluar;
        $isKeluarMode = $sudahMasuk && ! $sudahKeluar;
        $totalSteps = $isKeluarMode ? 4 : 3;
        $wajibSelfie = (bool) ($pengaturan->wajib_selfie ?? false);
        $lokasiTerakhir = $absensiHariIni?->lokasiKeluar?->nama_lokasi ?? $absensiHariIni?->lokasiMasuk?->nama_lokasi;
        $serverClockFormatted = now('Asia/Jakarta')->format('H:i');
    @endphp

    <div class="px-0 sm:px-2 lg:px-4 py-1 sm:py-4 pb-32 md:pb-6 space-y-3 sm:space-y-5">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 sm:gap-4">
            <div>
                <h1 class="text-lg sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Dashboard Absensi
                </h1>
                <p class="hidden sm:block text-xs sm:text-sm text-ttdk-neutral-600 mt-1">
                    Pencatatan kehadiran harian berbasis GPS Puskesmas Merdeka Bogor.
                </p>
            </div>
        </div>

        <div
            id="attendance-feedback"
            role="status"
            aria-live="polite"
            class="hidden items-start justify-between gap-3 px-4 py-3 rounded-xl border text-sm transition-all"
        >
            <div class="flex items-start gap-3 min-w-0">
                <i id="feedback-icon" class="fa-solid fa-circle-check mt-0.5 text-base shrink-0" aria-hidden="true"></i>
                <p id="feedback-message" class="font-medium break-words"></p>
            </div>
            <button
                type="button"
                onclick="document.getElementById('attendance-feedback').classList.add('hidden'); document.getElementById('attendance-feedback').classList.remove('flex');"
                class="min-w-11 min-h-11 -mr-2 -my-1.5 flex items-center justify-center text-current/60 hover:text-current rounded-lg cursor-pointer shrink-0"
                aria-label="Tutup notifikasi"
            >
                <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-6 items-start">

            <div class="lg:col-span-7 space-y-3 sm:space-y-5">
                <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-3.5 sm:p-5">
                    <div class="flex items-center justify-between gap-2.5 sm:gap-4">
                        <div class="flex items-center gap-2.5 sm:gap-4 min-w-0">
                            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-ttdk-brand-subtle border border-ttdk-brand-200 flex items-center justify-center text-ttdk-brand-700 font-bold text-sm sm:text-lg shrink-0">
                                {{ strtoupper(substr($pegawai?->nama ?? auth()->user()->name, 0, 1)) }}
                            </div>

                            <div class="min-w-0">
                                <p class="text-sm sm:text-base font-bold text-ttdk-black truncate">
                                    {{ $pegawai?->nama ?? auth()->user()->name }}
                                </p>
                                <p class="text-[11px] sm:text-xs text-ttdk-neutral-600 mt-0.5 truncate">
                                    {{ $pegawai?->jabatan?->nama_jabatan ?? (auth()->user()->role?->nama ?? 'Pengguna Sistem') }}
                                    @if ($pegawai?->unit)
                                        &bull; {{ $pegawai->unit->nama_unit }}
                                    @endif
                                </p>
                                @if ($pegawai?->nip)
                                    <p class="hidden sm:block text-[11px] font-mono text-ttdk-neutral-500 mt-0.5">
                                        NIP {{ $pegawai->nip }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div id="shift-badge-wrapper" class="shrink-0">
                            @if ($sudahMasuk && $sudahKeluar)
                                <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-2.5 sm:px-3 py-1 sm:py-1.5 text-[11px] sm:text-xs font-semibold text-(--ttdk-text-icon-status-success-strong)">
                                    <span class="w-2 h-2 rounded-full bg-ttdk-success-500" aria-hidden="true"></span>
                                    <span>Selesai</span>
                                </span>
                            @elseif ($sudahMasuk)
                                <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-2.5 sm:px-3 py-1 sm:py-1.5 text-[11px] sm:text-xs font-semibold text-ttdk-brand-700">
                                    <span class="w-2 h-2 rounded-full bg-ttdk-brand-600" aria-hidden="true"></span>
                                    <span>Bertugas</span>
                                </span>
                            @else
                                <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-2.5 sm:px-3 py-1 sm:py-1.5 text-[11px] sm:text-xs font-semibold text-ttdk-neutral-600">
                                    <span class="w-2 h-2 rounded-full bg-ttdk-neutral-400" aria-hidden="true"></span>
                                    <span>Belum</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="px-4 py-3.5 sm:px-6 sm:py-7 text-center bg-linear-to-b from-ttdk-brand-subtle/45 to-white border-b border-ttdk-neutral-100">
                        <div class="flex items-center justify-center gap-2 mb-1.5 sm:mb-2">
                            <p class="inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-semibold text-ttdk-brand-700">
                                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                <span>Lokasi Presensi</span>
                            </p>
                            <span class="hidden md:inline-flex items-center gap-1.5 rounded-full bg-ttdk-black/85 text-white px-2.5 py-0.5 text-[11px] font-semibold tabular-nums">
                                <i class="fa-regular fa-clock text-[10px]" aria-hidden="true"></i>
                                <span>waktu server : <span id="desktop-server-clock">{{ $serverClockFormatted }}</span> +7</span>
                            </span>
                        </div>

                        <h2
                            id="hero-location-name"
                            class="text-2xl sm:text-4xl md:text-5xl font-extrabold tracking-tight text-ttdk-black leading-tight break-words"
                        >
                            {{ $lokasiTerakhir ?? 'Lokasi Belum Diperiksa' }}
                        </h2>

                        <p id="hero-location-sub" class="text-xs sm:text-sm font-medium text-ttdk-neutral-600 mt-1 sm:mt-2">
                            {{ $lokasiTerakhir ? 'Lokasi presensi hari ini tercatat' : 'Klik Periksa Lokasi GPS untuk mendeteksi lokasi Anda' }}
                        </p>

                        <p id="current-date" class="text-[11px] sm:text-xs font-medium text-ttdk-neutral-500 mt-1">
                            {{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}
                        </p>

                        @if (isset($jadwalHariIni))
                            <div class="mt-2 sm:mt-3 inline-flex flex-wrap items-center justify-center gap-1.5 rounded-full border px-2.5 sm:px-3 py-1 text-[11px] sm:text-xs font-semibold {{ $jadwalHariIni['is_working_day'] ? 'border-ttdk-brand-200 bg-white text-ttdk-brand-700' : 'border-ttdk-neutral-200 bg-ttdk-neutral-100 text-ttdk-neutral-600' }}">
                                <i class="fa-solid fa-clock text-[10px] sm:text-[11px]" aria-hidden="true"></i>
                                @if ($jadwalHariIni['is_working_day'])
                                    <span>
                                        {{ substr((string) $jadwalHariIni['jam_masuk'], 0, 5) }} – {{ substr((string) $jadwalHariIni['jam_pulang'], 0, 5) }} WIB ({{ $jadwalHariIni['keterangan'] }})
                                    </span>
                                @else
                                    <span>{{ $jadwalHariIni['keterangan'] }}</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="p-3.5 sm:p-6 space-y-3 sm:space-y-5">
                        <div class="grid grid-cols-3 gap-2 sm:gap-3">
                            <div class="rounded-xl bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 p-2.5 sm:p-3.5 text-center min-w-0">
                                <div class="hidden sm:flex w-8 h-8 mx-auto rounded-lg bg-ttdk-brand-subtle text-ttdk-brand-700 items-center justify-center mb-2">
                                    <i class="fa-solid fa-right-to-bracket text-xs" aria-hidden="true"></i>
                                </div>
                                <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wide text-ttdk-neutral-500">
                                    Masuk
                                </p>
                                <p id="time-in" class="text-sm sm:text-lg font-bold text-ttdk-black mt-0.5 tabular-nums">
                                    {{ $jamMasukFormatted ?? '--:--' }}
                                </p>
                                <p id="loc-in" class="text-[10px] sm:text-[11px] text-ttdk-neutral-500 truncate mt-0.5">
                                    {{ $absensiHariIni?->lokasiMasuk?->nama_lokasi ?? 'Belum' }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 p-2.5 sm:p-3.5 text-center min-w-0">
                                <div class="hidden sm:flex w-8 h-8 mx-auto rounded-lg bg-ttdk-blue-100 text-ttdk-blue-700 items-center justify-center mb-2">
                                    <i class="fa-solid fa-right-from-bracket text-xs" aria-hidden="true"></i>
                                </div>
                                <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wide text-ttdk-neutral-500">
                                    Keluar
                                </p>
                                <p id="time-out" class="text-sm sm:text-lg font-bold text-ttdk-black mt-0.5 tabular-nums">
                                    {{ $jamKeluarFormatted ?? '--:--' }}
                                </p>
                                <p id="loc-out" class="text-[10px] sm:text-[11px] text-ttdk-neutral-500 truncate mt-0.5">
                                    {{ $absensiHariIni?->lokasiKeluar?->nama_lokasi ?? 'Belum' }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 p-2.5 sm:p-3.5 text-center min-w-0">
                                <div class="hidden sm:flex w-8 h-8 mx-auto rounded-lg bg-ttdk-success-100 text-(--ttdk-text-icon-status-success-strong) items-center justify-center mb-2">
                                    <i class="fa-regular fa-hourglass-half text-xs" aria-hidden="true"></i>
                                </div>
                                <p class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wide text-ttdk-neutral-500">
                                    Durasi
                                </p>
                                <p id="work-duration" class="text-sm sm:text-lg font-bold text-ttdk-black mt-0.5 tabular-nums">
                                    {{ $durasiFormatted ?? '--' }}
                                </p>
                                <p class="text-[10px] sm:text-[11px] text-ttdk-neutral-500 truncate mt-0.5">
                                    <span class="font-semibold text-ttdk-brand-700">{{ $absensiHariIni?->status ?? 'Hadir' }}</span>
                                </p>
                            </div>
                        </div>

                        @if ($presensiLengkap)
                            <div class="rounded-2xl border border-ttdk-success-500/30 bg-ttdk-success-100/60 p-4 sm:p-5 space-y-3">
                                <div class="flex items-start gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-ttdk-success-500 text-white flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-circle-check text-base" aria-hidden="true"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="text-sm sm:text-base font-bold text-ttdk-black">
                                            Presensi Hari Ini Lengkap
                                        </h3>
                                        <p class="text-xs text-ttdk-neutral-700 mt-0.5">
                                            Presensi masuk dan keluar Anda hari ini telah tercatat pada sistem.
                                        </p>
                                    </div>
                                </div>

                                @if ($absensiHariIni?->kegiatan_harian)
                                    <div class="rounded-xl bg-white border border-ttdk-neutral-200 p-3.5 space-y-1">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-ttdk-neutral-500 flex items-center gap-1.5">
                                            <i class="fa-solid fa-clipboard-check text-ttdk-brand-700" aria-hidden="true"></i>
                                            <span>Kinerja Harian (Kegiatan Hari Ini)</span>
                                        </p>
                                        <p class="text-xs sm:text-sm text-ttdk-neutral-800 whitespace-pre-line leading-relaxed">{{ $absensiHariIni->kegiatan_harian }}</p>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div id="presensi-wizard" class="rounded-2xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/40 p-3.5 sm:p-5 space-y-4">
                                {{-- Header Mode & Indikator Step --}}
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $isKeluarMode ? 'bg-ttdk-blue-100 text-ttdk-blue-700' : 'bg-ttdk-brand-subtle text-ttdk-brand-700' }}">
                                            <i class="fa-solid {{ $isKeluarMode ? 'fa-right-from-bracket' : 'fa-right-to-bracket' }}" aria-hidden="true"></i>
                                            <span>{{ $isKeluarMode ? 'Presensi Keluar' : 'Presensi Masuk' }}</span>
                                        </span>
                                        <span id="wizard-step-counter" class="text-[11px] font-semibold text-ttdk-neutral-500 tabular-nums">
                                            Langkah 1 dari {{ $totalSteps }}
                                        </span>
                                    </div>

                                    <nav aria-label="Tahapan Presensi" class="grid {{ $isKeluarMode ? 'grid-cols-4' : 'grid-cols-3' }} gap-1.5 sm:gap-2">
                                        @php
                                            $wizardSteps = $isKeluarMode
                                                ? [
                                                    1 => ['label' => 'Foto', 'icon' => 'fa-camera'],
                                                    2 => ['label' => 'Lokasi', 'icon' => 'fa-location-crosshairs'],
                                                    3 => ['label' => 'Kegiatan', 'icon' => 'fa-clipboard-list'],
                                                    4 => ['label' => 'Keluar', 'icon' => 'fa-right-from-bracket'],
                                                ]
                                                : [
                                                    1 => ['label' => 'Foto', 'icon' => 'fa-camera'],
                                                    2 => ['label' => 'Lokasi', 'icon' => 'fa-location-crosshairs'],
                                                    3 => ['label' => 'Masuk', 'icon' => 'fa-right-to-bracket'],
                                                ];
                                        @endphp
                                        @foreach ($wizardSteps as $stepNum => $stepMeta)
                                            <button
                                                type="button"
                                                data-step-indicator="{{ $stepNum }}"
                                                class="min-h-10 px-2 py-1.5 rounded-xl border text-[11px] font-semibold flex items-center justify-center gap-1.5 transition cursor-pointer {{ $stepNum === 1 ? 'bg-ttdk-brand-700 border-ttdk-brand-700 text-white' : 'bg-white border-ttdk-neutral-200 text-ttdk-neutral-500' }}"
                                            >
                                                <span class="w-4 h-4 rounded-full text-[10px] font-bold flex items-center justify-center bg-black/10 shrink-0">
                                                    {{ $stepNum }}
                                                </span>
                                                <span class="truncate">{{ $stepMeta['label'] }}</span>
                                            </button>
                                        @endforeach
                                    </nav>
                                </div>

                                {{-- STEP 1: FOTO SELFIE --}}
                                <div data-wizard-step="1" class="rounded-xl border border-ttdk-neutral-200 bg-white p-3.5 sm:p-4 space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-9 h-9 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-camera text-sm" aria-hidden="true"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <h3 class="text-xs sm:text-sm font-bold text-ttdk-black">
                                                    Langkah 1: Foto Selfie
                                                    @if ($wajibSelfie)
                                                        <span class="text-ttdk-error-600">*</span>
                                                    @endif
                                                </h3>
                                                <p class="text-[11px] text-ttdk-neutral-500">
                                                    {{ $wajibSelfie ? 'Ambil foto kamera langsung sebelum cek lokasi.' : 'Opsional — ambil foto selfie atau lewati ke cek lokasi.' }}
                                                </p>
                                            </div>
                                        </div>
                                        <span
                                            id="selfie-badge"
                                            class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full shrink-0 {{ $wajibSelfie ? 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600' }}"
                                        >
                                            {{ $wajibSelfie ? 'Wajib Foto' : 'Opsional' }}
                                        </span>
                                    </div>

                                    <div id="selfie-preview-wrapper" class="hidden relative overflow-hidden rounded-xl border border-ttdk-neutral-200 bg-ttdk-black aspect-video max-h-60 mx-auto">
                                        <video id="selfie-video" autoplay playsinline muted class="w-full h-full object-cover hidden"></video>
                                        <img id="selfie-snapshot" alt="Pratinjau foto selfie presensi" class="w-full h-full object-cover hidden">
                                        <canvas id="selfie-canvas" class="hidden"></canvas>
                                    </div>

                                    <p id="selfie-error" class="hidden text-xs text-ttdk-error-600 font-medium"></p>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            id="btn-start-camera"
                                            class="min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs sm:text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 transition cursor-pointer"
                                        >
                                            <i class="fa-solid fa-video text-ttdk-brand-600" aria-hidden="true"></i>
                                            <span>Buka Kamera</span>
                                        </button>

                                        <button
                                            type="button"
                                            id="btn-capture-selfie"
                                            class="hidden min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-ttdk-brand-700 text-white text-xs sm:text-sm font-semibold hover:bg-ttdk-brand-800 transition cursor-pointer"
                                        >
                                            <i class="fa-solid fa-camera-retro" aria-hidden="true"></i>
                                            <span>Ambil Foto</span>
                                        </button>

                                        <button
                                            type="button"
                                            id="btn-retake-selfie"
                                            class="hidden min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs sm:text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition cursor-pointer"
                                        >
                                            <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                                            <span>Ulangi Foto</span>
                                        </button>
                                    </div>

                                    <div class="pt-2 border-t border-ttdk-neutral-100 flex justify-end">
                                        <button
                                            type="button"
                                            id="btn-step1-next"
                                            @disabled($wajibSelfie)
                                            class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-xs sm:text-sm font-semibold transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                        >
                                            <span id="label-step1-next">{{ $wajibSelfie ? 'Lanjut ke Cek Lokasi' : 'Lewati & Lanjut Cek Lokasi' }}</span>
                                            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                {{-- STEP 2: CEK LOKASI GPS --}}
                                <div data-wizard-step="2" class="hidden rounded-xl border border-ttdk-neutral-200 bg-white p-3.5 sm:p-4 space-y-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-9 h-9 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                                            <i class="fa-solid fa-location-crosshairs text-sm" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <h3 class="text-xs sm:text-sm font-bold text-ttdk-black">
                                                Langkah 2: Cek Lokasi GPS
                                            </h3>
                                            <p class="text-[11px] text-ttdk-neutral-500">
                                                Verifikasi posisi perangkat Anda berada di radius layanan Puskesmas.
                                            </p>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        id="btn-check-location"
                                        class="w-full min-h-12 flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-ttdk-brand-600 bg-white text-ttdk-brand-700 hover:bg-ttdk-brand-subtle active:scale-[0.99] font-semibold text-sm transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                                    >
                                        <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                                        <span>Cek Lokasi GPS Sekarang</span>
                                    </button>

                                    <div id="wizard-gps-banner" class="hidden rounded-xl border p-3 text-xs">
                                        <p id="wizard-gps-title" class="font-bold"></p>
                                        <p id="wizard-gps-desc" class="mt-0.5"></p>
                                    </div>

                                    <div class="pt-2 border-t border-ttdk-neutral-100 flex items-center justify-between gap-2">
                                        <button
                                            type="button"
                                            id="btn-step2-prev"
                                            class="min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-xs sm:text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition cursor-pointer"
                                        >
                                            <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                                            <span>Kembali</span>
                                        </button>

                                        <button
                                            type="button"
                                            id="btn-step2-next"
                                            disabled
                                            class="min-h-11 flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-xs sm:text-sm font-semibold transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                        >
                                            <span>{{ $isKeluarMode ? 'Lanjut Isi Kegiatan' : 'Lanjut Konfirmasi' }}</span>
                                            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                {{-- STEP 3 (KHUSUS KELUAR): FORM KEGIATAN HARI INI --}}
                                @if ($isKeluarMode)
                                    <div data-wizard-step="3" class="hidden rounded-xl border border-ttdk-neutral-200 bg-white p-3.5 sm:p-4 space-y-3">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-9 h-9 rounded-xl bg-ttdk-blue-100 text-ttdk-blue-700 flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-clipboard-list text-sm" aria-hidden="true"></i>
                                            </div>
                                            <div>
                                                <h3 class="text-xs sm:text-sm font-bold text-ttdk-black">
                                                    Langkah 3: Kinerja Harian (Kegiatan Hari Ini) <span class="text-ttdk-error-600">*</span>
                                                </h3>
                                                <p class="text-[11px] text-ttdk-neutral-500">
                                                    Tuliskan ringkasan kegiatan atau pelayanan yang Anda kerjakan hari ini sebelum presensi keluar.
                                                </p>
                                            </div>
                                        </div>

                                        <div>
                                            <label for="input-kegiatan-harian" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                                Kegiatan Hari Ini <span class="text-ttdk-error-500">*</span>
                                            </label>
                                            <textarea
                                                id="input-kegiatan-harian"
                                                name="kegiatan_harian"
                                                rows="4"
                                                minlength="10"
                                                maxlength="2000"
                                                required
                                                placeholder="Contoh: Pelayanan pasien poli umum, entry data kunjungan e-Puskesmas, dan konseling gizi balita."
                                                class="w-full px-3.5 py-2.5 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-400 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                                            ></textarea>
                                            <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px]">
                                                <span id="kegiatan-hint" class="font-medium text-ttdk-neutral-500">
                                                    Minimal 10 karakter
                                                </span>
                                                <span id="kegiatan-char-count" class="font-mono text-ttdk-neutral-500 tabular-nums">
                                                    0 / 2000
                                                </span>
                                            </div>
                                        </div>

                                        <div class="pt-2 border-t border-ttdk-neutral-100 flex items-center justify-between gap-2">
                                            <button
                                                type="button"
                                                id="btn-step3-keluar-prev"
                                                class="min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-xs sm:text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition cursor-pointer"
                                            >
                                                <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                                                <span>Kembali</span>
                                            </button>

                                            <button
                                                type="button"
                                                id="btn-step3-keluar-next"
                                                disabled
                                                class="min-h-11 flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-xs sm:text-sm font-semibold transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                            >
                                                <span>Lanjut Konfirmasi</span>
                                                <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endif

                                {{-- STEP TERAKHIR: KONFIRMASI & SUBMIT --}}
                                <div data-wizard-step="{{ $totalSteps }}" class="hidden rounded-xl border border-ttdk-neutral-200 bg-white p-3.5 sm:p-4 space-y-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-9 h-9 rounded-xl {{ $isKeluarMode ? 'bg-ttdk-neutral-800 text-white' : 'bg-ttdk-brand-700 text-white' }} flex items-center justify-center shrink-0">
                                            <i class="fa-solid {{ $isKeluarMode ? 'fa-right-from-bracket' : 'fa-right-to-bracket' }} text-sm" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <h3 class="text-xs sm:text-sm font-bold text-ttdk-black">
                                                Langkah {{ $totalSteps }}: Konfirmasi &amp; {{ $isKeluarMode ? 'Presensi Keluar' : 'Presensi Masuk' }}
                                            </h3>
                                            <p class="text-[11px] text-ttdk-neutral-500">
                                                Periksa kembali data sebelum mencatat kehadiran Anda.
                                            </p>
                                        </div>
                                    </div>

                                    <div class="rounded-xl border border-ttdk-neutral-100 bg-ttdk-neutral-50/80 p-3 space-y-2.5 text-xs">
                                        <div class="flex items-center gap-3">
                                            <img id="confirm-selfie-thumb" alt="Pratinjau foto presensi" class="hidden w-12 h-12 rounded-lg object-cover border border-ttdk-neutral-200 shrink-0">
                                            <div class="min-w-0 flex-1">
                                                <p class="text-[11px] font-semibold text-ttdk-neutral-500">Foto Selfie</p>
                                                <p id="confirm-selfie-text" class="font-semibold text-ttdk-black truncate">Tanpa foto (opsional)</p>
                                            </div>
                                        </div>

                                        <div class="border-t border-ttdk-neutral-200/70 pt-2">
                                            <p class="text-[11px] font-semibold text-ttdk-neutral-500">Lokasi Terverifikasi</p>
                                            <p id="confirm-lokasi-text" class="font-semibold text-ttdk-brand-700">--</p>
                                        </div>

                                        @if ($isKeluarMode)
                                            <div class="border-t border-ttdk-neutral-200/70 pt-2">
                                                <p class="text-[11px] font-semibold text-ttdk-neutral-500">Kegiatan Hari Ini</p>
                                                <p id="confirm-kegiatan-text" class="text-ttdk-black whitespace-pre-line break-words mt-0.5">--</p>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="pt-1 flex items-center justify-between gap-2">
                                        <button
                                            type="button"
                                            id="btn-confirm-prev"
                                            class="min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-ttdk-neutral-200 bg-white text-xs sm:text-sm font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition cursor-pointer"
                                        >
                                            <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                                            <span>Kembali</span>
                                        </button>

                                        @if (! $isKeluarMode)
                                            <button
                                                type="button"
                                                id="btn-presensi-masuk"
                                                disabled
                                                class="min-h-12 flex-1 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 active:scale-[0.99] text-white font-semibold text-xs sm:text-sm transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                            >
                                                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                                                <span id="label-masuk">Presensi Masuk</span>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                id="btn-presensi-keluar"
                                                disabled
                                                class="min-h-12 flex-1 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-ttdk-neutral-800 hover:bg-ttdk-neutral-900 active:scale-[0.99] text-white font-semibold text-xs sm:text-sm transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                            >
                                                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                                <span id="label-keluar">Presensi Keluar</span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 space-y-3 sm:space-y-5">
                <div
                    x-data="{ gpsDetailOpen: false }"
                    class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden"
                >
                    <div class="flex items-center justify-between gap-2 px-4 sm:px-5 py-3 sm:py-4 bg-ttdk-neutral-50/70 border-b border-ttdk-neutral-100">
                        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-location-dot text-xs sm:text-sm" aria-hidden="true"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-ttdk-black truncate">
                                    Verifikasi Lokasi GPS
                                </h3>
                                <p class="hidden sm:block text-xs text-ttdk-neutral-500 truncate">
                                    Koordinat perangkat &amp; titik layanan terdekat
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <span
                                id="location-badge"
                                class="text-[11px] sm:text-xs font-semibold px-2.5 py-1 rounded-full bg-ttdk-neutral-100 text-ttdk-neutral-600"
                            >
                                Belum dicek
                            </span>
                            <button
                                type="button"
                                @click="gpsDetailOpen = !gpsDetailOpen"
                                :aria-expanded="gpsDetailOpen"
                                aria-label="Detail koordinat GPS"
                                class="lg:hidden min-w-9 min-h-9 rounded-lg flex items-center justify-center text-ttdk-neutral-500 hover:bg-ttdk-neutral-200/70 cursor-pointer"
                            >
                                <i class="fa-solid fa-chevron-down text-xs transition-transform" :class="gpsDetailOpen && 'rotate-180'" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="p-3.5 sm:p-5 space-y-3 sm:space-y-4">
                        <div
                            id="gps-status"
                            class="flex items-start gap-2.5 sm:gap-3 p-3 sm:p-3.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100"
                        >
                            <i id="gps-icon" class="fa-solid fa-satellite-dish text-ttdk-neutral-500 mt-0.5 shrink-0" aria-hidden="true"></i>
                            <div class="min-w-0">
                                <p id="gps-title" class="text-xs sm:text-sm font-semibold text-ttdk-black">
                                    Lokasi belum diperiksa
                                </p>
                                <p id="gps-description" class="text-[11px] sm:text-xs text-ttdk-neutral-600 mt-0.5 sm:mt-1 leading-relaxed">
                                    Izinkan akses lokasi pada browser Anda lalu klik Periksa Lokasi GPS.
                                </p>
                            </div>
                        </div>

                        <div x-show="gpsDetailOpen" x-transition class="lg:block! space-y-3">
                            <div class="grid grid-cols-2 gap-2 sm:gap-3">
                                <div class="bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 rounded-xl p-2.5 sm:p-3">
                                    <p class="text-[11px] font-medium text-ttdk-neutral-500">Latitude</p>
                                    <p id="latitude" class="text-xs font-bold font-mono text-ttdk-black mt-0.5 break-all">--</p>
                                </div>
                                <div class="bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 rounded-xl p-2.5 sm:p-3">
                                    <p class="text-[11px] font-medium text-ttdk-neutral-500">Longitude</p>
                                    <p id="longitude" class="text-xs font-bold font-mono text-ttdk-black mt-0.5 break-all">--</p>
                                </div>
                                <div class="bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 rounded-xl p-2.5 sm:p-3">
                                    <p class="text-[11px] font-medium text-ttdk-neutral-500">Akurasi</p>
                                    <p id="gps-accuracy" class="text-xs font-bold text-ttdk-black mt-0.5">--</p>
                                </div>
                                <div class="bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 rounded-xl p-2.5 sm:p-3">
                                    <p class="text-[11px] font-medium text-ttdk-neutral-500">Jarak Terdekat</p>
                                    <p id="gps-distance" class="text-xs font-bold text-ttdk-black mt-0.5">Belum divalidasi</p>
                                </div>
                            </div>

                            @if ($daftarLokasi->isNotEmpty())
                                <div class="pt-2 border-t border-ttdk-neutral-100">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-ttdk-neutral-500 mb-2">
                                        Titik Layanan PKM Merdeka ({{ $daftarLokasi->count() }})
                                    </p>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($daftarLokasi as $lok)
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-ttdk-neutral-50 border border-ttdk-neutral-100 px-2.5 py-1 text-xs font-medium text-ttdk-neutral-700">
                                                <i class="fa-solid fa-map-pin text-[10px] text-ttdk-brand-600" aria-hidden="true"></i>
                                                {{ $lok->nama_lokasi }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="flex items-center justify-between px-4 sm:px-5 py-2.5 sm:py-4 bg-ttdk-neutral-50/70 border-b border-ttdk-neutral-100">
                        <h3 class="text-sm font-bold text-ttdk-black">
                            Riwayat 5 Hari Terakhir
                        </h3>
                        <a
                            href="{{ route("{$routePrefix}.index") }}"
                            class="min-h-10 inline-flex items-center px-2 -mr-2 text-xs font-semibold text-ttdk-brand-700 hover:underline"
                        >
                            Lihat semua
                        </a>
                    </div>

                    <div class="divide-y divide-ttdk-neutral-100">
                        @forelse ($riwayatTerbaru as $riwayat)
                            <div class="px-4 sm:px-5 py-2.5 sm:py-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-ttdk-black">
                                        {{ $riwayat->tanggal->locale('id')->translatedFormat('d M Y') }}
                                    </p>
                                    <p class="text-[11px] text-ttdk-neutral-500 truncate mt-0.5">
                                        {{ $riwayat->lokasiMasuk?->nama_lokasi ?? 'Lokasi Fleksibel' }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2 shrink-0 text-right">
                                    <div class="text-xs tabular-nums">
                                        <span class="font-semibold text-ttdk-brand-700">{{ $riwayat->jam_masuk ? substr((string) $riwayat->jam_masuk, 0, 5) : '--:--' }}</span>
                                        <span class="text-ttdk-neutral-400 mx-0.5">–</span>
                                        <span class="font-semibold text-ttdk-neutral-800">{{ $riwayat->jam_keluar ? substr((string) $riwayat->jam_keluar, 0, 5) : '--:--' }}</span>
                                    </div>
                                    <span class="inline-flex items-center rounded-full bg-ttdk-brand-subtle px-2 py-0.5 text-[11px] font-semibold text-ttdk-brand-700">
                                        {{ $riwayat->status }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="px-5 py-6 text-center">
                                <p class="text-xs text-ttdk-neutral-500">
                                    Belum ada riwayat kehadiran tercatat.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- Floating Server Time Pill (Mobile / Android) --}}
    <div
        aria-live="polite"
        class="md:hidden fixed bottom-20 left-1/2 -translate-x-1/2 z-20 pointer-events-none pb-[env(safe-area-inset-bottom)]"
    >
        <div class="inline-flex items-center gap-2 rounded-full bg-ttdk-black/90 text-white backdrop-blur-md shadow-lg border border-white/10 px-3.5 py-1.5 text-xs font-semibold tabular-nums whitespace-nowrap">
            <span class="w-1.5 h-1.5 rounded-full bg-ttdk-success-500" aria-hidden="true"></span>
            <span>waktu server : <span id="floating-server-clock">{{ $serverClockFormatted }}</span> +7</span>
        </div>
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'dashboard', 'placement' => 'bottom'])
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const endpoints = {
        checkLocation: @js(route("{$routePrefix}.cek-lokasi")),
        masuk: @js(route("{$routePrefix}.masuk")),
        keluar: @js(route("{$routePrefix}.keluar")),
        csrfToken: @js(csrf_token()),
    };

    const DEVICE_STORAGE_KEY = 'pkm_absensi_device_id';
    function getOrCreateDeviceId() {
        try {
            let id = localStorage.getItem(DEVICE_STORAGE_KEY);
            if (!id) {
                id = (window.crypto && typeof window.crypto.randomUUID === 'function')
                    ? window.crypto.randomUUID()
                    : `dev-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
                localStorage.setItem(DEVICE_STORAGE_KEY, id);
            }
            return id;
        } catch (e) {
            return `fallback-${navigator.userAgent.length}`;
        }
    }

    let state = {
        sudahMasuk: @js($sudahMasuk),
        sudahKeluar: @js($sudahKeluar),
        isKeluarMode: @js($isKeluarMode),
        totalSteps: @js($totalSteps),
        currentStep: 1,
        wajibSelfie: @js($wajibSelfie),
        locationValid: false,
        currentLocation: null,
        currentLokasiName: null,
        currentJarak: null,
        selfieDataUrl: null,
        cameraStream: null,
        kegiatanHarian: '',
        deviceId: getOrCreateDeviceId(),
        loading: false,
    };

    // 1. Realtime Server WIB Clock
    const serverNowMs = @js(now('Asia/Jakarta')->timestamp * 1000);
    const serverOffsetMs = serverNowMs - Date.now();
    const floatingClockEl = document.getElementById('floating-server-clock');
    const desktopClockEl = document.getElementById('desktop-server-clock');
    const dateEl = document.getElementById('current-date');

    function updateClock() {
        const now = new Date(Date.now() + serverOffsetMs);
        const formattedTime = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            hour12: false,
        }).format(now).replaceAll('.', ':');

        if (floatingClockEl) {
            floatingClockEl.textContent = formattedTime;
        }
        if (desktopClockEl) {
            desktopClockEl.textContent = formattedTime;
        }
        if (dateEl) {
            dateEl.textContent = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            }).format(now);
        }
    }

    updateClock();
    setInterval(updateClock, 1000);

    const wizardRoot = document.getElementById('presensi-wizard');
    if (!wizardRoot) {
        return;
    }

    // 2. DOM References & Helpers
    const stepPanels = wizardRoot.querySelectorAll('[data-wizard-step]');
    const stepIndicators = wizardRoot.querySelectorAll('[data-step-indicator]');
    const wizardStepCounter = document.getElementById('wizard-step-counter');

    const btnStep1Next = document.getElementById('btn-step1-next');
    const labelStep1Next = document.getElementById('label-step1-next');
    const btnCheckLocation = document.getElementById('btn-check-location');
    const btnStep2Prev = document.getElementById('btn-step2-prev');
    const btnStep2Next = document.getElementById('btn-step2-next');
    const wizardGpsBanner = document.getElementById('wizard-gps-banner');
    const wizardGpsTitle = document.getElementById('wizard-gps-title');
    const wizardGpsDesc = document.getElementById('wizard-gps-desc');

    const inputKegiatanHarian = document.getElementById('input-kegiatan-harian');
    const kegiatanHint = document.getElementById('kegiatan-hint');
    const kegiatanCharCount = document.getElementById('kegiatan-char-count');
    const btnStep3KeluarPrev = document.getElementById('btn-step3-keluar-prev');
    const btnStep3KeluarNext = document.getElementById('btn-step3-keluar-next');

    const confirmSelfieThumb = document.getElementById('confirm-selfie-thumb');
    const confirmSelfieText = document.getElementById('confirm-selfie-text');
    const confirmLokasiText = document.getElementById('confirm-lokasi-text');
    const confirmKegiatanText = document.getElementById('confirm-kegiatan-text');
    const btnConfirmPrev = document.getElementById('btn-confirm-prev');

    const btnMasuk = document.getElementById('btn-presensi-masuk');
    const btnKeluar = document.getElementById('btn-presensi-keluar');

    const gpsStatus = document.getElementById('gps-status');
    const gpsTitle = document.getElementById('gps-title');
    const gpsDescription = document.getElementById('gps-description');
    const gpsIcon = document.getElementById('gps-icon');
    const locationBadge = document.getElementById('location-badge');
    const heroLocationName = document.getElementById('hero-location-name');
    const heroLocationSub = document.getElementById('hero-location-sub');

    const latitudeEl = document.getElementById('latitude');
    const longitudeEl = document.getElementById('longitude');
    const accuracyEl = document.getElementById('gps-accuracy');
    const distanceEl = document.getElementById('gps-distance');

    const feedbackBox = document.getElementById('attendance-feedback');
    const feedbackIcon = document.getElementById('feedback-icon');
    const feedbackMessage = document.getElementById('feedback-message');
    const shiftStatusBadge = document.getElementById('shift-status-badge');

    const selfieBadge = document.getElementById('selfie-badge');
    const selfiePreviewWrapper = document.getElementById('selfie-preview-wrapper');
    const selfieVideo = document.getElementById('selfie-video');
    const selfieSnapshot = document.getElementById('selfie-snapshot');
    const selfieCanvas = document.getElementById('selfie-canvas');
    const selfieError = document.getElementById('selfie-error');
    const btnStartCamera = document.getElementById('btn-start-camera');
    const btnCaptureSelfie = document.getElementById('btn-capture-selfie');
    const btnRetakeSelfie = document.getElementById('btn-retake-selfie');

    function isSelfieReady() {
        return !state.wajibSelfie || Boolean(state.selfieDataUrl);
    }

    function isKegiatanReady() {
        return !state.isKeluarMode || state.kegiatanHarian.trim().length >= 10;
    }

    function getMaxReachableStep() {
        if (!isSelfieReady()) {
            return 1;
        }
        if (!state.locationValid) {
            return 2;
        }
        if (state.isKeluarMode && !isKegiatanReady()) {
            return 3;
        }

        return state.totalSteps;
    }

    function refreshConfirmationSummary() {
        if (state.selfieDataUrl) {
            confirmSelfieThumb.src = state.selfieDataUrl;
            confirmSelfieThumb.classList.remove('hidden');
            confirmSelfieText.textContent = 'Foto selfie terlampir';
        } else {
            confirmSelfieThumb.classList.add('hidden');
            confirmSelfieText.textContent = 'Tanpa foto (opsional)';
        }

        if (state.currentLokasiName) {
            confirmLokasiText.textContent = state.currentJarak !== null && state.currentJarak !== undefined
                ? `${state.currentLokasiName} (${state.currentJarak.toLocaleString('id-ID')} m)`
                : state.currentLokasiName;
        } else {
            confirmLokasiText.textContent = '--';
        }

        if (confirmKegiatanText) {
            confirmKegiatanText.textContent = state.kegiatanHarian.trim() || '--';
        }
    }

    function goToStep(targetStep) {
        const clamped = Math.max(1, Math.min(state.totalSteps, targetStep));
        if (clamped !== 1) {
            stopCameraStream();
        }
        state.currentStep = clamped;

        stepPanels.forEach((panel) => {
            const panelStep = Number(panel.getAttribute('data-wizard-step'));
            panel.classList.toggle('hidden', panelStep !== clamped);
        });

        stepIndicators.forEach((btn) => {
            const indicatorStep = Number(btn.getAttribute('data-step-indicator'));
            if (indicatorStep === clamped) {
                btn.className = 'min-h-10 px-2 py-1.5 rounded-xl border text-[11px] font-semibold flex items-center justify-center gap-1.5 transition cursor-pointer bg-ttdk-brand-700 border-ttdk-brand-700 text-white';
            } else if (indicatorStep < clamped) {
                btn.className = 'min-h-10 px-2 py-1.5 rounded-xl border text-[11px] font-semibold flex items-center justify-center gap-1.5 transition cursor-pointer bg-ttdk-brand-subtle border-ttdk-brand-200 text-ttdk-brand-700';
            } else {
                btn.className = 'min-h-10 px-2 py-1.5 rounded-xl border text-[11px] font-semibold flex items-center justify-center gap-1.5 transition cursor-pointer bg-white border-ttdk-neutral-200 text-ttdk-neutral-500';
            }
        });

        if (wizardStepCounter) {
            wizardStepCounter.textContent = `Langkah ${clamped} dari ${state.totalSteps}`;
        }

        if (clamped === state.totalSteps) {
            refreshConfirmationSummary();
        }

        syncButtons();
    }

    function stopCameraStream() {
        if (state.cameraStream) {
            state.cameraStream.getTracks().forEach((track) => track.stop());
            state.cameraStream = null;
        }
    }

    function setSelfieError(message) {
        if (!message) {
            selfieError.textContent = '';
            selfieError.classList.add('hidden');
            return;
        }
        selfieError.textContent = message;
        selfieError.classList.remove('hidden');
    }

    async function startCamera() {
        setSelfieError(null);

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setSelfieError('Browser tidak mendukung akses kamera langsung (atau halaman belum menggunakan HTTPS).');
            return;
        }

        try {
            stopCameraStream();
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 720 } },
                audio: false,
            });
            state.cameraStream = stream;
            state.selfieDataUrl = null;
            selfieVideo.srcObject = stream;
            selfiePreviewWrapper.classList.remove('hidden');
            selfieVideo.classList.remove('hidden');
            selfieSnapshot.classList.add('hidden');
            btnStartCamera.classList.add('hidden');
            btnCaptureSelfie.classList.remove('hidden');
            btnRetakeSelfie.classList.add('hidden');
            syncButtons();
        } catch (err) {
            setSelfieError('Izin kamera ditolak atau kamera tidak ditemukan pada perangkat Anda.');
        }
    }

    function captureSelfie() {
        if (!state.cameraStream || !selfieVideo.videoWidth) {
            setSelfieError('Kamera belum siap. Tunggu beberapa saat lalu coba lagi.');
            return;
        }

        const maxDim = 720;
        const vw = selfieVideo.videoWidth;
        const vh = selfieVideo.videoHeight;
        const scale = Math.min(1, maxDim / Math.max(vw, vh));
        const cw = Math.round(vw * scale);
        const ch = Math.round(vh * scale);

        selfieCanvas.width = cw;
        selfieCanvas.height = ch;

        const ctx = selfieCanvas.getContext('2d');
        ctx.drawImage(selfieVideo, 0, 0, cw, ch);

        // Watermark WIB & lokasi
        const wibNow = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        }).format(new Date()).replaceAll('.', ':');
        const locLabel = state.currentLokasiName || 'PKM Merdeka Bogor';

        ctx.fillStyle = 'rgba(0, 0, 0, 0.55)';
        ctx.fillRect(0, ch - 36, cw, 36);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 12px sans-serif';
        ctx.fillText(`${wibNow} WIB • ${locLabel}`, 10, ch - 14);

        const dataUrl = selfieCanvas.toDataURL('image/jpeg', 0.75);
        state.selfieDataUrl = dataUrl;

        stopCameraStream();
        selfieVideo.classList.add('hidden');
        selfieSnapshot.src = dataUrl;
        selfieSnapshot.classList.remove('hidden');
        btnCaptureSelfie.classList.add('hidden');
        btnRetakeSelfie.classList.remove('hidden');

        selfieBadge.className = 'text-[11px] font-semibold px-2.5 py-0.5 rounded-full shrink-0 bg-ttdk-brand-subtle text-ttdk-brand-700';
        selfieBadge.textContent = 'Foto Siap';
        syncButtons();
    }

    function resetSelfieState() {
        stopCameraStream();
        state.selfieDataUrl = null;
        selfiePreviewWrapper.classList.add('hidden');
        selfieVideo.classList.add('hidden');
        selfieSnapshot.classList.add('hidden');
        btnStartCamera.classList.remove('hidden');
        btnCaptureSelfie.classList.add('hidden');
        btnRetakeSelfie.classList.add('hidden');
        selfieBadge.className = `text-[11px] font-semibold px-2.5 py-0.5 rounded-full shrink-0 ${
            state.wajibSelfie
                ? 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)'
                : 'bg-ttdk-neutral-100 text-ttdk-neutral-600'
        }`;
        selfieBadge.textContent = state.wajibSelfie ? 'Wajib Foto' : 'Opsional';
    }

    function showFeedback(type, message) {
        const isSuccess = type === 'success';
        feedbackBox.className = `flex items-start justify-between gap-3 px-4 py-3.5 rounded-xl border text-sm transition-all ${
            isSuccess
                ? 'bg-ttdk-success-100 border-ttdk-success-500/30 text-ttdk-black'
                : 'bg-ttdk-error-100 border-ttdk-error-500/30 text-ttdk-error-700'
        }`;
        feedbackIcon.className = `fa-solid ${
            isSuccess ? 'fa-circle-check text-ttdk-success-500' : 'fa-circle-exclamation text-ttdk-error-500'
        } mt-0.5 text-base shrink-0`;
        feedbackMessage.textContent = message;
        feedbackBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function syncButtons() {
        const completed = state.sudahMasuk && state.sudahKeluar;
        const selfieReady = isSelfieReady();
        const kegiatanReady = isKegiatanReady();

        btnStartCamera.disabled = state.loading || completed;
        btnStep1Next.disabled = state.loading || !selfieReady;
        if (labelStep1Next) {
            labelStep1Next.textContent = (state.wajibSelfie || state.selfieDataUrl)
                ? 'Lanjut ke Cek Lokasi'
                : 'Lewati & Lanjut Cek Lokasi';
        }

        btnCheckLocation.disabled = state.loading || completed;
        btnStep2Next.disabled = state.loading || !state.locationValid;

        if (btnStep3KeluarNext) {
            btnStep3KeluarNext.disabled = state.loading || !kegiatanReady;
        }

        if (btnMasuk) {
            btnMasuk.disabled = state.loading || !state.locationValid || !selfieReady || state.sudahMasuk;
        }
        if (btnKeluar) {
            btnKeluar.disabled = state.loading || !state.locationValid || !selfieReady || !kegiatanReady || !state.sudahMasuk || state.sudahKeluar;
        }
    }

    function setLocationStatus(type, title, description) {
        const themes = {
            loading: {
                badge: 'bg-ttdk-blue-100 text-ttdk-blue-700',
                badgeText: 'Memeriksa...',
                box: 'bg-ttdk-blue-100/50 border-ttdk-blue-200',
                banner: 'bg-ttdk-blue-100/50 border-ttdk-blue-200 text-ttdk-blue-800',
                icon: 'fa-spinner fa-spin text-ttdk-blue-600',
            },
            success: {
                badge: 'bg-ttdk-brand-subtle text-ttdk-brand-700',
                badgeText: 'Terverifikasi',
                box: 'bg-ttdk-brand-subtle/45 border-ttdk-brand-200',
                banner: 'bg-ttdk-brand-subtle/50 border-ttdk-brand-200 text-ttdk-brand-800',
                icon: 'fa-circle-check text-ttdk-brand-600',
            },
            error: {
                badge: 'bg-ttdk-error-100 text-ttdk-error-700',
                badgeText: 'Gagal',
                box: 'bg-ttdk-error-100/50 border-ttdk-error-500/30',
                banner: 'bg-ttdk-error-100/60 border-ttdk-error-500/30 text-ttdk-error-700',
                icon: 'fa-circle-xmark text-ttdk-error-500',
            },
            idle: {
                badge: 'bg-ttdk-neutral-100 text-ttdk-neutral-600',
                badgeText: 'Belum dicek',
                box: 'bg-ttdk-neutral-50 border-ttdk-neutral-100',
                banner: 'hidden',
                icon: 'fa-satellite-dish text-ttdk-neutral-500',
            },
        };

        const theme = themes[type] || themes.idle;
        gpsTitle.textContent = title;
        gpsDescription.textContent = description;
        gpsStatus.className = `flex items-start gap-3 p-3.5 rounded-xl border ${theme.box}`;
        gpsIcon.className = `fa-solid ${theme.icon} mt-0.5 shrink-0`;
        locationBadge.className = `text-xs font-semibold px-2.5 py-1 rounded-full shrink-0 ${theme.badge}`;
        locationBadge.textContent = theme.badgeText;

        if (wizardGpsBanner) {
            if (type === 'idle') {
                wizardGpsBanner.className = 'hidden rounded-xl border p-3 text-xs';
            } else {
                wizardGpsBanner.className = `rounded-xl border p-3 text-xs ${theme.banner}`;
                wizardGpsTitle.textContent = title;
                wizardGpsDesc.textContent = description;
            }
        }
    }

    function getBrowserPosition() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Browser Anda tidak mendukung fitur geolokasi GPS.'));
                return;
            }

            navigator.geolocation.getCurrentPosition(
                resolve,
                (geoError) => {
                    const messages = {
                        1: 'Izin akses lokasi ditolak pada browser. Aktifkan izin lokasi lalu coba kembali.',
                        2: 'Informasi lokasi tidak tersedia pada perangkat Anda.',
                        3: 'Waktu pengambilan sinyal GPS habis. Silakan coba kembali.',
                    };
                    reject(new Error(messages[geoError.code] || 'Gagal memperoleh titik GPS.'));
                },
                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0,
                }
            );
        });
    }

    // 3. Verify Location against Backend
    async function checkLocation() {
        if (state.loading) {
            return;
        }

        state.loading = true;
        state.locationValid = false;
        state.currentLocation = null;
        state.currentJarak = null;
        syncButtons();

        setLocationStatus(
            'loading',
            'Mengambil koordinat GPS...',
            'Mohon tunggu, perangkat sedang memverifikasi titik lokasi Anda.'
        );
        if (heroLocationName) {
            heroLocationName.textContent = 'Memeriksa Lokasi...';
        }
        if (heroLocationSub) {
            heroLocationSub.textContent = 'Sedang mengambil koordinat GPS perangkat';
        }

        try {
            const position = await getBrowserPosition();
            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;
            const accuracy = position.coords.accuracy;

            latitudeEl.textContent = latitude.toFixed(7);
            longitudeEl.textContent = longitude.toFixed(7);
            accuracyEl.textContent = `± ${Math.round(accuracy)} meter`;

            const response = await fetch(endpoints.checkLocation, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': endpoints.csrfToken,
                },
                body: JSON.stringify({
                    latitude: latitude,
                    longitude: longitude,
                    akurasi: accuracy,
                }),
            });

            const result = await response.json();

            if (result.jarak !== null && result.jarak !== undefined) {
                distanceEl.textContent = `${result.jarak.toLocaleString('id-ID')} meter (${result.lokasi})`;
            } else {
                distanceEl.textContent = result.lokasi || 'Area Fleksibel';
            }

            if (!response.ok || !result.valid) {
                throw new Error(result.message || 'Lokasi tidak memenuhi syarat presensi.');
            }

            state.currentLocation = { latitude, longitude, accuracy };
            state.currentLokasiName = result.lokasi || null;
            state.currentJarak = result.jarak ?? null;
            state.locationValid = true;

            setLocationStatus(
                'success',
                'Lokasi berhasil diverifikasi',
                result.message
            );
            if (heroLocationName) {
                heroLocationName.textContent = result.lokasi || 'Area Layanan PKM Merdeka';
            }
            if (heroLocationSub) {
                heroLocationSub.textContent = result.jarak !== null && result.jarak !== undefined
                    ? `Jarak ${result.jarak.toLocaleString('id-ID')} meter — Lokasi terverifikasi`
                    : (result.message || 'Lokasi terverifikasi');
            }

            window.showOperationAlert?.({
                icon: 'success',
                title: 'Lokasi Terverifikasi',
                text: result.message || 'Lokasi berhasil diverifikasi.',
                reload: false,
            });
        } catch (error) {
            state.locationValid = false;
            setLocationStatus('error', 'Verifikasi lokasi gagal', error.message);
            if (heroLocationName) {
                heroLocationName.textContent = 'Lokasi Tidak Valid';
            }
            if (heroLocationSub) {
                heroLocationSub.textContent = error.message || 'Lokasi tidak memenuhi syarat presensi.';
            }

            window.showOperationAlert?.({
                icon: 'error',
                title: 'Verifikasi Lokasi Gagal',
                text: error.message || 'Lokasi tidak memenuhi syarat presensi.',
                reload: false,
            });
        } finally {
            state.loading = false;
            syncButtons();
        }
    }

    // 4. Submit Check-In / Check-Out
    async function submitAttendance(type) {
        if (!state.locationValid || !state.currentLocation) {
            showFeedback('error', 'Silakan lakukan Cek Lokasi GPS terlebih dahulu.');
            window.showOperationAlert?.({
                icon: 'warning',
                title: 'Periksa Lokasi Terlebih Dahulu',
                text: 'Silakan lakukan Cek Lokasi GPS terlebih dahulu.',
                reload: false,
            });
            return;
        }

        const isMasuk = type === 'masuk';
        if (!isMasuk && !isKegiatanReady()) {
            showFeedback('error', 'Kegiatan hari ini wajib diisi minimal 10 karakter sebelum presensi keluar.');
            goToStep(3);
            return;
        }

        const targetBtn = isMasuk ? btnMasuk : btnKeluar;
        const targetEndpoint = isMasuk ? endpoints.masuk : endpoints.keluar;
        const previousHtml = targetBtn.innerHTML;

        state.loading = true;
        syncButtons();
        targetBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Memproses...</span>';

        try {
            const payload = {
                latitude: state.currentLocation.latitude,
                longitude: state.currentLocation.longitude,
                accuracy: state.currentLocation.accuracy,
                device_id: state.deviceId,
                foto_selfie: state.selfieDataUrl,
            };

            if (!isMasuk) {
                payload.kegiatan_harian = state.kegiatanHarian.trim();
            }

            const response = await fetch(targetEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': endpoints.csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Gagal menyimpan data presensi.');
            }

            targetBtn.innerHTML = previousHtml;

            if (result.data) {
                if (result.data.jam_masuk) {
                    state.sudahMasuk = true;
                    document.getElementById('time-in').textContent = result.data.jam_masuk;
                }
                if (result.data.lokasi_masuk) {
                    document.getElementById('loc-in').textContent = result.data.lokasi_masuk;
                }
                if (result.data.jam_keluar) {
                    state.sudahKeluar = true;
                    document.getElementById('time-out').textContent = result.data.jam_keluar;
                }
                if (result.data.lokasi_keluar) {
                    document.getElementById('loc-out').textContent = result.data.lokasi_keluar;
                }
                if (result.data.durasi) {
                    document.getElementById('work-duration').textContent = result.data.durasi;
                }
            }

            if (state.sudahMasuk && state.sudahKeluar) {
                shiftStatusBadge.className = 'inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-3 py-1.5 text-xs font-semibold text-(--ttdk-text-icon-status-success-strong)';
                shiftStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-ttdk-success-500"></span>Presensi Selesai';
            } else if (state.sudahMasuk) {
                shiftStatusBadge.className = 'inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1.5 text-xs font-semibold text-ttdk-brand-700';
                shiftStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-ttdk-brand-600"></span>Bertugas';
            }

            state.locationValid = false;
            state.currentLocation = null;
            resetSelfieState();

            setLocationStatus(
                'idle',
                'Presensi berhasil disimpan',
                state.sudahKeluar
                    ? 'Seluruh presensi masuk dan keluar hari ini telah tercatat.'
                    : 'Periksa kembali lokasi GPS ketika Anda akan melakukan presensi keluar.'
            );

            showFeedback('success', result.message);

            window.showOperationAlert?.({
                icon: 'success',
                title: isMasuk ? 'Presensi Masuk Berhasil' : 'Presensi Keluar Berhasil',
                text: result.message || 'Data presensi berhasil disimpan.',
                reload: true,
            });
        } catch (error) {
            targetBtn.innerHTML = previousHtml;
            showFeedback('error', error.message);

            window.showOperationAlert?.({
                icon: 'error',
                title: 'Presensi Gagal',
                text: error.message || 'Gagal menyimpan data presensi.',
                reload: false,
            });
        } finally {
            state.loading = false;
            syncButtons();
        }
    }

    // Event bindings
    btnStartCamera.addEventListener('click', startCamera);
    btnCaptureSelfie.addEventListener('click', captureSelfie);
    btnRetakeSelfie.addEventListener('click', startCamera);

    btnStep1Next.addEventListener('click', () => {
        if (isSelfieReady()) {
            goToStep(2);
        }
    });

    btnCheckLocation.addEventListener('click', checkLocation);
    btnStep2Prev.addEventListener('click', () => goToStep(1));
    btnStep2Next.addEventListener('click', () => {
        if (state.locationValid) {
            goToStep(3);
        }
    });

    if (inputKegiatanHarian) {
        inputKegiatanHarian.addEventListener('input', () => {
            state.kegiatanHarian = inputKegiatanHarian.value;
            const len = state.kegiatanHarian.trim().length;
            kegiatanCharCount.textContent = `${state.kegiatanHarian.length} / 2000`;
            if (len >= 10) {
                kegiatanHint.textContent = 'Kinerja harian siap dikirim';
                kegiatanHint.className = 'font-medium text-ttdk-brand-700';
            } else {
                kegiatanHint.textContent = `Minimal 10 karakter (${Math.max(0, 10 - len)} lagi)`;
                kegiatanHint.className = 'font-medium text-ttdk-neutral-500';
            }
            syncButtons();
        });
    }

    if (btnStep3KeluarPrev) {
        btnStep3KeluarPrev.addEventListener('click', () => goToStep(2));
    }
    if (btnStep3KeluarNext) {
        btnStep3KeluarNext.addEventListener('click', () => {
            if (isKegiatanReady()) {
                goToStep(4);
            }
        });
    }

    btnConfirmPrev.addEventListener('click', () => {
        goToStep(state.totalSteps - 1);
    });

    stepIndicators.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = Number(btn.getAttribute('data-step-indicator'));
            if (target <= getMaxReachableStep()) {
                goToStep(target);
            }
        });
    });

    if (btnMasuk) {
        btnMasuk.addEventListener('click', () => submitAttendance('masuk'));
    }
    if (btnKeluar) {
        btnKeluar.addEventListener('click', () => submitAttendance('keluar'));
    }

    goToStep(1);
});
</script>
@endpush
