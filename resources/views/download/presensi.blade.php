<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#128f8a">
    <title>Unduh Aplikasi Presensi | PKM Merdeka</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    />
    <script src="https://kit.fontawesome.com/85dac319f7.js" crossorigin="anonymous" defer></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-(--ttdk-bg-page) text-(--ttdk-text-icon-primary) font-sans antialiased">
    {{-- Top Navigation --}}
    <header class="bg-white border-b border-ttdk-neutral-200 sticky top-0 z-20">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-3">
            <a
                href="{{ $user !== null ? $user->homeUrl() : route('login') }}"
                class="flex items-center gap-3 min-w-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700 rounded-xl"
            >
                @if (is_file(public_path('storage/images/logo.svg')))
                    <img
                        src="{{ asset('storage/images/logo.svg') }}"
                        alt="Logo PKM Merdeka"
                        width="40"
                        height="40"
                        class="w-10 h-10 object-contain shrink-0"
                    />
                @else
                    <div class="w-10 h-10 rounded-xl bg-ttdk-brand-100 border border-ttdk-brand-200 flex items-center justify-center shrink-0">
                        <img
                            src="https://cdn.punyasain.my.id/puskesmas-merdeka/logo.svg"
                            alt="Logo PKM Merdeka"
                            width="32"
                            height="32"
                            class="w-8 h-8 object-contain"
                        />
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="text-sm font-bold text-ttdk-black leading-tight truncate">PKM Merdeka</p>
                    <p class="text-xs font-medium text-ttdk-neutral-600 truncate">Sistem Informasi Puskesmas</p>
                </div>
            </a>

            <div class="flex items-center gap-2 shrink-0">
                @if ($user !== null)
                    <a
                        href="{{ $user->homeUrl() }}"
                        class="min-h-11 inline-flex items-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 transition"
                    >
                        <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                        <span>Dashboard</span>
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="min-h-11 inline-flex items-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 transition"
                    >
                        <i class="fa-solid fa-right-to-bracket text-xs text-ttdk-brand-700" aria-hidden="true"></i>
                        <span>Masuk Web</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    {{-- Main Content --}}
    <main
        class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10"
        x-data="{
            platform: @js($detectedPlatform),
            copied: false,
            copyError: false,
            init() {
                if (this.platform !== 'ios' && navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1) {
                    this.platform = 'ios';
                }
            },
            get platformLabel() {
                if (this.platform === 'android') {
                    return 'Android';
                }
                if (this.platform === 'ios') {
                    return 'iOS (iPhone / iPad)';
                }
                if (this.platform === 'chrome_web') {
                    return 'Chrome Website';
                }
                return 'Browser Web';
            },
            get platformMessage() {
                if (this.platform === 'android') {
                    return 'Perangkat Anda mendukung instalasi file APK presensi secara langsung.';
                }
                if (this.platform === 'ios') {
                    return 'File APK hanya untuk Android. Gunakan presensi versi web dan tambahkan ke Layar Utama lewat Safari.';
                }
                if (this.platform === 'chrome_web') {
                    return 'Anda membuka halaman ini dari Chrome versi web. Gunakan presensi web atau salin tautan untuk dibuka di ponsel Android.';
                }
                return 'Anda membuka halaman ini dari browser web. Gunakan presensi web atau unduh APK untuk dipindahkan ke ponsel Android.';
            },
            async copyPageLink() {
                this.copyError = false;
                try {
                    await navigator.clipboard.writeText(window.location.href);
                    this.copied = true;
                    window.setTimeout(() => { this.copied = false; }, 3000);
                } catch {
                    this.copyError = true;
                }
            }
        }"
    >
        {{-- Detected Platform Banner --}}
        <div
            role="status"
            class="mb-6 rounded-2xl border px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
            :class="{
                'border-ttdk-success-200 bg-ttdk-success-50 text-ttdk-success-900': platform === 'android',
                'border-ttdk-info-200 bg-ttdk-info-50 text-ttdk-info-900': platform === 'ios',
                'border-ttdk-neutral-200 bg-white text-ttdk-neutral-900': platform === 'chrome_web' || platform === 'desktop_web',
            }"
        >
            <div class="flex items-start sm:items-center gap-3 min-w-0">
                <span
                    class="w-10 h-10 rounded-xl inline-flex items-center justify-center shrink-0"
                    :class="{
                        'bg-ttdk-success-100 text-ttdk-success-700': platform === 'android',
                        'bg-ttdk-info-100 text-ttdk-info-700': platform === 'ios',
                        'bg-ttdk-brand-100 text-ttdk-brand-700': platform === 'chrome_web' || platform === 'desktop_web',
                    }"
                >
                    <i
                        class="text-lg"
                        :class="{
                            'fa-brands fa-android': platform === 'android',
                            'fa-brands fa-apple': platform === 'ios',
                            'fa-brands fa-chrome': platform === 'chrome_web',
                            'fa-solid fa-globe': platform === 'desktop_web',
                        }"
                        aria-hidden="true"
                    ></i>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-bold">
                        Perangkat terdeteksi: <span x-text="platformLabel"></span>
                    </p>
                    <p class="text-xs opacity-90 mt-0.5" x-text="platformMessage"></p>
                </div>
            </div>

            <a
                x-show="platform !== 'android'"
                href="{{ $user !== null ? route('absensi.dashboard') : route('login') }}"
                class="min-h-10 shrink-0 inline-flex items-center justify-center gap-2 rounded-xl bg-ttdk-brand-700 px-3.5 py-2 text-xs font-bold text-white hover:bg-ttdk-brand-800 transition"
            >
                <i class="fa-solid fa-globe text-xs" aria-hidden="true"></i>
                <span>{{ $user !== null ? 'Buka Presensi Web' : 'Masuk Presensi Web' }}</span>
            </a>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,0.9fr)] gap-6 items-start">
            {{-- Left Column: Primary Download Card & Features --}}
            <div class="space-y-6">
                <section class="bg-white rounded-2xl border border-ttdk-neutral-200 p-5 sm:p-7 space-y-6">
                    <div class="space-y-2.5">
                        <div class="inline-flex items-center gap-2 rounded-lg bg-ttdk-brand-100 px-3 py-1 text-xs font-bold text-ttdk-brand-800">
                            <i class="fa-brands fa-android text-sm" aria-hidden="true"></i>
                            <span>Aplikasi Android (APK)</span>
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-extrabold text-ttdk-black tracking-tight leading-tight">
                            Unduh Aplikasi Presensi PKM Merdeka
                        </h1>

                        <p class="text-sm sm:text-base text-ttdk-neutral-600 leading-relaxed">
                            Aplikasi presensi harian pegawai UPTD Puskesmas Merdeka untuk pencatatan masuk dan pulang berbasis lokasi GPS, swafoto, pengajuan izin, serta notifikasi pengingat jadwal.
                        </p>
                    </div>

                    {{-- Metadata Grid --}}
                    <dl class="grid grid-cols-3 gap-3 rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-3.5 sm:p-4">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-ttdk-neutral-600">Versi</dt>
                            <dd class="text-sm font-bold text-ttdk-black mt-0.5 tabular-nums">
                                {{ $version ?? '[Belum diisi]' }}
                            </dd>
                        </div>
                        <div class="border-l border-ttdk-neutral-200 pl-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-ttdk-neutral-600">Ukuran</dt>
                            <dd class="text-sm font-bold text-ttdk-black mt-0.5 tabular-nums">
                                {{ $fileSize ?? '[Belum diisi]' }}
                            </dd>
                        </div>
                        <div class="border-l border-ttdk-neutral-200 pl-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-ttdk-neutral-600">Perangkat</dt>
                            <dd class="text-sm font-bold text-ttdk-black mt-0.5">
                                {{ $minAndroid }}
                            </dd>
                        </div>
                    </dl>

                    {{-- Download CTA --}}
                    <div class="space-y-3">
                        @if ($downloadUrl !== null)
                            <a
                                href="{{ $downloadUrl }}"
                                download
                                data-no-skeleton
                                class="w-full min-h-12 inline-flex items-center justify-center gap-2.5 rounded-xl bg-ttdk-brand-700 px-5 py-3.5 text-sm sm:text-base font-bold text-white hover:bg-ttdk-brand-800 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700"
                            >
                                <i class="fa-solid fa-download" aria-hidden="true"></i>
                                <span>Unduh APK Presensi</span>
                            </a>
                            @if ($updatedAt !== null)
                                <p class="text-xs text-ttdk-neutral-600 text-center">
                                    Pembaruan terakhir: <span class="font-semibold text-ttdk-neutral-800">{{ $updatedAt }}</span>
                                </p>
                            @endif
                        @else
                            <div
                                role="status"
                                class="rounded-xl border border-ttdk-warning-200 bg-ttdk-warning-50 px-4 py-3 text-xs sm:text-sm text-ttdk-warning-900 flex items-start gap-2.5"
                            >
                                <i class="fa-solid fa-circle-info mt-0.5 shrink-0 text-ttdk-warning-700" aria-hidden="true"></i>
                                <div>
                                    <p class="font-bold">File APK belum tersedia di storage.</p>
                                    <p class="mt-0.5 text-ttdk-warning-800">
                                        Letakkan berkas APK pada disk <code class="font-mono text-xs bg-white/80 px-1.5 py-0.5 rounded border border-ttdk-warning-200">{{ $storageDisk }}</code> di path <code class="font-mono text-xs bg-white/80 px-1.5 py-0.5 rounded border border-ttdk-warning-200">{{ $storagePath }}</code> (atau isi <code class="font-mono text-xs">PRESENSI_APP_DOWNLOAD_URL</code> di <code class="font-mono text-xs">.env</code>).
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                disabled
                                class="w-full min-h-12 inline-flex items-center justify-center gap-2.5 rounded-xl bg-ttdk-neutral-200 px-5 py-3.5 text-sm sm:text-base font-bold text-ttdk-neutral-600 cursor-not-allowed"
                            >
                                <i class="fa-solid fa-clock" aria-hidden="true"></i>
                                <span>File APK Sedang Disiapkan</span>
                            </button>
                        @endif

                        <button
                            type="button"
                            @click="copyPageLink()"
                            class="w-full min-h-11 inline-flex items-center justify-center gap-2 rounded-xl border border-ttdk-neutral-200 bg-white px-4 py-2.5 text-sm font-semibold text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 transition cursor-pointer"
                        >
                            <i class="fa-solid" :class="copied ? 'fa-check text-ttdk-success-700' : 'fa-link text-ttdk-neutral-600'" aria-hidden="true"></i>
                            <span x-text="copied ? 'Tautan halaman berhasil disalin' : 'Salin Tautan Halaman Unduhan'"></span>
                        </button>

                        <p x-show="copyError" x-cloak class="text-xs text-ttdk-error-700 text-center">
                            Browser tidak mengizinkan salin otomatis. Salin tautan langsung dari bilah alamat browser.
                        </p>
                    </div>
                </section>

                {{-- Real App Capabilities --}}
                <section aria-labelledby="fitur-heading" class="space-y-3">
                    <h2 id="fitur-heading" class="text-base font-bold text-ttdk-black px-1">
                        Layanan di Dalam Aplikasi
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-xl border border-ttdk-neutral-200 bg-white p-4 space-y-1.5">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-lg bg-ttdk-brand-100 text-ttdk-brand-700 inline-flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-location-dot text-sm" aria-hidden="true"></i>
                                </span>
                                <h3 class="text-sm font-bold text-ttdk-black">Presensi Lokasi &amp; Swafoto</h3>
                            </div>
                            <p class="text-xs text-ttdk-neutral-600 leading-relaxed">
                                Catat jam masuk dan pulang dengan validasi radius lokasi UPTD Puskesmas Merdeka serta swafoto langsung.
                            </p>
                        </div>

                        <div class="rounded-xl border border-ttdk-neutral-200 bg-white p-4 space-y-1.5">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-lg bg-ttdk-brand-100 text-ttdk-brand-700 inline-flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-file-signature text-sm" aria-hidden="true"></i>
                                </span>
                                <h3 class="text-sm font-bold text-ttdk-black">Pengajuan Izin &amp; Cuti</h3>
                            </div>
                            <p class="text-xs text-ttdk-neutral-600 leading-relaxed">
                                Kirim pengajuan izin, sakit, cuti, atau dinas luar beserta lampiran bukti dan pantau status persetujuannya.
                            </p>
                        </div>

                        <div class="rounded-xl border border-ttdk-neutral-200 bg-white p-4 space-y-1.5">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-lg bg-ttdk-brand-100 text-ttdk-brand-700 inline-flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-clipboard-list text-sm" aria-hidden="true"></i>
                                </span>
                                <h3 class="text-sm font-bold text-ttdk-black">Riwayat Kehadiran</h3>
                            </div>
                            <p class="text-xs text-ttdk-neutral-600 leading-relaxed">
                                Lihat ringkasan kehadiran bulanan, jam masuk dan pulang, serta catatan keterlambatan pribadi.
                            </p>
                        </div>

                        <div class="rounded-xl border border-ttdk-neutral-200 bg-white p-4 space-y-1.5">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-lg bg-ttdk-brand-100 text-ttdk-brand-700 inline-flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-bell text-sm" aria-hidden="true"></i>
                                </span>
                                <h3 class="text-sm font-bold text-ttdk-black">Notifikasi Pengingat</h3>
                            </div>
                            <p class="text-xs text-ttdk-neutral-600 leading-relaxed">
                                Terima pengingat jadwal presensi harian dan informasi status pengajuan langsung di ponsel Android.
                            </p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Right Column: Installation Guide & Web Fallback --}}
            <aside class="space-y-4">
                {{-- iOS Safari Guide (shown first on iOS) --}}
                <section
                    x-show="platform === 'ios'"
                    x-cloak
                    aria-labelledby="panduan-ios-heading"
                    class="bg-white rounded-2xl border border-ttdk-info-200 p-5 sm:p-6 space-y-4"
                >
                    <div>
                        <div class="inline-flex items-center gap-1.5 rounded-lg bg-ttdk-info-100 px-2.5 py-1 text-[11px] font-bold text-ttdk-info-800 mb-2">
                            <i class="fa-brands fa-apple" aria-hidden="true"></i>
                            <span>Rekomendasi untuk iPhone &amp; iPad</span>
                        </div>
                        <h2 id="panduan-ios-heading" class="text-base font-bold text-ttdk-black">
                            Pasang Pintasan Presensi di iOS
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Karena iOS tidak mendukung file APK, pasang pintasan presensi web langsung di Layar Utama Safari:
                        </p>
                    </div>

                    <ol class="space-y-3 text-sm">
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-info-700 text-white text-xs font-bold inline-flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <p class="text-xs text-ttdk-neutral-700 leading-relaxed">
                                Buka halaman <strong>Masuk Presensi Web</strong> menggunakan browser <strong>Safari</strong>.
                            </p>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-info-700 text-white text-xs font-bold inline-flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <p class="text-xs text-ttdk-neutral-700 leading-relaxed">
                                Ketuk ikon <strong>Bagikan (Share)</strong> di bagian bawah layar Safari.
                            </p>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-info-700 text-white text-xs font-bold inline-flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <p class="text-xs text-ttdk-neutral-700 leading-relaxed">
                                Pilih <strong>Tambah ke Layar Utama (Add to Home Screen)</strong> lalu ketuk <strong>Tambah</strong>.
                            </p>
                        </li>
                    </ol>
                </section>

                <section aria-labelledby="panduan-heading" class="bg-white rounded-2xl border border-ttdk-neutral-200 p-5 sm:p-6 space-y-4">
                    <div>
                        <h2 id="panduan-heading" class="text-base font-bold text-ttdk-black">
                            Panduan Instalasi di Android
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-1">
                            Karena aplikasi didistribusikan secara internal melalui berkas APK, ikuti langkah berikut saat memasang pertama kali:
                        </p>
                    </div>

                    <ol class="space-y-3.5 text-sm">
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-brand-700 text-white text-xs font-bold inline-flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <div>
                                <p class="font-semibold text-ttdk-black">Unduh berkas APK</p>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    Ketuk tombol <strong>Unduh APK Presensi</strong> dan tunggu proses unduhan selesai.
                                </p>
                            </div>
                        </li>

                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-brand-700 text-white text-xs font-bold inline-flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <div>
                                <p class="font-semibold text-ttdk-black">Buka berkas yang diunduh</p>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    Buka dari notifikasi browser atau melalui aplikasi <strong>File Manager</strong> di folder <strong>Download</strong>.
                                </p>
                            </div>
                        </li>

                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-brand-700 text-white text-xs font-bold inline-flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <div>
                                <p class="font-semibold text-ttdk-black">Izinkan instalasi sumber tidak dikenal</p>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    Jika muncul peringatan keamanan, pilih <strong>Setelan</strong> lalu aktifkan <strong>Izinkan dari sumber ini</strong>.
                                </p>
                            </div>
                        </li>

                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-brand-700 text-white text-xs font-bold inline-flex items-center justify-center shrink-0 mt-0.5">4</span>
                            <div>
                                <p class="font-semibold text-ttdk-black">Masuk dengan akun PKM Merdeka</p>
                                <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                    Buka aplikasi setelah terpasang, izinkan akses <strong>Lokasi (GPS)</strong> dan <strong>Kamera</strong>, lalu masuk memakai Username dan Kata Sandi Anda.
                                </p>
                            </div>
                        </li>
                    </ol>
                </section>

                <section class="rounded-2xl border border-ttdk-neutral-200 bg-white p-5 space-y-3">
                    <h2 class="text-sm font-bold text-ttdk-black">
                        Menggunakan iPhone atau Perangkat Lain?
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 leading-relaxed">
                        Pegawai tetap dapat melakukan presensi, melihat rekap bulanan, dan mengajukan izin langsung melalui versi web tanpa memasang aplikasi.
                    </p>
                    <a
                        href="{{ $user !== null ? route('absensi.dashboard') : route('login') }}"
                        class="min-h-11 w-full inline-flex items-center justify-center gap-2 rounded-xl border border-ttdk-brand-700 text-ttdk-brand-700 px-4 py-2.5 text-xs sm:text-sm font-bold hover:bg-ttdk-brand-100/50 transition"
                    >
                        <i class="fa-solid fa-globe text-xs" aria-hidden="true"></i>
                        <span>{{ $user !== null ? 'Buka Presensi Versi Web' : 'Masuk ke Presensi Web' }}</span>
                    </a>
                </section>
            </aside>
        </div>
    </main>

    {{-- Footer --}}
    <footer class="border-t border-ttdk-neutral-200 bg-white mt-auto">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-ttdk-neutral-600">
            <p>UPTD Puskesmas Merdeka &copy; {{ date('Y') }}</p>
            <p>Jika mengalami kendala instalasi, hubungi bagian Tata Usaha atau Admin Sistem.</p>
        </div>
    </footer>
</body>
</html>
