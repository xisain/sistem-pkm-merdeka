<!DOCTYPE html>
<html
    lang="id"
    x-data="{
        paper: @js($paper),
        printDoc() {
            window.print();
        }
    }"
>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $surat->jenis->label() }} — {{ $surat->nomor_surat }}</title>

    <script src="https://kit.fontawesome.com/85dac319f7.js" crossorigin="anonymous" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .surat-sheet {
            font-family: 'Times New Roman', Georgia, serif;
            color: #000000;
            background: #ffffff;
            margin: 0 auto;
            box-sizing: border-box;
        }

        .surat-sheet.paper-a4 {
            width: 210mm;
            min-height: 297mm;
            padding: 18mm 20mm;
        }

        .surat-sheet.paper-f4 {
            width: 215mm;
            min-height: 330mm;
            padding: 18mm 20mm;
        }

        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .print-toolbar {
                display: none !important;
            }

            .print-canvas {
                padding: 0 !important;
                background: #ffffff !important;
            }

            .surat-sheet {
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                min-height: auto !important;
                padding: 0 !important;
            }

            @page {
                size: {{ $paper === 'f4' ? '215mm 330mm' : 'A4' }};
                margin: 18mm 20mm;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-ttdk-neutral-100 antialiased">
    {{-- Print Controls Toolbar --}}
    <header class="print-toolbar sticky top-0 z-30 bg-white border-b border-ttdk-neutral-200 px-4 py-3 shadow-xs">
        <div class="max-w-5xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a
                    href="{{ route("{$routePrefix}administrasi.surat-medis.index") }}"
                    class="spm-btn-secondary min-h-10 py-2 px-3 text-xs"
                >
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    <span>Kembali</span>
                </a>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-ttdk-black truncate">{{ $surat->jenis->label() }}</p>
                    <p class="text-xs font-mono text-ttdk-neutral-600 truncate">{{ $surat->nomor_surat }}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-xl border border-ttdk-neutral-200 bg-ttdk-neutral-50 p-0.5 text-xs font-bold">
                    <a
                        href="{{ route("{$routePrefix}administrasi.surat-medis.print", ['suratMedis' => $surat, 'paper' => 'a4']) }}"
                        class="px-3 py-1.5 rounded-lg transition-colors {{ $paper === 'a4' ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700 hover:text-ttdk-black' }}"
                    >
                        A4
                    </a>
                    <a
                        href="{{ route("{$routePrefix}administrasi.surat-medis.print", ['suratMedis' => $surat, 'paper' => 'f4']) }}"
                        class="px-3 py-1.5 rounded-lg transition-colors {{ $paper === 'f4' ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-700 hover:text-ttdk-black' }}"
                    >
                        F4 (Folio)
                    </a>
                </div>

                <a
                    href="{{ route("{$routePrefix}administrasi.surat-medis.edit", $surat) }}"
                    class="spm-btn-secondary min-h-10 py-2 px-3 text-xs"
                >
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                    <span>Ubah</span>
                </a>

                <button
                    type="button"
                    @click="printDoc()"
                    class="spm-btn-primary min-h-10 py-2 px-4 text-xs"
                >
                    <i class="fa-solid fa-print" aria-hidden="true"></i>
                    <span>Cetak / Simpan PDF</span>
                </button>
            </div>
        </div>
    </header>

    @if (session('success'))
        <div class="print-toolbar max-w-5xl mx-auto px-4 pt-4">
            @include('components.flash-alerts')
        </div>
    @endif

    {{-- Printable Sheet --}}
    <main class="print-canvas py-6 px-4 overflow-x-auto">
        <article class="surat-sheet {{ $paper === 'f4' ? 'paper-f4' : 'paper-a4' }} rounded-lg shadow-md border border-ttdk-neutral-200 text-[12pt] leading-[1.6]">
            {{-- Kop Surat Resmi --}}
            <div class="flex items-center gap-4 pb-3 border-b-4 border-double border-black">
                @if (is_file(public_path('storage/images/logo.svg')))
                    <img src="{{ asset('storage/images/logo.svg') }}" alt="Logo {{ $kop['nama_instansi'] }}" class="w-20 h-20 object-contain shrink-0" />
                @else
                    <img src="https://cdn.punyasain.my.id/puskesmas-merdeka/logo.svg" alt="Logo {{ $kop['nama_instansi'] }}" class="w-20 h-20 object-contain shrink-0" />
                @endif

                <div class="flex-1 text-center leading-snug">
                    <p class="text-[12pt] font-bold uppercase tracking-wide">{{ $kop['pemerintah'] }}</p>
                    <p class="text-[12pt] font-bold uppercase tracking-wide">{{ $kop['dinas'] }}</p>
                    <p class="text-[15pt] font-bold uppercase tracking-wider">{{ $kop['nama_instansi'] }}</p>
                    <p class="text-[9.5pt] mt-0.5">{{ $kop['alamat'] }}</p>
                    <p class="text-[9.5pt]">
                        @if (filled($kop['telepon']))
                            Telp. {{ $kop['telepon'] }}
                        @endif
                        @if (filled($kop['telepon']) && filled($kop['email']))
                            &nbsp;|&nbsp;
                        @endif
                        @if (filled($kop['email']))
                            Email: {{ $kop['email'] }}
                        @endif
                    </p>
                </div>
            </div>

            {{-- Judul & Nomor Surat --}}
            <div class="text-center mt-6 mb-6">
                <h1 class="text-[14pt] font-bold uppercase underline tracking-wider">
                    {{ $surat->jenis->judulDokumen() }}
                </h1>
                <p class="text-[11pt] mt-1">
                    Nomor : {{ $surat->nomor_surat }}
                </p>
            </div>

            {{-- Paragraf Pembuka --}}
            <p class="text-justify mb-4">
                Yang bertanda tangan di bawah ini, Dokter pada {{ $kop['nama_instansi'] }}, menerangkan dengan sesungguhnya bahwa:
            </p>

            {{-- Identitas Pasien --}}
            <table class="w-full mb-5 text-[12pt]">
                <tr>
                    <td class="w-44 py-1 align-top">Nama</td>
                    <td class="w-5 py-1 align-top">:</td>
                    <td class="py-1 font-bold">{{ $surat->nama_pasien }}</td>
                </tr>
                @if (filled($surat->nik))
                    <tr>
                        <td class="py-1 align-top">NIK</td>
                        <td class="py-1 align-top">:</td>
                        <td class="py-1">{{ $surat->nik }}</td>
                    </tr>
                @endif
                <tr>
                    <td class="py-1 align-top">Tempat, Tanggal Lahir</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $surat->tempatTanggalLahirLabel() }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Umur</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $surat->umur !== null ? $surat->umur . ' Tahun' : '-' }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Jenis Kelamin</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $surat->jenisKelaminLabel() }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Pekerjaan</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $surat->pekerjaan ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Alamat</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $surat->alamat }}</td>
                </tr>
            </table>

            {{-- Isi Khusus Surat Sehat --}}
            @if ($surat->jenis->value === 'sehat')
                <p class="text-justify mb-4">
                    Pada hari ini telah dilakukan pemeriksaan kesehatan terhadap yang bersangkutan, dengan hasil pemeriksaan sebagai berikut:
                </p>

                <table class="w-full mb-5 border-collapse text-[11.5pt]">
                    <tr>
                        <td class="w-44 py-1 align-top">Tinggi Badan</td>
                        <td class="w-5 py-1 align-top">:</td>
                        <td class="w-48 py-1">{{ $surat->tinggi_badan !== null ? $surat->tinggi_badan . ' cm' : '-' }}</td>
                        <td class="w-36 py-1 align-top">Nadi</td>
                        <td class="w-5 py-1 align-top">:</td>
                        <td class="py-1">{{ $surat->nadi !== null ? $surat->nadi . ' x/menit' : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="py-1 align-top">Berat Badan</td>
                        <td class="py-1 align-top">:</td>
                        <td class="py-1">{{ $surat->berat_badan !== null ? rtrim(rtrim(number_format((float) $surat->berat_badan, 2, ',', '.'), '0'), ',') . ' kg' : '-' }}</td>
                        <td class="py-1 align-top">Suhu Tubuh</td>
                        <td class="py-1 align-top">:</td>
                        <td class="py-1">{{ $surat->suhu_tubuh !== null ? number_format((float) $surat->suhu_tubuh, 1, ',', '.') . ' °C' : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="py-1 align-top">Tekanan Darah</td>
                        <td class="py-1 align-top">:</td>
                        <td class="py-1">{{ $surat->tekanan_darah ?: '-' }}</td>
                        <td class="py-1 align-top">Golongan Darah</td>
                        <td class="py-1 align-top">:</td>
                        <td class="py-1">{{ $surat->golongan_darah ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="py-1 align-top">Buta Warna</td>
                        <td class="py-1 align-top">:</td>
                        <td class="py-1" colspan="4">{{ $surat->buta_warna ?: '-' }}</td>
                    </tr>
                </table>

                <p class="text-justify mb-3">
                    Berdasarkan hasil pemeriksaan tersebut di atas, yang bersangkutan dinyatakan dalam keadaan
                    <strong>{{ $surat->hasil_pemeriksaan ?: 'SEHAT' }}</strong>.
                </p>

                <p class="text-justify mb-4">
                    Surat keterangan sehat ini diberikan untuk keperluan:
                    <strong>{{ $surat->keperluan }}</strong>.
                </p>
            @else
                {{-- Isi Khusus Surat Sakit --}}
                <p class="text-justify mb-4">
                    Berdasarkan hasil pemeriksaan kesehatan yang telah dilakukan pada hari ini, yang bersangkutan dalam keadaan
                    <strong>SAKIT</strong>, sehingga perlu diberikan istirahat selama
                    <strong>{{ $surat->lamaIstirahatTerbilang() }}</strong>,
                    terhitung mulai tanggal
                    <strong>{{ $surat->tanggal_mulai_istirahat?->translatedFormat('d F Y') }}</strong>
                    sampai dengan tanggal
                    <strong>{{ $surat->tanggal_selesai_istirahat?->translatedFormat('d F Y') }}</strong>.
                </p>

                @if (filled($surat->diagnosis))
                    <table class="w-full mb-4 text-[12pt]">
                        <tr>
                            <td class="w-44 py-1 align-top">Diagnosis / Keterangan</td>
                            <td class="w-5 py-1 align-top">:</td>
                            <td class="py-1 font-semibold">{{ $surat->diagnosis }}</td>
                        </tr>
                    </table>
                @endif
            @endif

            @if (filled($surat->catatan))
                <p class="text-justify mb-4">
                    <strong>Catatan:</strong> {{ $surat->catatan }}
                </p>
            @endif

            <p class="text-justify mb-8">
                Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.
            </p>

            {{-- Blok Tanda Tangan --}}
            <div class="flex justify-end mt-8">
                <div class="w-72 text-center">
                    <p>{{ $kop['kota'] }}, {{ $surat->tanggal_surat?->translatedFormat('d F Y') }}</p>
                    <p class="mt-0.5">Dokter yang memeriksa</p>
                    <div class="h-24"></div>
                    <p class="font-bold underline">{{ $surat->nama_dokter }}</p>
                    @if (filled($surat->sip_dokter))
                        <p class="text-[10.5pt]">SIP. {{ $surat->sip_dokter }}</p>
                    @endif
                    @if (filled($surat->nip_dokter))
                        <p class="text-[10.5pt]">NIP. {{ $surat->nip_dokter }}</p>
                    @endif
                </div>
            </div>
        </article>
    </main>
</body>
</html>
