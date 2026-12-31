@extends('layouts.app')

@section('title', ($mode === 'edit' ? 'Ubah' : 'Buat') . ' Surat Sehat & Sakit — PKM Merdeka')
@section('header', $mode === 'edit' ? 'Ubah Surat Medis' : 'Buat Surat Medis Baru')

@section('content')
    @php
        $isEdit = $mode === 'edit' && $surat !== null;
        $formAction = $isEdit
            ? route("{$routePrefix}administrasi.surat-medis.update", $surat)
            : route("{$routePrefix}administrasi.surat-medis.store");

        $initialJenis = old('jenis', $surat?->jenis?->value ?? $defaultJenis);
        $initialTanggalSurat = old('tanggal_surat', $surat?->tanggal_surat?->toDateString() ?? now()->toDateString());
        $initialNomorSurat = old('nomor_surat', $surat?->nomor_surat ?? '');
        $initialMulaiIstirahat = old('tanggal_mulai_istirahat', $surat?->tanggal_mulai_istirahat?->toDateString() ?? now()->toDateString());
        $initialLamaIstirahat = old('lama_istirahat_hari', $surat?->lama_istirahat_hari ?? 3);
        $initialSelesaiIstirahat = old('tanggal_selesai_istirahat', $surat?->tanggal_selesai_istirahat?->toDateString() ?? now()->addDays(2)->toDateString());

        $dokterJson = $dokterOptions->values()->all();
    @endphp

    <div
        class="space-y-5"
        x-data="{
            jenis: @js($initialJenis),
            previewNomor: @js($previewNomor),
            dokterList: @js($dokterJson),
            nomorSurat: @js($initialNomorSurat),
            tanggalSurat: @js($initialTanggalSurat),
            namaPasien: @js(old('nama_pasien', $surat?->nama_pasien ?? '')),
            nik: @js(old('nik', $surat?->nik ?? '')),
            tempatLahir: @js(old('tempat_lahir', $surat?->tempat_lahir ?? '')),
            tanggalLahir: @js(old('tanggal_lahir', $surat?->tanggal_lahir?->toDateString() ?? '')),
            umur: @js(old('umur', $surat?->umur ?? '')),
            jenisKelamin: @js(old('jenis_kelamin', $surat?->jenis_kelamin ?? 'L')),
            pekerjaan: @js(old('pekerjaan', $surat?->pekerjaan ?? '')),
            alamat: @js(old('alamat', $surat?->alamat ?? '')),
            tinggiBadan: @js(old('tinggi_badan', $surat?->tinggi_badan ?? '')),
            beratBadan: @js(old('berat_badan', $surat?->berat_badan ?? '')),
            tekananDarah: @js(old('tekanan_darah', $surat?->tekanan_darah ?? '')),
            nadi: @js(old('nadi', $surat?->nadi ?? '')),
            suhuTubuh: @js(old('suhu_tubuh', $surat?->suhu_tubuh ?? '')),
            golonganDarah: @js(old('golongan_darah', $surat?->golongan_darah ?? '')),
            butaWarna: @js(old('buta_warna', $surat?->buta_warna ?? 'Tidak Buta Warna')),
            keperluan: @js(old('keperluan', $surat?->keperluan ?? '')),
            hasilPemeriksaan: @js(old('hasil_pemeriksaan', $surat?->hasil_pemeriksaan ?? 'SEHAT')),
            lamaIstirahat: @js($initialLamaIstirahat),
            tanggalMulai: @js($initialMulaiIstirahat),
            tanggalSelesai: @js($initialSelesaiIstirahat),
            diagnosis: @js(old('diagnosis', $surat?->diagnosis ?? '')),
            catatan: @js(old('catatan', $surat?->catatan ?? '')),
            dokterPegawaiId: @js(old('dokter_pegawai_id', $surat?->dokter_pegawai_id ?? '')),
            namaDokter: @js(old('nama_dokter', $surat?->nama_dokter ?? '')),
            nipDokter: @js(old('nip_dokter', $surat?->nip_dokter ?? '')),
            sipDokter: @js(old('sip_dokter', $surat?->sip_dokter ?? '')),
            jabatanDokter: @js(old('jabatan_dokter', $surat?->jabatan_dokter ?? 'Dokter Pemeriksa')),

            applyDokter() {
                const found = this.dokterList.find((item) => item.id === this.dokterPegawaiId);
                if (!found) {
                    return;
                }
                this.namaDokter = found.nama || '';
                this.nipDokter = found.nip || '';
                this.sipDokter = found.sip_nomor || '';
                this.jabatanDokter = found.jabatan || 'Dokter Pemeriksa';
            },

            syncUmur() {
                if (!this.tanggalLahir) {
                    return;
                }
                const birth = new Date(this.tanggalLahir);
                const ref = this.tanggalSurat ? new Date(this.tanggalSurat) : new Date();
                if (Number.isNaN(birth.getTime()) || Number.isNaN(ref.getTime())) {
                    return;
                }
                let age = ref.getFullYear() - birth.getFullYear();
                const m = ref.getMonth() - birth.getMonth();
                if (m < 0 || (m === 0 && ref.getDate() < birth.getDate())) {
                    age--;
                }
                if (age >= 0 && age <= 150) {
                    this.umur = String(age);
                }
            },

            syncTanggalSelesai() {
                const days = parseInt(this.lamaIstirahat, 10);
                if (!this.tanggalMulai || Number.isNaN(days) || days < 1) {
                    return;
                }
                const start = new Date(this.tanggalMulai + 'T00:00:00');
                if (Number.isNaN(start.getTime())) {
                    return;
                }
                start.setDate(start.getDate() + (days - 1));
                const yyyy = start.getFullYear();
                const mm = String(start.getMonth() + 1).padStart(2, '0');
                const dd = String(start.getDate()).padStart(2, '0');
                this.tanggalSelesai = `${yyyy}-${mm}-${dd}`;
            },

            formatIndoDate(dateStr) {
                if (!dateStr) {
                    return '................';
                }
                const d = new Date(dateStr + 'T00:00:00');
                if (Number.isNaN(d.getTime())) {
                    return dateStr;
                }
                return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
            },

            get displayNomor() {
                return this.nomorSurat.trim() !== ''
                    ? this.nomorSurat.trim()
                    : (this.previewNomor[this.jenis] || '440/001/SKS/PKM-MDK/XII/2026');
            }
        }"
    >
        @include('components.flash-alerts')

        {{-- Top Breadcrumb / Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <a
                    href="{{ route("{$routePrefix}administrasi.surat-medis.index") }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-ttdk-brand-700 hover:text-ttdk-brand-800 mb-1"
                >
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    <span>Kembali ke Arsip Surat Medis</span>
                </a>
                <h1 class="text-xl sm:text-2xl font-extrabold text-ttdk-black">
                    {{ $isEdit ? 'Ubah Surat Keterangan' : 'Generator Surat Sehat & Surat Sakit' }}
                </h1>
            </div>

            {{-- Jenis Switcher --}}
            <div class="inline-flex p-1 rounded-xl bg-ttdk-neutral-100 border border-ttdk-neutral-200 self-start">
                <button
                    type="button"
                    @click="jenis = 'sehat'"
                    class="min-h-10 px-4 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-2 transition-colors"
                    :class="jenis === 'sehat' ? 'bg-ttdk-brand-700 text-white shadow-xs' : 'text-ttdk-neutral-700 hover:text-ttdk-black'"
                >
                    <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i>
                    <span>Surat Sehat</span>
                </button>
                <button
                    type="button"
                    @click="jenis = 'sakit'"
                    class="min-h-10 px-4 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-2 transition-colors"
                    :class="jenis === 'sakit' ? 'bg-ttdk-brand-700 text-white shadow-xs' : 'text-ttdk-neutral-700 hover:text-ttdk-black'"
                >
                    <i class="fa-solid fa-notes-medical" aria-hidden="true"></i>
                    <span>Surat Sakit</span>
                </button>
            </div>
        </div>

        <form method="POST" action="{{ $formAction }}" class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif
            <input type="hidden" name="jenis" :value="jenis" />

            {{-- Left Column: Form Inputs --}}
            <div class="xl:col-span-7 space-y-5">
                {{-- 1. Identitas Surat --}}
                <section class="spm-surface p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-ttdk-neutral-100">
                        <h2 class="text-sm font-bold text-ttdk-black flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-brand-subtle text-ttdk-brand-700 text-xs font-extrabold inline-flex items-center justify-center">1</span>
                            <span>Identitas Surat</span>
                        </h2>
                        <span class="text-xs font-semibold text-ttdk-neutral-600" x-text="jenis === 'sehat' ? 'Surat Keterangan Sehat' : 'Surat Keterangan Sakit'"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nomor_surat" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Nomor Surat {{ $isEdit ? '*' : '(Opsional — otomatis jika kosong)' }}
                            </label>
                            <input
                                id="nomor_surat"
                                type="text"
                                name="nomor_surat"
                                x-model="nomorSurat"
                                :placeholder="previewNomor[jenis]"
                                class="spm-input font-mono text-xs"
                                @if ($isEdit) required @endif
                            />
                            <p class="text-[11px] text-ttdk-neutral-600 mt-1">
                                Saran nomor berikutnya: <span class="font-mono font-semibold text-ttdk-brand-700" x-text="previewNomor[jenis]"></span>
                            </p>
                        </div>

                        <div>
                            <label for="tanggal_surat" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Tanggal Surat *
                            </label>
                            <input
                                id="tanggal_surat"
                                type="date"
                                name="tanggal_surat"
                                x-model="tanggalSurat"
                                @change="syncUmur()"
                                required
                                class="spm-input"
                            />
                        </div>
                    </div>
                </section>

                {{-- 2. Identitas Pasien --}}
                <section class="spm-surface p-5 space-y-4">
                    <div class="pb-2 border-b border-ttdk-neutral-100">
                        <h2 class="text-sm font-bold text-ttdk-black flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-brand-subtle text-ttdk-brand-700 text-xs font-extrabold inline-flex items-center justify-center">2</span>
                            <span>Identitas Pasien</span>
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="nama_pasien" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Nama Lengkap Pasien *
                            </label>
                            <input
                                id="nama_pasien"
                                type="text"
                                name="nama_pasien"
                                x-model="namaPasien"
                                required
                                placeholder="Nama lengkap sesuai KTP / KK"
                                class="spm-input"
                            />
                        </div>

                        <div>
                            <label for="nik" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                NIK (16 Digit, Opsional)
                            </label>
                            <input
                                id="nik"
                                type="text"
                                name="nik"
                                x-model="nik"
                                maxlength="16"
                                inputmode="numeric"
                                placeholder="3271xxxxxxxxxxxx"
                                class="spm-input font-mono"
                            />
                        </div>

                        <div>
                            <label for="jenis_kelamin" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Jenis Kelamin *
                            </label>
                            <select id="jenis_kelamin" name="jenis_kelamin" x-model="jenisKelamin" required class="spm-select w-full">
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>

                        <div>
                            <label for="tempat_lahir" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Tempat Lahir
                            </label>
                            <input
                                id="tempat_lahir"
                                type="text"
                                name="tempat_lahir"
                                x-model="tempatLahir"
                                placeholder="Contoh: Bogor"
                                class="spm-input"
                            />
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <label for="tanggal_lahir" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                    Tanggal Lahir
                                </label>
                                <input
                                    id="tanggal_lahir"
                                    type="date"
                                    name="tanggal_lahir"
                                    x-model="tanggalLahir"
                                    @change="syncUmur()"
                                    class="spm-input"
                                />
                            </div>
                            <div>
                                <label for="umur" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                    Umur (Thn)
                                </label>
                                <input
                                    id="umur"
                                    type="number"
                                    name="umur"
                                    x-model="umur"
                                    min="0"
                                    max="150"
                                    placeholder="25"
                                    class="spm-input"
                                />
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="pekerjaan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Pekerjaan / Instansi
                            </label>
                            <input
                                id="pekerjaan"
                                type="text"
                                name="pekerjaan"
                                x-model="pekerjaan"
                                placeholder="Contoh: Karyawan Swasta / Pelajar / PNS"
                                class="spm-input"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="alamat" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Alamat Lengkap *
                            </label>
                            <textarea
                                id="alamat"
                                name="alamat"
                                rows="2"
                                x-model="alamat"
                                required
                                placeholder="Alamat domisili pasien"
                                class="spm-input"
                            ></textarea>
                        </div>
                    </div>
                </section>

                {{-- 3A. Pemeriksaan Fisik (Khusus Surat Sehat) --}}
                <section x-show="jenis === 'sehat'" x-cloak class="spm-surface p-5 space-y-4">
                    <div class="pb-2 border-b border-ttdk-neutral-100">
                        <h2 class="text-sm font-bold text-ttdk-black flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-success-100 text-ttdk-success-700 text-xs font-extrabold inline-flex items-center justify-center">3</span>
                            <span>Hasil Pemeriksaan Kesehatan</span>
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="tinggi_badan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Tinggi Badan (cm)
                            </label>
                            <input id="tinggi_badan" type="number" name="tinggi_badan" x-model="tinggiBadan" min="30" max="250" placeholder="165" class="spm-input" />
                        </div>
                        <div>
                            <label for="berat_badan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Berat Badan (kg)
                            </label>
                            <input id="berat_badan" type="number" step="0.1" name="berat_badan" x-model="beratBadan" min="1" max="300" placeholder="60" class="spm-input" />
                        </div>
                        <div>
                            <label for="tekanan_darah" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Tekanan Darah
                            </label>
                            <input id="tekanan_darah" type="text" name="tekanan_darah" x-model="tekananDarah" placeholder="120/80 mmHg" class="spm-input" />
                        </div>
                        <div>
                            <label for="nadi" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Nadi (x/menit)
                            </label>
                            <input id="nadi" type="number" name="nadi" x-model="nadi" min="30" max="250" placeholder="80" class="spm-input" />
                        </div>
                        <div>
                            <label for="suhu_tubuh" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Suhu Tubuh (°C)
                            </label>
                            <input id="suhu_tubuh" type="number" step="0.1" name="suhu_tubuh" x-model="suhuTubuh" min="30" max="45" placeholder="36.5" class="spm-input" />
                        </div>
                        <div>
                            <label for="golongan_darah" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Golongan Darah
                            </label>
                            <select id="golongan_darah" name="golongan_darah" x-model="golonganDarah" class="spm-select w-full">
                                <option value="">Tidak Dicantumkan</option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="AB">AB</option>
                                <option value="O">O</option>
                                <option value="-">-</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="buta_warna" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Pemeriksaan Buta Warna
                            </label>
                            <select id="buta_warna" name="buta_warna" x-model="butaWarna" class="spm-select w-full">
                                <option value="Tidak Buta Warna">Tidak Buta Warna</option>
                                <option value="Buta Warna Parsial">Buta Warna Parsial</option>
                                <option value="Buta Warna Total">Buta Warna Total</option>
                                <option value="Tidak Diperiksa">Tidak Diperiksa</option>
                            </select>
                        </div>
                        <div>
                            <label for="hasil_pemeriksaan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Kesimpulan Pemeriksaan
                            </label>
                            <input id="hasil_pemeriksaan" type="text" name="hasil_pemeriksaan" x-model="hasilPemeriksaan" placeholder="SEHAT" class="spm-input" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="keperluan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Keperluan Surat *
                            </label>
                            <input
                                id="keperluan"
                                type="text"
                                name="keperluan"
                                x-model="keperluan"
                                :required="jenis === 'sehat'"
                                placeholder="Contoh: Melamar Pekerjaan / Pendaftaran Sekolah / Pembuatan SIM"
                                class="spm-input"
                            />
                        </div>
                    </div>
                </section>

                {{-- 3B. Keterangan Istirahat (Khusus Surat Sakit) --}}
                <section x-show="jenis === 'sakit'" x-cloak class="spm-surface p-5 space-y-4">
                    <div class="pb-2 border-b border-ttdk-neutral-100">
                        <h2 class="text-sm font-bold text-ttdk-black flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-warning-100 text-ttdk-warning-700 text-xs font-extrabold inline-flex items-center justify-center">3</span>
                            <span>Keterangan Istirahat Sakit</span>
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="lama_istirahat_hari" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Lama Istirahat (Hari) *
                            </label>
                            <input
                                id="lama_istirahat_hari"
                                type="number"
                                name="lama_istirahat_hari"
                                x-model="lamaIstirahat"
                                @input="syncTanggalSelesai()"
                                min="1"
                                max="90"
                                :required="jenis === 'sakit'"
                                class="spm-input"
                            />
                        </div>
                        <div>
                            <label for="tanggal_mulai_istirahat" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Tanggal Mulai *
                            </label>
                            <input
                                id="tanggal_mulai_istirahat"
                                type="date"
                                name="tanggal_mulai_istirahat"
                                x-model="tanggalMulai"
                                @change="syncTanggalSelesai()"
                                :required="jenis === 'sakit'"
                                class="spm-input"
                            />
                        </div>
                        <div>
                            <label for="tanggal_selesai_istirahat" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Tanggal Selesai
                            </label>
                            <input
                                id="tanggal_selesai_istirahat"
                                type="date"
                                name="tanggal_selesai_istirahat"
                                x-model="tanggalSelesai"
                                class="spm-input"
                            />
                        </div>
                        <div class="sm:col-span-3">
                            <label for="diagnosis" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Diagnosis / Keterangan Medis (Opsional)
                            </label>
                            <input
                                id="diagnosis"
                                type="text"
                                name="diagnosis"
                                x-model="diagnosis"
                                placeholder="Kosongkan jika tidak perlu dicantumkan pada surat"
                                class="spm-input"
                            />
                        </div>
                    </div>
                </section>

                {{-- 4. Dokter Pemeriksa & Catatan --}}
                <section class="spm-surface p-5 space-y-4">
                    <div class="pb-2 border-b border-ttdk-neutral-100">
                        <h2 class="text-sm font-bold text-ttdk-black flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-ttdk-brand-subtle text-ttdk-brand-700 text-xs font-extrabold inline-flex items-center justify-center">4</span>
                            <span>Dokter Pemeriksa &amp; Catatan</span>
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="dokter_pegawai_id" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Pilih dari Data Pegawai (Auto-fill Nama, NIP, SIP)
                            </label>
                            <select
                                id="dokter_pegawai_id"
                                name="dokter_pegawai_id"
                                x-model="dokterPegawaiId"
                                @change="applyDokter()"
                                class="spm-select w-full"
                            >
                                <option value="">-- Input Manual / Pilih Pegawai --</option>
                                @foreach ($dokterOptions as $peg)
                                    <option value="{{ $peg['id'] }}">
                                        {{ $peg['nama'] }}
                                        @if (filled($peg['jabatan']))
                                            ({{ $peg['jabatan'] }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="nama_dokter" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Nama Dokter Pemeriksa *
                            </label>
                            <input
                                id="nama_dokter"
                                type="text"
                                name="nama_dokter"
                                x-model="namaDokter"
                                required
                                placeholder="dr. Nama Dokter"
                                class="spm-input"
                            />
                        </div>

                        <div>
                            <label for="jabatan_dokter" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Jabatan Dokter (Opsional / Arsip)
                            </label>
                            <input
                                id="jabatan_dokter"
                                type="text"
                                name="jabatan_dokter"
                                x-model="jabatanDokter"
                                placeholder="Dokter Umum"
                                class="spm-input"
                            />
                        </div>

                        <div>
                            <label for="sip_dokter" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Nomor SIP
                            </label>
                            <input
                                id="sip_dokter"
                                type="text"
                                name="sip_dokter"
                                x-model="sipDokter"
                                placeholder="Nomor Surat Izin Praktik"
                                class="spm-input"
                            />
                        </div>

                        <div>
                            <label for="nip_dokter" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                NIP
                            </label>
                            <input
                                id="nip_dokter"
                                type="text"
                                name="nip_dokter"
                                x-model="nipDokter"
                                placeholder="NIP Dokter (opsional)"
                                class="spm-input font-mono"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="catatan" class="block text-xs font-semibold text-ttdk-neutral-700 mb-1.5">
                                Catatan Tambahan (Opsional)
                            </label>
                            <textarea
                                id="catatan"
                                name="catatan"
                                rows="2"
                                x-model="catatan"
                                placeholder="Catatan tambahan dokter jika diperlukan"
                                class="spm-input"
                            ></textarea>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-ttdk-neutral-100 flex flex-wrap items-center justify-end gap-2.5">
                        <a href="{{ route("{$routePrefix}administrasi.surat-medis.index") }}" class="spm-btn-secondary">
                            Batal
                        </a>
                        <button type="submit" name="action" value="save" class="spm-btn-subtle">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            <span>Simpan ke Arsip</span>
                        </button>
                        <button type="submit" name="action" value="save_and_print" class="spm-btn-primary">
                            <i class="fa-solid fa-print" aria-hidden="true"></i>
                            <span>Simpan &amp; Cetak</span>
                        </button>
                    </div>
                </section>
            </div>

            {{-- Right Column: Live Letter Preview --}}
            <aside class="xl:col-span-5 xl:sticky xl:top-20">
                <div class="spm-surface p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-ttdk-neutral-100">
                        <span class="text-xs font-bold uppercase tracking-wider text-ttdk-neutral-600">
                            Pratinjau Surat Langsung
                        </span>
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-ttdk-brand-subtle text-ttdk-brand-700">
                            Format A4 / F4
                        </span>
                    </div>

                    {{-- Paper Miniature --}}
                    <div class="bg-white border border-ttdk-neutral-200 rounded-xl p-5 shadow-xs text-[11px] leading-relaxed text-black" style="font-family: 'Times New Roman', Georgia, serif;">
                        {{-- Kop Surat --}}
                        <div class="flex items-center gap-3 pb-2.5 border-b-[3px] border-double border-black">
                            @if (is_file(public_path('storage/images/logo.svg')))
                                <img src="{{ asset('storage/images/logo.svg') }}" alt="Logo" class="w-10 h-10 object-contain shrink-0" />
                            @else
                                <img src="https://cdn.punyasain.my.id/puskesmas-merdeka/logo.svg" alt="Logo" class="w-10 h-10 object-contain shrink-0" />
                            @endif
                            <div class="flex-1 text-center leading-tight">
                                <p class="font-bold text-[10px] uppercase">{{ $kop['pemerintah'] }}</p>
                                <p class="font-bold text-[10px] uppercase">{{ $kop['dinas'] }}</p>
                                <p class="font-bold text-xs uppercase">{{ $kop['nama_instansi'] }}</p>
                                <p class="text-[9px] text-neutral-700">{{ $kop['alamat'] }}</p>
                            </div>
                        </div>

                        {{-- Judul --}}
                        <div class="text-center my-3">
                            <p class="font-bold text-xs underline uppercase tracking-wide" x-text="jenis === 'sehat' ? 'SURAT KETERANGAN SEHAT' : 'SURAT KETERANGAN SAKIT'"></p>
                            <p class="text-[10px] mt-0.5">Nomor: <span x-text="displayNomor"></span></p>
                        </div>

                        <p class="mb-2">Yang bertanda tangan di bawah ini, Dokter pada {{ $kop['nama_instansi'] }}, menerangkan bahwa:</p>

                        <table class="w-full text-[11px] mb-2.5">
                            <tr>
                                <td class="w-28 py-0.5 align-top">Nama</td>
                                <td class="w-3 py-0.5 align-top">:</td>
                                <td class="py-0.5 font-bold" x-text="namaPasien || '................................'"></td>
                            </tr>
                            <tr x-show="nik">
                                <td class="py-0.5 align-top">NIK</td>
                                <td class="py-0.5 align-top">:</td>
                                <td class="py-0.5" x-text="nik"></td>
                            </tr>
                            <tr>
                                <td class="py-0.5 align-top">Tempat/Tgl Lahir</td>
                                <td class="py-0.5 align-top">:</td>
                                <td class="py-0.5" x-text="(tempatLahir ? tempatLahir + ', ' : '') + (tanggalLahir ? formatIndoDate(tanggalLahir) : '-')"></td>
                            </tr>
                            <tr>
                                <td class="py-0.5 align-top">Umur / JK</td>
                                <td class="py-0.5 align-top">:</td>
                                <td class="py-0.5">
                                    <span x-text="umur ? umur + ' Tahun' : '-'"></span> / <span x-text="jenisKelamin === 'P' ? 'Perempuan' : 'Laki-laki'"></span>
                                </td>
                            </tr>
                            <tr>
                                <td class="py-0.5 align-top">Pekerjaan</td>
                                <td class="py-0.5 align-top">:</td>
                                <td class="py-0.5" x-text="pekerjaan || '-'"></td>
                            </tr>
                            <tr>
                                <td class="py-0.5 align-top">Alamat</td>
                                <td class="py-0.5 align-top">:</td>
                                <td class="py-0.5" x-text="alamat || '................................'"></td>
                            </tr>
                        </table>

                        {{-- Isi Surat Sehat --}}
                        <div x-show="jenis === 'sehat'" class="space-y-2">
                            <p>
                                Berdasarkan hasil pemeriksaan kesehatan yang dilakukan pada hari ini, yang bersangkutan dinyatakan dalam keadaan
                                <strong x-text="hasilPemeriksaan || 'SEHAT'"></strong>.
                            </p>
                            <div class="grid grid-cols-2 gap-x-3 gap-y-0.5 bg-neutral-50 border border-neutral-200 rounded p-2 text-[10px]">
                                <div>TB: <strong x-text="tinggiBadan ? tinggiBadan + ' cm' : '-'"></strong></div>
                                <div>BB: <strong x-text="beratBadan ? beratBadan + ' kg' : '-'"></strong></div>
                                <div>TD: <strong x-text="tekananDarah || '-'"></strong></div>
                                <div>Nadi: <strong x-text="nadi ? nadi + ' x/mnt' : '-'"></strong></div>
                                <div>Suhu: <strong x-text="suhuTubuh ? suhuTubuh + ' °C' : '-'"></strong></div>
                                <div>Gol. Darah: <strong x-text="golonganDarah || '-'"></strong></div>
                                <div class="col-span-2">Buta Warna: <strong x-text="butaWarna || '-'"></strong></div>
                            </div>
                            <p>
                                Surat keterangan ini dipergunakan untuk keperluan:
                                <strong x-text="keperluan || '................................'"></strong>.
                            </p>
                        </div>

                        {{-- Isi Surat Sakit --}}
                        <div x-show="jenis === 'sakit'" class="space-y-2">
                            <p>
                                Berdasarkan hasil pemeriksaan kesehatan yang telah dilakukan, yang bersangkutan dalam keadaan <strong>SAKIT</strong> sehingga perlu beristirahat selama
                                <strong x-text="(lamaIstirahat || '...') + ' hari'"></strong>,
                                terhitung mulai tanggal
                                <strong x-text="formatIndoDate(tanggalMulai)"></strong>
                                sampai dengan
                                <strong x-text="formatIndoDate(tanggalSelesai)"></strong>.
                            </p>
                            <p x-show="diagnosis">
                                Keterangan / Diagnosis: <strong x-text="diagnosis"></strong>
                            </p>
                        </div>

                        <p x-show="catatan" class="mt-2 italic text-[10px]">
                            Catatan: <span x-text="catatan"></span>
                        </p>

                        {{-- Tanda Tangan --}}
                        <div class="mt-5 flex justify-end">
                            <div class="text-center w-44">
                                <p>{{ $kop['kota'] }}, <span x-text="formatIndoDate(tanggalSurat)"></span></p>
                                <p>Dokter yang memeriksa</p>
                                <div class="h-12"></div>
                                <p class="font-bold underline" x-text="namaDokter || 'dr. ............................'"></p>
                                <p x-show="sipDokter" class="text-[9px]">SIP. <span x-text="sipDokter"></span></p>
                                <p x-show="nipDokter" class="text-[9px]">NIP. <span x-text="nipDokter"></span></p>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>
        </form>
    </div>
@endsection
