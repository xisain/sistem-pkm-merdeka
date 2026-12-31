@extends('layouts.app')

@section('title', 'Generator Surat Sehat & Sakit — PKM Merdeka')
@section('header', 'Administrasi Surat Medis')
@section('skeleton', 'table')

@section('content')
    @php
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $hasActiveFilter = $filters['q'] !== ''
            || $filters['jenis'] !== ''
            || $filters['bulan'] !== null
            || $filters['tahun'] !== null;
    @endphp

    <div class="flex flex-col gap-6 px-2 py-4 font-sans text-ttdk-text-primary sm:px-4">
        @include('components.flash-alerts')

        {{-- Header & Kontrol Filter (SATUSEHAT Card Surface) --}}
        <header class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-md shadow-ttdk-sm sm:p-ttdk-lg">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-ttdk-24 leading-ttdk-heading font-extrabold tracking-tight text-ttdk-text-primary">
                            Generator Surat Sehat &amp; Surat Sakit
                        </h1>
                        <span class="inline-flex items-center gap-1.5 rounded-ttdk-full border border-ttdk-brand-200 bg-ttdk-brand-subtle px-3 py-1 text-ttdk-12 font-semibold text-ttdk-brand-700">
                            <i class="fa-solid fa-file-medical text-[10px]" aria-hidden="true"></i>
                            <span>Pengadministrasian</span>
                        </span>
                    </div>
                    <p class="mt-1 text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                        UPTD Puskesmas Merdeka · Buat, arsipkan, dan cetak surat keterangan dengan penomoran otomatis dan format siap cetak A4/F4.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a
                        href="{{ route("{$routePrefix}administrasi.surat-medis.create", ['jenis' => 'sehat']) }}"
                        class="spm-btn-primary inline-flex items-center justify-center gap-2"
                    >
                        <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i>
                        <span>Buat Surat Sehat</span>
                    </a>
                    <a
                        href="{{ route("{$routePrefix}administrasi.surat-medis.create", ['jenis' => 'sakit']) }}"
                        class="spm-btn-secondary inline-flex items-center justify-center gap-2"
                    >
                        <i class="fa-solid fa-notes-medical" aria-hidden="true"></i>
                        <span>Buat Surat Sakit</span>
                    </a>
                </div>
            </div>

            <form
                method="GET"
                action="{{ route("{$routePrefix}administrasi.surat-medis.index") }}"
                class="mt-5 grid grid-cols-1 items-end gap-3 border-t border-ttdk-stroke-subtle pt-4 sm:grid-cols-2 lg:grid-cols-12"
            >
                <div class="lg:col-span-4">
                    <label for="filter-q" class="form-label mb-1 block text-ttdk-12">
                        Cari Pasien / Nomor Surat / NIK / Dokter
                    </label>
                    <input
                        id="filter-q"
                        type="search"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Contoh: Budi Santoso atau 440/001..."
                        class="spm-input"
                    />
                </div>

                <div class="lg:col-span-2">
                    <label for="filter-jenis" class="form-label mb-1 block text-ttdk-12">
                        Jenis Surat
                    </label>
                    <select id="filter-jenis" name="jenis" class="spm-select w-full">
                        <option value="">Semua Jenis</option>
                        <option value="sehat" @selected($filters['jenis'] === 'sehat')>Surat Sehat</option>
                        <option value="sakit" @selected($filters['jenis'] === 'sakit')>Surat Sakit</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="filter-bulan" class="form-label mb-1 block text-ttdk-12">
                        Bulan
                    </label>
                    <select id="filter-bulan" name="bulan" class="spm-select w-full">
                        <option value="">Semua Bulan</option>
                        @foreach ($namaBulan as $num => $label)
                            <option value="{{ $num }}" @selected((int) $filters['bulan'] === $num)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="filter-tahun" class="form-label mb-1 block text-ttdk-12">
                        Tahun
                    </label>
                    <select id="filter-tahun" name="tahun" class="spm-select w-full tabular-nums">
                        <option value="">Semua Tahun</option>
                        @foreach ($availableYears as $yr)
                            <option value="{{ $yr }}" @selected((int) $filters['tahun'] === (int) $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2 lg:col-span-2">
                    <button type="submit" class="spm-btn-primary flex-1">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span>Terapkan</span>
                    </button>
                    @if ($hasActiveFilter)
                        <a
                            href="{{ route("{$routePrefix}administrasi.surat-medis.index") }}"
                            class="spm-btn-secondary px-3"
                            title="Reset filter"
                        >
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </form>
        </header>

        {{-- Ringkasan KPI (4 Kartu) --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan surat medis">
            <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                    Terbit Bulan Ini
                </p>
                <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-brand-700 tabular-nums">
                    {{ number_format($stats['total_bulan_ini']) }}
                </p>
                <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                    Total surat sehat &amp; sakit bulan berjalan
                </p>
            </article>

            <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                    Surat Sehat (Bulan Ini)
                </p>
                <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-success-strong tabular-nums">
                    {{ number_format($stats['sehat_bulan_ini']) }}
                </p>
                <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                    Surat Keterangan Sehat terbit bulan ini
                </p>
            </article>

            <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                    Surat Sakit (Bulan Ini)
                </p>
                <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-warning-strong tabular-nums">
                    {{ number_format($stats['sakit_bulan_ini']) }}
                </p>
                <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                    Surat Keterangan Sakit terbit bulan ini
                </p>
            </article>

            <article class="rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card p-ttdk-lg shadow-ttdk-sm">
                <p class="text-ttdk-12 font-semibold uppercase tracking-wider text-ttdk-text-secondary">
                    Total Arsip Surat
                </p>
                <p class="mt-2 text-ttdk-32 leading-ttdk-heading font-extrabold text-ttdk-text-primary tabular-nums">
                    {{ number_format($stats['total_arsip']) }}
                </p>
                <p class="mt-3 text-ttdk-12 text-ttdk-text-secondary">
                    Seluruh arsip surat medis tersimpan
                </p>
            </article>
        </section>

        {{-- Tabel Arsip Surat --}}
        <section class="overflow-hidden rounded-ttdk-lg border border-ttdk-stroke-subtle bg-ttdk-bg-card shadow-ttdk-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-ttdk-stroke-subtle px-4 py-4 sm:px-6">
                <div>
                    <h2 class="text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                        Arsip Surat Keterangan
                    </h2>
                    <p class="mt-0.5 text-ttdk-12 text-ttdk-text-secondary">
                        Daftar surat sehat dan surat sakit yang telah diterbitkan.
                    </p>
                </div>
                <span class="text-ttdk-12 text-ttdk-text-secondary tabular-nums">
                    Menampilkan <strong class="text-ttdk-text-primary">{{ $daftarSurat->count() }}</strong> dari {{ $daftarSurat->total() }} surat
                </span>
            </div>

            @if ($daftarSurat->isEmpty())
                <div class="px-6 py-14 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-ttdk-md bg-ttdk-brand-subtle text-ttdk-brand-700">
                        <i class="fa-solid fa-file-medical text-lg" aria-hidden="true"></i>
                    </div>
                    <h3 class="mt-4 text-ttdk-18 leading-ttdk-heading font-semibold text-ttdk-text-primary">
                        Belum ada arsip surat medis
                    </h3>
                    <p class="mx-auto mt-1 max-w-md text-ttdk-14 leading-ttdk-body text-ttdk-text-secondary">
                        Mulai buat Surat Keterangan Sehat atau Surat Keterangan Sakit baru menggunakan tombol di atas.
                    </p>
                    <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                        <a href="{{ route("{$routePrefix}administrasi.surat-medis.create", ['jenis' => 'sehat']) }}" class="spm-btn-primary">
                            <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i>
                            <span>Buat Surat Sehat</span>
                        </a>
                        <a href="{{ route("{$routePrefix}administrasi.surat-medis.create", ['jenis' => 'sakit']) }}" class="spm-btn-secondary">
                            <i class="fa-solid fa-notes-medical" aria-hidden="true"></i>
                            <span>Buat Surat Sakit</span>
                        </a>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-ttdk-stroke-subtle bg-ttdk-neutral-50/70 text-xs font-bold uppercase tracking-wider text-ttdk-text-secondary">
                                <th class="px-4 py-3 sm:px-6">Nomor &amp; Tanggal</th>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3">Pasien</th>
                                <th class="px-4 py-3">Keterangan</th>
                                <th class="px-4 py-3">Dokter Pemeriksa</th>
                                <th class="px-4 py-3 text-right sm:px-6">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ttdk-stroke-subtle">
                            @foreach ($daftarSurat as $surat)
                                <tr class="transition-colors hover:bg-ttdk-neutral-50/60">
                                    <td class="whitespace-nowrap px-4 py-3.5 align-top sm:px-6">
                                        <p class="font-mono text-xs font-bold text-ttdk-text-primary">{{ $surat->nomor_surat }}</p>
                                        <p class="mt-0.5 text-xs text-ttdk-text-secondary tabular-nums">
                                            {{ $surat->tanggal_surat?->translatedFormat('d M Y') }}
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 align-top">
                                        <span class="inline-flex items-center gap-1.5 rounded-ttdk-full px-2.5 py-1 text-xs font-bold {{ $surat->jenis->badgeClasses() }}">
                                            <i class="fa-solid {{ $surat->jenis->value === 'sehat' ? 'fa-heart-pulse' : 'fa-notes-medical' }}" aria-hidden="true"></i>
                                            <span>{{ $surat->jenis->shortLabel() }}</span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <p class="font-bold text-ttdk-text-primary">{{ $surat->nama_pasien }}</p>
                                        <p class="mt-0.5 text-xs text-ttdk-text-secondary tabular-nums">
                                            {{ $surat->jenisKelaminLabel() }}
                                            @if ($surat->umur !== null)
                                                &middot; {{ $surat->umur }} thn
                                            @endif
                                            @if (filled($surat->nik))
                                                &middot; NIK {{ $surat->nik }}
                                            @endif
                                        </p>
                                    </td>
                                    <td class="max-w-xs px-4 py-3.5 align-top">
                                        @if ($surat->jenis->value === 'sehat')
                                            <p class="truncate text-xs font-semibold text-ttdk-text-primary" title="{{ $surat->keperluan }}">
                                                {{ $surat->keperluan ?: '-' }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-ttdk-text-secondary">
                                                Hasil: <span class="font-semibold text-ttdk-text-success-strong">{{ $surat->hasil_pemeriksaan ?: 'SEHAT' }}</span>
                                            </p>
                                        @else
                                            <p class="text-xs font-semibold text-ttdk-text-primary">
                                                Istirahat {{ $surat->lamaIstirahatTerbilang() }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-ttdk-text-secondary tabular-nums">
                                                {{ $surat->tanggal_mulai_istirahat?->translatedFormat('d M Y') }}
                                                &ndash;
                                                {{ $surat->tanggal_selesai_istirahat?->translatedFormat('d M Y') }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <p class="text-xs font-semibold text-ttdk-text-primary">{{ $surat->nama_dokter }}</p>
                                        @if (filled($surat->sip_dokter))
                                            <p class="mt-0.5 text-[11px] text-ttdk-text-secondary">SIP: {{ $surat->sip_dokter }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right align-top sm:px-6">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a
                                                href="{{ route("{$routePrefix}administrasi.surat-medis.print", $surat) }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-ttdk-brand-subtle px-3 py-1.5 text-xs font-bold text-ttdk-brand-800 transition-colors hover:bg-ttdk-brand-100"
                                                title="Cetak / Simpan PDF"
                                            >
                                                <i class="fa-solid fa-print" aria-hidden="true"></i>
                                                <span>Cetak</span>
                                            </a>
                                            <a
                                                href="{{ route("{$routePrefix}administrasi.surat-medis.edit", $surat) }}"
                                                class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-ttdk-stroke-divider bg-ttdk-bg-card px-2.5 py-1.5 text-xs font-semibold text-ttdk-neutral-700 transition-colors hover:border-ttdk-brand-700 hover:text-ttdk-brand-700"
                                                title="Ubah surat"
                                            >
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </a>
                                            <form
                                                method="POST"
                                                action="{{ route("{$routePrefix}administrasi.surat-medis.destroy", $surat) }}"
                                                onsubmit="return confirm('Hapus arsip surat {{ addslashes($surat->nomor_surat) }}?')"
                                                class="inline"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-ttdk-error-200 bg-ttdk-error-50 px-2.5 py-1.5 text-xs font-semibold text-ttdk-error-700 transition-colors hover:bg-ttdk-error-100"
                                                    title="Hapus surat"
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

                @if ($daftarSurat->hasPages())
                    <div class="border-t border-ttdk-stroke-subtle px-4 py-3.5 sm:px-6">
                        {{ $daftarSurat->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
