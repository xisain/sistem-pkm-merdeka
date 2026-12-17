@extends('layouts.app')

@section('title', 'Notifikasi Presensi Mobile — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';
        $defaultTarget = old('target', 'belum_masuk');
        $defaultTipe = old('tipe', 'presensi_masuk');
        $oldUserIds = old('user_ids', []);
    @endphp

    <div
        class="max-w-7xl mx-auto px-0 sm:px-2 lg:px-4 py-1 sm:py-4 pb-24 md:pb-6 space-y-4 sm:space-y-6"
        x-data="{
            target: @js($defaultTarget),
            tipe: @js($defaultTipe),
            searchUser: '',
            defaults: {
                presensi_masuk: {
                    title: 'Waktunya Presensi Masuk',
                    body: 'Ketuk notifikasi ini untuk langsung mengisi presensi masuk.',
                    route: '/presensi/masuk'
                },
                presensi_keluar: {
                    title: 'Waktunya Presensi Pulang',
                    body: 'Jangan lupa isi kegiatan harian dan presensi keluar sekarang.',
                    route: '/presensi/keluar'
                },
                riwayat: {
                    title: 'Rekap Presensi Tersedia',
                    body: 'Ketuk notifikasi ini untuk melihat riwayat dan rekap absensi Anda.',
                    route: '/riwayat'
                },
                umum: {
                    title: 'Pengingat Presensi PKM Merdeka',
                    body: 'Ketuk notifikasi ini untuk membuka beranda presensi.',
                    route: '/presensi'
                }
            }
        }"
    >
        @include('components.flash-alerts')

        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 sm:gap-4">
            <div>
                <h1 class="text-lg sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Kirim Notifikasi Presensi Mobile
                </h1>
                <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-0.5">
                    Kirim pengingat presensi masuk, presensi keluar, atau pengumuman langsung ke aplikasi mobile pegawai melalui Firebase Cloud Messaging (FCM).
                </p>
            </div>

            <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-semibold text-ttdk-brand-700 self-start md:self-center">
                <i class="fa-solid fa-bell text-[11px]" aria-hidden="true"></i>
                <span>Channel: presensi_reminder_channel</span>
            </span>
        </div>

        {{-- Ringkasan Perangkat & Target Hari Ini --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-4">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Pengguna Mobile Aktif</p>
                <p class="text-2xl font-extrabold text-ttdk-brand-700 tabular-nums mt-1">{{ $stats['total_pengguna'] }}</p>
                <p class="text-[11px] text-ttdk-neutral-600 mt-0.5">{{ $stats['total_perangkat'] }} perangkat terdaftar</p>
            </div>
            <div class="rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-4">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Belum Presensi Masuk</p>
                <p class="text-2xl font-extrabold {{ $stats['belum_masuk'] > 0 ? 'text-ttdk-warning-700' : 'text-ttdk-neutral-600' }} tabular-nums mt-1">{{ $stats['belum_masuk'] }}</p>
                <p class="text-[11px] text-ttdk-neutral-600 mt-0.5">Jadwal aktif {{ $today }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-4">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Belum Presensi Keluar</p>
                <p class="text-2xl font-extrabold {{ $stats['belum_pulang'] > 0 ? 'text-ttdk-blue-700' : 'text-ttdk-neutral-600' }} tabular-nums mt-1">{{ $stats['belum_pulang'] }}</p>
                <p class="text-[11px] text-ttdk-neutral-600 mt-0.5">Sudah masuk hari ini</p>
            </div>
            <div class="rounded-2xl bg-white border border-ttdk-neutral-100 shadow-ttdk-sm p-4">
                <p class="text-[11px] font-semibold text-ttdk-neutral-600 uppercase tracking-wide">Jadwal Otomatis</p>
                <p class="text-sm font-bold text-ttdk-black mt-1.5 tabular-nums">07:15 &middot; 11:25 &middot; 15:55</p>
                <p class="text-[11px] text-ttdk-neutral-600 mt-0.5">WIB (Asia/Jakarta)</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 items-start">
            {{-- Form Kirim Notifikasi --}}
            <div class="lg:col-span-2 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                    <h2 class="text-sm sm:text-base font-bold text-ttdk-black">
                        Kirim Pengingat / Notifikasi Manual
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Pengguna yang mengetuk notifikasi akan langsung diarahkan ke layar tujuan di aplikasi Flutter.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route("{$routePrefix}.notifikasi.send") }}"
                    class="p-4 sm:p-5 space-y-4 sm:space-y-5"
                >
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="target" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Target Penerima <span class="text-ttdk-error-700">*</span>
                            </label>
                            <select
                                id="target"
                                name="target"
                                x-model="target"
                                required
                                class="w-full min-h-11 py-2 pl-3 pr-8 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('target') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >
                                <option value="belum_masuk">Pegawai Belum Presensi Masuk ({{ $stats['belum_masuk'] }})</option>
                                <option value="belum_pulang">Pegawai Belum Presensi Keluar ({{ $stats['belum_pulang'] }})</option>
                                <option value="semua">Semua Pengguna Aplikasi Mobile ({{ $stats['total_pengguna'] }})</option>
                                <option value="terpilih">Pilih Pegawai Tertentu</option>
                            </select>
                            @error('target')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tipe" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Layar Tujuan di Aplikasi <span class="text-ttdk-error-700">*</span>
                            </label>
                            <select
                                id="tipe"
                                name="tipe"
                                x-model="tipe"
                                required
                                class="w-full min-h-11 py-2 pl-3 pr-8 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('tipe') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >
                                <option value="presensi_masuk">Pengingat Presensi Masuk (/presensi/masuk)</option>
                                <option value="presensi_keluar">Pengingat Presensi Keluar (/presensi/keluar)</option>
                                <option value="riwayat">Riwayat &amp; Rekap Absensi (/riwayat)</option>
                                <option value="umum">Pengumuman Umum (/presensi)</option>
                            </select>
                            @error('tipe')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Pilih Pegawai Tertentu --}}
                    <div
                        x-show="target === 'terpilih'"
                        x-cloak
                        class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/40 p-3.5 space-y-3"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <p class="text-xs font-bold text-ttdk-black">
                                Pilih Penerima (hanya pegawai dengan aplikasi mobile aktif)
                            </p>
                            <input
                                type="text"
                                x-model="searchUser"
                                placeholder="Cari nama pegawai..."
                                aria-label="Cari nama pegawai"
                                class="w-full sm:w-56 min-h-9 px-3 py-1.5 text-xs border border-ttdk-neutral-200 rounded-lg bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none"
                            >
                        </div>

                        @if ($mobileUsers->isEmpty())
                            <p class="text-xs text-ttdk-neutral-600 py-2">
                                Belum ada pegawai yang mendaftarkan perangkat mobile (FCM token).
                            </p>
                        @else
                            <div class="max-h-56 overflow-y-auto divide-y divide-ttdk-neutral-100 rounded-lg border border-ttdk-neutral-200 bg-white">
                                @foreach ($mobileUsers as $mobileUser)
                                    @php
                                        $displayName = $mobileUser->pegawai?->nama ?? $mobileUser->name;
                                        $absensiToday = $mobileUser->absensi->first();
                                        $platforms = $mobileUser->fcmTokens->pluck('platform')->unique()->implode(', ');
                                    @endphp
                                    <label
                                        x-show="searchUser === '' || @js(strtolower($displayName)).includes(searchUser.toLowerCase())"
                                        class="flex items-center justify-between gap-3 px-3 py-2.5 cursor-pointer hover:bg-ttdk-brand-subtle/30"
                                    >
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <input
                                                type="checkbox"
                                                name="user_ids[]"
                                                value="{{ $mobileUser->id }}"
                                                {{ in_array($mobileUser->id, $oldUserIds, true) ? 'checked' : '' }}
                                                class="h-4 w-4 rounded border-ttdk-neutral-300 text-ttdk-brand-700 focus:ring-ttdk-brand-default/30"
                                            >
                                            <span class="min-w-0">
                                                <span class="block text-xs font-semibold text-ttdk-black truncate">{{ $displayName }}</span>
                                                <span class="block text-[11px] text-ttdk-neutral-600 truncate">
                                                    {{ $mobileUser->pegawai?->unit?->nama_unit ?? 'Tanpa Unit' }} &middot; {{ strtoupper($platforms) }}
                                                </span>
                                            </span>
                                        </span>
                                        <span class="shrink-0 text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $absensiToday?->jam_keluar ? 'bg-ttdk-success-100 text-ttdk-success-700' : ($absensiToday?->jam_masuk ? 'bg-ttdk-blue-100 text-ttdk-blue-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700') }}">
                                            @if ($absensiToday?->jam_keluar)
                                                Lengkap
                                            @elseif ($absensiToday?->jam_masuk)
                                                Masuk {{ substr((string) $absensiToday->jam_masuk, 0, 5) }}
                                            @elseif ($absensiToday)
                                                {{ $absensiToday->status }}
                                            @else
                                                Belum Masuk
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif

                        @error('user_ids')
                            <p class="text-xs text-ttdk-error-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="judul" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Judul Notifikasi <span class="font-normal text-ttdk-neutral-500">(Opsional — kosongkan untuk judul baku)</span>
                        </label>
                        <input
                            type="text"
                            id="judul"
                            name="judul"
                            maxlength="120"
                            value="{{ old('judul') }}"
                            :placeholder="defaults[tipe]?.title ?? ''"
                            class="w-full min-h-11 px-3 py-2 text-sm border rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-500 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('judul') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                        >
                        @error('judul')
                            <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="pesan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Isi Pesan <span class="font-normal text-ttdk-neutral-500">(Opsional — kosongkan untuk pesan baku)</span>
                        </label>
                        <textarea
                            id="pesan"
                            name="pesan"
                            rows="3"
                            maxlength="500"
                            :placeholder="defaults[tipe]?.body ?? ''"
                            class="w-full px-3 py-2.5 text-sm border rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-500 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('pesan') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                        >{{ old('pesan') }}</textarea>
                        @error('pesan')
                            <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end pt-1">
                        <button
                            type="submit"
                            class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-paper-plane text-xs" aria-hidden="true"></i>
                            <span>Kirim Notifikasi Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Riwayat Pengiriman Terbaru --}}
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                    <h2 class="text-sm sm:text-base font-bold text-ttdk-black">
                        Riwayat Pengiriman Terbaru
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        10 pengiriman notifikasi manual terakhir.
                    </p>
                </div>

                <div class="divide-y divide-ttdk-neutral-100">
                    @forelse ($riwayatKirim as $log)
                        <div class="px-4 py-3 space-y-1">
                            <p class="text-xs font-semibold text-ttdk-black">{{ $log->deskripsi }}</p>
                            <div class="flex items-center justify-between gap-2 text-[11px] text-ttdk-neutral-600">
                                <span>Oleh: {{ $log->actor?->name ?? 'Sistem' }}</span>
                                <span class="tabular-nums">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d M H:i') }} WIB</span>
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-ttdk-neutral-600">
                            Belum ada riwayat pengiriman notifikasi manual.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'notifikasi', 'placement' => 'bottom'])
@endsection
