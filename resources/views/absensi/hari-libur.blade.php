@extends('layouts.app')

@section('title', 'Penetapan Hari Libur Presensi — PKM Merdeka')
@section('header', 'Penetapan Hari Libur')
@section('skeleton', 'table')

@section('content')
    <div
        class="space-y-5"
        x-data="{
            createModalOpen: false,
            syncModalOpen: false,
            editModalOpen: false,
            editAction: '',
            editForm: {
                tanggal: '',
                nama: '',
                kategori: 'libur_nasional',
                keterangan: '',
                is_active: true,
                blokir_presensi: true,
            },
            openEdit(item, actionUrl) {
                this.editAction = actionUrl;
                this.editForm = {
                    tanggal: item.tanggal,
                    nama: item.nama,
                    kategori: item.kategori,
                    keterangan: item.keterangan || '',
                    is_active: Boolean(item.is_active),
                    blokir_presensi: Boolean(item.blokir_presensi),
                };
                this.editModalOpen = true;
            }
        }"
        @keydown.escape.window="createModalOpen = false; syncModalOpen = false; editModalOpen = false"
    >
        @include('components.flash-alerts')

        {{-- Page Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h1 class="text-lg sm:text-2xl font-bold text-ttdk-black tracking-tight">
                    Penetapan Hari Libur Presensi {{ $tahun }}
                </h1>
                <p class="text-xs sm:text-sm text-ttdk-neutral-600 mt-1 max-w-3xl">
                    Kelola Hari Libur Nasional, Cuti Bersama SKB 3 Menteri, dan Libur Instansi. Anda dapat mengatur per tanggal apakah presensi masuk diblokir atau tetap dibuka untuk pegawai piket (Satpam tetap mengikuti jadwal shift).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="syncModalOpen = true"
                    class="spm-btn-secondary text-xs sm:text-sm"
                >
                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                    <span>Sync SKB 3 Menteri</span>
                </button>
                <button
                    type="button"
                    @click="createModalOpen = true"
                    class="spm-btn-primary text-xs sm:text-sm"
                >
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>Tambah Hari Libur</span>
                </button>
            </div>
        </div>

        {{-- Summary KPIs --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4" aria-label="Ringkasan hari libur">
            <div class="spm-surface p-4 flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-ttdk-brand-subtle text-ttdk-brand-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-calendar-days text-lg" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Total Libur {{ $tahun }}</p>
                    <p class="text-2xl font-extrabold text-ttdk-black leading-tight tabular-nums">
                        {{ $stats['aktif'] }}
                        @if ($stats['total'] !== $stats['aktif'])
                            <span class="text-xs font-semibold text-ttdk-neutral-500">/ {{ $stats['total'] }}</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="spm-surface p-4 flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-ttdk-error-100 text-ttdk-error-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-flag text-lg" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Libur Nasional</p>
                    <p class="text-2xl font-extrabold text-ttdk-black leading-tight tabular-nums">{{ $stats['libur_nasional'] }}</p>
                </div>
            </div>

            <div class="spm-surface p-4 flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-ttdk-warning-100 text-ttdk-warning-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-umbrella-beach text-lg" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Cuti Bersama</p>
                    <p class="text-2xl font-extrabold text-ttdk-black leading-tight tabular-nums">{{ $stats['cuti_bersama'] }}</p>
                </div>
            </div>

            <div class="spm-surface p-4 flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-ttdk-info-100 text-ttdk-info-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-building-flag text-lg" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-ttdk-neutral-600">Libur Instansi</p>
                    <p class="text-2xl font-extrabold text-ttdk-black leading-tight tabular-nums">{{ $stats['libur_instansi'] }}</p>
                </div>
            </div>
        </section>

        {{-- Filter Bar --}}
        <section class="spm-surface p-4 sm:p-5">
            <form method="GET" action="{{ route("{$routePrefix}.pengaturan.hari-libur.index") }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label for="filter-tahun" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                        Tahun
                    </label>
                    <select id="filter-tahun" name="tahun" class="spm-select w-full">
                        @foreach ($yearOptions as $yr)
                            <option value="{{ $yr }}" @selected((int) $yr === (int) $tahun)>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-4">
                    <label for="filter-q" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                        Cari Nama / Keterangan Libur
                    </label>
                    <input
                        id="filter-q"
                        type="search"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Contoh: Idul Fitri, Kemerdekaan..."
                        class="spm-input"
                    />
                </div>

                <div class="lg:col-span-2">
                    <label for="filter-kategori" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                        Kategori
                    </label>
                    <select id="filter-kategori" name="kategori" class="spm-select w-full">
                        <option value="">Semua Kategori</option>
                        <option value="libur_nasional" @selected($filters['kategori'] === 'libur_nasional')>Libur Nasional</option>
                        <option value="cuti_bersama" @selected($filters['kategori'] === 'cuti_bersama')>Cuti Bersama</option>
                        <option value="libur_instansi" @selected($filters['kategori'] === 'libur_instansi')>Libur Instansi</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="filter-status" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                        Status
                    </label>
                    <select id="filter-status" name="status" class="spm-select w-full">
                        <option value="">Semua Status</option>
                        <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
                    </select>
                </div>

                <div class="lg:col-span-2 flex items-center gap-2">
                    <button type="submit" class="spm-btn-primary flex-1">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span>Filter</span>
                    </button>
                    @if ($filters['q'] !== '' || $filters['kategori'] !== '' || $filters['status'] !== '')
                        <a
                            href="{{ route("{$routePrefix}.pengaturan.hari-libur.index", ['tahun' => $tahun]) }}"
                            class="spm-btn-secondary px-3"
                            title="Reset filter"
                        >
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Table --}}
        <section class="spm-surface overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-ttdk-neutral-100 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-bold text-ttdk-black">Daftar Hari Libur Tahun {{ $tahun }}</h2>
                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-ttdk-neutral-100 text-ttdk-neutral-700">
                        {{ $daftarLibur->count() }} tanggal
                    </span>
                </div>
                <a
                    href="{{ route("{$routePrefix}.pengaturan") }}"
                    class="text-xs font-semibold text-ttdk-brand-700 hover:text-ttdk-brand-800 inline-flex items-center gap-1.5"
                >
                    <i class="fa-solid fa-clock" aria-hidden="true"></i>
                    <span>Kembali ke Pengaturan Jam</span>
                </a>
            </div>

            @if ($daftarLibur->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-ttdk-neutral-100 text-ttdk-neutral-500 flex items-center justify-center">
                        <i class="fa-solid fa-calendar-xmark text-2xl" aria-hidden="true"></i>
                    </div>
                    <div class="space-y-1">
                        <p class="text-base font-bold text-ttdk-black">Belum ada penetapan hari libur untuk tahun {{ $tahun }}</p>
                        <p class="text-sm text-ttdk-neutral-600 max-w-md mx-auto">
                            Klik <strong>Sync SKB 3 Menteri</strong> untuk mengisi otomatis Hari Libur Nasional &amp; Cuti Bersama, atau tambahkan tanggal libur secara manual.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-2 pt-2">
                        <button type="button" @click="syncModalOpen = true" class="spm-btn-primary">
                            <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                            <span>Sync SKB 3 Menteri {{ $tahun }}</span>
                        </button>
                        <button type="button" @click="createModalOpen = true" class="spm-btn-secondary">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Tambah Manual</span>
                        </button>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/70 text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Nama Hari Libur</th>
                                <th class="py-3 px-4">Kategori</th>
                                <th class="py-3 px-4">Sumber</th>
                                <th class="py-3 px-4">Presensi Masuk</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ttdk-neutral-100">
                            @foreach ($daftarLibur as $item)
                                @php
                                    $itemPayload = [
                                        'tanggal' => $item->tanggal?->toDateString(),
                                        'nama' => $item->nama,
                                        'kategori' => $item->kategori->value,
                                        'keterangan' => $item->keterangan,
                                        'is_active' => $item->is_active,
                                        'blokir_presensi' => $item->blokir_presensi,
                                    ];
                                    $updateUrl = route("{$routePrefix}.pengaturan.hari-libur.update", $item);
                                @endphp
                                <tr class="hover:bg-ttdk-neutral-50/60 transition-colors {{ $item->is_active ? '' : 'opacity-60' }}">
                                    <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                        <p class="font-bold text-ttdk-black">
                                            {{ $item->tanggal?->translatedFormat('d M Y') }}
                                        </p>
                                        <p class="text-xs text-ttdk-neutral-600 mt-0.5">
                                            {{ $item->tanggal?->translatedFormat('l') }}
                                        </p>
                                    </td>
                                    <td class="py-3.5 px-4 align-top">
                                        <p class="font-bold text-ttdk-black">{{ $item->nama }}</p>
                                        @if (filled($item->keterangan))
                                            <p class="text-xs text-ttdk-neutral-600 mt-0.5">{{ $item->keterangan }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold {{ $item->kategori->badgeClasses() }}">
                                            {{ $item->kategori->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-ttdk-neutral-100 text-ttdk-neutral-700">
                                            {{ $item->sumberLabel() }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                        @if ($item->blokir_presensi)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-ttdk-error-100 text-ttdk-error-700">
                                                <i class="fa-solid fa-ban text-[10px]" aria-hidden="true"></i>
                                                <span>Diblokir</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-ttdk-info-100 text-ttdk-info-700">
                                                <i class="fa-solid fa-user-check text-[10px]" aria-hidden="true"></i>
                                                <span>Piket Diizinkan</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                        @if ($item->is_active)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-ttdk-success-100 text-ttdk-success-700">
                                                <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                                <span>Aktif</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-ttdk-neutral-100 text-ttdk-neutral-600">
                                                <i class="fa-solid fa-circle-pause text-[10px]" aria-hidden="true"></i>
                                                <span>Nonaktif</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 align-top whitespace-nowrap text-right">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                @click='openEdit(@json($itemPayload), @json($updateUrl))'
                                                class="min-h-9 px-2.5 py-1.5 rounded-lg border border-ttdk-neutral-200 bg-white text-ttdk-neutral-700 hover:border-ttdk-brand-700 hover:text-ttdk-brand-700 text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                                                title="Ubah hari libur"
                                            >
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                                <span>Ubah</span>
                                            </button>
                                            <form
                                                method="POST"
                                                action="{{ route("{$routePrefix}.pengaturan.hari-libur.destroy", $item) }}"
                                                onsubmit="return confirm('Hapus penetapan hari libur {{ addslashes($item->nama) }}?')"
                                                class="inline"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="min-h-9 px-2.5 py-1.5 rounded-lg border border-ttdk-error-200 bg-ttdk-error-50 text-ttdk-error-700 hover:bg-ttdk-error-100 text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                                                    title="Hapus hari libur"
                                                >
                                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Modal: Tambah Hari Libur --}}
        <div
            x-show="createModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/50"
            role="dialog"
            aria-modal="true"
            aria-labelledby="create-modal-title"
        >
            <div @click.outside="createModalOpen = false" class="bg-white rounded-2xl border border-ttdk-neutral-200 shadow-xl w-full max-w-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-center justify-between">
                    <h3 id="create-modal-title" class="text-base font-bold text-ttdk-black">Tambah Penetapan Hari Libur</h3>
                    <button type="button" @click="createModalOpen = false" class="p-1.5 rounded-lg text-ttdk-neutral-500 hover:bg-ttdk-neutral-100">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route("{$routePrefix}.pengaturan.hari-libur.store") }}" class="p-5 space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="create-tanggal" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Tanggal Mulai *
                            </label>
                            <input
                                id="create-tanggal"
                                type="date"
                                name="tanggal"
                                value="{{ old('tanggal', now('Asia/Jakarta')->toDateString()) }}"
                                required
                                class="spm-input"
                            />
                        </div>
                        <div>
                            <label for="create-tanggal-selesai" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Tanggal Selesai (Opsional)
                            </label>
                            <input
                                id="create-tanggal-selesai"
                                type="date"
                                name="tanggal_selesai"
                                value="{{ old('tanggal_selesai') }}"
                                class="spm-input"
                            />
                            <p class="text-[11px] text-ttdk-neutral-600 mt-1">Isi jika libur beruntun beberapa hari (mis. Cuti Bersama).</p>
                        </div>
                    </div>

                    <div>
                        <label for="create-nama" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Nama Hari Libur *
                        </label>
                        <input
                            id="create-nama"
                            type="text"
                            name="nama"
                            value="{{ old('nama') }}"
                            required
                            placeholder="Contoh: Cuti Bersama Idul Fitri / Libur Daerah"
                            class="spm-input"
                        />
                    </div>

                    <div>
                        <label for="create-kategori" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Kategori *
                        </label>
                        <select id="create-kategori" name="kategori" required class="spm-select w-full">
                            <option value="libur_nasional">Libur Nasional</option>
                            <option value="cuti_bersama">Cuti Bersama</option>
                            <option value="libur_instansi">Libur Instansi</option>
                        </select>
                    </div>

                    <div>
                        <label for="create-keterangan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Keterangan (Opsional)
                        </label>
                        <textarea
                            id="create-keterangan"
                            name="keterangan"
                            rows="2"
                            placeholder="Catatan atau nomor surat edaran terkait"
                            class="spm-input"
                        >{{ old('keterangan') }}</textarea>
                    </div>

                    <div class="space-y-2.5">
                        <label class="flex items-start gap-2.5 text-xs text-ttdk-neutral-800">
                            <input type="checkbox" name="is_active" value="1" checked class="mt-0.5 rounded border-ttdk-stroke-strong text-ttdk-brand-700 focus:ring-ttdk-brand-700" />
                            <span>
                                <strong>Aktifkan langsung pada perhitungan presensi</strong>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs text-ttdk-neutral-800">
                            <input type="checkbox" name="blokir_presensi" value="1" checked class="mt-0.5 rounded border-ttdk-stroke-strong text-ttdk-brand-700 focus:ring-ttdk-brand-700" />
                            <span>
                                <strong>Blokir presensi masuk pada tanggal ini</strong><br />
                                <span class="text-ttdk-neutral-600">Hilangkan centang jika pegawai piket/lembur tetap diizinkan presensi (Satpam tetap mengikuti jadwal shift).</span>
                            </span>
                        </label>
                    </div>

                    <div class="pt-3 border-t border-ttdk-neutral-100 flex items-center justify-end gap-2">
                        <button type="button" @click="createModalOpen = false" class="spm-btn-secondary">Batal</button>
                        <button type="submit" class="spm-btn-primary">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Ubah Hari Libur --}}
        <div
            x-show="editModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/50"
            role="dialog"
            aria-modal="true"
            aria-labelledby="edit-modal-title"
        >
            <div @click.outside="editModalOpen = false" class="bg-white rounded-2xl border border-ttdk-neutral-200 shadow-xl w-full max-w-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-center justify-between">
                    <h3 id="edit-modal-title" class="text-base font-bold text-ttdk-black">Ubah Penetapan Hari Libur</h3>
                    <button type="button" @click="editModalOpen = false" class="p-1.5 rounded-lg text-ttdk-neutral-500 hover:bg-ttdk-neutral-100">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form method="POST" :action="editAction" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit-tanggal" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Tanggal *
                        </label>
                        <input id="edit-tanggal" type="date" name="tanggal" x-model="editForm.tanggal" required class="spm-input" />
                    </div>

                    <div>
                        <label for="edit-nama" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Nama Hari Libur *
                        </label>
                        <input id="edit-nama" type="text" name="nama" x-model="editForm.nama" required class="spm-input" />
                    </div>

                    <div>
                        <label for="edit-kategori" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Kategori *
                        </label>
                        <select id="edit-kategori" name="kategori" x-model="editForm.kategori" required class="spm-select w-full">
                            <option value="libur_nasional">Libur Nasional</option>
                            <option value="cuti_bersama">Cuti Bersama</option>
                            <option value="libur_instansi">Libur Instansi</option>
                        </select>
                    </div>

                    <div>
                        <label for="edit-keterangan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Keterangan (Opsional)
                        </label>
                        <textarea id="edit-keterangan" name="keterangan" rows="2" x-model="editForm.keterangan" class="spm-input"></textarea>
                    </div>

                    <div class="space-y-2.5">
                        <label class="flex items-start gap-2.5 text-xs text-ttdk-neutral-800">
                            <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="mt-0.5 rounded border-ttdk-stroke-strong text-ttdk-brand-700 focus:ring-ttdk-brand-700" />
                            <span>
                                <strong>Hari libur aktif</strong><br />
                                <span class="text-ttdk-neutral-600">Jika dinonaktifkan, tanggal kembali dihitung hari kerja.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs text-ttdk-neutral-800">
                            <input type="checkbox" name="blokir_presensi" value="1" x-model="editForm.blokir_presensi" class="mt-0.5 rounded border-ttdk-stroke-strong text-ttdk-brand-700 focus:ring-ttdk-brand-700" />
                            <span>
                                <strong>Blokir presensi masuk</strong><br />
                                <span class="text-ttdk-neutral-600">Jika dinonaktifkan, pegawai piket tetap dapat melakukan presensi masuk.</span>
                            </span>
                        </label>
                    </div>

                    <div class="pt-3 border-t border-ttdk-neutral-100 flex items-center justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="spm-btn-secondary">Batal</button>
                        <button type="submit" class="spm-btn-primary">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Sync SKB 3 Menteri --}}
        <div
            x-show="syncModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ttdk-black/50"
            role="dialog"
            aria-modal="true"
            aria-labelledby="sync-modal-title"
        >
            <div @click.outside="syncModalOpen = false" class="bg-white rounded-2xl border border-ttdk-neutral-200 shadow-xl w-full max-w-md overflow-hidden">
                <div class="px-5 py-4 border-b border-ttdk-neutral-100 flex items-center justify-between">
                    <h3 id="sync-modal-title" class="text-base font-bold text-ttdk-black">Sinkronisasi SKB 3 Menteri</h3>
                    <button type="button" @click="syncModalOpen = false" class="p-1.5 rounded-lg text-ttdk-neutral-500 hover:bg-ttdk-neutral-100">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route("{$routePrefix}.pengaturan.hari-libur.sync-skb") }}" class="p-5 space-y-4">
                    @csrf
                    <p class="text-xs text-ttdk-neutral-700 leading-relaxed">
                        Sistem akan menarik daftar <strong>Hari Libur Nasional &amp; Cuti Bersama SKB 3 Menteri</strong> dari API publik secara otomatis, dengan cadangan dataset resmi bawaan (2025–2027) jika koneksi tidak tersedia.
                    </p>

                    <div>
                        <label for="sync-tahun" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                            Pilih Tahun *
                        </label>
                        <select id="sync-tahun" name="tahun" required class="spm-select w-full">
                            @foreach ($yearOptions as $yr)
                                <option value="{{ $yr }}" @selected((int) $yr === (int) $tahun)>{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2.5">
                        <label class="flex items-start gap-2.5 text-xs text-ttdk-neutral-800">
                            <input type="checkbox" name="blokir_presensi" value="1" checked class="mt-0.5 rounded border-ttdk-stroke-strong text-ttdk-brand-700 focus:ring-ttdk-brand-700" />
                            <span>
                                <strong>Blokir presensi masuk pada tanggal hasil sinkronisasi</strong><br />
                                <span class="text-ttdk-neutral-600">Hilangkan centang jika pegawai piket tetap diizinkan presensi pada hari libur SKB.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs text-ttdk-neutral-800">
                            <input type="checkbox" name="overwrite" value="1" class="mt-0.5 rounded border-ttdk-stroke-strong text-ttdk-brand-700 focus:ring-ttdk-brand-700" />
                            <span>
                                <strong>Timpa tanggal yang sudah ada</strong><br />
                                <span class="text-ttdk-neutral-600">Jika tidak dicentang, tanggal yang sudah Anda input manual tidak akan diubah.</span>
                            </span>
                        </label>
                    </div>

                    <div class="pt-3 border-t border-ttdk-neutral-100 flex items-center justify-end gap-2">
                        <button type="button" @click="syncModalOpen = false" class="spm-btn-secondary">Batal</button>
                        <button type="submit" class="spm-btn-primary">
                            <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                            <span>Mulai Sinkronisasi</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
