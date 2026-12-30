@extends('layouts.app')

@section('title', 'Pengaturan Jam & Shift Absensi — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';
        $hasActiveFilter = request()->hasAny(['search', 'unit_id', 'shift_tim']);
        $defaultMobileTab = $errors->hasAny(['wajib_selfie', 'maks_akurasi_gps_meter', 'daftar_ip_kantor'])
            ? 'keamanan'
            : (request()->hasAny(['search', 'unit_id', 'shift_tim', 'page']) ? 'shift' : 'jadwal');
    @endphp

    <div
        class="max-w-7xl mx-auto px-0 sm:px-2 lg:px-4 py-1 sm:py-4 pb-24 md:pb-6 space-y-3 sm:space-y-6"
        x-data="{
            mobileTab: @js($defaultMobileTab),
            tabs: ['jadwal', 'keamanan', 'shift'],
            switchTabByOffset(offset) {
                const idx = this.tabs.indexOf(this.mobileTab);
                const next = this.tabs[(idx + offset + this.tabs.length) % this.tabs.length];
                this.mobileTab = next;
                this.$nextTick(() => document.getElementById('tab-' + next)?.focus());
            }
        }"
    >
        @include('components.flash-alerts')

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 sm:gap-4">
            <div>
                <h1 class="text-lg sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Pengaturan Jam &amp; Shift Absensi
                </h1>
                <p class="hidden sm:block text-xs sm:text-sm text-ttdk-neutral-600 mt-1">
                    Atur jam masuk, jam pulang per hari, shift Sabtu Tim A/B, jadwal Kader Pustu, dan shift Satpam.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                <a
                    href="{{ route("{$routePrefix}.pengaturan.hari-libur.index") }}"
                    class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs sm:text-sm font-semibold text-ttdk-error-700 bg-white border border-ttdk-error-200 rounded-xl hover:bg-ttdk-error-50 transition-colors shrink-0"
                >
                    <i class="fa-solid fa-calendar-xmark text-xs" aria-hidden="true"></i>
                    <span>Penetapan Hari Libur</span>
                </a>
                <a
                    href="{{ route("{$routePrefix}.pengaturan.shift-satpam.index") }}"
                    class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs sm:text-sm font-semibold text-ttdk-brand-700 bg-white border border-ttdk-brand-200 rounded-xl hover:bg-ttdk-brand-subtle transition-colors shrink-0"
                >
                    <i class="fa-solid fa-calendar-week text-xs" aria-hidden="true"></i>
                    <span>Kelola Shift &amp; Jadwal Satpam</span>
                    @if ($satpamCount > 0)
                        <span class="inline-flex items-center rounded-full bg-ttdk-brand-700 px-2 py-0.5 text-[10px] font-bold text-white tabular-nums">
                            {{ $satpamCount }}
                        </span>
                    @endif
                </a>
            </div>
        </div>

        {{-- Mobile Segmented Tab Bar --}}
        <div
            class="md:hidden grid grid-cols-3 gap-1 rounded-xl bg-white border border-ttdk-neutral-200 p-1 shadow-ttdk-sm"
            role="tablist"
            aria-label="Kategori Pengaturan Absensi"
            @keydown.arrow-right.prevent="switchTabByOffset(1)"
            @keydown.arrow-left.prevent="switchTabByOffset(-1)"
        >
            <button
                type="button"
                id="tab-jadwal"
                role="tab"
                aria-controls="panel-jadwal"
                :aria-selected="(mobileTab === 'jadwal').toString()"
                :tabindex="mobileTab === 'jadwal' ? 0 : -1"
                @click="mobileTab = 'jadwal'"
                class="min-h-11 px-2 py-2 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                :class="mobileTab === 'jadwal' ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700'"
            >
                Jam Kerja
            </button>
            <button
                type="button"
                id="tab-keamanan"
                role="tab"
                aria-controls="panel-keamanan"
                :aria-selected="(mobileTab === 'keamanan').toString()"
                :tabindex="mobileTab === 'keamanan' ? 0 : -1"
                @click="mobileTab = 'keamanan'"
                class="min-h-11 px-2 py-2 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                :class="mobileTab === 'keamanan' ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700'"
            >
                Keamanan
            </button>
            <button
                type="button"
                id="tab-shift"
                role="tab"
                aria-controls="panel-shift"
                :aria-selected="(mobileTab === 'shift').toString()"
                :tabindex="mobileTab === 'shift' ? 0 : -1"
                @click="mobileTab = 'shift'"
                class="min-h-11 px-2 py-2 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                :class="mobileTab === 'shift' ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700'"
            >
                Shift Tim
            </button>
        </div>

        {{-- Kartu 1: Pengaturan Jam Kerja & Keamanan --}}
        <div
            x-show="mobileTab === 'jadwal' || mobileTab === 'keamanan'"
            class="md:block! bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden"
        >
            <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-ttdk-black">
                        Konfigurasi Jam Kerja &amp; Keamanan
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Pulang cepat tetap diperbolehkan dan otomatis ditandai pada rekap absensi bulanan.
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-semibold text-ttdk-brand-700 self-start sm:self-center">
                    <i class="fa-solid fa-clock text-[11px]" aria-hidden="true"></i>
                    <span>WIB (Asia/Jakarta)</span>
                </span>
            </div>

            <form
                method="POST"
                action="{{ route("{$routePrefix}.pengaturan.update") }}"
                class="p-4 sm:p-6 space-y-5 sm:space-y-6"
            >
                @csrf
                @method('PUT')

                <div id="panel-jadwal" role="tabpanel" aria-labelledby="tab-jadwal" x-show="mobileTab === 'jadwal'" class="md:block! space-y-5 sm:space-y-6">
                <div class="rounded-xl border border-ttdk-brand-100 bg-ttdk-brand-subtle/40 p-3.5 sm:p-4 text-xs text-ttdk-neutral-700 space-y-1.5">
                    <p class="font-bold text-ttdk-brand-800">
                        <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                        Aturan Shift Tim A, Tim B &amp; Kader Pustu
                    </p>
                    <ul class="list-disc list-inside space-y-1">
                        <li><span class="font-semibold text-ttdk-black">Tim A</span> masuk pada <span class="font-semibold">Sabtu Ganjil</span> (Sabtu ke-1, ke-3, dan ke-5 dalam bulan).</li>
                        <li><span class="font-semibold text-ttdk-black">Tim B</span> masuk pada <span class="font-semibold">Sabtu Genap</span> (Sabtu ke-2 dan ke-4 dalam bulan).</li>
                        <li>Jika besok harinya (Sabtu) tim pegawai masuk, jam pulang hari <span class="font-semibold text-ttdk-black">Jumat</span> mengikuti jadwal <em>Jumat (Sabtu Masuk)</em>; jika besok Sabtu libur, mengikuti <em>Jumat (Sabtu Libur)</em>.</li>
                        <li><span class="font-semibold text-ttdk-black">Kader Pustu</span> masuk setiap <span class="font-semibold">Senin – Sabtu</span> (Minggu libur) dengan jam kerja khusus Kader Pustu di bawah ini.</li>
                        <li><span class="font-semibold text-ttdk-black">Satpam (Shift)</span> menggunakan jadwal rotasi harian (<span class="font-semibold">PAGI, MALAM, 24JAM, OFF</span>) termasuk shift lintas hari yang dikelola pada halaman <em>Kelola Shift &amp; Jadwal Satpam</em>.</li>
                    </ul>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="jam_masuk" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Jam Masuk Standar <span class="text-ttdk-error-700">*</span>
                        </label>
                        <input
                            type="time"
                            id="jam_masuk"
                            name="jam_masuk"
                            value="{{ old('jam_masuk', $pengaturan->formatShortTime($pengaturan->jam_masuk)) }}"
                            required
                            class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jam_masuk') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                        >
                        @error('jam_masuk')
                            <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="toleransi_terlambat_menit" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Toleransi Terlambat (Menit) <span class="text-ttdk-error-700">*</span>
                        </label>
                        <input
                            type="number"
                            id="toleransi_terlambat_menit"
                            name="toleransi_terlambat_menit"
                            min="0"
                            max="240"
                            value="{{ old('toleransi_terlambat_menit', $pengaturan->toleransi_terlambat_menit) }}"
                            required
                            class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('toleransi_terlambat_menit') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                        >
                        @error('toleransi_terlambat_menit')
                            <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="batas_awal_masuk" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Batas Awal Absen Masuk (Opsional)
                        </label>
                        <input
                            type="time"
                            id="batas_awal_masuk"
                            name="batas_awal_masuk"
                            value="{{ old('batas_awal_masuk', $pengaturan->formatShortTime($pengaturan->batas_awal_masuk)) }}"
                            class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('batas_awal_masuk') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                        >
                        @error('batas_awal_masuk')
                            <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="batas_akhir_pulang" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Batas Akhir Absen Pulang (Opsional)
                        </label>
                        <input
                            type="time"
                            id="batas_akhir_pulang"
                            name="batas_akhir_pulang"
                            value="{{ old('batas_akhir_pulang', $pengaturan->formatShortTime($pengaturan->batas_akhir_pulang)) }}"
                            class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('batas_akhir_pulang') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                        >
                        @error('batas_akhir_pulang')
                            <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="border-t border-ttdk-neutral-100 pt-5">
                    <h3 class="text-sm font-bold text-ttdk-black mb-3">
                        Jam Pulang per Pola Hari
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label for="jam_pulang_senin_kamis" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Pulang Senin – Kamis <span class="text-ttdk-error-700">*</span>
                            </label>
                            <input
                                type="time"
                                id="jam_pulang_senin_kamis"
                                name="jam_pulang_senin_kamis"
                                value="{{ old('jam_pulang_senin_kamis', $pengaturan->formatShortTime($pengaturan->jam_pulang_senin_kamis)) }}"
                                required
                                class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jam_pulang_senin_kamis') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >
                            @error('jam_pulang_senin_kamis')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="jam_pulang_jumat_sabtu_masuk" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Pulang Jumat (Sabtu Masuk) <span class="text-ttdk-error-700">*</span>
                            </label>
                            <input
                                type="time"
                                id="jam_pulang_jumat_sabtu_masuk"
                                name="jam_pulang_jumat_sabtu_masuk"
                                value="{{ old('jam_pulang_jumat_sabtu_masuk', $pengaturan->formatShortTime($pengaturan->jam_pulang_jumat_sabtu_masuk)) }}"
                                required
                                class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jam_pulang_jumat_sabtu_masuk') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >
                            @error('jam_pulang_jumat_sabtu_masuk')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="jam_pulang_jumat_sabtu_libur" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Pulang Jumat (Sabtu Libur) <span class="text-ttdk-error-700">*</span>
                            </label>
                            <input
                                type="time"
                                id="jam_pulang_jumat_sabtu_libur"
                                name="jam_pulang_jumat_sabtu_libur"
                                value="{{ old('jam_pulang_jumat_sabtu_libur', $pengaturan->formatShortTime($pengaturan->jam_pulang_jumat_sabtu_libur)) }}"
                                required
                                class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jam_pulang_jumat_sabtu_libur') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >
                            @error('jam_pulang_jumat_sabtu_libur')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="jam_pulang_sabtu" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Pulang Sabtu (Tim A / Tim B) <span class="text-ttdk-error-700">*</span>
                            </label>
                            <input
                                type="time"
                                id="jam_pulang_sabtu"
                                name="jam_pulang_sabtu"
                                value="{{ old('jam_pulang_sabtu', $pengaturan->formatShortTime($pengaturan->jam_pulang_sabtu)) }}"
                                required
                                class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jam_pulang_sabtu') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >
                            @error('jam_pulang_sabtu')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="border-t border-ttdk-neutral-100 pt-5">
                    <h3 class="text-sm font-bold text-ttdk-black mb-1">
                        Jadwal Shift Kader Pustu (Senin – Sabtu)
                    </h3>
                    <p class="text-xs text-ttdk-neutral-600 mb-3">
                        Berlaku untuk pegawai yang ditempatkan pada shift Kader Pustu (Minggu libur).
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label for="jam_masuk_kader_pustu" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Jam Masuk Kader Pustu <span class="text-ttdk-error-700">*</span>
                            </label>
                            <input
                                type="time"
                                id="jam_masuk_kader_pustu"
                                name="jam_masuk_kader_pustu"
                                value="{{ old('jam_masuk_kader_pustu', $pengaturan->formatShortTime($pengaturan->jam_masuk_kader_pustu ?? '07:30:00')) }}"
                                required
                                class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jam_masuk_kader_pustu') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >
                            @error('jam_masuk_kader_pustu')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="jam_pulang_kader_pustu" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Jam Pulang Kader Pustu <span class="text-ttdk-error-700">*</span>
                            </label>
                            <input
                                type="time"
                                id="jam_pulang_kader_pustu"
                                name="jam_pulang_kader_pustu"
                                value="{{ old('jam_pulang_kader_pustu', $pengaturan->formatShortTime($pengaturan->jam_pulang_kader_pustu ?? '12:00:00')) }}"
                                required
                                class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jam_pulang_kader_pustu') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >
                            @error('jam_pulang_kader_pustu')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="border-t border-ttdk-neutral-100 pt-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                        <div>
                            <h3 class="text-sm font-bold text-ttdk-black">
                                Jadwal Shift Satpam (Rotasi Harian &amp; Lintas Hari)
                            </h3>
                            <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                Berlaku untuk pegawai dengan tim <span class="font-semibold text-ttdk-black">Satpam (Shift)</span>. Shift lintas hari (MALAM &amp; 24JAM) otomatis terikat ke tanggal mulai shift dengan batas check-out pukul 12:00 WIB.
                            </p>
                        </div>

                        <a
                            href="{{ route("{$routePrefix}.pengaturan.shift-satpam.index") }}"
                            class="min-h-10 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-ttdk-brand-700 bg-ttdk-brand-subtle rounded-xl hover:bg-ttdk-brand-100 transition-colors shrink-0 self-start sm:self-center"
                        >
                            <i class="fa-solid fa-sliders text-[11px]" aria-hidden="true"></i>
                            <span>Atur Master &amp; Jadwal Bulanan</span>
                        </a>
                    </div>

                    @if ($masterShifts->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            @foreach ($masterShifts as $shiftItem)
                                <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/60 p-3 space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-bold {{ $shiftItem->is_off ? 'bg-ttdk-neutral-200 text-ttdk-neutral-700' : ($shiftItem->is_cross_day ? 'bg-ttdk-blue-100 text-ttdk-blue-700' : 'bg-ttdk-brand-subtle text-ttdk-brand-700') }}">
                                            {{ $shiftItem->kode }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-ttdk-neutral-600 tabular-nums">
                                            {{ $shiftItem->durasi_jam }} jam
                                        </span>
                                    </div>
                                    <p class="text-xs font-bold text-ttdk-black">{{ $shiftItem->nama }}</p>
                                    <p class="text-xs text-ttdk-neutral-600 tabular-nums">
                                        @if ($shiftItem->is_off)
                                            Libur (tidak wajib presensi)
                                        @else
                                            {{ substr((string) $shiftItem->jam_mulai, 0, 5) }} – {{ substr((string) $shiftItem->jam_selesai, 0, 5) }} WIB{{ $shiftItem->is_cross_day ? ' (+1 hari)' : '' }}
                                        @endif
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-ttdk-neutral-300 bg-ttdk-neutral-50/50 p-3.5 text-xs text-ttdk-neutral-600">
                            Master shift Satpam belum diinisialisasi. Klik <span class="font-semibold text-ttdk-brand-700">Atur Master &amp; Jadwal Bulanan</span> untuk mengaktifkan otomatis.
                        </div>
                    @endif
                </div>
                </div>

                <div id="panel-keamanan" role="tabpanel" aria-labelledby="tab-keamanan" x-show="mobileTab === 'keamanan'" class="md:block! md:border-t md:border-ttdk-neutral-100 md:pt-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-ttdk-black flex items-center gap-2">
                                <i class="fa-solid fa-shield-halved text-ttdk-brand-700" aria-hidden="true"></i>
                                <span>Keamanan &amp; Anti-Kecurangan Absensi</span>
                            </h3>
                            <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                Aktifkan aturan validasi secara bertahap sesuai kesiapan perangkat pegawai dan jaringan Puskesmas.
                            </p>
                        </div>

                        <div class="inline-flex items-center gap-2 rounded-xl bg-ttdk-neutral-50 border border-ttdk-neutral-200 pl-3 pr-1 py-0.5 text-xs">
                            <span class="text-ttdk-neutral-600">IP Anda saat ini:</span>
                            <code id="current-client-ip" class="font-mono font-bold text-ttdk-black">{{ request()->ip() }}</code>
                            <button
                                type="button"
                                onclick="navigator.clipboard?.writeText('{{ request()->ip() }}'); this.textContent='Tersalin';"
                                aria-live="polite"
                                class="min-h-11 px-3 py-2 rounded-lg text-ttdk-brand-700 font-semibold hover:bg-ttdk-brand-subtle cursor-pointer"
                            >
                                Salin
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        <label class="flex items-start gap-3 rounded-xl border border-ttdk-neutral-200 p-3.5 cursor-pointer hover:bg-ttdk-neutral-50/70 transition-colors">
                            <input type="hidden" name="wajib_selfie" value="0">
                            <input
                                type="checkbox"
                                name="wajib_selfie"
                                value="1"
                                {{ old('wajib_selfie', $pengaturan->wajib_selfie) ? 'checked' : '' }}
                                class="mt-0.5 h-4 w-4 rounded border-ttdk-neutral-300 text-ttdk-brand-700 focus:ring-ttdk-brand-default/30"
                            >
                            <div>
                                <p class="text-xs font-bold text-ttdk-black">Wajib Foto Selfie Langsung</p>
                                <p class="text-[11px] text-ttdk-neutral-600 mt-0.5">
                                    Pegawai wajib mengambil foto kamera langsung saat presensi masuk/keluar (membutuhkan HTTPS).
                                </p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 rounded-xl border border-ttdk-neutral-200 p-3.5 cursor-pointer hover:bg-ttdk-neutral-50/70 transition-colors">
                            <input type="hidden" name="blokir_multi_akun_perangkat" value="0">
                            <input
                                type="checkbox"
                                name="blokir_multi_akun_perangkat"
                                value="1"
                                {{ old('blokir_multi_akun_perangkat', $pengaturan->blokir_multi_akun_perangkat) ? 'checked' : '' }}
                                class="mt-0.5 h-4 w-4 rounded border-ttdk-neutral-300 text-ttdk-brand-700 focus:ring-ttdk-brand-default/30"
                            >
                            <div>
                                <p class="text-xs font-bold text-ttdk-black">Blokir Multi-Akun 1 Perangkat</p>
                                <p class="text-[11px] text-ttdk-neutral-600 mt-0.5">
                                    Jika mati, pemakaian 1 perangkat oleh &gt;1 akun tetap tercatat sebagai anomali di Audit. Jika aktif, langsung diblokir.
                                </p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 rounded-xl border border-ttdk-neutral-200 p-3.5 cursor-pointer hover:bg-ttdk-neutral-50/70 transition-colors">
                            <input type="hidden" name="wajib_wifi_kantor" value="0">
                            <input
                                type="checkbox"
                                name="wajib_wifi_kantor"
                                value="1"
                                {{ old('wajib_wifi_kantor', $pengaturan->wajib_wifi_kantor) ? 'checked' : '' }}
                                class="mt-0.5 h-4 w-4 rounded border-ttdk-neutral-300 text-ttdk-brand-700 focus:ring-ttdk-brand-default/30"
                            >
                            <div>
                                <p class="text-xs font-bold text-ttdk-black">Wajib WiFi / IP Kantor</p>
                                <p class="text-[11px] text-ttdk-neutral-600 mt-0.5">
                                    Hanya izinkan presensi dari daftar IP / CIDR jaringan Puskesmas di bawah ini.
                                </p>
                            </div>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="maks_akurasi_gps_meter" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Batas Maks Akurasi GPS (Meter)
                            </label>
                            <input
                                type="number"
                                id="maks_akurasi_gps_meter"
                                name="maks_akurasi_gps_meter"
                                min="10"
                                max="5000"
                                placeholder="Kosongkan untuk bebas"
                                value="{{ old('maks_akurasi_gps_meter', $pengaturan->maks_akurasi_gps_meter) }}"
                                class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('maks_akurasi_gps_meter') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >
                            @error('maks_akurasi_gps_meter')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="daftar_ip_kantor" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Daftar IP / CIDR WiFi Kantor (Pisahkan koma atau baris baru)
                            </label>
                            <textarea
                                id="daftar_ip_kantor"
                                name="daftar_ip_kantor"
                                rows="2"
                                placeholder="Contoh: 192.168.1.0/24, 103.10.20.30"
                                class="w-full px-3 py-2 text-base sm:text-sm font-mono border rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('daftar_ip_kantor') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >{{ old('daftar_ip_kantor', $pengaturan->daftar_ip_kantor) }}</textarea>
                            @error('daftar_ip_kantor')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i>
                        <span>Simpan Pengaturan Jam &amp; Keamanan</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Kartu 2: Pembagian Tim Shift Pegawai --}}
        <div
            id="panel-shift"
            role="tabpanel"
            aria-labelledby="tab-shift"
            x-show="mobileTab === 'shift'"
            x-data="{ shiftFilterOpen: @js($hasActiveFilter) }"
            class="md:block! bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden"
        >
            <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50 space-y-3 sm:space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-ttdk-black">
                            Pembagian Shift Pegawai (Tim A, Tim B, Kader Pustu &amp; Satpam)
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Tetapkan tiap pegawai ke Tim A (Sabtu Ganjil), Tim B (Sabtu Genap), Kader Pustu (Senin–Sabtu), Satpam (Shift Harian), atau Non-Shift.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="shiftFilterOpen = !shiftFilterOpen"
                        :aria-expanded="shiftFilterOpen.toString()"
                        class="md:hidden min-h-11 px-3.5 inline-flex items-center gap-1.5 rounded-xl border border-ttdk-neutral-200 bg-white text-xs font-semibold text-ttdk-neutral-800 shrink-0 cursor-pointer"
                    >
                        <i class="fa-solid fa-sliders text-xs text-ttdk-brand-600" aria-hidden="true"></i>
                        <span>Filter</span>
                    </button>
                </div>

                <form
                    x-show="shiftFilterOpen"
                    x-transition
                    method="GET"
                    action="{{ route("{$routePrefix}.pengaturan") }}"
                    class="md:grid! md:grid-cols-2 lg:flex lg:flex-wrap lg:items-end grid grid-cols-1 sm:grid-cols-2 gap-3"
                >
                    <div class="lg:flex-1 lg:min-w-52 lg:max-w-xs">
                        <label for="search" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Cari Pegawai
                        </label>
                        <input
                            type="text"
                            id="search"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Nama atau NIP..."
                            class="w-full min-h-11 px-3 py-2 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-600 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                    </div>

                    <div>
                        <label for="unit_id" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Klaster / Unit
                        </label>
                        <select
                            id="unit_id"
                            name="unit_id"
                            class="w-full min-h-11 py-2 pl-3 pr-8 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                            <option value="">Semua Klaster</option>
                            @foreach ($units as $unitOption)
                                <option
                                    value="{{ $unitOption->id }}"
                                    {{ request('unit_id') === $unitOption->id ? 'selected' : '' }}
                                >
                                    {{ $unitOption->nama_unit }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="shift_tim" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                            Tim Shift
                        </label>
                        <select
                            id="shift_tim"
                            name="shift_tim"
                            class="w-full min-h-11 py-2 pl-3 pr-8 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                        >
                            <option value="">Semua Tim</option>
                            <option value="A" {{ request('shift_tim') === 'A' ? 'selected' : '' }}>Tim A (Sabtu Ganjil)</option>
                            <option value="B" {{ request('shift_tim') === 'B' ? 'selected' : '' }}>Tim B (Sabtu Genap)</option>
                            <option value="KADER_PUSTU" {{ request('shift_tim') === 'KADER_PUSTU' ? 'selected' : '' }}>Kader Pustu (Senin–Sabtu)</option>
                            <option value="SATPAM" {{ request('shift_tim') === 'SATPAM' ? 'selected' : '' }}>Satpam (Shift Harian)</option>
                            <option value="none" {{ request('shift_tim') === 'none' ? 'selected' : '' }}>Non-Shift</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                            <span>Filter</span>
                        </button>

                        @if ($hasActiveFilter)
                            <a
                                href="{{ route("{$routePrefix}.pengaturan") }}"
                                class="min-h-11 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-sm font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-xl hover:bg-ttdk-neutral-200 transition-colors"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <form method="POST" action="{{ route("{$routePrefix}.pengaturan.shift") }}">
                @csrf
                @method('PUT')

                <div class="hidden md:grid md:grid-cols-12 gap-4 px-5 py-3 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/80 text-xs font-bold text-ttdk-neutral-600 uppercase tracking-wider">
                    <div class="md:col-span-1">#</div>
                    <div class="md:col-span-4">Pegawai</div>
                    <div class="md:col-span-4">Jabatan &amp; Klaster</div>
                    <div class="md:col-span-3">Shift Kerja</div>
                </div>

                <div class="divide-y divide-ttdk-neutral-100">
                    @forelse ($pegawais as $index => $pegawai)
                        <div class="p-4 md:px-5 md:py-3.5 grid grid-cols-1 md:grid-cols-12 gap-2.5 md:gap-4 items-start md:items-center hover:bg-ttdk-brand-subtle/30 transition-colors">
                            <div class="hidden md:block md:col-span-1 text-xs font-medium text-ttdk-neutral-600">
                                {{ $pegawais->firstItem() + $index }}
                            </div>
                            <div class="md:col-span-4 min-w-0">
                                <p class="text-sm font-semibold text-ttdk-black truncate">{{ $pegawai->nama }}</p>
                                <p class="text-xs text-ttdk-neutral-600 font-mono">
                                    NIP: {{ $pegawai->nip ?? '-' }}
                                </p>
                            </div>
                            <div class="md:col-span-4 min-w-0">
                                <p class="text-xs sm:text-sm font-medium text-ttdk-neutral-900 truncate">{{ $pegawai->jabatan?->nama_jabatan ?? '-' }}</p>
                                <p class="text-xs text-ttdk-neutral-600 truncate">{{ $pegawai->unit?->nama_unit ?? '-' }}</p>
                            </div>
                            <div class="md:col-span-3 w-full">
                                <select
                                    name="shifts[{{ $pegawai->id }}]"
                                    aria-label="Tim shift untuk {{ $pegawai->nama }}"
                                    class="w-full min-h-11 py-2 pl-3 pr-8 text-base sm:text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                                >
                                    <option value="" {{ $pegawai->shift_tim === null ? 'selected' : '' }}>Non-Shift</option>
                                    <option value="A" {{ $pegawai->shift_tim === 'A' ? 'selected' : '' }}>Tim A (Sabtu Ganjil)</option>
                                    <option value="B" {{ $pegawai->shift_tim === 'B' ? 'selected' : '' }}>Tim B (Sabtu Genap)</option>
                                    <option value="KADER_PUSTU" {{ $pegawai->shift_tim === 'KADER_PUSTU' ? 'selected' : '' }}>Kader Pustu (Senin–Sabtu)</option>
                                    <option value="SATPAM" {{ $pegawai->shift_tim === 'SATPAM' ? 'selected' : '' }}>Satpam (Shift Harian)</option>
                                </select>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-12 text-center text-sm text-ttdk-neutral-600">
                            Belum ada data pegawai yang cocok dengan filter.
                        </div>
                    @endforelse
                </div>

                @if ($pegawais->isNotEmpty())
                    <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-ttdk-neutral-600">
                            Menampilkan {{ $pegawais->firstItem() }}–{{ $pegawais->lastItem() }} dari {{ $pegawais->total() }} pegawai
                        </div>

                        <button
                            type="submit"
                            class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-users-gear text-xs" aria-hidden="true"></i>
                            <span>Simpan Shift Pegawai</span>
                        </button>
                    </div>
                @endif

                @if ($pegawais->hasPages())
                    <div class="px-5 py-3 border-t border-ttdk-neutral-100">
                        {{ $pegawais->withQueryString()->links() }}
                    </div>
                @endif
            </form>
        </div>
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'pengaturan', 'placement' => 'bottom'])
@endsection
