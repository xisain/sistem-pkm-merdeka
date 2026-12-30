@extends('layouts.app')

@section('title', 'Dashboard Absensi - PKM Merdeka')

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
        $serverClockFormatted = now('Asia/Jakarta')->format('H:i');

        $jadwalText = isset($jadwalHariIni)
            ? ($jadwalHariIni['is_working_day']
                ? substr((string) $jadwalHariIni['jam_masuk'], 0, 5).' - '.substr((string) $jadwalHariIni['jam_pulang'], 0, 5).' WIB ('.$jadwalHariIni['keterangan'].')'
                : $jadwalHariIni['keterangan'])
            : null;

        $isCrossDayActive = (bool) ($isCrossDayActive ?? false);
        $activeCrossDayDateLabel = $isCrossDayActive && $absensiHariIni?->tanggal
            ? $absensiHariIni->tanggal->locale('id')->translatedFormat('d M Y')
            : ($isCrossDayActive && $absensiHariIni?->shift_date
                ? $absensiHariIni->shift_date->locale('id')->translatedFormat('d M Y')
                : null);
        $activeCrossDayShiftKode = $isCrossDayActive ? $absensiHariIni?->shift?->kode : null;
    @endphp

    <div class="mx-auto max-w-6xl px-1 sm:px-3 lg:px-4 py-2 sm:py-4 pb-28 md:pb-8 space-y-4 sm:space-y-5">
        {{-- Header Ringkas: Sapaan, Jam WIB, dan Status Hari Ini --}}
        <section
            aria-label="Ringkasan Pegawai dan Waktu Server"
            class="bg-white border border-ttdk-neutral-200 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
        >
            <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-ttdk-black tracking-tight">
                        Absensi Hari Ini
                    </h1>
                    <div id="shift-status-badge-wrapper" class="shrink-0">
                        @if ($absensiHariIni?->status === 'Dinas Luar')
                            <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-lg bg-ttdk-blue-100 border border-ttdk-blue-500/30 px-2.5 py-1 text-xs font-bold text-ttdk-blue-700">
                                <i class="fa-solid fa-briefcase text-xs" aria-hidden="true"></i>
                                <span>{{ $sudahMasuk ? "Dinas Luar · Masuk {$jamMasukFormatted} WIB" : 'Dinas Luar (Disetujui)' }}</span>
                            </span>
                        @elseif (in_array($absensiHariIni?->status, ['Izin', 'Sakit', 'Cuti'], true))
                            <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-lg bg-ttdk-blue-100 border border-ttdk-blue-500/30 px-2.5 py-1 text-xs font-bold text-ttdk-blue-700">
                                <i class="fa-solid fa-calendar-check text-xs" aria-hidden="true"></i>
                                <span>{{ $absensiHariIni->status }} (Disetujui)</span>
                            </span>
                        @elseif ($presensiLengkap)
                            <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-lg bg-ttdk-success-100 border border-ttdk-success-500/30 px-2.5 py-1 text-xs font-bold text-ttdk-success-700">
                                <i class="fa-solid fa-circle-check text-xs" aria-hidden="true"></i>
                                <span>Absen Hari Ini Selesai</span>
                            </span>
                        @elseif ($sudahMasuk)
                            <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-lg {{ $isCrossDayActive ? 'bg-ttdk-blue-100 border border-ttdk-blue-500/30 text-ttdk-blue-700' : 'bg-ttdk-brand-subtle border border-ttdk-brand-200 text-ttdk-brand-700' }} px-2.5 py-1 text-xs font-bold">
                                <i class="fa-solid {{ $isCrossDayActive ? 'fa-moon' : 'fa-clock' }} text-xs" aria-hidden="true"></i>
                                <span>
                                    @if ($isCrossDayActive)
                                        Shift Lintas Hari {{ $activeCrossDayShiftKode ? "({$activeCrossDayShiftKode}) · " : '' }}{{ $activeCrossDayDateLabel }} · Masuk {{ $jamMasukFormatted }} WIB
                                    @else
                                        Sudah Masuk ({{ $jamMasukFormatted }} WIB)
                                    @endif
                                </span>
                            </span>
                        @else
                            <span id="shift-status-badge" class="inline-flex items-center gap-1.5 rounded-lg bg-ttdk-neutral-100 border border-ttdk-neutral-200 px-2.5 py-1 text-xs font-bold text-ttdk-neutral-700">
                                <i class="fa-regular fa-circle text-xs" aria-hidden="true"></i>
                                <span>Belum Absen Masuk</span>
                            </span>
                        @endif
                    </div>
                </div>

                <p class="text-sm sm:text-base font-bold text-ttdk-black truncate">
                    {{ $pegawai?->nama ?? auth()->user()->name }}
                </p>
                <p class="text-xs sm:text-sm text-ttdk-neutral-600 truncate">
                    {{ $pegawai?->jabatan?->nama_jabatan ?? (auth()->user()->role?->nama ?? 'Pegawai Puskesmas') }}
                    @if ($pegawai?->unit)
                        &middot; {{ $pegawai->unit->nama_unit }}
                    @endif
                </p>

                @if ($isCrossDayActive && isset($jadwalShiftAktif))
                    <p class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-ttdk-blue-700 pt-0.5">
                        <i class="fa-solid fa-moon text-xs shrink-0" aria-hidden="true"></i>
                        <span>
                            Sedang menyelesaikan shift lintas hari {{ $activeCrossDayDateLabel }}:
                            {{ substr((string) $jadwalShiftAktif['jam_masuk'], 0, 5) }} - {{ substr((string) $jadwalShiftAktif['jam_pulang'], 0, 5) }} WIB
                            ({{ $jadwalShiftAktif['keterangan'] }})
                        </span>
                    </p>
                @endif

                @if ($jadwalText)
                    <p class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-ttdk-brand-700 pt-0.5">
                        <i class="fa-regular fa-calendar-check text-xs shrink-0" aria-hidden="true"></i>
                        <span>Jadwal hari ini: {{ $jadwalText }}</span>
                    </p>
                @endif
            </div>

            <div class="sm:text-right border-t sm:border-t-0 pt-3 sm:pt-0 border-ttdk-neutral-100 shrink-0">
                <p class="text-xs font-semibold text-ttdk-neutral-600">
                    Waktu Server Puskesmas (WIB)
                </p>
                <p id="server-clock" class="text-2xl sm:text-3xl font-extrabold text-ttdk-black tabular-nums tracking-tight mt-0.5">
                    {{ $serverClockFormatted }} WIB
                </p>
                <p id="current-date" class="text-xs sm:text-sm font-medium text-ttdk-neutral-600 mt-0.5">
                    {{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}
                </p>
            </div>
        </section>

        {{-- Banner Info Ketersediaan APK Presensi (Hanya Tampil di Android) --}}
        @php
            $detectedPlatform = \App\Http\Controllers\AppDownloadController::detectPlatformFromUserAgent((string) request()->userAgent());
        @endphp
        @if ($detectedPlatform === 'android' && Route::has('download-presensi.index'))
            <section
                aria-label="Informasi Aplikasi Presensi Android"
                x-data="{
                    dismissed: localStorage.getItem('pkm_apk_banner_dismissed') === '1',
                    dismiss() {
                        this.dismissed = true;
                        localStorage.setItem('pkm_apk_banner_dismissed', '1');
                    }
                }"
                x-show="!dismissed"
                class="rounded-2xl border border-ttdk-brand-200 bg-ttdk-brand-subtle px-4 py-3.5 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <div class="flex items-start sm:items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-ttdk-brand-700 text-white inline-flex items-center justify-center shrink-0">
                        <i class="fa-brands fa-android text-lg" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-bold text-ttdk-black">
                                Aplikasi Presensi (APK) Sudah Tersedia
                            </p>
                        </div>
                        <p class="text-xs sm:text-sm text-ttdk-neutral-700 mt-0.5 leading-snug">
                            Kini Anda dapat melakukan presensi lebih cepat melalui aplikasi Android PKM Merdeka.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 sm:pl-2">
                    <a
                        href="{{ route('download-presensi.index') }}"
                        class="min-h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-ttdk-brand-700 px-4 py-2 text-xs sm:text-sm font-bold text-white hover:bg-ttdk-brand-800 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                    >
                        <i class="fa-solid fa-download text-xs" aria-hidden="true"></i>
                        <span>Unduh APK</span>
                    </a>
                    <button
                        type="button"
                        @click="dismiss()"
                        aria-label="Tutup banner aplikasi Android"
                        class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-700 hover:bg-white/70 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                    >
                        <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                    </button>
                </div>
            </section>
        @endif

        {{-- Kotak Umpan Balik / Error --}}
        <div
            id="attendance-feedback"
            role="status"
            aria-live="polite"
            class="hidden items-start justify-between gap-3 px-4 py-3.5 rounded-2xl border text-sm sm:text-base motion-reduce:transition-none"
        >
            <div class="flex items-start gap-3 min-w-0">
                <i id="feedback-icon" class="fa-solid fa-circle-check mt-0.5 text-lg shrink-0" aria-hidden="true"></i>
                <p id="feedback-message" class="font-semibold break-words leading-snug"></p>
            </div>
            <button
                type="button"
                onclick="document.getElementById('attendance-feedback').classList.add('hidden'); document.getElementById('attendance-feedback').classList.remove('flex');"
                class="min-w-11 min-h-11 -mr-2 -my-1.5 flex items-center justify-center text-ttdk-black hover:bg-black/5 rounded-xl cursor-pointer shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                aria-label="Tutup pemberitahuan"
            >
                <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
            {{-- Kolom Utama (Tampil Pertama di HP): Wizard Absensi atau Ringkasan Selesai --}}
            <div class="lg:col-span-7 space-y-4">
                @if ($presensiLengkap)
                    <section
                        aria-label="Absensi Hari Ini Selesai"
                        class="bg-white border-2 border-ttdk-success-500/40 rounded-2xl p-5 sm:p-6 space-y-5"
                    >
                        <div class="flex items-start gap-3.5">
                            <div class="w-12 h-12 rounded-2xl bg-ttdk-success-100 text-ttdk-success-700 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-circle-check text-2xl" aria-hidden="true"></i>
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-lg sm:text-xl font-extrabold text-ttdk-black">
                                    Presensi Hari Ini Lengkap
                                </h2>
                                <p class="text-sm text-ttdk-neutral-700 mt-1 leading-relaxed">
                                    Terima kasih, absen masuk dan absen keluar Anda hari ini sudah tersimpan.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-3.5">
                                <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Masuk</p>
                                <p class="text-lg font-extrabold text-ttdk-black tabular-nums mt-0.5">{{ $jamMasukFormatted }} WIB</p>
                                <p class="text-xs text-ttdk-neutral-600 truncate mt-0.5">{{ $absensiHariIni?->lokasiMasuk?->nama_lokasi ?? 'Lokasi tercatat' }}</p>
                            </div>
                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-3.5">
                                <p class="text-xs font-semibold text-ttdk-neutral-600">Jam Keluar</p>
                                <p class="text-lg font-extrabold text-ttdk-black tabular-nums mt-0.5">{{ $jamKeluarFormatted }} WIB</p>
                                <p class="text-xs text-ttdk-neutral-600 truncate mt-0.5">{{ $absensiHariIni?->lokasiKeluar?->nama_lokasi ?? 'Lokasi tercatat' }}</p>
                            </div>
                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-3.5">
                                <p class="text-xs font-semibold text-ttdk-neutral-600">Lama Kerja</p>
                                <p class="text-lg font-extrabold text-ttdk-black tabular-nums mt-0.5">{{ $durasiFormatted ?? '-' }}</p>
                                <p class="text-xs text-ttdk-success-700 font-semibold mt-0.5">{{ $absensiHariIni?->status ?? 'Hadir' }}</p>
                            </div>
                        </div>

                        @if ($absensiHariIni?->kegiatan_harian)
                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-4 space-y-1.5">
                                <p class="text-xs font-bold text-ttdk-neutral-700 flex items-center gap-1.5">
                                    <i class="fa-solid fa-clipboard-check text-ttdk-brand-700" aria-hidden="true"></i>
                                    <span>Kegiatan Hari Ini</span>
                                </p>
                                <p class="text-sm text-ttdk-black whitespace-pre-line leading-relaxed">{{ $absensiHariIni->kegiatan_harian }}</p>
                            </div>
                        @endif
                    </section>
                @elseif (! $sudahMasuk && ($jadwalHariIni['blokir_presensi'] ?? false))
                    <section
                        aria-label="Informasi Hari Libur"
                        class="bg-white border border-ttdk-error-200 rounded-2xl shadow-ttdk-sm p-6 sm:p-8 text-center space-y-3"
                    >
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-ttdk-error-100 text-ttdk-error-700 flex items-center justify-center">
                            <i class="fa-solid fa-calendar-xmark text-2xl" aria-hidden="true"></i>
                        </div>
                        <div class="space-y-1">
                            <h2 class="text-lg font-extrabold text-ttdk-black">Hari Ini Ditetapkan Sebagai Hari Libur</h2>
                            <p class="text-sm font-semibold text-ttdk-error-700">{{ $jadwalHariIni['keterangan'] }}</p>
                            <p class="text-xs sm:text-sm text-ttdk-neutral-600 max-w-md mx-auto">
                                Presensi masuk dinonaktifkan untuk hari libur ini. Anda tidak dihitung Alpha pada rekap presensi.
                            </p>
                        </div>
                    </section>
                @else
                    <section
                        id="presensi-wizard"
                        aria-label="{{ $isKeluarMode ? 'Formulir Absen Keluar' : 'Formulir Absen Masuk' }}"
                        class="bg-white border border-ttdk-neutral-200 rounded-2xl shadow-ttdk-sm p-4 sm:p-6 space-y-5"
                    >
                        {{-- Header & Indikator Langkah --}}
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs sm:text-sm font-bold {{ $isKeluarMode ? 'bg-ttdk-neutral-100 text-ttdk-black' : 'bg-ttdk-brand-subtle text-ttdk-brand-700' }}">
                                        <i class="fa-solid {{ $isKeluarMode ? 'fa-right-from-bracket' : 'fa-right-to-bracket' }}" aria-hidden="true"></i>
                                        <span>{{ $isKeluarMode ? 'Absen Keluar' : 'Absen Masuk' }}</span>
                                    </span>
                                </div>
                                <span id="wizard-step-counter" class="text-xs sm:text-sm font-bold text-ttdk-neutral-700 tabular-nums shrink-0">
                                    Langkah 1 dari {{ $totalSteps }}
                                </span>
                            </div>

                            {{-- Progress Bar Visual --}}
                            <div class="w-full h-2 rounded-full bg-ttdk-neutral-100 overflow-hidden" aria-hidden="true">
                                <div
                                    id="wizard-progress-bar"
                                    class="h-full bg-ttdk-brand-700 rounded-full transition-all duration-200 motion-reduce:transition-none"
                                    style="width: {{ round((1 / $totalSteps) * 100, 2) }}%;"
                                ></div>
                            </div>

                            {{-- Tombol Tab Langkah --}}
                            <nav aria-label="Tahapan Absensi" class="grid {{ $isKeluarMode ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-3' }} gap-2">
                                @php
                                    $wizardSteps = $isKeluarMode
                                        ? [
                                            1 => ['label' => '1. Foto'],
                                            2 => ['label' => '2. Lokasi'],
                                            3 => ['label' => '3. Kegiatan'],
                                            4 => ['label' => '4. Kirim'],
                                        ]
                                        : [
                                            1 => ['label' => '1. Foto'],
                                            2 => ['label' => '2. Lokasi'],
                                            3 => ['label' => '3. Kirim'],
                                        ];
                                @endphp
                                @foreach ($wizardSteps as $stepNum => $stepMeta)
                                    <button
                                        type="button"
                                        data-step-indicator="{{ $stepNum }}"
                                        @if ($stepNum === 1) aria-current="step" @endif
                                        class="min-h-11 px-3 py-2 rounded-xl border text-xs sm:text-sm font-bold flex items-center justify-center text-center transition cursor-pointer motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700 {{ $stepNum === 1 ? 'bg-ttdk-brand-700 border-ttdk-brand-700 text-white' : 'bg-white border-ttdk-neutral-200 text-ttdk-neutral-600' }}"
                                    >
                                        <span class="truncate">{{ $stepMeta['label'] }}</span>
                                    </button>
                                @endforeach
                            </nav>
                        </div>

                        {{-- LANGKAH 1: AMBIL FOTO WAJAH --}}
                        <div data-wizard-step="1" class="space-y-4 pt-1">
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <h2 data-step-heading tabindex="-1" class="text-base sm:text-lg font-extrabold text-ttdk-black focus:outline-none">
                                        1. Ambil Foto Wajah
                                    </h2>
                                    <p class="text-sm text-ttdk-neutral-700 leading-relaxed">
                                        {{ $wajibSelfie
                                            ? 'Tekan tombol Buka Kamera lalu arahkan wajah Anda ke kamera. Foto akan diambil otomatis saat wajah terdeteksi.'
                                            : 'Anda boleh membuka kamera untuk foto wajah otomatis atau langsung lanjut ke langkah cek lokasi.' }}
                                    </p>
                                </div>
                                <span
                                    id="selfie-badge"
                                    class="text-xs font-bold px-2.5 py-1 rounded-lg shrink-0 {{ $wajibSelfie ? 'bg-ttdk-warning-100 text-ttdk-warning-700 border border-ttdk-warning-500/40' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700 border border-ttdk-neutral-200' }}"
                                >
                                    {{ $wajibSelfie ? 'Wajib' : 'Opsional' }}
                                </span>
                            </div>

                            <div id="selfie-preview-wrapper" class="hidden relative overflow-hidden rounded-xl border border-ttdk-neutral-200 bg-ttdk-black aspect-4/3 max-h-72 mx-auto w-full">
                                <video id="selfie-video" autoplay playsinline muted class="w-full h-full object-cover hidden"></video>
                                <canvas id="selfie-overlay" class="pointer-events-none absolute inset-0 w-full h-full object-cover hidden" aria-hidden="true"></canvas>
                                <div
                                    id="face-status-pill"
                                    role="status"
                                    aria-live="polite"
                                    class="hidden pointer-events-none absolute bottom-3 left-1/2 -translate-x-1/2 max-w-[92%] rounded-full bg-ttdk-black/75 px-3.5 py-1.5 text-xs sm:text-sm font-bold text-white shadow-sm backdrop-blur-xs text-center"
                                >
                                    Memuat deteksi wajah...
                                </div>
                                <img id="selfie-snapshot" alt="Hasil foto wajah untuk absensi" width="720" height="540" class="w-full h-full object-cover hidden">
                                <canvas id="selfie-canvas" class="hidden"></canvas>
                            </div>

                            <p id="selfie-error" role="alert" class="hidden rounded-xl bg-ttdk-error-100 border border-ttdk-error-500/30 px-3.5 py-2.5 text-sm font-semibold text-ttdk-error-700"></p>

                            <div class="space-y-2.5">
                                <div class="flex items-center justify-center gap-3" role="group" aria-label="Kontrol kamera">
                                    <button
                                        type="button"
                                        id="btn-start-camera"
                                        title="Buka Kamera"
                                        aria-label="Buka Kamera"
                                        class="h-12 w-12 inline-flex items-center justify-center rounded-xl border-2 border-ttdk-neutral-300 bg-white text-lg text-ttdk-brand-700 hover:bg-ttdk-neutral-50 active:scale-[0.97] transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-white motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                    >
                                        <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                        <span class="sr-only">Buka Kamera</span>
                                    </button>

                                    <button
                                        type="button"
                                        id="btn-close-camera"
                                        title="Tutup Kamera"
                                        aria-label="Tutup Kamera"
                                        disabled
                                        class="h-12 w-12 inline-flex items-center justify-center rounded-xl border border-ttdk-neutral-300 bg-white text-lg text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 active:scale-[0.97] transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-white motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                    >
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                        <span class="sr-only">Tutup Kamera</span>
                                    </button>

                                    <button
                                        type="button"
                                        id="btn-retake-selfie"
                                        title="Foto Ulang"
                                        aria-label="Foto Ulang"
                                        disabled
                                        class="h-12 w-12 inline-flex items-center justify-center rounded-xl border border-ttdk-neutral-300 bg-white text-lg text-ttdk-black hover:bg-ttdk-neutral-50 active:scale-[0.97] transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-white motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                    >
                                        <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                                        <span class="sr-only">Foto Ulang</span>
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    id="btn-capture-selfie"
                                    class="hidden w-full min-h-14 inline-flex items-center justify-center gap-2.5 px-5 py-3 rounded-xl bg-ttdk-brand-700 text-white text-base font-bold hover:bg-ttdk-brand-800 active:scale-[0.99] transition cursor-pointer motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                >
                                    <i class="fa-solid fa-camera-retro" aria-hidden="true"></i>
                                    <span>Ambil Foto Manual</span>
                                </button>
                            </div>

                            <div class="pt-3 border-t border-ttdk-neutral-100">
                                <button
                                    type="button"
                                    id="btn-step1-next"
                                    @disabled($wajibSelfie)
                                    class="w-full min-h-14 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-base font-bold transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                >
                                    <span id="label-step1-next">{{ $wajibSelfie ? 'Lanjut ke Cek Lokasi' : 'Lewati, Lanjut Cek Lokasi' }}</span>
                                    <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        {{-- LANGKAH 2: CEK LOKASI ANDA --}}
                        <div data-wizard-step="2" class="hidden space-y-4 pt-1">
                            <div class="space-y-1">
                                <h2 data-step-heading tabindex="-1" class="text-base sm:text-lg font-extrabold text-ttdk-black focus:outline-none">
                                    2. Cek Lokasi Anda
                                </h2>
                                <p class="text-sm text-ttdk-neutral-700 leading-relaxed">
                                    Pastikan GPS di HP Anda aktif, lalu tekan tombol di bawah untuk mengecek posisi Anda.
                                </p>
                            </div>

                            <button
                                type="button"
                                id="btn-check-location"
                                class="w-full min-h-14 flex items-center justify-center gap-2.5 px-5 py-3.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 active:scale-[0.99] text-white font-bold text-base transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                            >
                                <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                                <span id="label-check-location">Cek Lokasi Sekarang</span>
                            </button>

                            <div id="wizard-gps-banner" role="status" aria-live="polite" class="hidden rounded-xl border p-4 space-y-1">
                                <p id="wizard-gps-title" class="text-sm sm:text-base font-bold"></p>
                                <p id="wizard-gps-desc" class="text-sm leading-relaxed"></p>
                            </div>

                            <div class="pt-3 border-t border-ttdk-neutral-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-3">
                                <button
                                    type="button"
                                    id="btn-step2-prev"
                                    class="min-h-12 sm:w-36 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-ttdk-neutral-300 bg-white text-sm font-bold text-ttdk-black hover:bg-ttdk-neutral-50 transition cursor-pointer motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                >
                                    <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                                    <span>Kembali</span>
                                </button>

                                <button
                                    type="button"
                                    id="btn-step2-next"
                                    disabled
                                    class="min-h-14 flex-1 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-base font-bold transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                >
                                    <span>{{ $isKeluarMode ? 'Lanjut Tulis Kegiatan' : 'Lanjut Kirim Absen' }}</span>
                                    <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        {{-- LANGKAH 3 (KHUSUS ABSEN KELUAR): TULIS KEGIATAN HARI INI --}}
                        @if ($isKeluarMode)
                            <div data-wizard-step="3" class="hidden space-y-4 pt-1">
                                <div class="space-y-1">
                                    <h2 data-step-heading tabindex="-1" class="text-base sm:text-lg font-extrabold text-ttdk-black focus:outline-none">
                                        3. Tulis Kegiatan Hari Ini
                                    </h2>
                                    <p class="text-sm text-ttdk-neutral-700 leading-relaxed">
                                        Ceritakan secara singkat pekerjaan atau pelayanan yang Anda lakukan hari ini sebelum absen keluar.
                                    </p>
                                </div>

                                <div class="space-y-2">
                                    <label for="input-kegiatan-harian" class="block text-sm font-bold text-ttdk-black">
                                        Kegiatan Hari Ini <span class="text-ttdk-error-700" aria-hidden="true">*</span><span class="sr-only"> (wajib diisi)</span>
                                    </label>
                                    <textarea
                                        id="input-kegiatan-harian"
                                        name="kegiatan_harian"
                                        rows="4"
                                        minlength="10"
                                        maxlength="2000"
                                        required
                                        aria-describedby="kegiatan-hint kegiatan-char-count"
                                        placeholder="Contoh: Melayani pasien di loket pendaftaran dan mencatat laporan kunjungan harian."
                                        class="w-full scroll-mb-36 px-4 py-3 text-base border border-ttdk-neutral-300 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-700 focus:outline-none focus:ring-2 focus:ring-ttdk-brand-700/25"
                                    ></textarea>
                                    <div class="flex items-center justify-between gap-2 text-xs sm:text-sm">
                                        <span id="kegiatan-hint" aria-live="polite" class="font-semibold text-ttdk-neutral-600">
                                            Minimal 10 huruf
                                        </span>
                                        <span id="kegiatan-char-count" class="font-mono font-semibold text-ttdk-neutral-600 tabular-nums">
                                            0 / 2000
                                        </span>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-ttdk-neutral-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-3">
                                    <button
                                        type="button"
                                        id="btn-step3-keluar-prev"
                                        class="min-h-12 sm:w-36 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-ttdk-neutral-300 bg-white text-sm font-bold text-ttdk-black hover:bg-ttdk-neutral-50 transition cursor-pointer motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                    >
                                        <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                                        <span>Kembali</span>
                                    </button>

                                    <button
                                        type="button"
                                        id="btn-step3-keluar-next"
                                        disabled
                                        class="min-h-14 flex-1 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 text-white text-base font-bold transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                    >
                                        <span>Lanjut Kirim Absen</span>
                                        <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        @endif

                        {{-- LANGKAH TERAKHIR: PERIKSA & KIRIM --}}
                        <div data-wizard-step="{{ $totalSteps }}" class="hidden space-y-4 pt-1">
                            <div class="space-y-1">
                                <h2 data-step-heading tabindex="-1" class="text-base sm:text-lg font-extrabold text-ttdk-black focus:outline-none">
                                    {{ $totalSteps }}. Periksa dan Kirim {{ $isKeluarMode ? 'Absen Keluar' : 'Absen Masuk' }}
                                </h2>
                                <p class="text-sm text-ttdk-neutral-700 leading-relaxed">
                                    Pastikan data di bawah sudah benar, lalu tekan tombol kirim.
                                </p>
                            </div>

                            <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-4 space-y-3 text-sm">
                                <div class="flex items-center gap-3">
                                    <img id="confirm-selfie-thumb" alt="Foto wajah yang akan dikirim" width="56" height="56" class="hidden w-14 h-14 rounded-xl object-cover border border-ttdk-neutral-200 shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-semibold text-ttdk-neutral-600">Foto Wajah</p>
                                        <p id="confirm-selfie-text" class="font-bold text-ttdk-black truncate mt-0.5">Tanpa foto (opsional)</p>
                                    </div>
                                </div>

                                <div class="border-t border-ttdk-neutral-200 pt-3">
                                    <p class="text-xs font-semibold text-ttdk-neutral-600">Lokasi Anda</p>
                                    <p id="confirm-lokasi-text" class="font-bold text-ttdk-brand-700 mt-0.5">Belum dicek</p>
                                </div>

                                @if ($isKeluarMode)
                                    <div class="border-t border-ttdk-neutral-200 pt-3">
                                        <p class="text-xs font-semibold text-ttdk-neutral-600">Kegiatan Hari Ini</p>
                                        <p id="confirm-kegiatan-text" class="text-ttdk-black whitespace-pre-line break-words mt-0.5">-</p>
                                    </div>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-ttdk-neutral-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-3">
                                <button
                                    type="button"
                                    id="btn-confirm-prev"
                                    class="min-h-12 sm:w-36 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-ttdk-neutral-300 bg-white text-sm font-bold text-ttdk-black hover:bg-ttdk-neutral-50 transition cursor-pointer motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                >
                                    <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                                    <span>Kembali</span>
                                </button>

                                @if (! $isKeluarMode)
                                    <button
                                        type="button"
                                        id="btn-presensi-masuk"
                                        disabled
                                        class="min-h-14 flex-1 inline-flex items-center justify-center gap-2.5 px-5 py-3.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 active:scale-[0.99] text-white font-bold text-base transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                    >
                                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                                        <span id="label-masuk">Catat Absen Masuk</span>
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        id="btn-presensi-keluar"
                                        disabled
                                        class="min-h-14 flex-1 inline-flex items-center justify-center gap-2.5 px-5 py-3.5 rounded-xl bg-ttdk-black hover:bg-ttdk-neutral-800 active:scale-[0.99] text-white font-bold text-base transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                                    >
                                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                                        <span id="label-keluar">Catat Absen Keluar</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </section>
                @endif
            </div>

            {{-- Kolom Pendukung: Ringkasan Hari Ini, Riwayat, dan Detail Lokasi (Collapsible) --}}
            <div class="lg:col-span-5 space-y-4">
                {{-- Ringkasan Kehadiran Hari Ini (disembunyikan saat presensi sudah lengkap agar tidak duplikat) --}}
                @unless ($presensiLengkap)
                    <section
                        aria-label="Ringkasan Kehadiran Hari Ini"
                        class="bg-white border border-ttdk-neutral-200 rounded-2xl p-4 sm:p-5 space-y-3"
                    >
                        <h2 class="text-sm sm:text-base font-extrabold text-ttdk-black">
                            Ringkasan Hari Ini
                        </h2>

                        <div class="grid grid-cols-3 gap-2.5">
                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-3 text-center min-w-0">
                                <p class="text-xs font-semibold text-ttdk-neutral-600">Masuk</p>
                                <p id="time-in" class="text-base sm:text-lg font-extrabold text-ttdk-black mt-0.5 tabular-nums">
                                    {{ $jamMasukFormatted ?? '--:--' }}
                                </p>
                                <p id="loc-in" class="text-xs text-ttdk-neutral-600 truncate mt-0.5">
                                    {{ $absensiHariIni?->lokasiMasuk?->nama_lokasi ?? 'Belum' }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-3 text-center min-w-0">
                                <p class="text-xs font-semibold text-ttdk-neutral-600">Keluar</p>
                                <p id="time-out" class="text-base sm:text-lg font-extrabold text-ttdk-black mt-0.5 tabular-nums">
                                    {{ $jamKeluarFormatted ?? '--:--' }}
                                </p>
                                <p id="loc-out" class="text-xs text-ttdk-neutral-600 truncate mt-0.5">
                                    {{ $absensiHariIni?->lokasiKeluar?->nama_lokasi ?? 'Belum' }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 p-3 text-center min-w-0">
                                <p class="text-xs font-semibold text-ttdk-neutral-600">Lama</p>
                                <p id="work-duration" class="text-base sm:text-lg font-extrabold text-ttdk-black mt-0.5 tabular-nums">
                                    {{ $durasiFormatted ?? '--' }}
                                </p>
                                <p class="text-xs font-semibold text-ttdk-brand-700 truncate mt-0.5">
                                    {{ $absensiHariIni?->status ?? 'Hadir' }}
                                </p>
                            </div>
                        </div>
                    </section>
                @endunless

                {{-- Riwayat 5 Hari Terakhir --}}
                <section
                    aria-label="Riwayat Absensi Terakhir"
                    class="bg-white border border-ttdk-neutral-200 rounded-2xl overflow-hidden"
                >
                    <div class="flex items-center justify-between px-4 sm:px-5 py-3 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50">
                        <h2 class="text-sm sm:text-base font-extrabold text-ttdk-black">
                            Riwayat 5 Hari Terakhir
                        </h2>
                        <a
                            href="{{ route("{$routePrefix}.index") }}"
                            class="min-h-11 inline-flex items-center px-2.5 -mr-2 text-xs sm:text-sm font-bold text-ttdk-brand-700 hover:underline rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                        >
                            Lihat semua
                        </a>
                    </div>

                    <div class="divide-y divide-ttdk-neutral-100">
                        @forelse ($riwayatTerbaru as $riwayat)
                            <div class="px-4 sm:px-5 py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-ttdk-black">
                                        {{ $riwayat->tanggal->locale('id')->translatedFormat('d M Y') }}
                                    </p>
                                    <p class="text-xs text-ttdk-neutral-600 truncate mt-0.5">
                                        {{ $riwayat->lokasiMasuk?->nama_lokasi ?? 'Lokasi tercatat' }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2 shrink-0 text-right">
                                    <div class="text-xs sm:text-sm tabular-nums">
                                        <span class="font-bold text-ttdk-brand-700">{{ $riwayat->jam_masuk ? substr((string) $riwayat->jam_masuk, 0, 5) : '--:--' }}</span>
                                        <span class="text-ttdk-neutral-600 mx-0.5">-</span>
                                        <span class="font-bold text-ttdk-black">{{ $riwayat->jam_keluar ? substr((string) $riwayat->jam_keluar, 0, 5) : '--:--' }}</span>
                                    </div>
                                    <span class="inline-flex items-center rounded-lg bg-ttdk-brand-subtle px-2 py-0.5 text-xs font-bold text-ttdk-brand-700">
                                        {{ $riwayat->status }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="px-5 py-6 text-center">
                                <p class="text-sm text-ttdk-neutral-600">
                                    Belum ada riwayat absensi. Lakukan absen masuk untuk memulai catatan harian Anda.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </section>

                {{-- Detail Teknis GPS & Daftar Titik Puskesmas (Tertutup Secara Default) --}}
                <details class="bg-white border border-ttdk-neutral-200 rounded-2xl overflow-hidden group">
                    <summary class="min-h-12 px-4 sm:px-5 py-3 flex items-center justify-between gap-3 cursor-pointer select-none hover:bg-ttdk-neutral-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <i class="fa-solid fa-location-dot text-ttdk-brand-700 text-sm shrink-0" aria-hidden="true"></i>
                            <span class="text-sm font-bold text-ttdk-black truncate">
                                Detail lokasi dan titik Puskesmas
                            </span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span
                                id="location-badge"
                                class="text-xs font-bold px-2.5 py-0.5 rounded-lg bg-ttdk-neutral-100 text-ttdk-neutral-700"
                            >
                                Belum dicek
                            </span>
                            <i class="fa-solid fa-chevron-down text-xs text-ttdk-neutral-600 transition-transform group-open:rotate-180 motion-reduce:transition-none" aria-hidden="true"></i>
                        </div>
                    </summary>

                    <div class="px-4 sm:px-5 pb-4 pt-2 border-t border-ttdk-neutral-100 space-y-3">
                        <div
                            id="gps-status"
                            class="flex items-start gap-2.5 p-3 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200"
                        >
                            <i id="gps-icon" class="fa-solid fa-satellite-dish text-ttdk-neutral-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                            <div class="min-w-0">
                                <p id="gps-title" class="text-xs sm:text-sm font-bold text-ttdk-black">
                                    Lokasi belum diperiksa
                                </p>
                                <p id="gps-description" class="text-xs text-ttdk-neutral-700 mt-0.5 leading-relaxed">
                                    Izinkan akses lokasi pada browser lalu tekan Cek Lokasi Sekarang.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="bg-ttdk-neutral-50 border border-ttdk-neutral-200 rounded-xl p-2.5">
                                <p class="text-xs font-semibold text-ttdk-neutral-600">Latitude</p>
                                <p id="latitude" class="text-xs font-bold font-mono text-ttdk-black mt-0.5 break-all">--</p>
                            </div>
                            <div class="bg-ttdk-neutral-50 border border-ttdk-neutral-200 rounded-xl p-2.5">
                                <p class="text-xs font-semibold text-ttdk-neutral-600">Longitude</p>
                                <p id="longitude" class="text-xs font-bold font-mono text-ttdk-black mt-0.5 break-all">--</p>
                            </div>
                            <div class="bg-ttdk-neutral-50 border border-ttdk-neutral-200 rounded-xl p-2.5">
                                <p class="text-xs font-semibold text-ttdk-neutral-600">Akurasi GPS</p>
                                <p id="gps-accuracy" class="text-xs font-bold text-ttdk-black mt-0.5">--</p>
                            </div>
                            <div class="bg-ttdk-neutral-50 border border-ttdk-neutral-200 rounded-xl p-2.5">
                                <p class="text-xs font-semibold text-ttdk-neutral-600">Jarak Terdekat</p>
                                <p id="gps-distance" class="text-xs font-bold text-ttdk-black mt-0.5">Belum divalidasi</p>
                            </div>
                        </div>

                        @if ($daftarLokasi->isNotEmpty())
                            <div class="pt-2 border-t border-ttdk-neutral-100">
                                <p class="text-xs font-bold text-ttdk-neutral-700 mb-2">
                                    Titik Layanan PKM Merdeka ({{ $daftarLokasi->count() }})
                                </p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($daftarLokasi as $lok)
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-ttdk-neutral-50 border border-ttdk-neutral-200 px-2.5 py-1 text-xs font-semibold text-ttdk-neutral-700">
                                            <i class="fa-solid fa-map-pin text-[11px] text-ttdk-brand-700" aria-hidden="true"></i>
                                            <span>{{ $lok->nama_lokasi }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </details>
            </div>
        </div>
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'dashboard', 'placement' => 'bottom'])
@endsection

@push('scripts')
@unless ($presensiLengkap)
<script src="{{ asset('vendor/face-api/face-api.js') }}" defer></script>
@endunless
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

    const FACE_API_MODEL_URL = @js(asset('models/face-api'));
    const FACE_MODEL_TIMEOUT_MS = 3000;
    const FACE_MANUAL_FALLBACK_MS = 3000;
    const FACE_HOLD_DURATION_MS = 1200;
    const FACE_DETECT_INTERVAL_MS = 220;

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
        faceModelLoaded: false,
        faceModelPromise: null,
        faceDetectTimer: null,
        manualCaptureTimer: null,
        faceDetectSession: 0,
        faceStableSince: null,
        kegiatanHarian: '',
        deviceId: getOrCreateDeviceId(),
        loading: false,
    };

    // 1. Waktu Server WIB Realtime
    const serverNowMs = @js(now('Asia/Jakarta')->timestamp * 1000);
    const serverOffsetMs = serverNowMs - Date.now();
    const serverClockEl = document.getElementById('server-clock');
    const dateEl = document.getElementById('current-date');
    const clockTimeFormatter = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
    const clockDateFormatter = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    function updateClock() {
        const now = new Date(Date.now() + serverOffsetMs);
        const formattedTime = clockTimeFormatter.format(now).replaceAll('.', ':');

        if (serverClockEl) {
            serverClockEl.textContent = `${formattedTime} WIB`;
        }
        if (dateEl) {
            dateEl.textContent = clockDateFormatter.format(now);
        }
    }

    updateClock();
    setInterval(updateClock, 15000);

    const wizardRoot = document.getElementById('presensi-wizard');
    if (!wizardRoot) {
        return;
    }

    // 2. Referensi DOM
    const stepPanels = wizardRoot.querySelectorAll('[data-wizard-step]');
    const stepIndicators = wizardRoot.querySelectorAll('[data-step-indicator]');
    const wizardStepCounter = document.getElementById('wizard-step-counter');
    const wizardProgressBar = document.getElementById('wizard-progress-bar');

    const btnStep1Next = document.getElementById('btn-step1-next');
    const labelStep1Next = document.getElementById('label-step1-next');
    const btnCheckLocation = document.getElementById('btn-check-location');
    const labelCheckLocation = document.getElementById('label-check-location');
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
    const selfieOverlay = document.getElementById('selfie-overlay');
    const faceStatusPill = document.getElementById('face-status-pill');
    const selfieSnapshot = document.getElementById('selfie-snapshot');
    const selfieCanvas = document.getElementById('selfie-canvas');
    const selfieError = document.getElementById('selfie-error');
    const btnStartCamera = document.getElementById('btn-start-camera');
    const btnCaptureSelfie = document.getElementById('btn-capture-selfie');
    const btnCloseCamera = document.getElementById('btn-close-camera');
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
            confirmSelfieText.textContent = 'Foto wajah siap dikirim';
        } else {
            confirmSelfieThumb.classList.add('hidden');
            confirmSelfieText.textContent = 'Tanpa foto (opsional)';
        }

        if (state.currentLokasiName) {
            confirmLokasiText.textContent = state.currentJarak !== null && state.currentJarak !== undefined
                ? `${state.currentLokasiName} (${state.currentJarak.toLocaleString('id-ID')} meter)`
                : state.currentLokasiName;
        } else {
            confirmLokasiText.textContent = 'Belum dicek';
        }

        if (confirmKegiatanText) {
            confirmKegiatanText.textContent = state.kegiatanHarian.trim() || '-';
        }
    }

    function syncStepIndicatorAccessibility() {
        const maxReachable = getMaxReachableStep();
        stepIndicators.forEach((btn) => {
            const indicatorStep = Number(btn.getAttribute('data-step-indicator'));
            const isReachable = indicatorStep <= maxReachable;
            const baseClass = 'min-h-11 px-3 py-2 rounded-xl border text-xs sm:text-sm font-bold flex items-center justify-center text-center transition motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700';

            if (indicatorStep === state.currentStep) {
                btn.className = `${baseClass} bg-ttdk-brand-700 border-ttdk-brand-700 text-white cursor-pointer`;
                btn.setAttribute('aria-current', 'step');
                btn.removeAttribute('aria-disabled');
            } else if (indicatorStep < state.currentStep) {
                btn.className = `${baseClass} bg-ttdk-brand-subtle border-ttdk-brand-200 text-ttdk-brand-700 cursor-pointer`;
                btn.removeAttribute('aria-current');
                btn.removeAttribute('aria-disabled');
            } else if (isReachable) {
                btn.className = `${baseClass} bg-white border-ttdk-neutral-200 text-ttdk-neutral-700 cursor-pointer`;
                btn.removeAttribute('aria-current');
                btn.removeAttribute('aria-disabled');
            } else {
                btn.className = `${baseClass} bg-white border-ttdk-neutral-200 text-ttdk-neutral-600 opacity-55 cursor-not-allowed`;
                btn.removeAttribute('aria-current');
                btn.setAttribute('aria-disabled', 'true');
            }
        });
    }

    function goToStep(targetStep, shouldFocusHeading = false) {
        const clamped = Math.max(1, Math.min(state.totalSteps, targetStep));
        if (clamped !== 1) {
            if (state.cameraStream && !state.selfieDataUrl) {
                resetSelfieState();
            } else {
                stopCameraStream();
            }
        }
        state.currentStep = clamped;

        let activePanel = null;
        stepPanels.forEach((panel) => {
            const panelStep = Number(panel.getAttribute('data-wizard-step'));
            const isActive = panelStep === clamped;
            panel.classList.toggle('hidden', !isActive);
            if (isActive) {
                activePanel = panel;
            }
        });

        syncStepIndicatorAccessibility();

        if (wizardStepCounter) {
            wizardStepCounter.textContent = `Langkah ${clamped} dari ${state.totalSteps}`;
        }

        if (wizardProgressBar) {
            const percent = Math.round((clamped / state.totalSteps) * 100);
            wizardProgressBar.style.width = `${percent}%`;
        }

        if (clamped === state.totalSteps) {
            refreshConfirmationSummary();
        }

        syncButtons();

        if (shouldFocusHeading && activePanel) {
            const heading = activePanel.querySelector('[data-step-heading]');
            if (heading) {
                heading.focus({ preventScroll: true });
            }
        }
    }

    function clearFaceOverlay() {
        if (!selfieOverlay) {
            return;
        }
        const ctx = selfieOverlay.getContext('2d');
        if (ctx) {
            ctx.clearRect(0, 0, selfieOverlay.width, selfieOverlay.height);
        }
    }

    function setFaceStatus(message, tone = 'neutral') {
        if (!faceStatusPill) {
            return;
        }
        if (!message) {
            faceStatusPill.classList.add('hidden');
            faceStatusPill.textContent = '';
            return;
        }

        const toneClasses = {
            neutral: 'bg-ttdk-black/75 text-white',
            warning: 'bg-ttdk-warning-700/90 text-white',
            success: 'bg-ttdk-success-700/90 text-white',
        };

        faceStatusPill.className = `pointer-events-none absolute bottom-3 left-1/2 -translate-x-1/2 max-w-[92%] rounded-full px-3.5 py-1.5 text-xs sm:text-sm font-bold shadow-sm backdrop-blur-xs text-center ${toneClasses[tone] || toneClasses.neutral}`;
        faceStatusPill.textContent = message;
    }

    function drawFaceOverlay(boxes, isValid) {
        if (!selfieOverlay || !selfieVideo.videoWidth || !selfieVideo.videoHeight) {
            return;
        }

        if (selfieOverlay.width !== selfieVideo.videoWidth || selfieOverlay.height !== selfieVideo.videoHeight) {
            selfieOverlay.width = selfieVideo.videoWidth;
            selfieOverlay.height = selfieVideo.videoHeight;
        }

        const ctx = selfieOverlay.getContext('2d');
        if (!ctx) {
            return;
        }

        const rootStyles = getComputedStyle(document.documentElement);
        const validStroke = rootStyles.getPropertyValue('--ttdk-color-green-500').trim() || '#3cc14e';
        const warnStroke = rootStyles.getPropertyValue('--ttdk-color-yellow-500').trim() || '#eebb04';

        ctx.clearRect(0, 0, selfieOverlay.width, selfieOverlay.height);
        ctx.lineWidth = Math.max(3, Math.round(selfieOverlay.width * 0.006));
        ctx.strokeStyle = isValid ? validStroke : warnStroke;

        boxes.forEach((box) => {
            const radius = 14;
            const x = box.x;
            const y = box.y;
            const w = box.width;
            const h = box.height;

            ctx.beginPath();
            ctx.moveTo(x + radius, y);
            ctx.lineTo(x + w - radius, y);
            ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
            ctx.lineTo(x + w, y + h - radius);
            ctx.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
            ctx.lineTo(x + radius, y + h);
            ctx.quadraticCurveTo(x, y + h, x, y + h - radius);
            ctx.lineTo(x, y + radius);
            ctx.quadraticCurveTo(x, y, x + radius, y);
            ctx.closePath();
            ctx.stroke();
        });
    }

    function clearManualCaptureTimer() {
        if (state.manualCaptureTimer) {
            clearTimeout(state.manualCaptureTimer);
            state.manualCaptureTimer = null;
        }
    }

    function scheduleManualCaptureFallback(sessionId) {
        clearManualCaptureTimer();
        if (!btnCaptureSelfie.classList.contains('hidden')) {
            return;
        }
        state.manualCaptureTimer = setTimeout(() => {
            state.manualCaptureTimer = null;
            if (sessionId !== state.faceDetectSession || !state.cameraStream || state.selfieDataUrl) {
                return;
            }
            btnCaptureSelfie.classList.remove('hidden');
        }, FACE_MANUAL_FALLBACK_MS);
    }

    function stopFaceDetection() {
        state.faceDetectSession += 1;
        if (state.faceDetectTimer) {
            clearTimeout(state.faceDetectTimer);
            state.faceDetectTimer = null;
        }
        clearManualCaptureTimer();
        state.faceStableSince = null;
        clearFaceOverlay();
        if (selfieOverlay) {
            selfieOverlay.classList.add('hidden');
        }
        setFaceStatus(null);
    }

    function waitForFaceApi(timeoutMs) {
        if (typeof window.faceapi !== 'undefined' && window.faceapi.nets?.tinyFaceDetector) {
            return Promise.resolve(true);
        }

        return new Promise((resolve) => {
            const startedAt = Date.now();
            const interval = setInterval(() => {
                if (typeof window.faceapi !== 'undefined' && window.faceapi.nets?.tinyFaceDetector) {
                    clearInterval(interval);
                    resolve(true);
                    return;
                }
                if (Date.now() - startedAt >= timeoutMs) {
                    clearInterval(interval);
                    resolve(false);
                }
            }, 200);
        });
    }

    async function ensureFaceModelLoaded() {
        if (state.faceModelLoaded) {
            return true;
        }
        const startedAt = Date.now();
        const apiReady = await waitForFaceApi(FACE_MODEL_TIMEOUT_MS);
        if (!apiReady) {
            return false;
        }
        const remainingMs = Math.max(0, FACE_MODEL_TIMEOUT_MS - (Date.now() - startedAt));
        if (!state.faceModelPromise) {
            state.faceModelPromise = window.faceapi.nets.tinyFaceDetector
                .loadFromUri(FACE_API_MODEL_URL)
                .then(() => {
                    state.faceModelLoaded = true;
                    return true;
                })
                .catch(() => {
                    state.faceModelPromise = null;
                    return false;
                });
        }

        const timeoutPromise = new Promise((resolve) => {
            setTimeout(() => resolve(false), remainingMs);
        });

        return Promise.race([state.faceModelPromise, timeoutPromise]);
    }

    function stopCameraStream() {
        stopFaceDetection();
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

    async function runFaceDetectionLoop(sessionId) {
        if (sessionId !== state.faceDetectSession || !state.cameraStream) {
            return;
        }

        if (selfieVideo.readyState < 2 || !selfieVideo.videoWidth || !selfieVideo.videoHeight) {
            state.faceDetectTimer = setTimeout(() => runFaceDetectionLoop(sessionId), FACE_DETECT_INTERVAL_MS);
            return;
        }

        try {
            const detections = await window.faceapi.detectAllFaces(
                selfieVideo,
                new window.faceapi.TinyFaceDetectorOptions({
                    inputSize: 224,
                    scoreThreshold: 0.55,
                })
            );

            if (sessionId !== state.faceDetectSession || !state.cameraStream) {
                return;
            }

            const vw = selfieVideo.videoWidth;
            const vh = selfieVideo.videoHeight;

            if (!detections.length) {
                state.faceStableSince = null;
                clearFaceOverlay();
                setFaceStatus('Arahkan wajah Anda ke kamera...', 'neutral');
                if (!state.manualCaptureTimer) {
                    scheduleManualCaptureFallback(sessionId);
                }
            } else if (detections.length > 1) {
                clearManualCaptureTimer();
                state.faceStableSince = null;
                drawFaceOverlay(detections.map((d) => d.box), false);
                setFaceStatus('Terdeteksi lebih dari 1 wajah. Pastikan hanya wajah Anda.', 'warning');
            } else {
                clearManualCaptureTimer();
                const box = detections[0].box;
                const centerX = box.x + box.width / 2;
                const centerY = box.y + box.height / 2;
                const isLargeEnough = box.width >= vw * 0.16 && box.height >= vh * 0.16;
                const isCentered = centerX >= vw * 0.1 && centerX <= vw * 0.9 && centerY >= vh * 0.1 && centerY <= vh * 0.9;

                if (!isLargeEnough) {
                    state.faceStableSince = null;
                    drawFaceOverlay([box], false);
                    setFaceStatus('Dekatkan wajah Anda ke kamera...', 'warning');
                } else if (!isCentered) {
                    state.faceStableSince = null;
                    drawFaceOverlay([box], false);
                    setFaceStatus('Posisikan wajah di tengah kamera...', 'warning');
                } else {
                    drawFaceOverlay([box], true);
                    if (!state.faceStableSince) {
                        state.faceStableSince = Date.now();
                    }

                    const elapsed = Date.now() - state.faceStableSince;
                    if (elapsed >= FACE_HOLD_DURATION_MS) {
                        setFaceStatus('Mengambil foto...', 'success');
                        captureSelfie();
                        return;
                    }

                    const remaining = Math.max(1, Math.ceil((FACE_HOLD_DURATION_MS - elapsed) / 1000));
                    setFaceStatus(`Wajah terdeteksi! Tahan posisi (${remaining})...`, 'success');
                }
            }
        } catch (err) {
            if (sessionId !== state.faceDetectSession) {
                return;
            }
            stopFaceDetection();
            setSelfieError('Deteksi wajah otomatis terganggu. Gunakan tombol Ambil Foto Manual di bawah.');
            btnCaptureSelfie.classList.remove('hidden');
            return;
        }

        if (sessionId === state.faceDetectSession && state.cameraStream) {
            state.faceDetectTimer = setTimeout(() => runFaceDetectionLoop(sessionId), FACE_DETECT_INTERVAL_MS);
        }
    }

    async function startCamera() {
        setSelfieError(null);

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setSelfieError('Browser ini belum mendukung kamera langsung. Pastikan halaman dibuka lewat HTTPS atau perbarui browser Anda.');
            return;
        }

        try {
            stopCameraStream();
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 540 } },
                audio: false,
            });
            state.cameraStream = stream;
            state.selfieDataUrl = null;
            selfieVideo.srcObject = stream;
            try {
                await selfieVideo.play();
            } catch (playErr) {
                // Abaikan jika browser sudah autoplay
            }

            selfiePreviewWrapper.classList.remove('hidden');
            selfieVideo.classList.remove('hidden');
            selfieSnapshot.classList.add('hidden');
            btnCaptureSelfie.classList.add('hidden');

            if (selfieOverlay) {
                selfieOverlay.classList.remove('hidden');
            }
            selfieBadge.className = 'text-xs font-bold px-2.5 py-1 rounded-lg shrink-0 bg-ttdk-blue-100 text-ttdk-blue-700 border border-ttdk-blue-500/30';
            selfieBadge.textContent = 'Mendeteksi...';
            setFaceStatus('Memuat deteksi wajah...', 'neutral');
            syncButtons();

            const sessionId = state.faceDetectSession;
            scheduleManualCaptureFallback(sessionId);
            const modelReady = await ensureFaceModelLoaded();

            if (sessionId !== state.faceDetectSession || !state.cameraStream) {
                return;
            }

            if (!modelReady) {
                stopFaceDetection();
                selfieBadge.className = `text-xs font-bold px-2.5 py-1 rounded-lg shrink-0 ${
                    state.wajibSelfie
                        ? 'bg-ttdk-warning-100 text-ttdk-warning-700 border border-ttdk-warning-500/40'
                        : 'bg-ttdk-neutral-100 text-ttdk-neutral-700 border border-ttdk-neutral-200'
                }`;
                selfieBadge.textContent = state.wajibSelfie ? 'Wajib' : 'Opsional';
                setSelfieError('Deteksi wajah otomatis gagal dimuat. Gunakan tombol Ambil Foto Manual di bawah.');
                btnCaptureSelfie.classList.remove('hidden');
                return;
            }

            setFaceStatus('Arahkan wajah Anda ke kamera...', 'neutral');
            runFaceDetectionLoop(sessionId);
        } catch (err) {
            setSelfieError('Kamera tidak bisa dibuka. Mohon izinkan akses kamera pada browser Anda lalu coba lagi.');
        }
    }

    function captureSelfie() {
        if (!state.cameraStream || !selfieVideo.videoWidth) {
            setSelfieError('Kamera masih bersiap. Tunggu sebentar lalu coba lagi.');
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

        // Watermark waktu WIB & lokasi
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

        ctx.fillStyle = 'rgba(0, 0, 0, 0.6)';
        ctx.fillRect(0, ch - 36, cw, 36);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 12px sans-serif';
        ctx.fillText(`${wibNow} WIB | ${locLabel}`, 10, ch - 14);

        const dataUrl = selfieCanvas.toDataURL('image/jpeg', 0.75);
        state.selfieDataUrl = dataUrl;

        stopCameraStream();
        selfieVideo.classList.add('hidden');
        selfieSnapshot.src = dataUrl;
        selfieSnapshot.classList.remove('hidden');
        btnCaptureSelfie.classList.add('hidden');

        selfieBadge.className = 'text-xs font-bold px-2.5 py-1 rounded-lg shrink-0 bg-ttdk-success-100 text-ttdk-success-700 border border-ttdk-success-500/30';
        selfieBadge.textContent = 'Foto Siap';
        syncButtons();
    }

    function resetSelfieState() {
        stopCameraStream();
        state.selfieDataUrl = null;
        selfiePreviewWrapper.classList.add('hidden');
        selfieVideo.classList.add('hidden');
        selfieSnapshot.classList.add('hidden');
        btnCaptureSelfie.classList.add('hidden');
        selfieBadge.className = `text-xs font-bold px-2.5 py-1 rounded-lg shrink-0 ${
            state.wajibSelfie
                ? 'bg-ttdk-warning-100 text-ttdk-warning-700 border border-ttdk-warning-500/40'
                : 'bg-ttdk-neutral-100 text-ttdk-neutral-700 border border-ttdk-neutral-200'
        }`;
        selfieBadge.textContent = state.wajibSelfie ? 'Wajib' : 'Opsional';
        syncButtons();
    }

    function showFeedback(type, message) {
        const isSuccess = type === 'success';
        feedbackBox.className = `flex items-start justify-between gap-3 px-4 py-3.5 rounded-2xl border text-sm sm:text-base motion-reduce:transition-none ${
            isSuccess
                ? 'bg-ttdk-success-100 border-ttdk-success-500/30 text-ttdk-black'
                : 'bg-ttdk-error-100 border-ttdk-error-500/30 text-ttdk-error-700'
        }`;
        feedbackIcon.className = `fa-solid ${
            isSuccess ? 'fa-circle-check text-ttdk-success-700' : 'fa-circle-exclamation text-ttdk-error-700'
        } mt-0.5 text-lg shrink-0`;
        feedbackMessage.textContent = message;
        feedbackBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function syncButtons() {
        const completed = state.sudahMasuk && state.sudahKeluar;
        const selfieReady = isSelfieReady();
        const kegiatanReady = isKegiatanReady();
        const isStreaming = Boolean(state.cameraStream);
        const hasPhoto = Boolean(state.selfieDataUrl);

        btnStartCamera.disabled = state.loading || completed || isStreaming || hasPhoto;
        if (btnCloseCamera) {
            btnCloseCamera.disabled = state.loading || !isStreaming;
        }
        btnRetakeSelfie.disabled = state.loading || completed || !hasPhoto;
        btnStep1Next.disabled = state.loading || !selfieReady;
        if (labelStep1Next) {
            labelStep1Next.textContent = (state.wajibSelfie || state.selfieDataUrl)
                ? 'Lanjut ke Cek Lokasi'
                : 'Lewati, Lanjut Cek Lokasi';
        }

        btnCheckLocation.disabled = state.loading || completed;
        if (state.locationValid) {
            btnCheckLocation.className = 'w-full min-h-12 flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border-2 border-ttdk-brand-700 bg-white text-ttdk-brand-700 hover:bg-ttdk-brand-subtle font-bold text-sm transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700';
            if (labelCheckLocation) {
                labelCheckLocation.textContent = 'Cek Ulang Lokasi';
            }
        } else {
            btnCheckLocation.className = 'w-full min-h-14 flex items-center justify-center gap-2.5 px-5 py-3.5 rounded-xl bg-ttdk-brand-700 hover:bg-ttdk-brand-800 active:scale-[0.99] text-white font-bold text-base transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700';
            if (labelCheckLocation) {
                labelCheckLocation.textContent = 'Cek Lokasi Sekarang';
            }
        }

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

        syncStepIndicatorAccessibility();
    }

    function setLocationStatus(type, title, description) {
        const themes = {
            loading: {
                badge: 'bg-ttdk-blue-100 text-ttdk-blue-700',
                badgeText: 'Memeriksa...',
                box: 'bg-ttdk-blue-100/50 border-ttdk-blue-200',
                banner: 'bg-ttdk-blue-100/50 border-ttdk-blue-200 text-ttdk-black',
                icon: 'fa-spinner fa-spin text-ttdk-blue-700',
            },
            success: {
                badge: 'bg-ttdk-success-100 text-ttdk-success-700',
                badgeText: 'Lokasi Sesuai',
                box: 'bg-ttdk-success-100/70 border-ttdk-success-500/30',
                banner: 'bg-ttdk-success-100 border-ttdk-success-500/30 text-ttdk-success-700',
                icon: 'fa-circle-check text-ttdk-success-700',
            },
            error: {
                badge: 'bg-ttdk-error-100 text-ttdk-error-700',
                badgeText: 'Tidak Sesuai',
                box: 'bg-ttdk-error-100/70 border-ttdk-error-500/30',
                banner: 'bg-ttdk-error-100 border-ttdk-error-500/30 text-ttdk-error-700',
                icon: 'fa-circle-xmark text-ttdk-error-700',
            },
            idle: {
                badge: 'bg-ttdk-neutral-100 text-ttdk-neutral-700',
                badgeText: 'Belum dicek',
                box: 'bg-ttdk-neutral-50 border-ttdk-neutral-200',
                banner: 'hidden',
                icon: 'fa-satellite-dish text-ttdk-neutral-600',
            },
        };

        const theme = themes[type] || themes.idle;
        gpsTitle.textContent = title;
        gpsDescription.textContent = description;
        gpsStatus.className = `flex items-start gap-2.5 p-3 rounded-xl border ${theme.box}`;
        gpsIcon.className = `fa-solid ${theme.icon} mt-0.5 shrink-0`;
        locationBadge.className = `text-xs font-bold px-2.5 py-0.5 rounded-lg shrink-0 ${theme.badge}`;
        locationBadge.textContent = theme.badgeText;

        if (wizardGpsBanner) {
            if (type === 'idle') {
                wizardGpsBanner.className = 'hidden rounded-xl border p-4 space-y-1';
            } else {
                wizardGpsBanner.className = `rounded-xl border p-4 space-y-1 ${theme.banner}`;
                wizardGpsTitle.textContent = title;
                wizardGpsDesc.textContent = description;
            }
        }
    }

    function getBrowserPosition() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Browser Anda tidak mendukung fitur lokasi GPS.'));
                return;
            }

            navigator.geolocation.getCurrentPosition(
                resolve,
                (geoError) => {
                    const messages = {
                        1: 'Izin lokasi masih ditolak. Aktifkan izin lokasi di browser lalu tekan Cek Lokasi Sekarang.',
                        2: 'Lokasi HP tidak terbaca. Pastikan GPS HP dalam keadaan aktif lalu coba lagi.',
                        3: 'Waktu pengecekan GPS habis. Pindah ke area yang sinyalnya lebih jelas lalu coba lagi.',
                    };
                    reject(new Error(messages[geoError.code] || 'Gagal membaca lokasi GPS perangkat.'));
                },
                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0,
                }
            );
        });
    }

    // 3. Cek Lokasi ke Server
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
            'Sedang mengecek posisi Anda...',
            'Mohon tunggu sebentar, sistem sedang membaca koordinat GPS HP Anda.'
        );

        try {
            const position = await getBrowserPosition();
            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;
            const accuracy = position.coords.accuracy;

            latitudeEl.textContent = latitude.toFixed(7);
            longitudeEl.textContent = longitude.toFixed(7);
            accuracyEl.textContent = `Sekitar ${Math.round(accuracy)} meter`;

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
                distanceEl.textContent = result.lokasi || 'Area Layanan';
            }

            if (!response.ok || !result.valid) {
                throw new Error(result.message || 'Lokasi Anda belum sesuai titik absen Puskesmas.');
            }

            state.currentLocation = { latitude, longitude, accuracy };
            state.currentLokasiName = result.lokasi || null;
            state.currentJarak = result.jarak ?? null;
            state.locationValid = true;

            const locTitle = result.lokasi
                ? `Lokasi sesuai: ${result.lokasi}`
                : 'Lokasi berhasil diperiksa';

            setLocationStatus(
                'success',
                locTitle,
                result.message || 'Anda dapat melanjutkan ke langkah berikutnya.'
            );

            window.showOperationAlert?.({
                icon: 'success',
                title: 'Lokasi Sesuai',
                text: result.message || 'Lokasi berhasil diperiksa.',
                reload: false,
            });
        } catch (error) {
            state.locationValid = false;
            setLocationStatus('error', 'Lokasi belum sesuai', error.message);

            window.showOperationAlert?.({
                icon: 'error',
                title: 'Pengecekan Lokasi Gagal',
                text: error.message || 'Lokasi Anda belum memenuhi syarat absensi.',
                reload: false,
            });
        } finally {
            state.loading = false;
            syncButtons();
        }
    }

    // 4. Kirim Absen Masuk / Keluar
    async function submitAttendance(type) {
        if (!state.locationValid || !state.currentLocation) {
            showFeedback('error', 'Mohon cek lokasi Anda terlebih dahulu.');
            goToStep(2);
            return;
        }

        const isMasuk = type === 'masuk';
        if (!isMasuk && !isKegiatanReady()) {
            showFeedback('error', 'Mohon isi kegiatan hari ini minimal 10 huruf sebelum absen keluar.');
            goToStep(3);
            return;
        }

        const targetBtn = isMasuk ? btnMasuk : btnKeluar;
        const targetEndpoint = isMasuk ? endpoints.masuk : endpoints.keluar;
        const previousHtml = targetBtn.innerHTML;

        state.loading = true;
        syncButtons();
        targetBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Sedang menyimpan...</span>';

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
                throw new Error(result.message || 'Gagal menyimpan data absensi.');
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
                shiftStatusBadge.className = 'inline-flex items-center gap-1.5 rounded-lg bg-ttdk-success-100 border border-ttdk-success-500/30 px-2.5 py-1 text-xs font-bold text-ttdk-success-700';
                shiftStatusBadge.innerHTML = '<i class="fa-solid fa-circle-check text-xs" aria-hidden="true"></i><span>Absen Hari Ini Selesai</span>';
            } else if (state.sudahMasuk) {
                shiftStatusBadge.className = 'inline-flex items-center gap-1.5 rounded-lg bg-ttdk-brand-subtle border border-ttdk-brand-200 px-2.5 py-1 text-xs font-bold text-ttdk-brand-700';
                shiftStatusBadge.innerHTML = '<i class="fa-solid fa-clock text-xs" aria-hidden="true"></i><span>Sudah Masuk</span>';
            }

            state.locationValid = false;
            state.currentLocation = null;
            resetSelfieState();

            setLocationStatus(
                'idle',
                'Absensi berhasil disimpan',
                state.sudahKeluar
                    ? 'Absen masuk dan keluar hari ini sudah tercatat.'
                    : 'Silakan lakukan absen keluar saat jam pulang.'
            );

            showFeedback('success', result.message);

            window.showOperationAlert?.({
                icon: 'success',
                title: isMasuk ? 'Absen Masuk Berhasil' : 'Absen Keluar Berhasil',
                text: result.message || 'Data absensi berhasil disimpan.',
                reload: true,
            });
        } catch (error) {
            targetBtn.innerHTML = previousHtml;
            showFeedback('error', error.message);

            window.showOperationAlert?.({
                icon: 'error',
                title: 'Absensi Gagal',
                text: error.message || 'Gagal menyimpan data absensi.',
                reload: false,
            });
        } finally {
            state.loading = false;
            syncButtons();
        }
    }

    // Pengikatan Event
    btnStartCamera.addEventListener('click', startCamera);
    btnCaptureSelfie.addEventListener('click', captureSelfie);
    btnCloseCamera?.addEventListener('click', () => {
        resetSelfieState();
        setSelfieError(null);
        syncButtons();
        btnStartCamera.focus();
    });
    btnRetakeSelfie.addEventListener('click', startCamera);
    window.addEventListener('pagehide', stopCameraStream);

    btnStep1Next.addEventListener('click', () => {
        if (isSelfieReady()) {
            goToStep(2, true);
        }
    });

    btnCheckLocation.addEventListener('click', checkLocation);
    btnStep2Prev.addEventListener('click', () => goToStep(1, true));
    btnStep2Next.addEventListener('click', () => {
        if (state.locationValid) {
            goToStep(3, true);
        }
    });

    if (inputKegiatanHarian) {
        inputKegiatanHarian.addEventListener('focus', () => {
            setTimeout(() => {
                inputKegiatanHarian.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 150);
        });

        inputKegiatanHarian.addEventListener('input', () => {
            state.kegiatanHarian = inputKegiatanHarian.value;
            const len = state.kegiatanHarian.trim().length;
            kegiatanCharCount.textContent = `${state.kegiatanHarian.length} / 2000`;
            if (len >= 10) {
                kegiatanHint.textContent = 'Sudah siap dikirim';
                kegiatanHint.className = 'font-bold text-ttdk-success-700';
                inputKegiatanHarian.removeAttribute('aria-invalid');
            } else {
                kegiatanHint.textContent = `Minimal 10 huruf (kurang ${Math.max(0, 10 - len)} lagi)`;
                kegiatanHint.className = 'font-semibold text-ttdk-neutral-600';
                if (len > 0) {
                    inputKegiatanHarian.setAttribute('aria-invalid', 'true');
                } else {
                    inputKegiatanHarian.removeAttribute('aria-invalid');
                }
            }
            syncButtons();
        });
    }

    if (btnStep3KeluarPrev) {
        btnStep3KeluarPrev.addEventListener('click', () => goToStep(2, true));
    }
    if (btnStep3KeluarNext) {
        btnStep3KeluarNext.addEventListener('click', () => {
            if (isKegiatanReady()) {
                goToStep(4, true);
            }
        });
    }

    btnConfirmPrev.addEventListener('click', () => {
        goToStep(state.totalSteps - 1, true);
    });

    stepIndicators.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = Number(btn.getAttribute('data-step-indicator'));
            if (target <= getMaxReachableStep()) {
                goToStep(target, true);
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
