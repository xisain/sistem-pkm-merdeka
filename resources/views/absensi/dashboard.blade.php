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

            @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'dashboard', 'placement' => 'top'])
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

                        <div class="space-y-2.5 sm:space-y-3">
                            {{-- Panel Kamera Selfie Langsung --}}
                            <div
                                x-data="{ selfieOpen: @js($wajibSelfie) }"
                                class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/70 p-3 sm:p-4 space-y-2.5"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <button
                                        type="button"
                                        @click="selfieOpen = !selfieOpen"
                                        class="flex items-center gap-2 min-w-0 text-left cursor-pointer"
                                    >
                                        <div class="w-8 h-8 rounded-lg bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                                            <i class="fa-solid fa-camera text-xs" aria-hidden="true"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-ttdk-black truncate">
                                                Kamera Selfie Langsung
                                                @if ($wajibSelfie)
                                                    <span class="text-ttdk-error-600">*</span>
                                                @endif
                                            </p>
                                            <p class="text-[11px] text-ttdk-neutral-500 truncate">
                                                {{ $wajibSelfie ? 'Wajib foto langsung sebelum presensi.' : 'Ketuk untuk lampirkan selfie (opsional).' }}
                                            </p>
                                        </div>
                                    </button>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span
                                            id="selfie-badge"
                                            class="text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $wajibSelfie ? 'bg-ttdk-warning-100 text-(--ttdk-text-icon-status-warning-strong)' : 'bg-ttdk-neutral-100 text-ttdk-neutral-600' }}"
                                        >
                                            {{ $wajibSelfie ? 'Wajib Foto' : 'Opsional' }}
                                        </span>
                                        @if (! $wajibSelfie)
                                            <button
                                                type="button"
                                                @click="selfieOpen = !selfieOpen"
                                                :aria-expanded="selfieOpen"
                                                aria-label="Toggle kamera selfie"
                                                class="w-8 h-8 rounded-lg flex items-center justify-center text-ttdk-neutral-500 hover:bg-ttdk-neutral-200/70 cursor-pointer"
                                            >
                                                <i class="fa-solid fa-chevron-down text-xs transition-transform" :class="selfieOpen && 'rotate-180'" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <div x-show="selfieOpen" x-transition class="space-y-2.5 pt-1">
                                    <div id="selfie-preview-wrapper" class="hidden relative overflow-hidden rounded-xl border border-ttdk-neutral-200 bg-ttdk-black aspect-video max-h-56 mx-auto">
                                        <video id="selfie-video" autoplay playsinline muted class="w-full h-full object-cover hidden"></video>
                                        <img id="selfie-snapshot" alt="Pratinjau foto selfie presensi" class="w-full h-full object-cover hidden">
                                        <canvas id="selfie-canvas" class="hidden"></canvas>
                                    </div>

                                    <p id="selfie-error" class="hidden text-xs text-ttdk-error-600 font-medium"></p>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            id="btn-start-camera"
                                            @disabled($sudahMasuk && $sudahKeluar)
                                            class="min-h-10 inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                                        >
                                            <i class="fa-solid fa-video text-ttdk-brand-600" aria-hidden="true"></i>
                                            <span>Buka Kamera</span>
                                        </button>

                                        <button
                                            type="button"
                                            id="btn-capture-selfie"
                                            class="hidden min-h-10 inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl bg-ttdk-brand-700 text-white text-xs font-semibold hover:bg-ttdk-brand-800 transition cursor-pointer"
                                        >
                                            <i class="fa-solid fa-camera-retro" aria-hidden="true"></i>
                                            <span>Ambil Foto</span>
                                        </button>

                                        <button
                                            type="button"
                                            id="btn-retake-selfie"
                                            class="hidden min-h-10 inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 transition cursor-pointer"
                                        >
                                            <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                                            <span>Ulangi Foto</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <button
                                type="button"
                                id="btn-check-location"
                                @disabled($sudahMasuk && $sudahKeluar)
                                class="w-full min-h-12 flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-ttdk-brand-600 bg-white text-ttdk-brand-700 hover:bg-ttdk-brand-subtle active:scale-[0.99] font-semibold text-sm transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                            >
                                <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                                <span>{{ $sudahMasuk && $sudahKeluar ? 'Presensi Hari Ini Lengkap' : '1. Periksa Lokasi GPS' }}</span>
                            </button>

                            <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                                <button
                                    type="button"
                                    id="btn-presensi-masuk"
                                    disabled
                                    class="min-h-12 flex items-center justify-center gap-2 px-3 sm:px-5 py-3 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 active:scale-[0.99] text-white font-semibold text-xs sm:text-sm transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                >
                                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                                    <span id="label-masuk">{{ $sudahMasuk ? "Masuk ({$jamMasukFormatted})" : '2. Masuk' }}</span>
                                </button>

                                <button
                                    type="button"
                                    id="btn-presensi-keluar"
                                    disabled
                                    class="min-h-12 flex items-center justify-center gap-2 px-3 sm:px-5 py-3 rounded-xl bg-ttdk-neutral-800 hover:bg-ttdk-neutral-900 active:scale-[0.99] text-white font-semibold text-xs sm:text-sm transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                >
                                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                    <span id="label-keluar">{{ $sudahKeluar ? "Keluar ({$jamKeluarFormatted})" : '2. Keluar' }}</span>
                                </button>
                            </div>
                        </div>

                        <p class="hidden sm:block text-xs text-ttdk-neutral-500 text-center leading-relaxed">
                            Klik <strong>Periksa Lokasi GPS</strong> terlebih dahulu untuk mengaktifkan tombol presensi yang tersedia.
                        </p>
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
            <span class="w-1.5 h-1.5 rounded-full bg-ttdk-success-500 animate-pulse" aria-hidden="true"></span>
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
        wajibSelfie: @js($wajibSelfie),
        locationValid: false,
        currentLocation: null,
        currentLokasiName: null,
        selfieDataUrl: null,
        cameraStream: null,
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

    // 2. DOM References & Helpers
    const btnCheckLocation = document.getElementById('btn-check-location');
    const btnMasuk = document.getElementById('btn-presensi-masuk');
    const btnKeluar = document.getElementById('btn-presensi-keluar');
    const labelMasuk = document.getElementById('label-masuk');
    const labelKeluar = document.getElementById('label-keluar');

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

        selfieBadge.className = 'text-[11px] font-semibold px-2.5 py-1 rounded-full shrink-0 bg-ttdk-brand-subtle text-ttdk-brand-700';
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
        selfieBadge.className = `text-[11px] font-semibold px-2.5 py-1 rounded-full shrink-0 ${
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
        const selfieReady = !state.wajibSelfie || Boolean(state.selfieDataUrl);
        btnCheckLocation.disabled = state.loading || completed;
        btnStartCamera.disabled = state.loading || completed;
        btnMasuk.disabled = state.loading || !state.locationValid || !selfieReady || state.sudahMasuk;
        btnKeluar.disabled = state.loading || !state.locationValid || !selfieReady || !state.sudahMasuk || state.sudahKeluar;
    }

    function setLocationStatus(type, title, description) {
        const themes = {
            loading: {
                badge: 'bg-ttdk-blue-100 text-ttdk-blue-700',
                badgeText: 'Memeriksa...',
                box: 'bg-ttdk-blue-100/50 border-ttdk-blue-200',
                icon: 'fa-spinner fa-spin text-ttdk-blue-600',
            },
            success: {
                badge: 'bg-ttdk-brand-subtle text-ttdk-brand-700',
                badgeText: 'Terverifikasi',
                box: 'bg-ttdk-brand-subtle/45 border-ttdk-brand-200',
                icon: 'fa-circle-check text-ttdk-brand-600',
            },
            error: {
                badge: 'bg-ttdk-error-100 text-ttdk-error-700',
                badgeText: 'Gagal',
                box: 'bg-ttdk-error-100/50 border-ttdk-error-500/30',
                icon: 'fa-circle-xmark text-ttdk-error-500',
            },
            idle: {
                badge: 'bg-ttdk-neutral-100 text-ttdk-neutral-600',
                badgeText: 'Belum dicek',
                box: 'bg-ttdk-neutral-50 border-ttdk-neutral-100',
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
            showFeedback('error', 'Silakan klik Periksa Lokasi GPS terlebih dahulu.');
            window.showOperationAlert?.({
                icon: 'warning',
                title: 'Periksa Lokasi Terlebih Dahulu',
                text: 'Silakan klik Periksa Lokasi GPS terlebih dahulu.',
                reload: false,
            });
            return;
        }

        const isMasuk = type === 'masuk';
        const targetBtn = isMasuk ? btnMasuk : btnKeluar;
        const targetEndpoint = isMasuk ? endpoints.masuk : endpoints.keluar;
        const previousHtml = targetBtn.innerHTML;

        state.loading = true;
        syncButtons();
        targetBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Memproses...</span>';

        try {
            const response = await fetch(targetEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': endpoints.csrfToken,
                },
                body: JSON.stringify({
                    latitude: state.currentLocation.latitude,
                    longitude: state.currentLocation.longitude,
                    accuracy: state.currentLocation.accuracy,
                    device_id: state.deviceId,
                    foto_selfie: state.selfieDataUrl,
                }),
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Gagal menyimpan data presensi.');
            }

            targetBtn.innerHTML = previousHtml;
            const updatedLabelMasuk = document.getElementById('label-masuk');
            const updatedLabelKeluar = document.getElementById('label-keluar');

            if (result.data) {
                if (result.data.jam_masuk) {
                    state.sudahMasuk = true;
                    document.getElementById('time-in').textContent = result.data.jam_masuk;
                    if (updatedLabelMasuk) {
                        updatedLabelMasuk.textContent = `Sudah Masuk (${result.data.jam_masuk})`;
                    }
                }
                if (result.data.lokasi_masuk) {
                    document.getElementById('loc-in').textContent = result.data.lokasi_masuk;
                }
                if (result.data.jam_keluar) {
                    state.sudahKeluar = true;
                    document.getElementById('time-out').textContent = result.data.jam_keluar;
                    if (updatedLabelKeluar) {
                        updatedLabelKeluar.textContent = `Sudah Keluar (${result.data.jam_keluar})`;
                    }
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
                btnCheckLocation.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>Presensi Hari Ini Telah Lengkap</span>';
            } else if (state.sudahMasuk) {
                shiftStatusBadge.className = 'inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1.5 text-xs font-semibold text-ttdk-brand-700';
                shiftStatusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-ttdk-brand-600 animate-pulse"></span>Sedang Bertugas';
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

    btnStartCamera.addEventListener('click', startCamera);
    btnCaptureSelfie.addEventListener('click', captureSelfie);
    btnRetakeSelfie.addEventListener('click', startCamera);
    btnCheckLocation.addEventListener('click', checkLocation);
    btnMasuk.addEventListener('click', () => submitAttendance('masuk'));
    btnKeluar.addEventListener('click', () => submitAttendance('keluar'));
});
</script>
@endpush
