<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\CheckLokasiRequest;
use App\Http\Requests\Absensi\SubmitAbsensiRequest;
use App\Http\Requests\Absensi\UpdateAbsensiPengaturanRequest;
use App\Http\Requests\Absensi\UpdateShiftPegawaiRequest;
use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Services\Absensi\AbsensiRekapService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AbsensiController extends Controller
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * Display the attendance check-in/out dashboard for the authenticated user.
     */
    public function absensiPage(Request $request): View
    {
        $today = now(self::TIMEZONE)->toDateString();
        $user = $request->user()->loadMissing('role');
        $userId = $user->id;

        $pegawai = Pegawai::query()
            ->with([
                'jabatan:id,nama_jabatan',
                'unit:id,nama_unit',
            ])
            ->where('user_id', $userId)
            ->first();

        $absensiHariIni = Absensi::query()
            ->with([
                'lokasiMasuk:id,nama_lokasi',
                'lokasiKeluar:id,nama_lokasi',
            ])
            ->where('user_id', $userId)
            ->whereDate('tanggal', $today)
            ->first();

        $riwayatTerbaru = Absensi::query()
            ->with([
                'lokasiMasuk:id,nama_lokasi',
                'lokasiKeluar:id,nama_lokasi',
            ])
            ->where('user_id', $userId)
            ->orderByDesc('tanggal')
            ->limit(5)
            ->get();

        $daftarLokasi = Lokasi::query()
            ->orderBy('nama_lokasi')
            ->get(['id', 'nama_lokasi', 'alamat', 'latitude', 'longitude', 'radius_meter']);

        $pengaturan = AbsensiPengaturan::current();
        $jadwalHariIni = $pengaturan->resolveScheduleForDate(now(self::TIMEZONE), $pegawai?->shift_tim);

        return view('absensi.dashboard', compact(
            'userId',
            'pegawai',
            'today',
            'absensiHariIni',
            'riwayatTerbaru',
            'daftarLokasi',
            'pengaturan',
            'jadwalHariIni',
        ));
    }

    /**
     * Verify user GPS coordinates against registered Puskesmas locations.
     */
    public function cekLokasi(CheckLokasiRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];

        $resolved = $this->resolveNearestLokasi($latitude, $longitude);
        $lokasi = $resolved['lokasi'];
        $jarak = $resolved['jarak'];
        $valid = $resolved['valid'];

        $lokasiNama = $lokasi?->nama_lokasi ?? 'Area Layanan PKM Merdeka';
        $radius = $lokasi?->radius_meter;

        if (! $valid && $radius !== null) {
            return response()->json([
                'valid' => false,
                'lokasi_id' => $lokasi?->id,
                'lokasi' => $lokasiNama,
                'jarak' => $jarak,
                'radius' => $radius,
                'message' => "Anda berada {$jarak} meter dari {$lokasiNama} (maksimal radius {$radius} meter).",
            ], 422);
        }

        return response()->json([
            'valid' => true,
            'lokasi_id' => $lokasi?->id,
            'lokasi' => $lokasiNama,
            'jarak' => $jarak,
            'radius' => $radius,
            'message' => $radius !== null
                ? "Lokasi terverifikasi di {$lokasiNama} (radius {$radius} meter)."
                : "Koordinat terverifikasi — terdekat ke {$lokasiNama} (mode radius bebas).",
        ]);
    }

    /**
     * Record attendance check-in (Presensi Masuk) for today.
     */
    public function masuk(SubmitAbsensiRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $now = now(self::TIMEZONE);
        $today = $now->toDateString();

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $accuracy = isset($validated['accuracy']) ? (float) $validated['accuracy'] : null;

        $resolved = $this->resolveNearestLokasi($latitude, $longitude);
        if (! $resolved['valid'] && $resolved['lokasi']?->radius_meter !== null) {
            return response()->json([
                'message' => "Lokasi di luar radius {$resolved['lokasi']->radius_meter} meter dari {$resolved['lokasi']->nama_lokasi}.",
            ], 422);
        }

        $pegawai = Pegawai::query()->where('user_id', $user->id)->first();
        $pengaturan = AbsensiPengaturan::current();

        if ($pengaturan->batas_awal_masuk !== null && $now->format('H:i:s') < $pengaturan->batas_awal_masuk) {
            $batasAwal = substr((string) $pengaturan->batas_awal_masuk, 0, 5);

            return response()->json([
                'message' => "Presensi masuk baru dapat dilakukan mulai pukul {$batasAwal} WIB.",
            ], 422);
        }

        $jadwalHariIni = $pengaturan->resolveScheduleForDate($now, $pegawai?->shift_tim);
        $isTerlambat = $jadwalHariIni['batas_terlambat'] !== null && $now->format('H:i:s') > $jadwalHariIni['batas_terlambat'];

        $existing = Absensi::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        if ($existing !== null && $existing->jam_masuk !== null) {
            return response()->json([
                'message' => 'Anda sudah melakukan presensi masuk hari ini.',
            ], 422);
        }

        $absensi = DB::transaction(function () use ($user, $pegawai, $today, $now, $latitude, $longitude, $accuracy, $resolved, $validated): Absensi {
            $record = Absensi::query()
                ->where('user_id', $user->id)
                ->whereDate('tanggal', $today)
                ->lockForUpdate()
                ->first();

            $payload = [
                'pegawai_id' => $pegawai?->id,
                'lokasi_masuk_id' => $resolved['lokasi']?->id,
                'jam_masuk' => $now->format('H:i:s'),
                'latitude_masuk' => $latitude,
                'longitude_masuk' => $longitude,
                'akurasi_masuk' => $accuracy,
                'jarak_masuk_meter' => $resolved['jarak'],
                'status' => 'Hadir',
                'keterangan' => $validated['keterangan'] ?? null,
            ];

            if ($record !== null) {
                $record->update($payload);

                return $record;
            }

            return Absensi::create(array_merge([
                'user_id' => $user->id,
                'tanggal' => $today,
            ], $payload));
        });

        $absensi->loadMissing(['lokasiMasuk:id,nama_lokasi', 'lokasiKeluar:id,nama_lokasi']);
        $jamMasukFormatted = substr((string) $absensi->jam_masuk, 0, 5);
        $message = $isTerlambat
            ? "Presensi masuk berhasil dicatat pada pukul {$jamMasukFormatted} WIB (Terlambat)."
            : "Presensi masuk berhasil dicatat pada pukul {$jamMasukFormatted} WIB.";

        return response()->json([
            'message' => $message,
            'data' => [
                'tanggal' => $today,
                'jam_masuk' => $jamMasukFormatted,
                'jam_keluar' => $absensi->jam_keluar ? substr((string) $absensi->jam_keluar, 0, 5) : null,
                'durasi' => $absensi->durasiKerja(),
                'status' => $absensi->status,
                'terlambat' => $isTerlambat,
                'lokasi_masuk' => $absensi->lokasiMasuk?->nama_lokasi,
            ],
        ]);
    }

    /**
     * Record attendance check-out (Presensi Keluar) for today.
     */
    public function keluar(SubmitAbsensiRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $now = now(self::TIMEZONE);
        $today = $now->toDateString();

        $absensi = Absensi::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        if ($absensi === null || $absensi->jam_masuk === null) {
            return response()->json([
                'message' => 'Silakan lakukan presensi masuk terlebih dahulu sebelum presensi keluar.',
            ], 422);
        }

        if ($absensi->jam_keluar !== null) {
            return response()->json([
                'message' => 'Anda sudah melakukan presensi keluar hari ini.',
            ], 422);
        }

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $accuracy = isset($validated['accuracy']) ? (float) $validated['accuracy'] : null;

        $resolved = $this->resolveNearestLokasi($latitude, $longitude);
        if (! $resolved['valid'] && $resolved['lokasi']?->radius_meter !== null) {
            return response()->json([
                'message' => "Lokasi di luar radius {$resolved['lokasi']->radius_meter} meter dari {$resolved['lokasi']->nama_lokasi}.",
            ], 422);
        }

        $absensi->update([
            'lokasi_keluar_id' => $resolved['lokasi']?->id,
            'jam_keluar' => $now->format('H:i:s'),
            'latitude_keluar' => $latitude,
            'longitude_keluar' => $longitude,
            'akurasi_keluar' => $accuracy,
            'jarak_keluar_meter' => $resolved['jarak'],
        ]);

        $absensi->loadMissing(['lokasiMasuk:id,nama_lokasi', 'lokasiKeluar:id,nama_lokasi']);

        $pegawai = Pegawai::query()->where('user_id', $user->id)->first();
        $pengaturan = AbsensiPengaturan::current();
        $jadwalHariIni = $pengaturan->resolveScheduleForDate($now, $pegawai?->shift_tim);
        $isPulangCepat = $jadwalHariIni['jam_pulang'] !== null && $now->format('H:i:s') < $jadwalHariIni['jam_pulang'];

        $jamKeluarFormatted = substr((string) $absensi->jam_keluar, 0, 5);
        $message = $isPulangCepat
            ? "Presensi keluar berhasil dicatat pada pukul {$jamKeluarFormatted} WIB (Pulang Cepat)."
            : "Presensi keluar berhasil dicatat pada pukul {$jamKeluarFormatted} WIB.";

        return response()->json([
            'message' => $message,
            'data' => [
                'tanggal' => $today,
                'jam_masuk' => substr((string) $absensi->jam_masuk, 0, 5),
                'jam_keluar' => substr((string) $absensi->jam_keluar, 0, 5),
                'durasi' => $absensi->durasiKerja(),
                'status' => $absensi->status,
                'lokasi_masuk' => $absensi->lokasiMasuk?->nama_lokasi,
                'lokasi_keluar' => $absensi->lokasiKeluar?->nama_lokasi,
            ],
        ]);
    }

    /**
     * Display paginated attendance records list.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing('role');
        $canViewAll = $user->hasRole('admin', 'programmer', 'kapus', 'kepala_tu');

        $search = trim((string) $request->string('search'));
        $unitId = (string) $request->string('unit_id');
        $tanggalDari = (string) $request->string('tanggal_dari');
        $tanggalSampai = (string) $request->string('tanggal_sampai');

        $data = Absensi::query()
            ->with([
                'user:id,name,email',
                'pegawai:id,user_id,jabatan_id,unit_id,nama,nip',
                'pegawai.jabatan:id,nama_jabatan',
                'pegawai.unit:id,nama_unit',
                'lokasiMasuk:id,nama_lokasi',
                'lokasiKeluar:id,nama_lokasi',
            ])
            ->when(! $canViewAll, function (Builder $query) use ($user): void {
                $query->where('user_id', $user->id);
            })
            ->when($canViewAll && $search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->whereHas('pegawai', function (Builder $pegawaiQuery) use ($search): void {
                        $pegawaiQuery->where('nama', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    })->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
                });
            })
            ->when($canViewAll && $unitId !== '', function (Builder $query) use ($unitId): void {
                $query->whereHas('pegawai', function (Builder $pegawaiQuery) use ($unitId): void {
                    $pegawaiQuery->where('unit_id', $unitId);
                });
            })
            ->when($tanggalDari !== '', function (Builder $query) use ($tanggalDari): void {
                $query->whereDate('tanggal', '>=', $tanggalDari);
            })
            ->when($tanggalSampai !== '', function (Builder $query) use ($tanggalSampai): void {
                $query->whereDate('tanggal', '<=', $tanggalSampai);
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_masuk')
            ->paginate(15)
            ->withQueryString();

        $units = $canViewAll
            ? Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit'])
            : collect();

        return view('absensi.index', compact('data', 'units', 'canViewAll'));
    }

    /**
     * Display monthly attendance summary report.
     */
    public function rekap(Request $request, AbsensiRekapService $rekapService): View
    {
        $user = $request->user()->loadMissing('role');
        $canViewAll = $user->hasRole('admin', 'programmer', 'kapus', 'kepala_tu');

        [$periodeStart, $bulanInput] = $this->resolvePeriodeStart($request);

        $data = $this->buildRekapPegawaiQuery($request, $user->id, $canViewAll)
            ->paginate(15)
            ->withQueryString();

        $pengaturan = AbsensiPengaturan::current();
        $matrix = $rekapService->buildMonthlyMatrix($data->getCollection(), $periodeStart, $pengaturan);
        $days = $matrix['days'];
        $matrixRows = $matrix['rows'];

        $units = $canViewAll
            ? Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit'])
            : collect();

        $periodeLabel = $periodeStart->locale('id')->translatedFormat('F Y');

        return view('absensi.rekap', compact(
            'data',
            'units',
            'canViewAll',
            'bulanInput',
            'periodeLabel',
            'days',
            'matrixRows',
            'pengaturan',
        ));
    }

    /**
     * Export monthly attendance matrix as an Excel-compatible UTF-8 BOM CSV file.
     */
    public function exportRekap(Request $request, AbsensiRekapService $rekapService): Response
    {
        $user = $request->user()->loadMissing('role');
        $canViewAll = $user->hasRole('admin', 'programmer', 'kapus', 'kepala_tu');

        [$periodeStart, $bulanInput] = $this->resolvePeriodeStart($request);

        $pegawais = $this->buildRekapPegawaiQuery($request, $user->id, $canViewAll)->get();
        $pengaturan = AbsensiPengaturan::current();
        $csv = $rekapService->generateCsv($pegawais, $periodeStart, $pengaturan);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"rekap-absensi-{$bulanInput}.csv\"",
        ]);
    }

    /**
     * Display attendance working hours and shift team assignment page.
     */
    public function pengaturan(Request $request): View
    {
        $user = $request->user()->loadMissing('role');
        abort_unless($user->hasRole('admin', 'programmer', 'kapus', 'kepala_tu'), 403);

        $pengaturan = AbsensiPengaturan::current();

        $search = trim((string) $request->string('search'));
        $unitId = (string) $request->string('unit_id');
        $shiftFilter = (string) $request->string('shift_tim');

        $pegawais = Pegawai::query()
            ->with([
                'jabatan:id,nama_jabatan',
                'unit:id,nama_unit',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->when($unitId !== '', function (Builder $query) use ($unitId): void {
                $query->where('unit_id', $unitId);
            })
            ->when($shiftFilter !== '', function (Builder $query) use ($shiftFilter): void {
                if ($shiftFilter === 'none') {
                    $query->whereNull('shift_tim');
                } else {
                    $query->where('shift_tim', $shiftFilter);
                }
            })
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        $units = Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);

        return view('absensi.pengaturan', compact('pengaturan', 'pegawais', 'units'));
    }

    /**
     * Update global attendance working hours configuration.
     */
    public function updatePengaturan(UpdateAbsensiPengaturanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $pengaturan = AbsensiPengaturan::current();

        $pengaturan->update([
            'jam_masuk' => $validated['jam_masuk'].':00',
            'jam_pulang_senin_kamis' => $validated['jam_pulang_senin_kamis'].':00',
            'jam_pulang_jumat_sabtu_masuk' => $validated['jam_pulang_jumat_sabtu_masuk'].':00',
            'jam_pulang_jumat_sabtu_libur' => $validated['jam_pulang_jumat_sabtu_libur'].':00',
            'jam_pulang_sabtu' => $validated['jam_pulang_sabtu'].':00',
            'toleransi_terlambat_menit' => (int) $validated['toleransi_terlambat_menit'],
            'batas_awal_masuk' => filled($validated['batas_awal_masuk'] ?? null)
                ? $validated['batas_awal_masuk'].':00'
                : null,
            'batas_akhir_pulang' => filled($validated['batas_akhir_pulang'] ?? null)
                ? $validated['batas_akhir_pulang'].':00'
                : null,
        ]);

        return back()->with('success', 'Pengaturan jam kerja absensi berhasil disimpan.');
    }

    /**
     * Bulk update Tim A / Tim B shift assignments for employees.
     */
    public function updateShiftPegawai(UpdateShiftPegawaiRequest $request): RedirectResponse
    {
        $shifts = $request->validated('shifts');

        DB::transaction(function () use ($shifts): void {
            foreach ($shifts as $pegawaiId => $shiftTim) {
                $normalized = filled($shiftTim) ? (string) $shiftTim : null;

                Pegawai::query()
                    ->where('id', $pegawaiId)
                    ->update(['shift_tim' => $normalized]);
            }
        });

        return back()->with('success', 'Pembagian shift Tim A / Tim B pegawai berhasil diperbarui.');
    }

    /**
     * @return array{0: Carbon, 1: string}
     */
    private function resolvePeriodeStart(Request $request): array
    {
        $bulanInput = (string) $request->string('bulan', now(self::TIMEZONE)->format('Y-m'));

        try {
            $periodeStart = Carbon::createFromFormat('Y-m', $bulanInput, self::TIMEZONE)->startOfMonth();
        } catch (\Throwable) {
            $periodeStart = now(self::TIMEZONE)->startOfMonth();
            $bulanInput = $periodeStart->format('Y-m');
        }

        return [$periodeStart, $bulanInput];
    }

    private function buildRekapPegawaiQuery(Request $request, string $userId, bool $canViewAll): Builder
    {
        $unitId = (string) $request->string('unit_id');
        $search = trim((string) $request->string('search'));

        return Pegawai::query()
            ->with([
                'jabatan:id,nama_jabatan',
                'unit:id,nama_unit',
            ])
            ->when(! $canViewAll, function (Builder $query) use ($userId): void {
                $query->where('user_id', $userId);
            })
            ->when($canViewAll && $unitId !== '', function (Builder $query) use ($unitId): void {
                $query->where('unit_id', $unitId);
            })
            ->when($canViewAll && $search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama');
    }

    /**
     * Find the nearest registered Lokasi and evaluate radius validity.
     *
     * @return array{lokasi: ?Lokasi, jarak: ?int, valid: bool}
     */
    private function resolveNearestLokasi(float $latitude, float $longitude): array
    {
        $lokasis = Lokasi::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get();

        $nearestLokasi = null;
        $nearestDistance = null;

        foreach ($lokasis as $lokasi) {
            $distance = $lokasi->distanceInMetersFrom($latitude, $longitude);
            if ($distance === null) {
                continue;
            }

            if ($nearestDistance === null || $distance < $nearestDistance) {
                $nearestDistance = $distance;
                $nearestLokasi = $lokasi;
            }
        }

        if ($nearestLokasi === null) {
            return [
                'lokasi' => null,
                'jarak' => null,
                'valid' => true,
            ];
        }

        $isWithinRadius = $nearestLokasi->radius_meter === null
            || ($nearestDistance !== null && $nearestDistance <= $nearestLokasi->radius_meter);

        return [
            'lokasi' => $nearestLokasi,
            'jarak' => $nearestDistance,
            'valid' => $isWithinRadius,
        ];
    }
}
