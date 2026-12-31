<?php

namespace App\Services\Administrasi;

use App\Enums\Administrasi\JenisSuratMedis;
use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\Administrasi\SuratMedis;
use App\Models\Master\Pegawai;
use App\Models\User;
use App\Services\Audit\ActivityAuditService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SuratMedisService
{
    /**
     * @var array<int, string>
     */
    private const array ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function __construct(
        private readonly ActivityAuditService $auditService,
    ) {}

    /**
     * Hitung preview nomor surat berikutnya untuk jenis dan tanggal tertentu.
     *
     * @return array{nomor_surat: string, nomor_urut: int, tahun: int, bulan: int}
     */
    public function previewNextNomorSurat(JenisSuratMedis $jenis, CarbonInterface $tanggalSurat): array
    {
        $tahun = (int) $tanggalSurat->year;
        $bulan = (int) $tanggalSurat->month;

        $lastUrut = (int) SuratMedis::query()
            ->where('jenis', $jenis->value)
            ->where('tahun', $tahun)
            ->max('nomor_urut');

        $nextUrut = $lastUrut + 1;

        return [
            'nomor_surat' => $this->formatNomorSurat($jenis, $nextUrut, $bulan, $tahun),
            'nomor_urut' => $nextUrut,
            'tahun' => $tahun,
            'bulan' => $bulan,
        ];
    }

    /**
     * Format nomor surat resmi Puskesmas.
     */
    public function formatNomorSurat(JenisSuratMedis $jenis, int $nomorUrut, int $bulan, int $tahun): string
    {
        $kodeKlasifikasi = $jenis->kodeKlasifikasi();
        $kodeJenis = $jenis->kodeJenis();
        $kodeInstansi = (string) config('administrasi.penomoran.kode_instansi', 'PKM-MDK');
        $bulanRomawi = self::ROMAN_MONTHS[$bulan] ?? (string) $bulan;

        return sprintf(
            '%s/%03d/%s/%s/%s/%d',
            $kodeKlasifikasi,
            $nomorUrut,
            $kodeJenis,
            $kodeInstansi,
            $bulanRomawi,
            $tahun,
        );
    }

    /**
     * Buat dan simpan surat keterangan sehat atau sakit baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): SuratMedis
    {
        $jenis = $data['jenis'] instanceof JenisSuratMedis
            ? $data['jenis']
            : JenisSuratMedis::from((string) $data['jenis']);

        $tanggalSurat = Carbon::parse((string) $data['tanggal_surat']);

        /** @var SuratMedis $surat */
        $surat = DB::transaction(function () use ($data, $jenis, $tanggalSurat, $actor): SuratMedis {
            $tahun = (int) $tanggalSurat->year;
            $bulan = (int) $tanggalSurat->month;

            $lastRecord = SuratMedis::query()
                ->where('jenis', $jenis->value)
                ->where('tahun', $tahun)
                ->orderByDesc('nomor_urut')
                ->lockForUpdate()
                ->first(['nomor_urut']);

            $lastUrut = (int) ($lastRecord?->nomor_urut ?? 0);

            $nextUrut = $lastUrut + 1;
            $customNomor = isset($data['nomor_surat']) ? trim((string) $data['nomor_surat']) : '';
            $nomorSurat = $customNomor !== ''
                ? $customNomor
                : $this->formatNomorSurat($jenis, $nextUrut, $bulan, $tahun);

            $payload = $this->preparePayload($data, $jenis, $tanggalSurat);

            return SuratMedis::query()->create(array_merge($payload, [
                'jenis' => $jenis,
                'nomor_surat' => $nomorSurat,
                'nomor_urut' => $nextUrut,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]));
        });

        $this->auditService->record(
            modul: ModulAuditAktivitas::Administrasi,
            aksi: AksiAuditAktivitas::Create,
            actor: $actor,
            deskripsi: sprintf(
                'Membuat %s (%s) untuk pasien %s',
                $surat->jenis->label(),
                $surat->nomor_surat,
                $surat->nama_pasien,
            ),
            subject: $surat,
            subjectLabel: $surat->nomor_surat,
            metadata: [
                'jenis' => $surat->jenis->value,
                'nama_pasien' => $surat->nama_pasien,
                'tanggal_surat' => $surat->tanggal_surat?->toDateString(),
            ],
        );

        return $surat;
    }

    /**
     * Perbarui data surat medis yang sudah tersimpan.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(SuratMedis $surat, array $data, User $actor): SuratMedis
    {
        $jenis = $data['jenis'] instanceof JenisSuratMedis
            ? $data['jenis']
            : JenisSuratMedis::from((string) ($data['jenis'] ?? $surat->jenis->value));

        $tanggalSurat = Carbon::parse((string) $data['tanggal_surat']);

        $before = $this->auditSnapshot($surat);
        $payload = $this->preparePayload($data, $jenis, $tanggalSurat);

        $customNomor = isset($data['nomor_surat']) ? trim((string) $data['nomor_surat']) : '';
        if ($customNomor !== '') {
            $payload['nomor_surat'] = $customNomor;
        }

        $payload['jenis'] = $jenis;
        $payload['tahun'] = (int) $tanggalSurat->year;
        $payload['bulan'] = (int) $tanggalSurat->month;
        $payload['updated_by'] = $actor->id;

        $surat->update($payload);
        $surat->refresh();

        $after = $this->auditSnapshot($surat);
        $diff = $this->auditService->buildDiff($before, $after, [
            'jenis' => 'Jenis Surat',
            'nomor_surat' => 'Nomor Surat',
            'tanggal_surat' => 'Tanggal Surat',
            'nama_pasien' => 'Nama Pasien',
            'keperluan' => 'Keperluan',
            'hasil_pemeriksaan' => 'Hasil Pemeriksaan',
            'lama_istirahat_hari' => 'Lama Istirahat (Hari)',
            'tanggal_mulai_istirahat' => 'Mulai Istirahat',
            'tanggal_selesai_istirahat' => 'Selesai Istirahat',
            'nama_dokter' => 'Dokter Pemeriksa',
        ]);

        $this->auditService->record(
            modul: ModulAuditAktivitas::Administrasi,
            aksi: AksiAuditAktivitas::Update,
            actor: $actor,
            deskripsi: sprintf(
                'Memperbarui %s (%s) untuk pasien %s',
                $surat->jenis->label(),
                $surat->nomor_surat,
                $surat->nama_pasien,
            ),
            subject: $surat,
            subjectLabel: $surat->nomor_surat,
            changes: $diff,
            metadata: [
                'jenis' => $surat->jenis->value,
                'nama_pasien' => $surat->nama_pasien,
            ],
        );

        return $surat;
    }

    /**
     * Hapus arsip surat medis dan catat di audit aktivitas.
     */
    public function delete(SuratMedis $surat, User $actor): void
    {
        $nomorSurat = $surat->nomor_surat;
        $namaPasien = $surat->nama_pasien;
        $jenisLabel = $surat->jenis->label();
        $jenisValue = $surat->jenis->value;

        $this->auditService->record(
            modul: ModulAuditAktivitas::Administrasi,
            aksi: AksiAuditAktivitas::Delete,
            actor: $actor,
            deskripsi: sprintf(
                'Menghapus %s (%s) atas nama %s',
                $jenisLabel,
                $nomorSurat,
                $namaPasien,
            ),
            subject: $surat,
            subjectLabel: $nomorSurat,
            metadata: [
                'jenis' => $jenisValue,
                'nama_pasien' => $namaPasien,
            ],
        );

        $surat->delete();
    }

    /**
     * Daftar pegawai sebagai pilihan dokter/pemeriksa (prioritas jabatan dokter/medis).
     *
     * @return Collection<int, array{id: string, nama: string, nip: string|null, sip_nomor: string|null, jabatan: string|null, is_dokter: bool}>
     */
    public function resolveDokterOptions(): Collection
    {
        return Pegawai::query()
            ->with('jabatan:id,nama_jabatan')
            ->select(['id', 'jabatan_id', 'nama', 'nip', 'sip_nomor'])
            ->orderBy('nama')
            ->get()
            ->map(function (Pegawai $pegawai): array {
                $jabatanNama = $pegawai->jabatan?->nama_jabatan;
                $isDokter = $jabatanNama !== null && str_contains(strtolower($jabatanNama), 'dokter');

                return [
                    'id' => (string) $pegawai->id,
                    'nama' => (string) $pegawai->nama,
                    'nip' => $pegawai->nip,
                    'sip_nomor' => $pegawai->sip_nomor,
                    'jabatan' => $jabatanNama,
                    'is_dokter' => $isDokter,
                ];
            })
            ->sortBy([
                ['is_dokter', 'desc'],
                ['nama', 'asc'],
            ])
            ->values();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function preparePayload(array $data, JenisSuratMedis $jenis, CarbonInterface $tanggalSurat): array
    {
        $tanggalLahir = filled($data['tanggal_lahir'] ?? null)
            ? Carbon::parse((string) $data['tanggal_lahir'])
            : null;

        $umur = filled($data['umur'] ?? null)
            ? (int) $data['umur']
            : ($tanggalLahir !== null ? max(0, (int) $tanggalLahir->diffInYears($tanggalSurat)) : null);

        $dokterPegawaiId = filled($data['dokter_pegawai_id'] ?? null)
            ? (string) $data['dokter_pegawai_id']
            : null;

        $namaDokter = trim((string) ($data['nama_dokter'] ?? ''));
        $nipDokter = $this->nullableTrim($data['nip_dokter'] ?? null);
        $sipDokter = $this->nullableTrim($data['sip_dokter'] ?? null);
        $jabatanDokter = $this->nullableTrim($data['jabatan_dokter'] ?? null);

        if ($dokterPegawaiId !== null) {
            $pegawai = Pegawai::query()->with('jabatan:id,nama_jabatan')->find($dokterPegawaiId);
            if ($pegawai !== null) {
                $namaDokter = $namaDokter !== '' ? $namaDokter : (string) $pegawai->nama;
                $nipDokter ??= $this->nullableTrim($pegawai->nip);
                $sipDokter ??= $this->nullableTrim($pegawai->sip_nomor);
                $jabatanDokter ??= $this->nullableTrim($pegawai->jabatan?->nama_jabatan);
            }
        }

        $base = [
            'tanggal_surat' => $tanggalSurat->toDateString(),
            'nama_pasien' => trim((string) $data['nama_pasien']),
            'nik' => $this->nullableTrim($data['nik'] ?? null),
            'tempat_lahir' => $this->nullableTrim($data['tempat_lahir'] ?? null),
            'tanggal_lahir' => $tanggalLahir?->toDateString(),
            'umur' => $umur,
            'jenis_kelamin' => (string) $data['jenis_kelamin'],
            'pekerjaan' => $this->nullableTrim($data['pekerjaan'] ?? null),
            'alamat' => trim((string) $data['alamat']),
            'catatan' => $this->nullableTrim($data['catatan'] ?? null),
            'dokter_pegawai_id' => $dokterPegawaiId,
            'nama_dokter' => $namaDokter,
            'nip_dokter' => $nipDokter,
            'sip_dokter' => $sipDokter,
            'jabatan_dokter' => $jabatanDokter ?? 'Dokter Pemeriksa',
        ];

        if ($jenis === JenisSuratMedis::Sehat) {
            return array_merge($base, [
                'tinggi_badan' => filled($data['tinggi_badan'] ?? null) ? (int) $data['tinggi_badan'] : null,
                'berat_badan' => filled($data['berat_badan'] ?? null) ? (float) $data['berat_badan'] : null,
                'tekanan_darah' => $this->nullableTrim($data['tekanan_darah'] ?? null),
                'nadi' => filled($data['nadi'] ?? null) ? (int) $data['nadi'] : null,
                'suhu_tubuh' => filled($data['suhu_tubuh'] ?? null) ? (float) $data['suhu_tubuh'] : null,
                'golongan_darah' => $this->nullableTrim($data['golongan_darah'] ?? null),
                'buta_warna' => $this->nullableTrim($data['buta_warna'] ?? null),
                'keperluan' => $this->nullableTrim($data['keperluan'] ?? null),
                'hasil_pemeriksaan' => $this->nullableTrim($data['hasil_pemeriksaan'] ?? null) ?? 'SEHAT',
                'lama_istirahat_hari' => null,
                'tanggal_mulai_istirahat' => null,
                'tanggal_selesai_istirahat' => null,
                'diagnosis' => null,
            ]);
        }

        $lamaHari = (int) ($data['lama_istirahat_hari'] ?? 1);
        $mulai = Carbon::parse((string) $data['tanggal_mulai_istirahat']);
        $selesai = filled($data['tanggal_selesai_istirahat'] ?? null)
            ? Carbon::parse((string) $data['tanggal_selesai_istirahat'])
            : $mulai->copy()->addDays(max(0, $lamaHari - 1));

        return array_merge($base, [
            'tinggi_badan' => null,
            'berat_badan' => null,
            'tekanan_darah' => null,
            'nadi' => null,
            'suhu_tubuh' => null,
            'golongan_darah' => null,
            'buta_warna' => null,
            'keperluan' => null,
            'hasil_pemeriksaan' => null,
            'lama_istirahat_hari' => $lamaHari,
            'tanggal_mulai_istirahat' => $mulai->toDateString(),
            'tanggal_selesai_istirahat' => $selesai->toDateString(),
            'diagnosis' => $this->nullableTrim($data['diagnosis'] ?? null),
        ]);
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditSnapshot(SuratMedis $surat): array
    {
        return [
            'jenis' => $surat->jenis->value,
            'nomor_surat' => $surat->nomor_surat,
            'tanggal_surat' => $surat->tanggal_surat?->toDateString(),
            'nama_pasien' => $surat->nama_pasien,
            'keperluan' => $surat->keperluan,
            'hasil_pemeriksaan' => $surat->hasil_pemeriksaan,
            'lama_istirahat_hari' => $surat->lama_istirahat_hari,
            'tanggal_mulai_istirahat' => $surat->tanggal_mulai_istirahat?->toDateString(),
            'tanggal_selesai_istirahat' => $surat->tanggal_selesai_istirahat?->toDateString(),
            'nama_dokter' => $surat->nama_dokter,
        ];
    }
}
