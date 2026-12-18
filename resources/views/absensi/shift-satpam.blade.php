@extends('layouts.app')

@section('title', 'Kelola Shift & Jadwal Satpam — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.absensi.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.absensi.').'.absensi'
            : 'absensi';
    @endphp

    <div class="max-w-full mx-auto px-0 sm:px-2 lg:px-4 py-1 sm:py-4 pb-24 md:pb-6 space-y-4 sm:space-y-6">
        @include('components.flash-alerts')

        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h1 class="text-lg sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Kelola Shift &amp; Jadwal Satpam
                </h1>
                <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-0.5">
                    Atur master shift (PAGI, MALAM, 24JAM, OFF) dan jadwal rotasi bulanan petugas keamanan (WIB / Asia/Jakarta).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route("{$routePrefix}.pengaturan") }}"
                    class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs sm:text-sm font-semibold text-ttdk-neutral-700 bg-white border border-ttdk-neutral-200 rounded-xl hover:bg-ttdk-neutral-50 transition-colors"
                >
                    <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                    <span>Kembali ke Pengaturan Jam</span>
                </a>
            </div>
        </div>

        {{-- Kartu 1: Master Shift --}}
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-ttdk-black">
                        Master Shift Satpam
                    </h2>
                    <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                        Shift lintas hari (MALAM &amp; 24JAM) tetap terikat ke tanggal mulai shift hingga batas cutoff check-out pagi hari berikutnya.
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-ttdk-brand-subtle px-3 py-1 text-xs font-semibold text-ttdk-brand-700 self-start sm:self-center">
                    <i class="fa-solid fa-clock text-[11px]" aria-hidden="true"></i>
                    <span>WIB (Asia/Jakarta)</span>
                </span>
            </div>

            <form
                method="POST"
                action="{{ route("{$routePrefix}.pengaturan.shift-satpam.master.update") }}"
                class="p-4 sm:p-5 space-y-4"
            >
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                    @foreach ($shifts as $shift)
                        <div class="rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50/40 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-bold {{ $shift->is_off ? 'bg-ttdk-neutral-200 text-ttdk-neutral-700' : ($shift->is_cross_day ? 'bg-ttdk-blue-100 text-ttdk-blue-700' : 'bg-ttdk-brand-subtle text-ttdk-brand-700') }}">
                                    {{ $shift->kode }}
                                </span>
                                @if ($shift->is_cross_day)
                                    <span class="text-[11px] font-semibold text-ttdk-blue-700">Lintas Hari (+1)</span>
                                @elseif ($shift->is_off)
                                    <span class="text-[11px] font-semibold text-ttdk-neutral-600">Libur / Non-Alpha</span>
                                @else
                                    <span class="text-[11px] font-semibold text-ttdk-brand-700">Hari Sama</span>
                                @endif
                            </div>

                            <div>
                                <label for="shift-nama-{{ $shift->id }}" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                    Nama Shift
                                </label>
                                <input
                                    type="text"
                                    id="shift-nama-{{ $shift->id }}"
                                    name="shifts[{{ $shift->id }}][nama]"
                                    value="{{ old("shifts.{$shift->id}.nama", $shift->nama) }}"
                                    required
                                    class="w-full min-h-11 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                                >
                            </div>

                            @if ($shift->is_off)
                                <input type="hidden" name="shifts[{{ $shift->id }}][durasi_jam]" value="0">
                                <input type="hidden" name="shifts[{{ $shift->id }}][toleransi_terlambat_menit]" value="0">
                                <p class="text-xs text-ttdk-neutral-600 leading-relaxed pt-1">
                                    Shift <span class="font-semibold text-ttdk-black">OFF</span> tidak memiliki jam kerja, tidak mewajibkan presensi, dan tidak dihitung sebagai alpha pada rekap absensi.
                                </p>
                            @else
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label for="shift-mulai-{{ $shift->id }}" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                            Jam Mulai
                                        </label>
                                        <input
                                            type="time"
                                            id="shift-mulai-{{ $shift->id }}"
                                            name="shifts[{{ $shift->id }}][jam_mulai]"
                                            value="{{ old("shifts.{$shift->id}.jam_mulai", $shift->jam_mulai ? substr((string) $shift->jam_mulai, 0, 5) : '') }}"
                                            required
                                            class="w-full min-h-11 px-2.5 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                                        >
                                    </div>
                                    <div>
                                        <label for="shift-selesai-{{ $shift->id }}" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                            Jam Selesai
                                        </label>
                                        <input
                                            type="time"
                                            id="shift-selesai-{{ $shift->id }}"
                                            name="shifts[{{ $shift->id }}][jam_selesai]"
                                            value="{{ old("shifts.{$shift->id}.jam_selesai", $shift->jam_selesai ? substr((string) $shift->jam_selesai, 0, 5) : '') }}"
                                            required
                                            class="w-full min-h-11 px-2.5 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                                        >
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label for="shift-durasi-{{ $shift->id }}" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                            Durasi (Jam)
                                        </label>
                                        <input
                                            type="number"
                                            id="shift-durasi-{{ $shift->id }}"
                                            name="shifts[{{ $shift->id }}][durasi_jam]"
                                            min="1"
                                            max="24"
                                            value="{{ old("shifts.{$shift->id}.durasi_jam", $shift->durasi_jam) }}"
                                            required
                                            class="w-full min-h-11 px-2.5 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                                        >
                                    </div>
                                    <div>
                                        <label for="shift-tol-{{ $shift->id }}" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                            Toleransi (Mnt)
                                        </label>
                                        <input
                                            type="number"
                                            id="shift-tol-{{ $shift->id }}"
                                            name="shifts[{{ $shift->id }}][toleransi_terlambat_menit]"
                                            min="0"
                                            max="240"
                                            value="{{ old("shifts.{$shift->id}.toleransi_terlambat_menit", $shift->toleransi_terlambat_menit) }}"
                                            required
                                            class="w-full min-h-11 px-2.5 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                                        >
                                    </div>
                                </div>

                                @if ($shift->is_cross_day)
                                    <div>
                                        <label for="shift-cutoff-{{ $shift->id }}" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                            Batas Cutoff Check-out H+1 (WIB)
                                        </label>
                                        <input
                                            type="time"
                                            id="shift-cutoff-{{ $shift->id }}"
                                            name="shifts[{{ $shift->id }}][batas_cutoff_pulang]"
                                            value="{{ old("shifts.{$shift->id}.batas_cutoff_pulang", $shift->batas_cutoff_pulang ? substr((string) $shift->batas_cutoff_pulang, 0, 5) : '12:00') }}"
                                            class="w-full min-h-11 px-2.5 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                                        >
                                    </div>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-end pt-1">
                    <button
                        type="submit"
                        class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                    >
                        <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i>
                        <span>Simpan Master Shift</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Kartu 2: Jadwal Bulanan & Generate Rotasi --}}
        <div class="bg-white border border-ttdk-neutral-100 rounded-2xl shadow-ttdk-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/50 space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-ttdk-black">
                            Jadwal Shift Bulanan Satpam — {{ $periodeLabel }}
                        </h2>
                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                            Gunakan generator rotasi 4 hari (OFF → PAGI → 24JAM → MALAM) atau ubah manual per tanggal bila ada tukar shift.
                        </p>
                    </div>

                    <form
                        method="GET"
                        action="{{ route("{$routePrefix}.pengaturan.shift-satpam.index") }}"
                        class="flex items-end gap-2"
                    >
                        <div>
                            <label for="bulan" class="block text-xs font-semibold text-ttdk-neutral-600 mb-1">
                                Periode Bulan
                            </label>
                            <input
                                type="month"
                                id="bulan"
                                name="bulan"
                                value="{{ $bulanInput }}"
                                class="min-h-11 px-3 py-2 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                            >
                        </div>
                        <button
                            type="submit"
                            class="min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-calendar-days text-xs" aria-hidden="true"></i>
                            <span>Tampilkan</span>
                        </button>
                    </form>
                </div>

                @if ($satpamPegawais->isNotEmpty())
                    <form
                        method="POST"
                        action="{{ route("{$routePrefix}.pengaturan.shift-satpam.generate") }}"
                        class="rounded-xl border border-ttdk-brand-100 bg-ttdk-brand-subtle/40 p-3.5 flex flex-col md:flex-row md:items-end gap-3"
                    >
                        @csrf
                        <input type="hidden" name="bulan" value="{{ $bulanInput }}">

                        <div class="flex-1 min-w-44">
                            <label for="gen_pegawai_id" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                Petugas Satpam
                            </label>
                            <select
                                id="gen_pegawai_id"
                                name="pegawai_id"
                                required
                                class="w-full min-h-11 py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                            >
                                @foreach ($satpamPegawais as $satpam)
                                    <option value="{{ $satpam->id }}">{{ $satpam->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex-1 min-w-48">
                            <label for="starting_kode" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1">
                                Shift Awal Tanggal 1 (Siklus 4 Hari)
                            </label>
                            <select
                                id="starting_kode"
                                name="starting_kode"
                                required
                                class="w-full min-h-11 py-2 pl-3 pr-8 text-sm border border-ttdk-neutral-200 rounded-xl bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                            >
                                <option value="OFF">OFF → PAGI → 24JAM → MALAM</option>
                                <option value="24JAM">24JAM → MALAM → OFF → PAGI</option>
                                <option value="PAGI">PAGI → 24JAM → MALAM → OFF</option>
                                <option value="MALAM">MALAM → OFF → PAGI → 24JAM</option>
                            </select>
                        </div>

                        <button
                            type="submit"
                            class="w-full md:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer shrink-0"
                        >
                            <i class="fa-solid fa-wand-magic-sparkles text-xs" aria-hidden="true"></i>
                            <span>Terapkan Rotasi 1 Bulan</span>
                        </button>
                    </form>
                @endif
            </div>

            @if ($satpamPegawais->isEmpty())
                <div class="p-8 text-center space-y-3">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-ttdk-neutral-100 text-ttdk-neutral-600">
                        <i class="fa-solid fa-user-shield text-lg" aria-hidden="true"></i>
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-bold text-ttdk-black">Belum Ada Pegawai dengan Tim Satpam (Shift)</p>
                        <p class="text-xs text-ttdk-neutral-600 max-w-md mx-auto">
                            Buka halaman <strong>Pengaturan Jam &amp; Shift Absensi</strong>, lalu ubah shift pegawai keamanan menjadi <strong>Satpam (Shift Harian)</strong> agar muncul di matriks jadwal ini.
                        </p>
                    </div>
                    <div>
                        <a
                            href="{{ route("{$routePrefix}.pengaturan") }}"
                            class="min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors"
                        >
                            <i class="fa-solid fa-users-gear text-xs" aria-hidden="true"></i>
                            <span>Tetapkan Pegawai Satpam</span>
                        </a>
                    </div>
                </div>
            @else
                <form
                    method="POST"
                    action="{{ route("{$routePrefix}.pengaturan.shift-satpam.jadwal.update") }}"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="bulan" value="{{ $bulanInput }}">

                    <div class="overflow-x-auto">
                        <table class="min-w-full border-collapse text-xs">
                            <thead>
                                <tr class="bg-ttdk-neutral-50 border-b border-ttdk-neutral-200 text-ttdk-neutral-700">
                                    <th scope="col" class="sticky left-0 z-10 bg-ttdk-neutral-50 px-4 py-3 text-left font-bold min-w-44 border-r border-ttdk-neutral-200">
                                        Petugas Satpam
                                    </th>
                                    @foreach ($days as $dayInfo)
                                        <th
                                            scope="col"
                                            class="px-1.5 py-2.5 text-center font-bold min-w-20 border-r border-ttdk-neutral-100 {{ $dayInfo['is_sunday'] ? 'bg-ttdk-error-50/70 text-ttdk-error-700' : '' }}"
                                        >
                                            <div class="tabular-nums">{{ $dayInfo['day_padded'] }}</div>
                                            <div class="text-[10px] font-medium opacity-80">{{ $dayInfo['day_short'] }}</div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ttdk-neutral-100">
                                @foreach ($satpamPegawais as $satpam)
                                    <tr class="hover:bg-ttdk-brand-subtle/20">
                                        <td class="sticky left-0 z-10 bg-white px-4 py-3 border-r border-ttdk-neutral-200">
                                            <p class="font-bold text-ttdk-black truncate max-w-44">{{ $satpam->nama }}</p>
                                            <p class="text-[11px] text-ttdk-neutral-600 truncate max-w-44">
                                                {{ $satpam->jabatan?->nama_jabatan ?? 'Petugas Keamanan' }}
                                            </p>
                                        </td>
                                        @foreach ($days as $dayInfo)
                                            @php
                                                $selectedShiftId = $scheduleMap[$satpam->id][$dayInfo['date']] ?? '';
                                            @endphp
                                            <td class="px-1 py-2 border-r border-ttdk-neutral-100 {{ $dayInfo['is_sunday'] ? 'bg-ttdk-error-50/30' : '' }}">
                                                <select
                                                    name="schedules[{{ $satpam->id }}][{{ $dayInfo['date'] }}]"
                                                    aria-label="Shift {{ $satpam->nama }} tanggal {{ $dayInfo['date'] }}"
                                                    class="w-full min-h-9 px-1.5 py-1 text-[11px] font-semibold border border-ttdk-neutral-200 rounded-lg bg-white text-ttdk-black focus:border-ttdk-brand-strong focus:outline-none focus:ring-2 focus:ring-ttdk-brand-default/20"
                                                >
                                                    <option value="">-</option>
                                                    @foreach ($shifts as $shiftOption)
                                                        <option
                                                            value="{{ $shiftOption->id }}"
                                                            {{ $selectedShiftId === $shiftOption->id ? 'selected' : '' }}
                                                        >
                                                            {{ $shiftOption->kode }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-t border-ttdk-neutral-100 bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-ttdk-neutral-600">
                            Geser tabel ke kanan untuk melihat seluruh tanggal dalam bulan {{ $periodeLabel }}.
                        </p>
                        <button
                            type="submit"
                            class="w-full sm:w-auto min-h-11 inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-ttdk-brand-700 rounded-xl hover:bg-ttdk-brand-800 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i>
                            <span>Simpan Jadwal Bulanan</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    @include('absensi.partials.nav', ['routePrefix' => $routePrefix, 'active' => 'pengaturan', 'placement' => 'bottom'])
@endsection
