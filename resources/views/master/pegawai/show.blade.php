@extends('layouts.app')

@section('title', 'Detail Pegawai — PKM Merdeka')

@section('content')
    @php
        $currentRouteName = request()->route()?->getName() ?? '';
        $routePrefix = str_contains($currentRouteName, '.pegawai.')
            ? \Illuminate\Support\Str::before($currentRouteName, '.pegawai.').'.pegawai'
            : 'admin.pegawai';

        $jenisKelaminLabel = match ($pegawai->jenis_kelamin) {
            true => 'Laki-laki',
            false => 'Perempuan',
            default => '—',
        };

        $masaKerjaParts = [];
        if ($pegawai->masa_kerja_tahun !== null && $pegawai->masa_kerja_tahun !== '') {
            $masaKerjaParts[] = $pegawai->masa_kerja_tahun.' Tahun';
        }
        if ($pegawai->masa_kerja_bulan !== null && $pegawai->masa_kerja_bulan !== '') {
            $masaKerjaParts[] = $pegawai->masa_kerja_bulan.' Bulan';
        }
        $masaKerjaLabel = count($masaKerjaParts) > 0 ? implode(' ', $masaKerjaParts) : '—';

        $tempatTanggalLahir = collect([
            $pegawai->tempat,
            $pegawai->tanggal_lahir?->translatedFormat('d F Y'),
        ])->filter()->implode(', ');
    @endphp

    <div class="max-w-7xl mx-auto px-2 sm:px-4 py-4">
        {{-- Header Halaman --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route($routePrefix.'.index') }}"
                    aria-label="Kembali ke daftar pegawai"
                    class="min-h-11 min-w-11 rounded-xl border border-ttdk-neutral-200 bg-white flex items-center justify-center text-ttdk-neutral-600 hover:text-ttdk-brand-700 hover:border-ttdk-brand-200 hover:bg-ttdk-brand-subtle/40 transition-colors focus-visible:outline-2 focus-visible:outline-ttdk-brand-strong shrink-0">
                    <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
                </a>

                <div class="min-w-0">
                    <h1 class="text-2xl font-bold text-ttdk-black tracking-tight break-words">
                        {{ $pegawai->nama }}
                    </h1>
                    <p class="text-sm text-ttdk-neutral-600 mt-0.5">
                        {{ $pegawai->jabatan?->nama_jabatan ?? 'Jabatan belum ditentukan' }}
                        @if ($pegawai->unit?->nama_unit)
                            <span aria-hidden="true">·</span>
                            {{ $pegawai->unit->nama_unit }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route($routePrefix.'.edit', $pegawai) }}"
                    class="min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-ttdk-brand-700 text-white text-sm font-semibold hover:bg-ttdk-brand-800 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-strong">
                    <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                    <span>Ubah Data Pegawai</span>
                </a>
            </div>
        </div>

        <div class="mb-5">
            @include('components.flash-alerts')
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Kolom Utama --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Identitas Pegawai --}}
                <section aria-labelledby="section-identitas" class="bg-white border border-ttdk-neutral-200 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center gap-2.5">
                        <i class="fa-solid fa-id-card text-ttdk-brand-700 text-sm" aria-hidden="true"></i>
                        <h2 id="section-identitas" class="text-sm font-bold text-ttdk-neutral-800">
                            Identitas Pegawai
                        </h2>
                    </div>

                    <dl class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Nama Lengkap</dt>
                            <dd class="mt-1 font-semibold text-ttdk-black">{{ $pegawai->nama }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">NIP</dt>
                            <dd class="mt-1 font-mono tabular-nums text-ttdk-neutral-900">{{ $pegawai->nip ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">NIK</dt>
                            <dd class="mt-1 font-mono tabular-nums text-ttdk-neutral-900">{{ $pegawai->nik ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Jenis Kelamin</dt>
                            <dd class="mt-1 text-ttdk-neutral-900">{{ $jenisKelaminLabel }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Tempat, Tanggal Lahir</dt>
                            <dd class="mt-1 text-ttdk-neutral-900">{{ $tempatTanggalLahir !== '' ? $tempatTanggalLahir : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Agama</dt>
                            <dd class="mt-1 text-ttdk-neutral-900">{{ $pegawai->agama ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Status Perkawinan</dt>
                            <dd class="mt-1 text-ttdk-neutral-900">{{ $pegawai->status_perkawinan ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Nomor HP</dt>
                            <dd class="mt-1 tabular-nums text-ttdk-neutral-900">{{ $pegawai->nomor_hp ?: '—' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Surel</dt>
                            <dd class="mt-1 text-ttdk-neutral-900 break-all">{{ $pegawai->email ?: '—' }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- Kepegawaian & Pendidikan --}}
                <section aria-labelledby="section-kepegawaian" class="bg-white border border-ttdk-neutral-200 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center gap-2.5">
                        <i class="fa-solid fa-briefcase text-ttdk-brand-700 text-sm" aria-hidden="true"></i>
                        <h2 id="section-kepegawaian" class="text-sm font-bold text-ttdk-neutral-800">
                            Kepegawaian &amp; Pendidikan
                        </h2>
                    </div>

                    <dl class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Unit / Klaster ILP</dt>
                            <dd class="mt-1 font-medium text-ttdk-neutral-900">{{ $pegawai->unit?->nama_unit ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Jabatan</dt>
                            <dd class="mt-1 font-medium text-ttdk-neutral-900">{{ $pegawai->jabatan?->nama_jabatan ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Status Kepegawaian</dt>
                            <dd class="mt-1 text-ttdk-neutral-900">{{ $pegawai->status_kepegawaian ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Jadwal Shift</dt>
                            <dd class="mt-1 text-ttdk-neutral-900">{{ $pegawai->shiftTimLabel() }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Golongan / Ruang</dt>
                            <dd class="mt-1 text-ttdk-neutral-900">{{ $pegawai->golongan_ruang ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">TMT Golongan</dt>
                            <dd class="mt-1 tabular-nums text-ttdk-neutral-900">{{ $pegawai->tmt_golongan?->translatedFormat('d F Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Masa Kerja</dt>
                            <dd class="mt-1 tabular-nums text-ttdk-neutral-900">{{ $masaKerjaLabel }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Pendidikan Terakhir</dt>
                            <dd class="mt-1 text-ttdk-neutral-900">{{ $pegawai->pendidikan ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Institusi / Sekolah</dt>
                            <dd class="mt-1 text-ttdk-neutral-900">{{ $pegawai->nama_sekolah ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Tahun Lulus &amp; Nomor Ijazah</dt>
                            <dd class="mt-1 tabular-nums text-ttdk-neutral-900">
                                {{ $pegawai->tahun_lulus ?: '—' }}
                                @if ($pegawai->nomor_ijazah)
                                    <span aria-hidden="true">·</span>
                                    {{ $pegawai->nomor_ijazah }}
                                @endif
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>

            {{-- Kolom Samping --}}
            <div class="space-y-6">
                {{-- Akun Sistem --}}
                <section aria-labelledby="section-akun" class="bg-white border border-ttdk-neutral-200 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center gap-2.5">
                        <i class="fa-solid fa-user-shield text-ttdk-brand-700 text-sm" aria-hidden="true"></i>
                        <h2 id="section-akun" class="text-sm font-bold text-ttdk-neutral-800">
                            Akun Sistem
                        </h2>
                    </div>

                    <dl class="p-6 space-y-4 text-sm">
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Status Akun</dt>
                            <dd class="mt-1">
                                @if ($pegawai->user)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-ttdk-success-100 text-ttdk-success-700">
                                        <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                        Terhubung
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-ttdk-neutral-100 text-ttdk-neutral-700">
                                        Belum memiliki akun
                                    </span>
                                @endif
                            </dd>
                        </div>

                        @if ($pegawai->user)
                            <div>
                                <dt class="text-xs font-semibold text-ttdk-neutral-600">Nama Pengguna</dt>
                                <dd class="mt-1 font-mono text-ttdk-neutral-900">{{ $pegawai->user->username ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-ttdk-neutral-600">Peran Akses</dt>
                                <dd class="mt-1 font-medium text-ttdk-neutral-900">{{ $pegawai->user->role?->nama ?? '—' }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                {{-- Izin Praktik (STR & SIP) --}}
                <section aria-labelledby="section-izin" class="bg-white border border-ttdk-neutral-200 rounded-2xl shadow-ttdk-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-ttdk-neutral-100 bg-ttdk-neutral-50/60 flex items-center gap-2.5">
                        <i class="fa-solid fa-file-medical text-ttdk-brand-700 text-sm" aria-hidden="true"></i>
                        <h2 id="section-izin" class="text-sm font-bold text-ttdk-neutral-800">
                            Izin Praktik (STR &amp; SIP)
                        </h2>
                    </div>

                    <dl class="p-6 space-y-4 text-sm">
                        <div>
                            <dt class="text-xs font-semibold text-ttdk-neutral-600">Kewajiban STR</dt>
                            <dd class="mt-1">
                                @if ($pegawai->wajib_str)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-ttdk-brand-100 text-ttdk-brand-800">
                                        Wajib STR (Tenaga Kesehatan)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-ttdk-neutral-100 text-ttdk-neutral-700">
                                        Non-Nakes
                                    </span>
                                @endif
                            </dd>
                        </div>

                        @if ($pegawai->wajib_str)
                            <div>
                                <dt class="text-xs font-semibold text-ttdk-neutral-600">Nomor STR</dt>
                                <dd class="mt-1 font-mono tabular-nums text-ttdk-neutral-900">{{ $pegawai->str_nomor ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-ttdk-neutral-600">Masa Berlaku STR</dt>
                                <dd class="mt-1 tabular-nums text-ttdk-neutral-900">
                                    @if ($pegawai->str_seumur_hidup)
                                        Seumur Hidup
                                    @else
                                        {{ $pegawai->str_kadaluarsa?->translatedFormat('d F Y') ?? '—' }}
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-ttdk-neutral-600">Nomor SIP</dt>
                                <dd class="mt-1 font-mono tabular-nums text-ttdk-neutral-900">{{ $pegawai->sip_nomor ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-ttdk-neutral-600">Kadaluarsa SIP</dt>
                                <dd class="mt-1 tabular-nums text-ttdk-neutral-900">{{ $pegawai->sip_kadaluarsa?->translatedFormat('d F Y') ?? '—' }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>
            </div>
        </div>
    </div>
@endsection
