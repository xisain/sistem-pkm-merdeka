<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AbsensiResource;
use App\Http\Resources\Api\V1\LokasiResource;
use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Services\Absensi\AbsensiRekapService;
use App\Services\Absensi\ShiftScheduleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Throwable;

class AbsensiApiController extends Controller
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * Return today's attendance status, schedule, safe security settings, locations, and recent history.
     */
    public function status(Request $request): JsonResponse
    {
        $now = now(self::TIMEZONE);
        $today = $now->toDateString();
        $user = $request->user();

        $pegawai = Pegawai::query()
            ->with([
                'jabatan:id,nama_jabatan',
                'unit:id,nama_unit',
            ])
            ->where('user_id', $user->id)
            ->first();

        $absensiHariIni = Absensi::query()
            ->with([
                'lokasiMasuk:id,nama_lokasi',
                'lokasiKeluar:id,nama_lokasi',
                'shift',
            ])
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        $shiftScheduleService = app(ShiftScheduleService::class);
        $openCrossDayAbsensi = $shiftScheduleService->resolveOpenCrossDayAttendance($user, $now);
        $isCrossDayActive = false;

        if ($absensiHariIni === null && $openCrossDayAbsensi !== null) {
            $absensiHariIni = $openCrossDayAbsensi->loadMissing([
                'lokasiMasuk:id,nama_lokasi',
                'lokasiKeluar:id,nama_lokasi',
                'shift',
            ]);
            $isCrossDayActive = true;
        }

        $riwayatTerbaru = Absensi::query()
            ->with([
                'lokasiMasuk:id,nama_lokasi',
                'lokasiKeluar:id,nama_lokasi',
                'shift',
            ])
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->limit(5)
            ->get();

        $daftarLokasi = Lokasi::query()
            ->orderBy('nama_lokasi')
            ->get(['id', 'nama_lokasi', 'alamat', 'latitude', 'longitude', 'radius_meter']);

        $pengaturan = AbsensiPengaturan::current();
        $jadwalResolved = $shiftScheduleService->resolveScheduleForDate($pegawai, $now, $pengaturan);
        $jadwalHariIni = [
            'is_working_day' => $jadwalResolved['is_working_day'],
            'is_holiday' => (bool) ($jadwalResolved['is_holiday'] ?? false),
            'blokir_presensi' => (bool) ($jadwalResolved['blokir_presensi'] ?? false),
            'jam_masuk' => $jadwalResolved['jam_masuk'],
            'jam_pulang' => $jadwalResolved['jam_pulang'],
            'batas_terlambat' => $jadwalResolved['batas_terlambat'],
            'keterangan' => $jadwalResolved['keterangan'],
            'shift_kode' => $jadwalResolved['shift_kode'],
            'is_cross_day' => $jadwalResolved['is_cross_day'],
            'is_off' => $jadwalResolved['is_off'],
        ];

        return response()->json([
            'data' => [
                'today' => $today,
                'server_time' => $now->toIso8601String(),
                'is_cross_day_active' => $isCrossDayActive,
                'absensi_hari_ini' => $absensiHariIni !== null ? new AbsensiResource($absensiHariIni) : null,
                'jadwal_hari_ini' => $jadwalHariIni,
                'pengaturan' => [
                    'wajib_selfie' => (bool) $pengaturan->wajib_selfie,
                    'maks_akurasi_gps_meter' => $pengaturan->maks_akurasi_gps_meter,
                    'wajib_wifi_kantor' => (bool) $pengaturan->wajib_wifi_kantor,
                    'batas_awal_masuk' => $pengaturan->batas_awal_masuk
                        ? substr((string) $pengaturan->batas_awal_masuk, 0, 5)
                        : null,
                    'batas_akhir_pulang' => $pengaturan->batas_akhir_pulang
                        ? substr((string) $pengaturan->batas_akhir_pulang, 0, 5)
                        : null,
                    'toleransi_terlambat_menit' => (int) $pengaturan->toleransi_terlambat_menit,
                ],
                'lokasi_terdaftar' => LokasiResource::collection($daftarLokasi),
                'riwayat_terbaru' => AbsensiResource::collection($riwayatTerbaru),
            ],
        ]);
    }

    /**
     * Return paginated personal attendance history for the authenticated user.
     */
    public function riwayat(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $tanggalDari = trim((string) $request->string('tanggal_dari'));
        $tanggalSampai = trim((string) $request->string('tanggal_sampai'));
        $perPage = max(1, min(50, $request->integer('per_page', 15)));

        $data = Absensi::query()
            ->with([
                'lokasiMasuk:id,nama_lokasi',
                'lokasiKeluar:id,nama_lokasi',
                'shift',
            ])
            ->where('user_id', $user->id)
            ->when($tanggalDari !== '', function (Builder $query) use ($tanggalDari): void {
                $query->whereDate('tanggal', '>=', $tanggalDari);
            })
            ->when($tanggalSampai !== '', function (Builder $query) use ($tanggalSampai): void {
                $query->whereDate('tanggal', '<=', $tanggalSampai);
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_masuk')
            ->paginate($perPage);

        return AbsensiResource::collection($data);
    }

    /**
     * Return the monthly personal daily attendance & activity recap.
     */
    public function rekap(Request $request, AbsensiRekapService $rekapService): JsonResponse
    {
        $user = $request->user();
        $bulanInput = (string) $request->string('bulan', now(self::TIMEZONE)->format('Y-m'));

        try {
            $periodeStart = Carbon::createFromFormat('Y-m', $bulanInput, self::TIMEZONE)->startOfMonth();
        } catch (Throwable) {
            $periodeStart = now(self::TIMEZONE)->startOfMonth();
            $bulanInput = $periodeStart->format('Y-m');
        }

        $pegawai = Pegawai::query()
            ->where('user_id', $user->id)
            ->first();

        $pengaturan = AbsensiPengaturan::current();
        $personalRecap = $rekapService->buildPersonalDailyRecap($user, $pegawai, $periodeStart, $pengaturan);

        return response()->json([
            'data' => [
                'bulan' => $bulanInput,
                'periode_label' => $periodeStart->locale('id')->translatedFormat('F Y'),
                'summary' => $personalRecap['summary'],
                'days' => $personalRecap['days'],
            ],
        ]);
    }
}
