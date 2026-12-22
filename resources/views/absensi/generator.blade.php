@extends('layouts.app')

@section('title', 'Generator Presensi — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';

        $defaultTargetMode = old('target_mode', 'diri_sendiri');
        $defaultStatus = old('status', 'Hadir');
        $defaultModeWaktu = old('mode_waktu', 'manual');
        $defaultTanggalMulai = old('tanggal_mulai', $today);
        $defaultTanggalSelesai = old('tanggal_selesai', $today);
        $defaultJamMasuk = old('jam_masuk', substr((string) ($pengaturan->jam_masuk ?: '07:30:00'), 0, 5));
        $defaultJamKeluar = old('jam_keluar', substr((string) ($pengaturan->jam_pulang_senin_kamis ?: '16:00:00'), 0, 5));
        $defaultLokasiId = old('lokasi_id', $lokasis->first()?->id ?? '');
        $oldUserIds = array_values(array_map('strval', (array) old('user_ids', [])));
        $defaultIncludeKeluar = (bool) old('include_keluar', true);
        $defaultSkipLibur = (bool) old('skip_hari_libur', true);
        $defaultTimpaExisting = (bool) old('timpa_existing', false);
        $monthStart = \Illuminate\Support\Carbon::parse($today, 'Asia/Jakarta')->startOfMonth()->toDateString();
        $monthEnd = \Illuminate\Support\Carbon::parse($today, 'Asia/Jakarta')->endOfMonth()->toDateString();

        $userItemsForJs = $users->map(static function ($u): array {
            return [
                'id' => (string) $u->id,
                'name' => strtolower((string) ($u->pegawai?->nama ?? $u->name)),
                'nip' => strtolower((string) ($u->pegawai?->nip ?? '')),
                'unit_id' => (string) ($u->pegawai?->unit_id ?? ''),
            ];
        })->values();
    @endphp

    <div
        class="max-w-7xl mx-auto px-0 sm:px-2 lg:px-4 py-1 sm:py-4 pb-24 md:pb-6 space-y-4 sm:space-y-6"
        x-data="{
            targetMode: @js($defaultTargetMode),
            status: @js($defaultStatus),
            modeWaktu: @js($defaultModeWaktu),
            tanggalMulai: @js($defaultTanggalMulai),
            tanggalSelesai: @js($defaultTanggalSelesai),
            jamMasuk: @js($defaultJamMasuk),
            jamKeluar: @js($defaultJamKeluar),
            searchUser: '',
            filterUnitId: '',
            selectedUserIds: @js($oldUserIds),
            allUsers: @js($userItemsForJs),
            matchesUser(u) {
                const q = this.searchUser.trim().toLowerCase();
                const matchSearch = q === '' || u.name.includes(q) || u.nip.includes(q);
                const matchUnit = this.filterUnitId === '' || u.unit_id === this.filterUnitId;
                return matchSearch && matchUnit;
            },
            selectVisibleUsers() {
                const visibleIds = this.allUsers.filter(u => this.matchesUser(u)).map(u => u.id);
                this.selectedUserIds = Array.from(new Set([...this.selectedUserIds, ...visibleIds]));
            },
            clearSelectedUsers() {
                this.selectedUserIds = [];
            },
            setToday() {
                this.tanggalMulai = @js($today);
                this.tanggalSelesai = @js($today);
            },
            setThisMonth() {
                this.tanggalMulai = @js($monthStart);
                this.tanggalSelesai = @js($monthEnd);
            },
            applyPreset(masuk, keluar) {
                this.modeWaktu = 'manual';
                this.jamMasuk = masuk;
                this.jamKeluar = keluar;
            }
        }"
    >
        @include('components.flash-alerts')

        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 sm:gap-4">
            <div>
                <h1 class="text-lg sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Generator Presensi
                </h1>
                <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-0.5">
                    Input atau generate data presensi untuk diri sendiri maupun pegawai lain secara satuan atau rentang tanggal.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 self-start md:self-center">
                <a
                    href="{{ route("{$routePrefix}.index") }}"
                    class="min-h-10 inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors"
                >
                    <i class="fa-solid fa-clipboard-user text-xs" aria-hidden="true"></i>
                    <span>Data Absensi</span>
                </a>
                <a
                    href="{{ route("{$routePrefix}.rekap") }}"
                    class="min-h-10 inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-ttdk-brand-700 bg-white border border-ttdk-brand-200 rounded-xl hover:bg-ttdk-brand-subtle transition-colors"
                >
                    <i class="fa-solid fa-file-lines text-xs" aria-hidden="true"></i>
                    <span>Rekap Bulanan</span>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 items-start">
            {{-- Form Generator Presensi --}}
            <div class="lg:col-span-2 bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-ttdk-black">
                            Form Input &amp; Generator Presensi
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Setiap eksekusi tercatat otomatis di Audit Aktivitas sistem.
                        </p>
                    </div>
                    <span class="shrink-0 inline-flex items-center gap-1 rounded-full bg-ttdk-brand-subtle px-2.5 py-1 text-[11px] font-bold text-ttdk-brand-700">
                        <i class="fa-solid fa-shield-halved text-[10px]" aria-hidden="true"></i>
                        <span>Admin Only</span>
                    </span>
                </div>

                <form
                    method="POST"
                    action="{{ route("{$routePrefix}.generator.store") }}"
                    class="p-4 sm:p-5 space-y-5"
                >
                    @csrf

                    {{-- 1. Pilih Target --}}
                    <div class="space-y-2.5">
                        <label class="block text-xs font-bold uppercase tracking-wide text-ttdk-neutral-700">
                            1. Target Presensi <span class="text-ttdk-error-700">*</span>
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <label
                                :class="targetMode === 'diri_sendiri' ? 'border-ttdk-brand-700 bg-ttdk-brand-subtle/40 ring-2 ring-ttdk-brand-default/20' : 'border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50'"
                                class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition-all"
                            >
                                <input
                                    type="radio"
                                    name="target_mode"
                                    value="diri_sendiri"
                                    x-model="targetMode"
                                    class="mt-0.5 h-4 w-4 text-ttdk-brand-700 border-ttdk-neutral-300 focus:ring-ttdk-brand-default/30"
                                >
                                <span class="min-w-0">
                                    <span class="block text-xs font-bold text-ttdk-black">Diri Sendiri</span>
                                    <span class="block text-[11px] text-ttdk-neutral-600 truncate mt-0.5">
                                        {{ $actor->pegawai?->nama ?? $actor->name }}
                                    </span>
                                </span>
                            </label>

                            <label
                                :class="targetMode === 'terpilih' ? 'border-ttdk-brand-700 bg-ttdk-brand-subtle/40 ring-2 ring-ttdk-brand-default/20' : 'border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50'"
                                class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition-all"
                            >
                                <input
                                    type="radio"
                                    name="target_mode"
                                    value="terpilih"
                                    x-model="targetMode"
                                    class="mt-0.5 h-4 w-4 text-ttdk-brand-700 border-ttdk-neutral-300 focus:ring-ttdk-brand-default/30"
                                >
                                <span class="min-w-0">
                                    <span class="block text-xs font-bold text-ttdk-black">Pilih Pegawai</span>
                                    <span class="block text-[11px] text-ttdk-neutral-600 mt-0.5">
                                        1 orang atau banyak sekaligus
                                    </span>
                                </span>
                            </label>

                            <label
                                :class="targetMode === 'unit' ? 'border-ttdk-brand-700 bg-ttdk-brand-subtle/40 ring-2 ring-ttdk-brand-default/20' : 'border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50'"
                                class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition-all"
                            >
                                <input
                                    type="radio"
                                    name="target_mode"
                                    value="unit"
                                    x-model="targetMode"
                                    class="mt-0.5 h-4 w-4 text-ttdk-brand-700 border-ttdk-neutral-300 focus:ring-ttdk-brand-default/30"
                                >
                                <span class="min-w-0">
                                    <span class="block text-xs font-bold text-ttdk-black">Satu Klaster / Unit</span>
                                    <span class="block text-[11px] text-ttdk-neutral-600 mt-0.5">
                                        Seluruh pegawai dalam klaster
                                    </span>
                                </span>
                            </label>
                        </div>

                        @error('target_mode')
                            <p class="text-xs text-ttdk-error-700">{{ $message }}</p>
                        @enderror

                        {{-- Pilih Pegawai Tertentu --}}
                        <div
                            x-show="targetMode === 'terpilih'"
                            x-cloak
                            class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/40 p-3.5 space-y-3"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <p class="text-xs font-bold text-ttdk-black">
                                    Pilih Pegawai / Pengguna
                                    <span class="ml-1 inline-flex items-center rounded-full bg-ttdk-brand-subtle px-2 py-0.5 text-[11px] font-bold text-ttdk-brand-700 tabular-nums" x-text="selectedUserIds.length + ' dipilih'"></span>
                                </p>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="selectVisibleUsers()"
                                        class="px-2.5 py-1 text-[11px] font-semibold text-ttdk-brand-700 bg-white border border-ttdk-brand-200 rounded-lg hover:bg-ttdk-brand-subtle cursor-pointer"
                                    >
                                        Pilih Semua Terlihat
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearSelectedUsers()"
                                        class="px-2.5 py-1 text-[11px] font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-lg hover:bg-ttdk-neutral-100 cursor-pointer"
                                    >
                                        Kosongkan
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input
                                    type="text"
                                    x-model="searchUser"
                                    placeholder="Cari nama atau NIP..."
                                    aria-label="Cari nama atau NIP pegawai"
                                    class="w-full min-h-9 px-3 py-1.5 text-xs border border-ttdk-neutral-200 rounded-lg bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none"
                                >
                                <select
                                    x-model="filterUnitId"
                                    aria-label="Filter berdasarkan klaster"
                                    class="w-full min-h-9 px-3 py-1.5 text-xs border border-ttdk-neutral-200 rounded-lg bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none"
                                >
                                    <option value="">Semua Klaster / Unit</option>
                                    @foreach ($units as $unitOption)
                                        <option value="{{ $unitOption->id }}">{{ $unitOption->nama_unit }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="max-h-60 overflow-y-auto divide-y divide-ttdk-neutral-100 rounded-lg border border-ttdk-neutral-200 bg-white">
                                @foreach ($users as $targetUser)
                                    @php
                                        $displayName = $targetUser->pegawai?->nama ?? $targetUser->name;
                                        $absensiToday = $targetUser->absensi->first();
                                        $jsFilterData = [
                                            'id' => (string) $targetUser->id,
                                            'name' => strtolower($displayName),
                                            'nip' => strtolower((string) ($targetUser->pegawai?->nip ?? '')),
                                            'unit_id' => (string) ($targetUser->pegawai?->unit_id ?? ''),
                                        ];
                                    @endphp
                                    <label
                                        x-show="matchesUser(@js($jsFilterData))"
                                        class="flex items-center justify-between gap-3 px-3 py-2.5 cursor-pointer hover:bg-ttdk-brand-subtle/30"
                                    >
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <input
                                                type="checkbox"
                                                name="user_ids[]"
                                                value="{{ $targetUser->id }}"
                                                x-model="selectedUserIds"
                                                class="h-4 w-4 rounded border-ttdk-neutral-300 text-ttdk-brand-700 focus:ring-ttdk-brand-default/30"
                                            >
                                            <span class="min-w-0">
                                                <span class="block text-xs font-semibold text-ttdk-black truncate">
                                                    {{ $displayName }}
                                                    @if ($targetUser->id === $actor->id)
                                                        <span class="ml-1 text-[10px] font-bold text-ttdk-brand-700">(Anda)</span>
                                                    @endif
                                                </span>
                                                <span class="block text-[11px] text-ttdk-neutral-600 truncate">
                                                    {{ $targetUser->pegawai?->unit?->nama_unit ?? ($targetUser->role?->nama ?? 'Pengguna') }}
                                                    @if ($targetUser->pegawai?->shift_tim)
                                                        &middot; {{ $targetUser->pegawai->shiftTimLabel() }}
                                                    @endif
                                                </span>
                                            </span>
                                        </span>
                                        <span class="shrink-0 text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $absensiToday?->jam_keluar ? 'bg-ttdk-brand-subtle text-ttdk-brand-700' : ($absensiToday?->jam_masuk ? 'bg-ttdk-blue-100 text-ttdk-blue-700' : 'bg-ttdk-neutral-100 text-ttdk-neutral-700') }}">
                                            @if ($absensiToday?->jam_keluar)
                                                Hari ini lengkap
                                            @elseif ($absensiToday?->jam_masuk)
                                                Masuk {{ substr((string) $absensiToday->jam_masuk, 0, 5) }}
                                            @elseif ($absensiToday)
                                                {{ $absensiToday->status }}
                                            @else
                                                Belum presensi
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            @error('user_ids')
                                <p class="text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Pilih Unit / Klaster --}}
                        <div x-show="targetMode === 'unit'" x-cloak>
                            <label for="unit_id" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Pilih Klaster / Unit <span class="text-ttdk-error-700">*</span>
                            </label>
                            <select
                                id="unit_id"
                                name="unit_id"
                                class="w-full min-h-11 py-2 pl-3 pr-8 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('unit_id') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                            >
                                <option value="">-- Pilih Klaster / Unit --</option>
                                @foreach ($units as $unitOption)
                                    <option value="{{ $unitOption->id }}" {{ old('unit_id') === $unitOption->id ? 'selected' : '' }}>
                                        {{ $unitOption->nama_unit }}
                                    </option>
                                @endforeach
                            </select>
                            @error('unit_id')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- 2. Tanggal & Status --}}
                    <div class="space-y-3 pt-2 border-t border-ttdk-neutral-100">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="block text-xs font-bold uppercase tracking-wide text-ttdk-neutral-700">
                                2. Tanggal &amp; Status Kehadiran <span class="text-ttdk-error-700">*</span>
                            </label>
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="setToday()"
                                    class="px-2.5 py-1 text-[11px] font-semibold text-ttdk-neutral-700 bg-ttdk-neutral-100 rounded-lg hover:bg-ttdk-neutral-200 cursor-pointer"
                                >
                                    Hari Ini
                                </button>
                                <button
                                    type="button"
                                    @click="setThisMonth()"
                                    class="px-2.5 py-1 text-[11px] font-semibold text-ttdk-brand-700 bg-ttdk-brand-subtle rounded-lg hover:bg-ttdk-brand-100 cursor-pointer"
                                >
                                    Bulan Ini
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="tanggal_mulai" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                    Tanggal Mulai
                                </label>
                                <input
                                    type="date"
                                    id="tanggal_mulai"
                                    name="tanggal_mulai"
                                    x-model="tanggalMulai"
                                    required
                                    class="w-full min-h-11 px-3 py-2 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('tanggal_mulai') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                                >
                                @error('tanggal_mulai')
                                    <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="tanggal_selesai" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                    Tanggal Selesai
                                </label>
                                <input
                                    type="date"
                                    id="tanggal_selesai"
                                    name="tanggal_selesai"
                                    x-model="tanggalSelesai"
                                    required
                                    class="w-full min-h-11 px-3 py-2 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('tanggal_selesai') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                                >
                                @error('tanggal_selesai')
                                    <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="status" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                    Status Kehadiran
                                </label>
                                <select
                                    id="status"
                                    name="status"
                                    x-model="status"
                                    required
                                    class="w-full min-h-11 py-2 pl-3 pr-8 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('status') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                                >
                                    <option value="Hadir">Hadir</option>
                                    <option value="Dinas Luar">Dinas Luar</option>
                                    <option value="Izin">Izin</option>
                                    <option value="Sakit">Sakit</option>
                                    <option value="Cuti">Cuti</option>
                                </select>
                                @error('status')
                                    <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- 3. Pengaturan Jam Masuk & Keluar --}}
                    <div
                        x-show="status === 'Hadir' || status === 'Dinas Luar'"
                        x-cloak
                        class="space-y-3 pt-2 border-t border-ttdk-neutral-100"
                    >
                        <label class="block text-xs font-bold uppercase tracking-wide text-ttdk-neutral-700">
                            3. Mode Jam Presensi
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label
                                :class="modeWaktu === 'manual' ? 'border-ttdk-brand-700 bg-ttdk-brand-subtle/40 ring-2 ring-ttdk-brand-default/20' : 'border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50'"
                                class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition-all"
                            >
                                <input
                                    type="radio"
                                    name="mode_waktu"
                                    value="manual"
                                    x-model="modeWaktu"
                                    class="mt-0.5 h-4 w-4 text-ttdk-brand-700 border-ttdk-neutral-300 focus:ring-ttdk-brand-default/30"
                                >
                                <span>
                                    <span class="block text-xs font-bold text-ttdk-black">Input Jam Manual</span>
                                    <span class="block text-[11px] text-ttdk-neutral-600 mt-0.5">
                                        Tentukan jam masuk &amp; keluar spesifik
                                    </span>
                                </span>
                            </label>

                            <label
                                :class="modeWaktu === 'sesuai_jadwal' ? 'border-ttdk-brand-700 bg-ttdk-brand-subtle/40 ring-2 ring-ttdk-brand-default/20' : 'border-ttdk-neutral-200 bg-white hover:bg-ttdk-neutral-50'"
                                class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition-all"
                            >
                                <input
                                    type="radio"
                                    name="mode_waktu"
                                    value="sesuai_jadwal"
                                    x-model="modeWaktu"
                                    class="mt-0.5 h-4 w-4 text-ttdk-brand-700 border-ttdk-neutral-300 focus:ring-ttdk-brand-default/30"
                                >
                                <span>
                                    <span class="block text-xs font-bold text-ttdk-black">Otomatis Sesuai Jadwal Shift</span>
                                    <span class="block text-[11px] text-ttdk-neutral-600 mt-0.5">
                                        Mengikuti jam shift tiap pegawai (Reguler, Kader, Satpam)
                                    </span>
                                </span>
                            </label>
                        </div>

                        {{-- Mode Manual --}}
                        <div x-show="modeWaktu === 'manual'" class="space-y-3 rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/40 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-ttdk-neutral-700">Preset Cepat:</span>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="applyPreset('07:25', '16:05')"
                                        class="px-2.5 py-1 text-[11px] font-semibold text-ttdk-brand-700 bg-white border border-ttdk-brand-200 rounded-lg hover:bg-ttdk-brand-subtle cursor-pointer"
                                    >
                                        07:25 – 16:05 (Sen–Kam)
                                    </button>
                                    <button
                                        type="button"
                                        @click="applyPreset('07:25', '11:35')"
                                        class="px-2.5 py-1 text-[11px] font-semibold text-ttdk-blue-700 bg-white border border-ttdk-blue-200 rounded-lg hover:bg-ttdk-blue-100/40 cursor-pointer"
                                    >
                                        07:25 – 11:35 (Jum/Sab)
                                    </button>
                                    <button
                                        type="button"
                                        @click="applyPreset('07:25', '')"
                                        class="px-2.5 py-1 text-[11px] font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-lg hover:bg-ttdk-neutral-100 cursor-pointer"
                                    >
                                        Masuk Saja
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="jam_masuk" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                        Jam Masuk (WIB)
                                    </label>
                                    <input
                                        type="time"
                                        id="jam_masuk"
                                        name="jam_masuk"
                                        x-model="jamMasuk"
                                        class="w-full min-h-11 px-3 py-2 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jam_masuk') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                                    >
                                    @error('jam_masuk')
                                        <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="jam_keluar" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                        Jam Keluar (WIB) <span class="font-normal text-ttdk-neutral-500">(opsional)</span>
                                    </label>
                                    <input
                                        type="time"
                                        id="jam_keluar"
                                        name="jam_keluar"
                                        x-model="jamKeluar"
                                        class="w-full min-h-11 px-3 py-2 text-sm border rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20 {{ $errors->has('jam_keluar') ? 'border-ttdk-error-700' : 'border-ttdk-neutral-200' }}"
                                    >
                                    @error('jam_keluar')
                                        <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Mode Otomatis Sesuai Jadwal --}}
                        <div x-show="modeWaktu === 'sesuai_jadwal'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl border border-ttdk-brand-200/70 bg-ttdk-brand-subtle/25 p-3.5">
                            <div>
                                <label for="variasi_menit" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                    Variasi Acak Aman (Menit)
                                </label>
                                <select
                                    id="variasi_menit"
                                    name="variasi_menit"
                                    class="w-full min-h-11 py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none"
                                >
                                    <option value="0" {{ (int) old('variasi_menit', 0) === 0 ? 'selected' : '' }}>0 menit (persis sesuai jadwal)</option>
                                    <option value="5" {{ (int) old('variasi_menit', 0) === 5 ? 'selected' : '' }}>Acak 0–5 menit (tetap tepat waktu)</option>
                                    <option value="10" {{ (int) old('variasi_menit', 0) === 10 ? 'selected' : '' }}>Acak 0–10 menit (tetap tepat waktu)</option>
                                    <option value="15" {{ (int) old('variasi_menit', 0) === 15 ? 'selected' : '' }}>Acak 0–15 menit (tetap tepat waktu)</option>
                                </select>
                                <p class="text-[11px] text-ttdk-neutral-600 mt-1">
                                    Jam masuk dimajukan acak &amp; jam pulang dimundurkan acak agar tidak menimbulkan minus waktu.
                                </p>
                            </div>

                            <div class="flex items-center">
                                <input type="hidden" name="include_keluar" value="0">
                                <label class="flex items-start gap-2.5 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="include_keluar"
                                        value="1"
                                        {{ $defaultIncludeKeluar ? 'checked' : '' }}
                                        class="mt-0.5 h-4 w-4 rounded border-ttdk-neutral-300 text-ttdk-brand-700 focus:ring-ttdk-brand-default/30"
                                    >
                                    <span>
                                        <span class="block text-xs font-bold text-ttdk-black">Sertakan presensi keluar</span>
                                        <span class="block text-[11px] text-ttdk-neutral-600 mt-0.5">
                                            Nonaktifkan jika hanya ingin membuat presensi masuk saja.
                                        </span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Hidden fallback for mode_waktu when status is Izin/Sakit/Cuti --}}
                    <template x-if="status !== 'Hadir' && status !== 'Dinas Luar'">
                        <input type="hidden" name="mode_waktu" value="manual">
                    </template>

                    {{-- 4. Lokasi, Kegiatan & Keterangan --}}
                    <div class="space-y-3 pt-2 border-t border-ttdk-neutral-100">
                        <label class="block text-xs font-bold uppercase tracking-wide text-ttdk-neutral-700">
                            4. Lokasi &amp; Catatan Tambahan
                        </label>

                        <div x-show="status === 'Hadir' || status === 'Dinas Luar'">
                            <label for="lokasi_id" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Lokasi Presensi <span class="font-normal text-ttdk-neutral-500">(opsional)</span>
                            </label>
                            <select
                                id="lokasi_id"
                                name="lokasi_id"
                                class="w-full min-h-11 py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                            >
                                <option value="">Area Fleksibel (Tanpa Lokasi Khusus)</option>
                                @foreach ($lokasis as $lokasiOption)
                                    <option value="{{ $lokasiOption->id }}" {{ $defaultLokasiId === $lokasiOption->id ? 'selected' : '' }}>
                                        {{ $lokasiOption->nama_lokasi }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="status === 'Hadir' || status === 'Dinas Luar'">
                            <label for="kegiatan_harian" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Kegiatan / Kinerja Harian <span class="font-normal text-ttdk-neutral-500">(opsional, tersimpan jika ada jam keluar)</span>
                            </label>
                            <textarea
                                id="kegiatan_harian"
                                name="kegiatan_harian"
                                rows="2"
                                maxlength="2000"
                                placeholder="Contoh: Pelayanan rutin Puskesmas Merdeka dan pencatatan laporan harian."
                                class="w-full px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-500 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                            >{{ old('kegiatan_harian') }}</textarea>
                            @error('kegiatan_harian')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="keterangan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Keterangan <span class="font-normal text-ttdk-neutral-500">(opsional)</span>
                            </label>
                            <input
                                type="text"
                                id="keterangan"
                                name="keterangan"
                                maxlength="500"
                                value="{{ old('keterangan') }}"
                                placeholder="Contoh: Input manual admin karena kendala perangkat / lupa presensi."
                                class="w-full min-h-11 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black placeholder:text-ttdk-neutral-500 focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                            >
                            @error('keterangan')
                                <p class="mt-1 text-xs text-ttdk-error-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- 5. Opsi Kontrol --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-ttdk-neutral-100">
                        <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/40 p-3">
                            <input type="hidden" name="skip_hari_libur" value="0">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="skip_hari_libur"
                                    value="1"
                                    {{ $defaultSkipLibur ? 'checked' : '' }}
                                    class="mt-0.5 h-4 w-4 rounded border-ttdk-neutral-300 text-ttdk-brand-700 focus:ring-ttdk-brand-default/30"
                                >
                                <span>
                                    <span class="block text-xs font-bold text-ttdk-black">Lewati hari libur / OFF</span>
                                    <span class="block text-[11px] text-ttdk-neutral-600 mt-0.5">
                                        Otomatis melewati Minggu, Sabtu non-shift, dan jadwal OFF Satpam.
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div class="rounded-xl border border-ttdk-warning-500/30 bg-ttdk-warning-100/35 p-3">
                            <input type="hidden" name="timpa_existing" value="0">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="timpa_existing"
                                    value="1"
                                    {{ $defaultTimpaExisting ? 'checked' : '' }}
                                    class="mt-0.5 h-4 w-4 rounded border-ttdk-neutral-300 text-ttdk-brand-700 focus:ring-ttdk-brand-default/30"
                                >
                                <span>
                                    <span class="block text-xs font-bold text-(--ttdk-text-icon-status-warning-strong)">Timpa data yang sudah ada</span>
                                    <span class="block text-[11px] text-ttdk-neutral-700 mt-0.5">
                                        Jika dicentang, presensi pada tanggal yang sama akan diperbarui.
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end pt-1">
                        <button
                            type="submit"
                            class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-wand-magic-sparkles text-xs" aria-hidden="true"></i>
                            <span>Simpan / Generate Presensi</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Riwayat Generator Terbaru --}}
            <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
                <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50">
                    <h2 class="text-sm sm:text-base font-bold text-ttdk-black">
                        Riwayat Generator Terbaru
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        10 aktivitas input/generate presensi terakhir.
                    </p>
                </div>

                <div class="divide-y divide-ttdk-neutral-100">
                    @forelse ($riwayatGenerate as $log)
                        <div class="px-4 py-3 space-y-1">
                            <p class="text-xs font-semibold text-ttdk-black leading-relaxed">{{ $log->deskripsi }}</p>
                            <div class="flex items-center justify-between gap-2 text-[11px] text-ttdk-neutral-600">
                                <span>Oleh: {{ $log->actor?->name ?? 'Admin' }}</span>
                                <span class="tabular-nums">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d M H:i') }} WIB</span>
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-ttdk-neutral-600">
                            Belum ada riwayat penggunaan generator presensi.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'generator', 'placement' => 'bottom'])
@endsection
