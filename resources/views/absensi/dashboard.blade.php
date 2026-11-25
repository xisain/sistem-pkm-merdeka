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
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4 space-y-6">
        {{-- Page Header & Sub-Navigation --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-ttdk-black tracking-tight">
                    Dashboard Absensi
                </h1>
                <p class="text-sm text-ttdk-neutral-600 mt-1">
                    Pencatatan kehadiran harian berbasis GPS Puskesmas Merdeka Bogor.
                </p>
            </div>

            <div class="inline-flex items-center rounded-xl bg-white border border-ttdk-neutral-100 p-1 shadow-ttdk-sm self-start md:self-auto">
                <a
                    href="{{ route("{$routePrefix}.dashboard") }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold bg-ttdk-brand-700 text-white transition-colors"
                >
                    <i class="fa-solid fa-fingerprint" aria-hidden="true"></i>
                    <span>Presensi</span>
                </a>
                <a
                    href="{{ route("{$routePrefix}.index") }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold text-ttdk-neutral-600 hover:text-ttdk-black hover:bg-ttdk-neutral-50 transition-colors"
                >
                    <i class="fa-solid fa-clipboard-user" aria-hidden="true"></i>
                    <span>Data Absensi</span>
                </a>
                <a
                    href="{{ route("{$routePrefix}.rekap") }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold text-ttdk-neutral-600 hover:text-ttdk-black hover:bg-ttdk-neutral-50 transition-colors"
                >
                    <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                    <span>Rekap Bulanan</span>
                </a>
            </div>
        </div>

        {{-- Inline Feedback Banner --}}
        <div
            id="attendance-feedback"
            role="status"
            aria-live="polite"
            class="hidden items-start justify-between gap-3 px-4 py-3.5 rounded-xl border text-sm transition-all"
        >
            <div class="flex items-start gap-3">
                <i id="feedback-icon" class="fa-solid fa-circle-check mt-0.5 text-base shrink-0" aria-hidden="true"></i>
                <p id="feedback-message" class="font-medium"></p>
            </div>
            <button
                type="button"
                onclick="document.getElementById('attendance-feedback').classList.add('hidden'); document.getElementById('attendance-feedback').classList.remove('flex');"
                class="text-current/60 hover:text-current p-1 rounded-lg cursor-pointer"
                aria-label="Tutup notifikasi"
            >
                <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
            </button>
        </div>

        {{-- Main 2-Column Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- LEFT COLUMN: Identity, Live Clock, Today Status & Check-in/out Actions --}}
            <div class="lg:col-span-7 space-y-6">
                {{-- Employee Identity Card --}}
                <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm p-5 sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
                            <div class="w-12 h-12 rounded-2xl bg-ttdk-brand-subtle border border-ttdk-brand-200 flex items-center justify-center text-ttdk-brand-700 font-bold text-lg shrink-0">
                                {{ strtoupper(substr($pegawai?->nama ?? auth()->user()->name, 0, 1)) }}
                            </div>

                            <div class="min-w-0">
                                <p class="text-base font-bold text-ttdk-black truncate">
                                    {{ $pegawai?->nama ?? auth()->user()->name }}
                                </p>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    {{ $pegawai?->jabatan?->nama_jabatan ?? (auth()->user()->role?->nama ?? 'Pengguna Sistem') }}
                                    @if ($pegawai?->nip)
                                        &bull; <span class="font-mono">NIP {{ $pegawai->nip }}</span>
                                    @endif
                                </p>
                                @if ($pegawai?->unit)
                                    <span class="inline-flex items-center gap-1.5 mt-2 rounded-full bg-ttdk-neutral-50 border border-ttdk-neutral-100 px-2.5 py-0.5 text-[11px] font-semibold text-ttdk-neutral-700">
                                        <i class="fa-solid fa-building text-[10px] text-ttdk-brand-600" aria-hidden="true"></i>
                                        {{ $pegawai->unit->nama_unit }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div id="shift-badge-wrapper" class="self-start sm:self-center shrink-0">
                            @if ($sudahMasuk && $sudahKeluar)
                                <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-success-100 px-3 py-1.5 text-xs font-semibold text-(--ttdk-text-icon-status-success-strong)">
                                    <span class="w-2 h-2 rounded-full bg-ttdk-success-500" aria-hidden="true"></span>
                                    Presensi Selesai
                                </span>
                            @elseif ($sudahMasuk)
                                <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1.5 text-xs font-semibold text-ttdk-brand-700">
                                    <span class="w-2 h-2 rounded-full bg-ttdk-brand-600 animate-pulse" aria-hidden="true"></span>
                                    Sedang Bertugas
                                </span>
                            @else
                                <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-neutral-100 px-3 py-1.5 text-xs font-semibold text-ttdk-neutral-600">
                                    <span class="w-2 h-2 rounded-full bg-ttdk-neutral-400" aria-hidden="true"></span>
                                    Belum Presensi
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Live Clock & Action Panel --}}
                <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    {{-- Clock Hero --}}
                    <div class="px-6 py-8 text-center bg-linear-to-b from-ttdk-brand-subtle/45 to-white border-b border-ttdk-neutral-100">
                        <div class="inline-flex items-center gap-2 rounded-full bg-white border border-ttdk-brand-200 px-3 py-1 text-xs font-semibold text-ttdk-brand-700 mb-3">
                            <span class="w-2 h-2 rounded-full bg-ttdk-brand-500 animate-pulse" aria-hidden="true"></span>
                            <span>Waktu Indonesia Barat (WIB)</span>
                        </div>

                        <h2
                            id="clock"
                            class="text-5xl sm:text-6xl font-extrabold tracking-tight text-ttdk-black tabular-nums"
                        >
                            {{ now('Asia/Jakarta')->format('H:i:s') }}
                        </h2>

                        <p id="current-date" class="text-sm font-medium text-ttdk-neutral-600 mt-2.5">
                            {{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}
                        </p>
                    </div>

                    {{-- Today Attendance Stats --}}
                    <div class="p-6 space-y-6">
                        <div class="grid grid-cols-3 gap-3">
                            <div class="rounded-xl bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 p-3.5 text-center">
                                <div class="w-8 h-8 mx-auto rounded-lg bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center mb-2">
                                    <i class="fa-solid fa-right-to-bracket text-xs" aria-hidden="true"></i>
                                </div>
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-ttdk-neutral-500">
                                    Jam Masuk
                                </p>
                                <p id="time-in" class="text-lg font-bold text-ttdk-black mt-0.5 tabular-nums">
                                    {{ $jamMasukFormatted ?? '--:--' }}
                                </p>
                                <p id="loc-in" class="text-[11px] text-ttdk-neutral-500 truncate mt-0.5">
                                    {{ $absensiHariIni?->lokasiMasuk?->nama_lokasi ?? 'Belum tercatat' }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 p-3.5 text-center">
                                <div class="w-8 h-8 mx-auto rounded-lg bg-ttdk-blue-100 text-ttdk-blue-700 flex items-center justify-center mb-2">
                                    <i class="fa-solid fa-right-from-bracket text-xs" aria-hidden="true"></i>
                                </div>
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-ttdk-neutral-500">
                                    Jam Keluar
                                </p>
                                <p id="time-out" class="text-lg font-bold text-ttdk-black mt-0.5 tabular-nums">
                                    {{ $jamKeluarFormatted ?? '--:--' }}
                                </p>
                                <p id="loc-out" class="text-[11px] text-ttdk-neutral-500 truncate mt-0.5">
                                    {{ $absensiHariIni?->lokasiKeluar?->nama_lokasi ?? 'Belum tercatat' }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 p-3.5 text-center">
                                <div class="w-8 h-8 mx-auto rounded-lg bg-ttdk-success-100 text-(--ttdk-text-icon-status-success-strong) flex items-center justify-center mb-2">
                                    <i class="fa-regular fa-hourglass-half text-xs" aria-hidden="true"></i>
                                </div>
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-ttdk-neutral-500">
                                    Durasi
                                </p>
                                <p id="work-duration" class="text-lg font-bold text-ttdk-black mt-0.5 tabular-nums">
                                    {{ $durasiFormatted ?? '--' }}
                                </p>
                                <p class="text-[11px] text-ttdk-neutral-500 mt-0.5">
                                    Status: <span class="font-semibold text-ttdk-brand-700">{{ $absensiHariIni?->status ?? 'Hadir' }}</span>
                                </p>
                            </div>
                        </div>

                        {{-- Step 1: Check GPS Button --}}
                        <div class="space-y-3">
                            <button
                                type="button"
                                id="btn-check-location"
                                @disabled($sudahMasuk && $sudahKeluar)
                                class="w-full flex items-center justify-center gap-2.5 px-4 py-3 rounded-xl border border-ttdk-brand-600 bg-white text-ttdk-brand-700 hover:bg-ttdk-brand-subtle font-semibold text-sm transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                            >
                                <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                                <span>{{ $sudahMasuk && $sudahKeluar ? 'Presensi Hari Ini Telah Lengkap' : '1. Periksa Lokasi GPS Saya' }}</span>
                            </button>

                            {{-- Step 2: Check-In / Check-Out Buttons --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    id="btn-presensi-masuk"
                                    disabled
                                    class="flex items-center justify-center gap-2.5 px-5 py-3.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white font-semibold text-sm transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                >
                                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                                    <span id="label-masuk">{{ $sudahMasuk ? "Sudah Masuk ({$jamMasukFormatted})" : '2. Presensi Masuk' }}</span>
                                </button>

                                <button
                                    type="button"
                                    id="btn-presensi-keluar"
                                    disabled
                                    class="flex items-center justify-center gap-2.5 px-5 py-3.5 rounded-xl bg-ttdk-neutral-800 hover:bg-ttdk-neutral-900 text-white font-semibold text-sm transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                >
                                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                    <span id="label-keluar">{{ $sudahKeluar ? "Sudah Keluar ({$jamKeluarFormatted})" : '2. Presensi Keluar' }}</span>
                                </button>
                            </div>
                        </div>

                        <p class="text-xs text-ttdk-neutral-500 text-center">
                            Klik <strong>Periksa Lokasi GPS Saya</strong> terlebih dahulu untuk mengaktifkan tombol presensi yang tersedia.
                        </p>
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN: GPS Verification Details & Recent Attendance History --}}
            <div class="lg:col-span-5 space-y-6">
                {{-- GPS Details Card --}}
                <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="flex items-center justify-between gap-3 px-5 py-4 bg-ttdk-neutral-50/70 border-b border-ttdk-neutral-100">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-location-dot text-sm" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-ttdk-black">
                                    Verifikasi Lokasi GPS
                                </h3>
                                <p class="text-xs text-ttdk-neutral-500">
                                    Koordinat perangkat &amp; titik layanan terdekat
                                </p>
                            </div>
                        </div>

                        <span
                            id="location-badge"
                            class="text-xs font-semibold px-2.5 py-1 rounded-full bg-ttdk-neutral-100 text-ttdk-neutral-600 shrink-0"
                        >
                            Belum dicek
                        </span>
                    </div>

                    <div class="p-5 space-y-4">
                        <div
                            id="gps-status"
                            class="flex items-start gap-3 p-3.5 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-100"
                        >
                            <i id="gps-icon" class="fa-solid fa-satellite-dish text-ttdk-neutral-500 mt-0.5 shrink-0" aria-hidden="true"></i>
                            <div class="min-w-0">
                                <p id="gps-title" class="text-sm font-semibold text-ttdk-black">
                                    Lokasi belum diperiksa
                                </p>
                                <p id="gps-description" class="text-xs text-ttdk-neutral-600 mt-1 leading-relaxed">
                                    Izinkan akses lokasi pada browser Anda lalu klik tombol Periksa Lokasi GPS.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 rounded-xl p-3">
                                <p class="text-[11px] font-medium text-ttdk-neutral-500">Latitude</p>
                                <p id="latitude" class="text-xs font-bold font-mono text-ttdk-black mt-1 break-all">--</p>
                            </div>
                            <div class="bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 rounded-xl p-3">
                                <p class="text-[11px] font-medium text-ttdk-neutral-500">Longitude</p>
                                <p id="longitude" class="text-xs font-bold font-mono text-ttdk-black mt-1 break-all">--</p>
                            </div>
                            <div class="bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 rounded-xl p-3">
                                <p class="text-[11px] font-medium text-ttdk-neutral-500">Akurasi Perangkat</p>
                                <p id="gps-accuracy" class="text-xs font-bold text-ttdk-black mt-1">--</p>
                            </div>
                            <div class="bg-ttdk-neutral-50/80 border border-ttdk-neutral-100 rounded-xl p-3">
                                <p class="text-[11px] font-medium text-ttdk-neutral-500">Jarak Terdekat</p>
                                <p id="gps-distance" class="text-xs font-bold text-ttdk-black mt-1">Belum divalidasi</p>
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

                {{-- Recent History Card --}}
                <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-4 bg-ttdk-neutral-50/70 border-b border-ttdk-neutral-100">
                        <h3 class="text-sm font-bold text-ttdk-black">
                            Riwayat 5 Hari Terakhir
                        </h3>
                        <a
                            href="{{ route("{$routePrefix}.index") }}"
                            class="text-xs font-semibold text-ttdk-brand-700 hover:underline"
                        >
                            Lihat semua
                        </a>
                    </div>

                    <div class="divide-y divide-ttdk-neutral-100">
                        @forelse ($riwayatTerbaru as $riwayat)
                            <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-ttdk-black">
                                        {{ $riwayat->tanggal->locale('id')->translatedFormat('d M Y') }}
                                    </p>
                                    <p class="text-[11px] text-ttdk-neutral-500 truncate mt-0.5">
                                        {{ $riwayat->lokasiMasuk?->nama_lokasi ?? 'Lokasi Fleksibel' }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-3 shrink-0 text-right">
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
                            <div class="px-5 py-8 text-center">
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

    let state = {
        sudahMasuk: @js($sudahMasuk),
        sudahKeluar: @js($sudahKeluar),
        locationValid: false,
        currentLocation: null,
        loading: false,
    };

    // 1. Realtime WIB Clock
    const clockEl = document.getElementById('clock');
    const dateEl = document.getElementById('current-date');

    function updateClock() {
        const now = new Date();
        clockEl.textContent = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        }).format(now).replaceAll('.', ':');

        dateEl.textContent = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(now);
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

    const latitudeEl = document.getElementById('latitude');
    const longitudeEl = document.getElementById('longitude');
    const accuracyEl = document.getElementById('gps-accuracy');
    const distanceEl = document.getElementById('gps-distance');

    const feedbackBox = document.getElementById('attendance-feedback');
    const feedbackIcon = document.getElementById('feedback-icon');
    const feedbackMessage = document.getElementById('feedback-message');
    const shiftStatusBadge = document.getElementById('shift-status-badge');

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
        btnCheckLocation.disabled = state.loading || completed;
        btnMasuk.disabled = state.loading || !state.locationValid || state.sudahMasuk;
        btnKeluar.disabled = state.loading || !state.locationValid || !state.sudahMasuk || state.sudahKeluar;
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
            state.locationValid = true;

            setLocationStatus(
                'success',
                'Lokasi berhasil diverifikasi',
                result.message
            );
        } catch (error) {
            state.locationValid = false;
            setLocationStatus('error', 'Verifikasi lokasi gagal', error.message);
        } finally {
            state.loading = false;
            syncButtons();
        }
    }

    // 4. Submit Check-In / Check-Out
    async function submitAttendance(type) {
        if (!state.locationValid || !state.currentLocation) {
            showFeedback('error', 'Silakan klik Periksa Lokasi GPS terlebih dahulu.');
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
                }),
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Gagal menyimpan data presensi.');
            }

            if (result.data) {
                if (result.data.jam_masuk) {
                    state.sudahMasuk = true;
                    document.getElementById('time-in').textContent = result.data.jam_masuk;
                    labelMasuk.textContent = `Sudah Masuk (${result.data.jam_masuk})`;
                }
                if (result.data.lokasi_masuk) {
                    document.getElementById('loc-in').textContent = result.data.lokasi_masuk;
                }
                if (result.data.jam_keluar) {
                    state.sudahKeluar = true;
                    document.getElementById('time-out').textContent = result.data.jam_keluar;
                    labelKeluar.textContent = `Sudah Keluar (${result.data.jam_keluar})`;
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

            setLocationStatus(
                'idle',
                'Presensi berhasil disimpan',
                state.sudahKeluar
                    ? 'Seluruh presensi masuk dan keluar hari ini telah tercatat.'
                    : 'Periksa kembali lokasi GPS ketika Anda akan melakukan presensi keluar.'
            );

            showFeedback('success', result.message);
        } catch (error) {
            targetBtn.innerHTML = previousHtml;
            showFeedback('error', error.message);
        } finally {
            state.loading = false;
            syncButtons();
        }
    }

    btnCheckLocation.addEventListener('click', checkLocation);
    btnMasuk.addEventListener('click', () => submitAttendance('masuk'));
    btnKeluar.addEventListener('click', () => submitAttendance('keluar'));
});
</script>
@endpush
