<?php

namespace App\Services\Absensi;

use App\Enums\Absensi\KategoriHariLibur;
use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Models\AbsensiHariLibur;
use App\Models\User;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class AbsensiHariLiburService
{
    private const string DEFAULT_SKB_API_URL = 'https://app.opica.id/api-libur/api';

    public function __construct(
        private readonly ActivityAuditService $auditService,
    ) {}

    /**
     * Buat satu hari libur atau rentang tanggal sekaligus (mis. Cuti Bersama).
     *
     * @param  array<string, mixed>  $data
     * @return array{created: int, skipped: int}
     */
    public function create(array $data, User $actor): array
    {
        $start = Carbon::parse((string) $data['tanggal'])->startOfDay();
        $end = filled($data['tanggal_selesai'] ?? null)
            ? Carbon::parse((string) $data['tanggal_selesai'])->startOfDay()
            : $start->copy();

        $kategori = $data['kategori'] instanceof KategoriHariLibur
            ? $data['kategori']
            : KategoriHariLibur::from((string) $data['kategori']);

        $nama = trim((string) $data['nama']);
        $keterangan = isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
            ? trim((string) $data['keterangan'])
            : null;
        $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
        $blokirPresensi = array_key_exists('blokir_presensi', $data) ? (bool) $data['blokir_presensi'] : true;

        $created = 0;
        $skipped = 0;
        $firstCreated = null;

        DB::transaction(function () use ($start, $end, $kategori, $nama, $keterangan, $isActive, $blokirPresensi, $actor, &$created, &$skipped, &$firstCreated): void {
            $cursor = $start->copy();

            while ($cursor->lte($end)) {
                $dateStr = $cursor->toDateString();
                $exists = AbsensiHariLibur::query()->whereDate('tanggal', $dateStr)->exists();

                if ($exists) {
                    $skipped++;
                } else {
                    $record = AbsensiHariLibur::query()->create([
                        'tanggal' => $dateStr,
                        'nama' => $nama,
                        'kategori' => $kategori,
                        'sumber' => 'manual',
                        'keterangan' => $keterangan,
                        'is_active' => $isActive,
                        'blokir_presensi' => $blokirPresensi,
                        'created_by' => $actor->id,
                        'updated_by' => $actor->id,
                    ]);

                    $firstCreated ??= $record;
                    $created++;
                }

                $cursor->addDay();
            }
        });

        if ($created > 0) {
            $rangeLabel = $start->equalTo($end)
                ? $start->translatedFormat('d M Y')
                : $start->translatedFormat('d M Y').' s.d. '.$end->translatedFormat('d M Y');

            $this->auditService->record(
                modul: ModulAuditAktivitas::Absensi,
                aksi: AksiAuditAktivitas::Create,
                actor: $actor,
                deskripsi: sprintf(
                    'Menetapkan hari libur "%s" (%s) pada %s (%d hari ditambahkan)',
                    $nama,
                    $kategori->label(),
                    $rangeLabel,
                    $created,
                ),
                subject: $firstCreated,
                subjectLabel: $nama,
                metadata: [
                    'tanggal_mulai' => $start->toDateString(),
                    'tanggal_selesai' => $end->toDateString(),
                    'kategori' => $kategori->value,
                    'created' => $created,
                    'skipped' => $skipped,
                ],
            );
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    /**
     * Perbarui data penetapan hari libur.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(AbsensiHariLibur $hariLibur, array $data, User $actor): AbsensiHariLibur
    {
        $before = [
            'tanggal' => $hariLibur->tanggal?->toDateString(),
            'nama' => $hariLibur->nama,
            'kategori' => $hariLibur->kategori->value,
            'is_active' => $hariLibur->is_active,
            'blokir_presensi' => $hariLibur->blokir_presensi,
            'keterangan' => $hariLibur->keterangan,
        ];

        $kategori = $data['kategori'] instanceof KategoriHariLibur
            ? $data['kategori']
            : KategoriHariLibur::from((string) $data['kategori']);

        $hariLibur->update([
            'tanggal' => Carbon::parse((string) $data['tanggal'])->toDateString(),
            'nama' => trim((string) $data['nama']),
            'kategori' => $kategori,
            'keterangan' => isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                ? trim((string) $data['keterangan'])
                : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'blokir_presensi' => (bool) ($data['blokir_presensi'] ?? false),
            'updated_by' => $actor->id,
        ]);

        $hariLibur->refresh();

        $after = [
            'tanggal' => $hariLibur->tanggal?->toDateString(),
            'nama' => $hariLibur->nama,
            'kategori' => $hariLibur->kategori->value,
            'is_active' => $hariLibur->is_active,
            'blokir_presensi' => $hariLibur->blokir_presensi,
            'keterangan' => $hariLibur->keterangan,
        ];

        $diff = $this->auditService->buildDiff($before, $after, [
            'tanggal' => 'Tanggal',
            'nama' => 'Nama Hari Libur',
            'kategori' => 'Kategori',
            'is_active' => 'Status Aktif',
            'blokir_presensi' => 'Blokir Presensi',
            'keterangan' => 'Keterangan',
        ]);

        $this->auditService->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Update,
            actor: $actor,
            deskripsi: sprintf(
                'Memperbarui hari libur "%s" (%s)',
                $hariLibur->nama,
                $hariLibur->tanggal?->translatedFormat('d M Y'),
            ),
            subject: $hariLibur,
            subjectLabel: $hariLibur->nama,
            changes: $diff,
        );

        return $hariLibur;
    }

    /**
     * Hapus penetapan hari libur.
     */
    public function delete(AbsensiHariLibur $hariLibur, User $actor): void
    {
        $nama = $hariLibur->nama;
        $tanggal = $hariLibur->tanggal?->translatedFormat('d M Y');

        $this->auditService->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Delete,
            actor: $actor,
            deskripsi: sprintf('Menghapus penetapan hari libur "%s" (%s)', $nama, $tanggal),
            subject: $hariLibur,
            subjectLabel: $nama,
            metadata: [
                'tanggal' => $hariLibur->tanggal?->toDateString(),
                'kategori' => $hariLibur->kategori->value,
            ],
        );

        $hariLibur->delete();
    }

    /**
     * Sinkronisasi Hari Libur Nasional & Cuti Bersama SKB 3 Menteri untuk tahun tertentu.
     * Mencoba mengambil data terbaru dari API publik terlebih dahulu, dan otomatis fallback
     * ke dataset SKB 3 Menteri bawaan jika koneksi API tidak tersedia.
     *
     * @return array{source: string, source_label: string, created: int, updated: int, skipped: int, total: int}
     */
    public function syncSkbMenteri(int $tahun, User $actor, bool $overwriteExisting = false, bool $blokirPresensi = true): array
    {
        $entries = $this->fetchFromSkbApi($tahun);
        $source = 'skb_api';
        $sourceLabel = 'API SKB 3 Menteri';

        if ($entries === []) {
            $entries = $this->builtInSkbDataset($tahun);
            $source = 'skb_preset';
            $sourceLabel = 'Dataset Bawaan SKB 3 Menteri';
        }

        if ($entries === []) {
            return [
                'source' => 'none',
                'source_label' => 'Tidak tersedia',
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'total' => 0,
            ];
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($entries, $source, $overwriteExisting, $blokirPresensi, $actor, &$created, &$updated, &$skipped): void {
            foreach ($entries as $entry) {
                $existing = AbsensiHariLibur::query()
                    ->whereDate('tanggal', $entry['tanggal'])
                    ->first();

                if ($existing !== null) {
                    if ($overwriteExisting) {
                        $existing->update([
                            'nama' => $entry['nama'],
                            'kategori' => $entry['kategori'],
                            'sumber' => $source,
                            'keterangan' => $entry['keterangan'],
                            'is_active' => true,
                            'blokir_presensi' => $blokirPresensi,
                            'updated_by' => $actor->id,
                        ]);
                        $updated++;
                    } else {
                        $skipped++;
                    }

                    continue;
                }

                AbsensiHariLibur::query()->create([
                    'tanggal' => $entry['tanggal'],
                    'nama' => $entry['nama'],
                    'kategori' => $entry['kategori'],
                    'sumber' => $source,
                    'keterangan' => $entry['keterangan'],
                    'is_active' => true,
                    'blokir_presensi' => $blokirPresensi,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
                $created++;
            }
        });

        AbsensiHariLibur::forgetCacheForYear($tahun);

        $this->auditService->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Import,
            actor: $actor,
            deskripsi: sprintf(
                'Sinkronisasi SKB 3 Menteri tahun %d (%s): %d baru, %d diperbarui, %d dilewati',
                $tahun,
                $sourceLabel,
                $created,
                $updated,
                $skipped,
            ),
            subjectLabel: "SKB 3 Menteri {$tahun}",
            metadata: [
                'tahun' => $tahun,
                'source' => $source,
                'overwrite' => $overwriteExisting,
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
            ],
        );

        return [
            'source' => $source,
            'source_label' => $sourceLabel,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'total' => count($entries),
        ];
    }

    /**
     * Ambil daftar hari libur Indonesia dari API SKB (app.opica.id/api-libur/api).
     *
     * @return list<array{tanggal: string, nama: string, kategori: KategoriHariLibur, keterangan: string}>
     */
    private function fetchFromSkbApi(int $tahun): array
    {
        $baseUrl = (string) config('services.skb_hari_libur.url', env('ABSENSI_SKB_API_URL', self::DEFAULT_SKB_API_URL));

        if (trim($baseUrl) === '') {
            return [];
        }

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->get($baseUrl, ['year' => $tahun]);

            if (! $response->successful()) {
                return [];
            }

            $payload = $response->json();

            if (! is_array($payload)) {
                return [];
            }

            $rows = isset($payload['data']) && is_array($payload['data'])
                ? $payload['data']
                : $payload;

            $normalized = [];
            $seenDates = [];

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                if (array_key_exists('is_national_holiday', $row) && ! (bool) $row['is_national_holiday']) {
                    continue;
                }

                $rawDate = (string) ($row['holiday_date'] ?? '');
                $rawName = trim((string) ($row['description'] ?? $row['holiday_name'] ?? ''));

                if ($rawDate === '' || $rawName === '') {
                    continue;
                }

                try {
                    $parsedDate = Carbon::parse($rawDate);
                } catch (Throwable) {
                    continue;
                }

                if ((int) $parsedDate->year !== $tahun) {
                    continue;
                }

                $dateStr = $parsedDate->toDateString();
                if (isset($seenDates[$dateStr])) {
                    continue;
                }
                $seenDates[$dateStr] = true;

                $rawType = (string) ($row['holiday_type'] ?? '');
                $kategori = KategoriHariLibur::tryFrom($rawType)
                    ?? (str_contains(strtolower($rawName), 'cuti bersama')
                        ? KategoriHariLibur::CutiBersama
                        : KategoriHariLibur::LiburNasional);

                $normalized[] = [
                    'tanggal' => $dateStr,
                    'nama' => $rawName,
                    'kategori' => $kategori,
                    'keterangan' => "Sinkronisasi SKB 3 Menteri Tahun {$tahun}",
                ];
            }

            return $normalized;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Dataset bawaan Hari Libur Nasional & Cuti Bersama SKB 3 Menteri (fallback offline).
     *
     * @return list<array{tanggal: string, nama: string, kategori: KategoriHariLibur, keterangan: string}>
     */
    public function builtInSkbDataset(int $tahun): array
    {
        $datasets = [
            2025 => [
                ['2025-01-01', 'Tahun Baru 2025 Masehi', KategoriHariLibur::LiburNasional],
                ['2025-01-27', 'Isra Mikraj Nabi Muhammad SAW', KategoriHariLibur::LiburNasional],
                ['2025-01-28', 'Cuti Bersama Tahun Baru Imlek 2576 Kongzili', KategoriHariLibur::CutiBersama],
                ['2025-01-29', 'Tahun Baru Imlek 2576 Kongzili', KategoriHariLibur::LiburNasional],
                ['2025-03-28', 'Cuti Bersama Hari Suci Nyepi', KategoriHariLibur::CutiBersama],
                ['2025-03-29', 'Hari Suci Nyepi Tahun Baru Saka 1947', KategoriHariLibur::LiburNasional],
                ['2025-03-31', 'Hari Raya Idul Fitri 1446 Hijriah', KategoriHariLibur::LiburNasional],
                ['2025-04-01', 'Hari Raya Idul Fitri 1446 Hijriah', KategoriHariLibur::LiburNasional],
                ['2025-04-02', 'Cuti Bersama Idul Fitri 1446 Hijriah', KategoriHariLibur::CutiBersama],
                ['2025-04-03', 'Cuti Bersama Idul Fitri 1446 Hijriah', KategoriHariLibur::CutiBersama],
                ['2025-04-04', 'Cuti Bersama Idul Fitri 1446 Hijriah', KategoriHariLibur::CutiBersama],
                ['2025-04-07', 'Cuti Bersama Idul Fitri 1446 Hijriah', KategoriHariLibur::CutiBersama],
                ['2025-04-18', 'Wafat Yesus Kristus', KategoriHariLibur::LiburNasional],
                ['2025-04-20', 'Kebangkitan Yesus Kristus (Paskah)', KategoriHariLibur::LiburNasional],
                ['2025-05-01', 'Hari Buruh Internasional', KategoriHariLibur::LiburNasional],
                ['2025-05-12', 'Hari Raya Waisak 2569 BE', KategoriHariLibur::LiburNasional],
                ['2025-05-13', 'Cuti Bersama Hari Raya Waisak 2569 BE', KategoriHariLibur::CutiBersama],
                ['2025-05-29', 'Kenaikan Yesus Kristus', KategoriHariLibur::LiburNasional],
                ['2025-05-30', 'Cuti Bersama Kenaikan Yesus Kristus', KategoriHariLibur::CutiBersama],
                ['2025-06-01', 'Hari Lahir Pancasila', KategoriHariLibur::LiburNasional],
                ['2025-06-06', 'Hari Raya Idul Adha 1446 Hijriah', KategoriHariLibur::LiburNasional],
                ['2025-06-09', 'Cuti Bersama Idul Adha 1446 Hijriah', KategoriHariLibur::CutiBersama],
                ['2025-06-27', '1 Muharam Tahun Baru Islam 1447 Hijriah', KategoriHariLibur::LiburNasional],
                ['2025-08-17', 'Hari Kemerdekaan Republik Indonesia', KategoriHariLibur::LiburNasional],
                ['2025-09-05', 'Maulid Nabi Muhammad SAW', KategoriHariLibur::LiburNasional],
                ['2025-12-25', 'Kelahiran Yesus Kristus (Hari Natal)', KategoriHariLibur::LiburNasional],
                ['2025-12-26', 'Cuti Bersama Kelahiran Yesus Kristus', KategoriHariLibur::CutiBersama],
            ],
            2026 => [
                ['2026-01-01', 'Tahun Baru 2026 Masehi', KategoriHariLibur::LiburNasional],
                ['2026-01-16', 'Isra Mikraj Nabi Muhammad SAW', KategoriHariLibur::LiburNasional],
                ['2026-02-16', 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili', KategoriHariLibur::CutiBersama],
                ['2026-02-17', 'Tahun Baru Imlek 2577 Kongzili', KategoriHariLibur::LiburNasional],
                ['2026-03-18', 'Cuti Bersama Hari Suci Nyepi', KategoriHariLibur::CutiBersama],
                ['2026-03-19', 'Hari Suci Nyepi Tahun Baru Saka 1948', KategoriHariLibur::LiburNasional],
                ['2026-03-20', 'Cuti Bersama Idul Fitri 1447 Hijriah', KategoriHariLibur::CutiBersama],
                ['2026-03-21', 'Hari Raya Idul Fitri 1447 Hijriah', KategoriHariLibur::LiburNasional],
                ['2026-03-22', 'Hari Raya Idul Fitri 1447 Hijriah', KategoriHariLibur::LiburNasional],
                ['2026-03-23', 'Cuti Bersama Idul Fitri 1447 Hijriah', KategoriHariLibur::CutiBersama],
                ['2026-03-24', 'Cuti Bersama Idul Fitri 1447 Hijriah', KategoriHariLibur::CutiBersama],
                ['2026-04-03', 'Wafat Yesus Kristus', KategoriHariLibur::LiburNasional],
                ['2026-04-05', 'Kebangkitan Yesus Kristus (Paskah)', KategoriHariLibur::LiburNasional],
                ['2026-05-01', 'Hari Buruh Internasional', KategoriHariLibur::LiburNasional],
                ['2026-05-14', 'Kenaikan Yesus Kristus', KategoriHariLibur::LiburNasional],
                ['2026-05-15', 'Cuti Bersama Kenaikan Yesus Kristus', KategoriHariLibur::CutiBersama],
                ['2026-05-27', 'Hari Raya Idul Adha 1447 Hijriah', KategoriHariLibur::LiburNasional],
                ['2026-05-28', 'Cuti Bersama Idul Adha 1447 Hijriah', KategoriHariLibur::CutiBersama],
                ['2026-05-31', 'Hari Raya Waisak 2570 BE', KategoriHariLibur::LiburNasional],
                ['2026-06-01', 'Hari Lahir Pancasila', KategoriHariLibur::LiburNasional],
                ['2026-06-16', '1 Muharam Tahun Baru Islam 1448 Hijriah', KategoriHariLibur::LiburNasional],
                ['2026-08-17', 'Hari Kemerdekaan Republik Indonesia', KategoriHariLibur::LiburNasional],
                ['2026-08-25', 'Maulid Nabi Muhammad SAW', KategoriHariLibur::LiburNasional],
                ['2026-12-24', 'Cuti Bersama Kelahiran Yesus Kristus', KategoriHariLibur::CutiBersama],
                ['2026-12-25', 'Kelahiran Yesus Kristus (Hari Natal)', KategoriHariLibur::LiburNasional],
            ],
            2027 => [
                ['2027-01-01', 'Tahun Baru 2027 Masehi', KategoriHariLibur::LiburNasional],
                ['2027-01-05', 'Isra Mikraj Nabi Muhammad SAW', KategoriHariLibur::LiburNasional],
                ['2027-02-06', 'Tahun Baru Imlek 2578 Kongzili', KategoriHariLibur::LiburNasional],
                ['2027-03-09', 'Hari Suci Nyepi Tahun Baru Saka 1949', KategoriHariLibur::LiburNasional],
                ['2027-03-10', 'Hari Raya Idul Fitri 1448 Hijriah', KategoriHariLibur::LiburNasional],
                ['2027-03-11', 'Hari Raya Idul Fitri 1448 Hijriah', KategoriHariLibur::LiburNasional],
                ['2027-03-26', 'Wafat Yesus Kristus', KategoriHariLibur::LiburNasional],
                ['2027-03-28', 'Kebangkitan Yesus Kristus (Paskah)', KategoriHariLibur::LiburNasional],
                ['2027-05-01', 'Hari Buruh Internasional', KategoriHariLibur::LiburNasional],
                ['2027-05-06', 'Kenaikan Yesus Kristus', KategoriHariLibur::LiburNasional],
                ['2027-05-16', 'Hari Raya Idul Adha 1448 Hijriah', KategoriHariLibur::LiburNasional],
                ['2027-05-20', 'Hari Raya Waisak 2571 BE', KategoriHariLibur::LiburNasional],
                ['2027-06-01', 'Hari Lahir Pancasila', KategoriHariLibur::LiburNasional],
                ['2027-06-06', '1 Muharam Tahun Baru Islam 1449 Hijriah', KategoriHariLibur::LiburNasional],
                ['2027-08-14', 'Maulid Nabi Muhammad SAW', KategoriHariLibur::LiburNasional],
                ['2027-08-17', 'Hari Kemerdekaan Republik Indonesia', KategoriHariLibur::LiburNasional],
                ['2027-12-25', 'Kelahiran Yesus Kristus (Hari Natal)', KategoriHariLibur::LiburNasional],
            ],
        ];

        $rows = $datasets[$tahun] ?? [];

        return array_map(
            static fn (array $row): array => [
                'tanggal' => $row[0],
                'nama' => $row[1],
                'kategori' => $row[2],
                'keterangan' => "SKB 3 Menteri Tahun {$tahun}",
            ],
            $rows,
        );
    }
}
