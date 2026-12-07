<?php

namespace App\Services\Dashboard;

use App\Enums\Absensi\StatusPengajuanAbsensi;
use App\Enums\Spm\KategoriCapaianSpm;
use App\Models\Absensi;
use App\Models\AbsensiAuditLog;
use App\Models\AbsensiPengajuan;
use App\Models\Master\Jabatan;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\Spm\SpmCapaianBukti;
use App\Models\Spm\SpmIndikator;
use App\Models\User;
use App\Services\Spm\SpmKalkulasiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class RoleDashboardService
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * @var array<int, string>
     */
    private const array MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function __construct(private readonly SpmKalkulasiService $spmKalkulasiService) {}

    /**
     * Build dashboard payload for Admin role.
     *
     * @return array{
     *     counts: array{
     *         pegawai: int,
     *         unit: int,
     *         jabatan: int,
     *         lokasi: int,
     *         role: int,
     *         hadir_hari_ini: int,
     *         pengajuan_menunggu: int,
     *         anomali_belum_ditinjau: int
     *     },
     *     absensi_hari_ini: ?Absensi,
     *     spm_summary: array<string, mixed>,
     *     tahun: int,
     *     bulan: int,
     *     nama_bulan: string,
     *     tanggal_hari_ini: string
     * }
     */
    public function forAdmin(User $user): array
    {
        $context = $this->buildBaseContext($user);
        $commonCounts = $this->commonManagementCounts($context['today']);

        return [
            'counts' => [
                'pegawai' => $commonCounts['pegawai'],
                'unit' => Unit::query()->where('is_active', true)->count(),
                'jabatan' => Jabatan::query()->count(),
                'lokasi' => Lokasi::query()->count(),
                'role' => Role::query()->count(),
                'hadir_hari_ini' => $commonCounts['hadir_hari_ini'],
                'pengajuan_menunggu' => $commonCounts['pengajuan_menunggu'],
                'anomali_belum_ditinjau' => $commonCounts['anomali_belum_ditinjau'],
            ],
            ...$context['payload'],
        ];
    }

    /**
     * Build dashboard payload for Kepala Puskesmas role.
     *
     * @return array{
     *     counts: array{
     *         pegawai: int,
     *         hadir_hari_ini: int,
     *         pengajuan_menunggu: int,
     *         anomali_belum_ditinjau: int
     *     },
     *     absensi_hari_ini: ?Absensi,
     *     spm_summary: array<string, mixed>,
     *     tahun: int,
     *     bulan: int,
     *     nama_bulan: string,
     *     tanggal_hari_ini: string
     * }
     */
    public function forKapus(User $user): array
    {
        $context = $this->buildBaseContext($user);

        return [
            'counts' => $this->commonManagementCounts($context['today']),
            ...$context['payload'],
        ];
    }

    /**
     * Build dashboard payload for Kepala Tata Usaha role.
     *
     * @return array{
     *     counts: array{
     *         pegawai: int,
     *         hadir_hari_ini: int,
     *         pengajuan_menunggu: int,
     *         anomali_belum_ditinjau: int,
     *         str_belum_lengkap: int
     *     },
     *     absensi_hari_ini: ?Absensi,
     *     spm_summary: array<string, mixed>,
     *     tahun: int,
     *     bulan: int,
     *     nama_bulan: string,
     *     tanggal_hari_ini: string
     * }
     */
    public function forKepalaTu(User $user): array
    {
        $context = $this->buildBaseContext($user);
        $commonCounts = $this->commonManagementCounts($context['today']);

        $strBelumLengkap = Pegawai::query()
            ->where('wajib_str', true)
            ->where(static function (Builder $query): void {
                $query->whereNull('str_nomor')
                    ->orWhere('str_nomor', '');
            })
            ->count();

        return [
            'counts' => [
                ...$commonCounts,
                'str_belum_lengkap' => $strBelumLengkap,
            ],
            ...$context['payload'],
        ];
    }

    /**
     * Build dashboard payload for Programmer role.
     *
     * @return array{
     *     absensi_hari_ini: ?Absensi,
     *     hadir_bulan_ini: int,
     *     spm_summary: array<string, mixed>,
     *     indikator_ber_pj_count: int,
     *     total_bukti_bulan_ini: int,
     *     tahun: int,
     *     bulan: int,
     *     nama_bulan: string,
     *     tanggal_hari_ini: string
     * }
     */
    public function forProgrammer(User $user): array
    {
        $context = $this->buildBaseContext($user);
        $payload = $context['payload'];
        $tahun = $payload['tahun'];
        $bulan = $payload['bulan'];

        $indikatorBerPjCount = SpmIndikator::query()
            ->where('is_active', true)
            ->whereNotNull('pj_user_id')
            ->count();

        $totalBuktiBulanIni = SpmCapaianBukti::query()
            ->whereHas('capaian', static function (Builder $query) use ($tahun, $bulan): void {
                $query->where('tahun', $tahun)
                    ->where('bulan', $bulan);
            })
            ->count();

        return [
            'hadir_bulan_ini' => $this->countHadirBulanIni($user, $context['now']),
            'indikator_ber_pj_count' => $indikatorBerPjCount,
            'total_bukti_bulan_ini' => $totalBuktiBulanIni,
            ...$payload,
        ];
    }

    /**
     * Build dashboard payload for Pegawai role.
     *
     * @return array{
     *     absensi_hari_ini: ?Absensi,
     *     hadir_bulan_ini: int,
     *     pengajuan_menunggu_saya: int,
     *     assigned_indikators: list<array{
     *         indikator: SpmIndikator,
     *         indikator_id: string,
     *         kode: string,
     *         nama_indikator: string,
     *         satuan_sasaran: string,
     *         klaster_nama: string,
     *         target_tahunan: int,
     *         jumlah_dilayani: int,
     *         capaian_ytd: int,
     *         persen_ytd: ?float,
     *         kategori: KategoriCapaianSpm,
     *         bukti_count: int
     *     }>,
     *     spm_summary: array<string, mixed>,
     *     tahun: int,
     *     bulan: int,
     *     nama_bulan: string,
     *     tanggal_hari_ini: string
     * }
     */
    public function forPegawai(User $user): array
    {
        $context = $this->buildBaseContext($user);
        $payload = $context['payload'];

        $pengajuanMenungguSaya = AbsensiPengajuan::query()
            ->where('user_id', $user->id)
            ->where('status', StatusPengajuanAbsensi::Menunggu)
            ->count();

        $assignedIndikators = array_values(array_map(
            static fn (array $row): array => [
                'indikator' => $row['indikator'],
                'indikator_id' => $row['indikator_id'],
                'kode' => $row['kode'],
                'nama_indikator' => $row['nama_indikator'],
                'satuan_sasaran' => $row['satuan_sasaran'],
                'klaster_nama' => $row['klaster_nama'],
                'target_tahunan' => $row['target_tahunan'],
                'jumlah_dilayani' => $row['capaian_bulan'],
                'capaian_ytd' => $row['capaian_ytd'],
                'persen_ytd' => $row['persen_ytd'],
                'kategori' => $row['kategori'],
                'bukti_count' => $row['bukti_count'],
            ],
            array_filter(
                $payload['spm_summary']['indikator_rows'],
                static fn (array $row): bool => $row['pj_user_id'] === $user->id,
            ),
        ));

        return [
            'hadir_bulan_ini' => $this->countHadirBulanIni($user, $context['now']),
            'pengajuan_menunggu_saya' => $pengajuanMenungguSaya,
            'assigned_indikators' => $assignedIndikators,
            ...$payload,
        ];
    }

    /**
     * @return array{
     *     now: Carbon,
     *     today: string,
     *     payload: array{
     *         absensi_hari_ini: ?Absensi,
     *         spm_summary: array<string, mixed>,
     *         tahun: int,
     *         bulan: int,
     *         nama_bulan: string,
     *         tanggal_hari_ini: string
     *     }
     * }
     */
    private function buildBaseContext(User $user): array
    {
        $now = Carbon::now(self::TIMEZONE);
        $today = $now->toDateString();
        $tahun = $now->year;
        $bulan = $now->month;
        $namaBulan = self::MONTH_NAMES[$bulan] ?? (string) $bulan;

        $absensiHariIni = Absensi::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        return [
            'now' => $now,
            'today' => $today,
            'payload' => [
                'absensi_hari_ini' => $absensiHariIni,
                'spm_summary' => $this->spmKalkulasiService->getDashboardSummary($tahun, $bulan),
                'tahun' => $tahun,
                'bulan' => $bulan,
                'nama_bulan' => $namaBulan,
                'tanggal_hari_ini' => $now->locale('id')->translatedFormat('l, d F Y'),
            ],
        ];
    }

    /**
     * @return array{
     *     pegawai: int,
     *     hadir_hari_ini: int,
     *     pengajuan_menunggu: int,
     *     anomali_belum_ditinjau: int
     * }
     */
    private function commonManagementCounts(string $today): array
    {
        return [
            'pegawai' => Pegawai::query()->count(),
            'hadir_hari_ini' => Absensi::query()->whereDate('tanggal', $today)->count(),
            'pengajuan_menunggu' => AbsensiPengajuan::query()
                ->where('status', StatusPengajuanAbsensi::Menunggu)
                ->count(),
            'anomali_belum_ditinjau' => AbsensiAuditLog::query()
                ->where('sudah_ditinjau', false)
                ->count(),
        ];
    }

    private function countHadirBulanIni(User $user, Carbon $now): int
    {
        return Absensi::query()
            ->where('user_id', $user->id)
            ->whereBetween('tanggal', [
                $now->copy()->startOfMonth()->toDateString(),
                $now->copy()->endOfMonth()->toDateString(),
            ])
            ->count();
    }
}
