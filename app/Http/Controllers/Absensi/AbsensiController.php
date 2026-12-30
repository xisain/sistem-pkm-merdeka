<?php

namespace App\Http\Controllers\Absensi;

use App\Enums\Absensi\TingkatAnomali;
use App\Enums\Absensi\TipeEventAudit;
use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\CheckLokasiRequest;
use App\Http\Requests\Absensi\SubmitAbsensiKeluarRequest;
use App\Http\Requests\Absensi\SubmitAbsensiRequest;
use App\Http\Requests\Absensi\UpdateAbsensiPengaturanRequest;
use App\Http\Requests\Absensi\UpdateShiftPegawaiRequest;
use App\Models\Absensi;
use App\Models\AbsensiPengaturan;
use App\Models\Master\Lokasi;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Shift;
use App\Models\User;
use App\Services\Absensi\AbsensiRekapExcelService;
use App\Services\Absensi\AbsensiRekapService;
use App\Services\Absensi\AbsensiSecurityService;
use App\Services\Absensi\AbsensiSelfieService;
use App\Services\Absensi\ShiftScheduleService;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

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

        $now = now(self::TIMEZONE);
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

        $pengaturan = AbsensiPengaturan::current();
        $jadwalHariIni = $shiftScheduleService->resolveScheduleForDate($pegawai, $now, $pengaturan);
        $jadwalShiftAktif = $isCrossDayActive && $absensiHariIni?->shift !== null
            ? $shiftScheduleService->buildScheduleFromShift(
                $absensiHariIni->shift,
                $absensiHariIni->shift_date instanceof Carbon
                    ? $absensiHariIni->shift_date->copy()->timezone(self::TIMEZONE)
                    : $now->copy()->subDay(),
            )
            : $jadwalHariIni;

        return view('absensi.dashboard', compact(
            'userId',
            'pegawai',
            'today',
            'absensiHariIni',
            'riwayatTerbaru',
            'daftarLokasi',
            'pengaturan',
            'jadwalHariIni',
            'isCrossDayActive',
            'jadwalShiftAktif',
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
        $now = now(self::TIMEZONE);
        $user = $request->user();
        $isDinasLuarHariIni = Absensi::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $now->toDateString())
            ->where('status', 'Dinas Luar')
            ->exists();

        if (! $isDinasLuarHariIni) {
            $openCrossDay = app(ShiftScheduleService::class)->resolveOpenCrossDayAttendance($user, $now);
            $isDinasLuarHariIni = $openCrossDay?->status === 'Dinas Luar';
        }

        if ($isDinasLuarHariIni) {
            return response()->json([
                'valid' => true,
                'dinas_luar' => true,
                'lokasi_id' => $lokasi?->id,
                'lokasi' => $lokasiNama,
                'jarak' => $jarak,
                'radius' => null,
                'message' => 'Mode Dinas Luar aktif — koordinat lokasi pembuktian terverifikasi (bebas radius Puskesmas).',
            ]);
        }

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
    public function masuk(
        SubmitAbsensiRequest $request,
        AbsensiSecurityService $securityService,
        AbsensiSelfieService $selfieService,
    ): JsonResponse {
        $validated = $request->validated();
        $user = $request->user();
        $now = now(self::TIMEZONE);
        $today = $now->toDateString();

        $existing = Absensi::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        if ($existing !== null && $existing->jam_masuk !== null) {
            return response()->json([
                'message' => 'Anda sudah melakukan presensi masuk hari ini.',
            ], 422);
        }

        if ($existing !== null && in_array($existing->status, ['Izin', 'Sakit', 'Cuti'], true)) {
            return response()->json([
                'message' => "Anda tercatat {$existing->status} hari ini sehingga tidak dapat melakukan presensi masuk.",
            ], 422);
        }

        $pegawai = Pegawai::query()->where('user_id', $user->id)->first();
        $pengaturan = AbsensiPengaturan::current();
        $shiftScheduleService = app(ShiftScheduleService::class);

        $openCrossDay = $shiftScheduleService->resolveOpenCrossDayAttendance($user, $now);
        if ($openCrossDay !== null) {
            $openShiftDate = $openCrossDay->tanggal instanceof Carbon
                ? $openCrossDay->tanggal->toDateString()
                : ($openCrossDay->shift_date instanceof Carbon ? $openCrossDay->shift_date->toDateString() : $now->copy()->subDay()->toDateString());

            return response()->json([
                'message' => "Anda masih memiliki presensi shift lintas hari tanggal {$openShiftDate} yang belum presensi keluar. Silakan lakukan presensi keluar terlebih dahulu.",
            ], 422);
        }

        $effectiveShiftDateStr = $today;
        $jadwalHariIni = $shiftScheduleService->resolveScheduleForDate($pegawai, $now, $pengaturan);

        $todayShiftHasStarted = $jadwalHariIni['is_working_day']
            && $jadwalHariIni['shift_start_at'] instanceof Carbon
            && $now->greaterThanOrEqualTo($jadwalHariIni['shift_start_at']);

        if (! $todayShiftHasStarted) {
            $activeYesterdayShift = $shiftScheduleService->resolveActiveYesterdayCrossDayShiftForCheckIn($user, $pegawai, $now);
            if ($activeYesterdayShift !== null) {
                $effectiveShiftDateStr = $activeYesterdayShift['shift_date']->toDateString();
                $jadwalHariIni = $activeYesterdayShift['schedule'];
            }
        }

        if ($jadwalHariIni['shift_kode'] === 'OFF' && $jadwalHariIni['is_off']) {
            return response()->json([
                'message' => 'Jadwal Anda hari ini adalah OFF (Libur) sehingga tidak diwajibkan melakukan presensi.',
            ], 422);
        }

        if (! $jadwalHariIni['is_working_day'] && ($jadwalHariIni['blokir_presensi'] ?? false)) {
            return response()->json([
                'message' => "Presensi masuk tidak tersedia karena hari ini adalah {$jadwalHariIni['keterangan']}.",
            ], 422);
        }

        $check = $this->runSecurityChecks(
            request: $request,
            validated: $validated,
            user: $user,
            pegawai: $pegawai,
            pengaturan: $pengaturan,
            now: $now,
            tipe: 'masuk',
            securityService: $securityService,
            selfieService: $selfieService,
            bypassRadius: $existing?->status === 'Dinas Luar',
            bypassTimeWindow: $jadwalHariIni['shift_id'] !== null,
        );

        if ($check['error'] !== null) {
            return $check['error'];
        }

        $isTerlambat = $shiftScheduleService->isTerlambat($jadwalHariIni, $now->format('H:i:s'), $now);
        $resolved = $check['resolved'];

        $uploadedFotoPath = null;

        try {
            $absensi = DB::transaction(function () use ($user, $pegawai, $effectiveShiftDateStr, $now, $check, $resolved, $validated, $request, $jadwalHariIni, $selfieService, &$uploadedFotoPath): Absensi {
                $record = Absensi::query()
                    ->where('user_id', $user->id)
                    ->whereDate('tanggal', $effectiveShiftDateStr)
                    ->lockForUpdate()
                    ->first();

                $mergedAnomali = ($record?->is_anomali ?? false) || $check['is_anomali'];
                $mergedCatatan = $this->mergeAnomalyNote($record?->catatan_anomali, $check['catatan_anomali']);

                $preserveDinasLuar = $record?->status === 'Dinas Luar';
                $keteranganInput = $validated['keterangan'] ?? null;

                $payload = [
                    'pegawai_id' => $pegawai?->id,
                    'shift_id' => $jadwalHariIni['shift_id'],
                    'shift_date' => $effectiveShiftDateStr,
                    'lokasi_masuk_id' => $resolved['lokasi']?->id,
                    'jam_masuk' => $now->format('H:i:s'),
                    'checked_in_at' => $now->copy()->timezone(config('app.timezone')),
                    'latitude_masuk' => $check['latitude'],
                    'longitude_masuk' => $check['longitude'],
                    'akurasi_masuk' => $check['accuracy'],
                    'jarak_masuk_meter' => $resolved['jarak'],
                    'status' => $preserveDinasLuar ? 'Dinas Luar' : 'Hadir',
                    'keterangan' => filled($keteranganInput) ? $keteranganInput : $record?->keterangan,
                    'ip_masuk' => $request->ip(),
                    'user_agent_masuk' => $request->userAgent() ? substr((string) $request->userAgent(), 0, 255) : null,
                    'device_hash_masuk' => $check['device_hash'],
                    'is_anomali' => $mergedAnomali,
                    'catatan_anomali' => $mergedCatatan,
                ];

                if ($record !== null) {
                    $record->update($payload);
                    $absensi = $record;
                } else {
                    $absensi = Absensi::create(array_merge([
                        'user_id' => $user->id,
                        'tanggal' => $effectiveShiftDateStr,
                    ], $payload));
                }

                if ($check['decoded_selfie'] !== null) {
                    $uploadedFotoPath = $selfieService->storeDecodedSelfie(
                        $check['decoded_selfie'],
                        $absensi->id,
                        $absensi->tanggal ?? $effectiveShiftDateStr,
                        'masuk',
                    );
                    $absensi->update(['foto_masuk_path' => $uploadedFotoPath]);
                }

                return $absensi;
            });
        } catch (Throwable $exception) {
            if ($uploadedFotoPath !== null) {
                Storage::disk()->delete($uploadedFotoPath);
            }

            throw $exception;
        }

        if ($check['multi_account_other'] !== null) {
            $this->recordMultiAccountFlagAudit(
                securityService: $securityService,
                request: $request,
                user: $user,
                pegawai: $pegawai,
                absensi: $absensi,
                otherRecord: $check['multi_account_other'],
                deviceHash: $check['device_hash'],
                latitude: $check['latitude'],
                longitude: $check['longitude'],
                accuracy: $check['accuracy'],
                tipe: 'masuk',
            );
        }

        $absensi->loadMissing(['lokasiMasuk:id,nama_lokasi', 'lokasiKeluar:id,nama_lokasi']);
        $jamMasukFormatted = substr((string) $absensi->jam_masuk, 0, 5);
        $message = $absensi->status === 'Dinas Luar'
            ? "Presensi masuk pembuktian Dinas Luar berhasil dicatat pada pukul {$jamMasukFormatted} WIB."
            : ($isTerlambat
                ? "Presensi masuk berhasil dicatat pada pukul {$jamMasukFormatted} WIB (Terlambat)."
                : "Presensi masuk berhasil dicatat pada pukul {$jamMasukFormatted} WIB.");

        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Create,
            actor: $user,
            deskripsi: "Mencatat presensi masuk pada {$today} pukul {$jamMasukFormatted} WIB ({$absensi->status}).",
            subject: $absensi,
            subjectLabel: "Presensi Masuk {$today}",
            request: $request,
        );

        return response()->json([
            'message' => $message,
            'data' => [
                'id' => $absensi->id,
                'tanggal' => $effectiveShiftDateStr,
                'shift_date' => $effectiveShiftDateStr,
                'jam_masuk' => $jamMasukFormatted,
                'jam_keluar' => $absensi->jam_keluar ? substr((string) $absensi->jam_keluar, 0, 5) : null,
                'durasi' => $absensi->durasiKerja(),
                'status' => $absensi->status,
                'terlambat' => $isTerlambat,
                'is_anomali' => $absensi->is_anomali,
                'lokasi_masuk' => $absensi->lokasiMasuk?->nama_lokasi,
                'has_foto_masuk' => $absensi->foto_masuk_path !== null,
                'has_foto_keluar' => $absensi->foto_keluar_path !== null,
            ],
        ]);
    }

    /**
     * Record attendance check-out (Presensi Keluar) for today.
     */
    public function keluar(
        SubmitAbsensiKeluarRequest $request,
        AbsensiSecurityService $securityService,
        AbsensiSelfieService $selfieService,
    ): JsonResponse {
        $validated = $request->validated();
        $user = $request->user();
        $now = now(self::TIMEZONE);
        $today = $now->toDateString();

        $shiftScheduleService = app(ShiftScheduleService::class);
        $absensi = $shiftScheduleService->resolveOpenCrossDayAttendance($user, $now);
        $isCrossDayCheckout = $absensi !== null;

        if ($absensi === null) {
            $absensi = Absensi::query()
                ->with('shift')
                ->where('user_id', $user->id)
                ->whereDate('tanggal', $today)
                ->first();
        }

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

        $pegawai = Pegawai::query()->where('user_id', $user->id)->first();
        $pengaturan = AbsensiPengaturan::current();

        $check = $this->runSecurityChecks(
            request: $request,
            validated: $validated,
            user: $user,
            pegawai: $pegawai,
            pengaturan: $pengaturan,
            now: $now,
            tipe: 'keluar',
            securityService: $securityService,
            selfieService: $selfieService,
            bypassRadius: $absensi->status === 'Dinas Luar',
            bypassTimeWindow: $isCrossDayCheckout || $absensi->shift_id !== null,
        );

        if ($check['error'] !== null) {
            return $check['error'];
        }

        $resolved = $check['resolved'];

        $uploadedFotoPath = null;

        try {
            $updatedAbsensi = DB::transaction(function () use ($absensi, $isCrossDayCheckout, $now, $check, $resolved, $validated, $request, $selfieService, &$uploadedFotoPath): ?Absensi {
                $locked = Absensi::query()
                    ->where('id', $absensi->id)
                    ->lockForUpdate()
                    ->first();

                if ($locked === null || $locked->jam_keluar !== null) {
                    return null;
                }

                if ($check['decoded_selfie'] !== null) {
                    $uploadedFotoPath = $selfieService->storeDecodedSelfie(
                        $check['decoded_selfie'],
                        $locked->id,
                        $locked->tanggal,
                        'keluar',
                    );
                }

                $updatePayload = [
                    'lokasi_keluar_id' => $resolved['lokasi']?->id,
                    'jam_keluar' => $now->format('H:i:s'),
                    'checked_out_at' => $now->copy()->timezone(config('app.timezone')),
                    'latitude_keluar' => $check['latitude'],
                    'longitude_keluar' => $check['longitude'],
                    'akurasi_keluar' => $check['accuracy'],
                    'jarak_keluar_meter' => $resolved['jarak'],
                    'kegiatan_harian' => trim((string) $validated['kegiatan_harian']),
                    'foto_keluar_path' => $uploadedFotoPath,
                    'ip_keluar' => $request->ip(),
                    'user_agent_keluar' => $request->userAgent() ? substr((string) $request->userAgent(), 0, 255) : null,
                    'device_hash_keluar' => $check['device_hash'],
                    'is_anomali' => $locked->is_anomali || $check['is_anomali'],
                    'catatan_anomali' => $this->mergeAnomalyNote($locked->catatan_anomali, $check['catatan_anomali']),
                ];

                if ($isCrossDayCheckout && $absensi->shift !== null) {
                    $updatePayload['shift_id'] = $locked->shift_id ?? $absensi->shift->id;
                    if ($locked->tanggal instanceof Carbon) {
                        $updatePayload['shift_date'] = $locked->tanggal->toDateString();
                    }
                }

                $locked->update($updatePayload);

                return $locked;
            });
        } catch (Throwable $exception) {
            if ($uploadedFotoPath !== null) {
                Storage::disk()->delete($uploadedFotoPath);
            }

            throw $exception;
        }

        if ($updatedAbsensi === null) {
            return response()->json([
                'message' => 'Anda sudah melakukan presensi keluar hari ini.',
            ], 422);
        }

        if ($check['multi_account_other'] !== null) {
            $this->recordMultiAccountFlagAudit(
                securityService: $securityService,
                request: $request,
                user: $user,
                pegawai: $pegawai,
                absensi: $updatedAbsensi,
                otherRecord: $check['multi_account_other'],
                deviceHash: $check['device_hash'],
                latitude: $check['latitude'],
                longitude: $check['longitude'],
                accuracy: $check['accuracy'],
                tipe: 'keluar',
            );
        }

        $updatedAbsensi->loadMissing(['lokasiMasuk:id,nama_lokasi', 'lokasiKeluar:id,nama_lokasi', 'shift']);

        $effectiveShiftDate = $updatedAbsensi->shift_date instanceof Carbon
            ? $updatedAbsensi->shift_date->copy()->timezone(self::TIMEZONE)
            : ($updatedAbsensi->tanggal instanceof Carbon
                ? $updatedAbsensi->tanggal->copy()->timezone(self::TIMEZONE)
                : $now->copy());

        $jadwalShift = $updatedAbsensi->shift !== null
            ? $shiftScheduleService->buildScheduleFromShift($updatedAbsensi->shift, $effectiveShiftDate)
            : $shiftScheduleService->resolveScheduleForDate($pegawai, $effectiveShiftDate, $pengaturan);

        $isPulangCepat = $shiftScheduleService->isPulangCepat($jadwalShift, $updatedAbsensi, $now->format('H:i:s'));
        $shiftDateStr = $effectiveShiftDate->toDateString();

        $jamKeluarFormatted = substr((string) $updatedAbsensi->jam_keluar, 0, 5);
        $message = $isPulangCepat
            ? "Presensi keluar berhasil dicatat pada pukul {$jamKeluarFormatted} WIB (Pulang Cepat)."
            : "Presensi keluar berhasil dicatat pada pukul {$jamKeluarFormatted} WIB.";

        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Update,
            actor: $user,
            deskripsi: $isCrossDayCheckout
                ? "Mencatat presensi keluar lintas hari (shift {$shiftDateStr}) pada {$today} pukul {$jamKeluarFormatted} WIB."
                : "Mencatat presensi keluar pada {$today} pukul {$jamKeluarFormatted} WIB.",
            subject: $updatedAbsensi,
            subjectLabel: "Presensi Keluar {$shiftDateStr}",
            request: $request,
        );

        return response()->json([
            'message' => $message,
            'data' => [
                'id' => $updatedAbsensi->id,
                'tanggal' => $shiftDateStr,
                'shift_date' => $shiftDateStr,
                'jam_masuk' => substr((string) $updatedAbsensi->jam_masuk, 0, 5),
                'jam_keluar' => $jamKeluarFormatted,
                'durasi' => $updatedAbsensi->durasiKerja(),
                'status' => $updatedAbsensi->status,
                'is_anomali' => $updatedAbsensi->is_anomali,
                'kegiatan_harian' => $updatedAbsensi->kegiatan_harian,
                'lokasi_masuk' => $updatedAbsensi->lokasiMasuk?->nama_lokasi,
                'lokasi_keluar' => $updatedAbsensi->lokasiKeluar?->nama_lokasi,
                'has_foto_masuk' => $updatedAbsensi->foto_masuk_path !== null,
                'has_foto_keluar' => $updatedAbsensi->foto_keluar_path !== null,
            ],
        ]);
    }

    /**
     * Serve private check-in or check-out selfie photo to authorized users only.
     */
    public function foto(Request $request, Absensi $absensi, string $tipe): StreamedResponse
    {
        $user = $request->user()->loadMissing('role');
        $isAuthorized = $user->id === $absensi->user_id
            || $user->hasRole('admin', 'kapus', 'kepala_tu');

        abort_unless($isAuthorized, 403);

        $path = $tipe === 'keluar' ? $absensi->foto_keluar_path : $absensi->foto_masuk_path;

        if ($path === null || ! Storage::disk()->exists($path)) {
            abort(404);
        }

        return Storage::disk()->response($path);
    }

    /**
     * Display paginated attendance records list.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing('role');
        $canViewAll = $user->hasRole('admin', 'kapus', 'kepala_tu');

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
        $canViewAll = $user->hasRole('admin', 'kapus', 'kepala_tu');

        [$periodeStart, $bulanInput] = $this->resolvePeriodeStart($request);
        $pengaturan = AbsensiPengaturan::current();
        $periodeLabel = $periodeStart->locale('id')->translatedFormat('F Y');

        if (! $canViewAll) {
            $pegawai = Pegawai::query()
                ->with([
                    'jabatan:id,nama_jabatan',
                    'unit:id,nama_unit',
                ])
                ->where('user_id', $user->id)
                ->first();

            $personalRecap = $rekapService->buildPersonalDailyRecap($user, $pegawai, $periodeStart, $pengaturan);

            return view('absensi.rekap-harian', compact(
                'user',
                'pegawai',
                'bulanInput',
                'periodeLabel',
                'personalRecap',
                'pengaturan',
            ));
        }

        $data = $this->buildRekapPegawaiQuery($request, $user->id, $canViewAll)
            ->paginate(15)
            ->withQueryString();

        $matrix = $rekapService->buildMonthlyMatrix($data->getCollection(), $periodeStart, $pengaturan);
        $days = $matrix['days'];
        $matrixRows = $matrix['rows'];

        $units = Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);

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
     * Export monthly attendance recap as a color-formatted Excel (.xlsx) workbook.
     */
    public function exportRekap(Request $request, AbsensiRekapExcelService $excelService): Response
    {
        $user = $request->user()->loadMissing('role');
        $canViewAll = $user->hasRole('admin', 'kapus', 'kepala_tu');

        [$periodeStart, $bulanInput] = $this->resolvePeriodeStart($request);
        $pengaturan = AbsensiPengaturan::current();

        if (! $canViewAll) {
            $pegawai = Pegawai::query()
                ->with([
                    'jabatan:id,nama_jabatan',
                    'unit:id,nama_unit',
                ])
                ->where('user_id', $user->id)
                ->first();

            $xlsx = $excelService->generatePersonalDailyXlsx($user, $pegawai, $periodeStart, $pengaturan);

            app(ActivityAuditService::class)->record(
                modul: ModulAuditAktivitas::Absensi,
                aksi: AksiAuditAktivitas::Export,
                actor: $user,
                deskripsi: "Mengekspor rekap absensi pribadi periode {$bulanInput} (Excel .xlsx).",
                subjectLabel: "Rekap Absensi {$bulanInput}",
                request: $request,
            );

            return response($xlsx, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"rekap-absensi-kinerja-{$bulanInput}.xlsx\"",
            ]);
        }

        $pegawais = $this->buildRekapPegawaiQuery($request, $user->id, $canViewAll)->get();
        $xlsx = $excelService->generateMonthlyMatrixXlsx($pegawais, $periodeStart, $pengaturan);

        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Export,
            actor: $user,
            deskripsi: "Mengekspor rekap absensi seluruh pegawai periode {$bulanInput} (Excel .xlsx).",
            subjectLabel: "Rekap Absensi {$bulanInput}",
            request: $request,
        );

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"rekap-absensi-{$bulanInput}.xlsx\"",
        ]);
    }

    /**
     * Display attendance working hours and shift team assignment page.
     */
    public function pengaturan(Request $request): View
    {
        $user = $request->user()->loadMissing('role');
        abort_unless($user->hasRole('admin', 'kapus', 'kepala_tu'), 403);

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
        $masterShifts = Shift::query()
            ->get()
            ->sortBy(fn (Shift $shift): int => match ($shift->kode) {
                'PAGI' => 1,
                'MALAM' => 2,
                '24JAM' => 3,
                'OFF' => 4,
                default => 99,
            })
            ->values();
        $satpamCount = Pegawai::query()->where('shift_tim', 'SATPAM')->count();

        return view('absensi.pengaturan', compact('pengaturan', 'pegawais', 'units', 'masterShifts', 'satpamCount'));
    }

    /**
     * Update global attendance working hours and security configuration.
     */
    public function updatePengaturan(UpdateAbsensiPengaturanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $pengaturan = AbsensiPengaturan::current();

        $before = [
            'jam_masuk' => $pengaturan->jam_masuk,
            'jam_pulang_senin_kamis' => $pengaturan->jam_pulang_senin_kamis,
            'toleransi_terlambat_menit' => (int) $pengaturan->toleransi_terlambat_menit,
            'wajib_selfie' => (bool) $pengaturan->wajib_selfie,
            'blokir_multi_akun_perangkat' => (bool) $pengaturan->blokir_multi_akun_perangkat,
            'wajib_wifi_kantor' => (bool) $pengaturan->wajib_wifi_kantor,
        ];

        $pengaturan->update([
            'jam_masuk' => $validated['jam_masuk'].':00',
            'jam_pulang_senin_kamis' => $validated['jam_pulang_senin_kamis'].':00',
            'jam_pulang_jumat_sabtu_masuk' => $validated['jam_pulang_jumat_sabtu_masuk'].':00',
            'jam_pulang_jumat_sabtu_libur' => $validated['jam_pulang_jumat_sabtu_libur'].':00',
            'jam_pulang_sabtu' => $validated['jam_pulang_sabtu'].':00',
            'jam_masuk_kader_pustu' => filled($validated['jam_masuk_kader_pustu'] ?? null)
                ? $validated['jam_masuk_kader_pustu'].':00'
                : ($pengaturan->jam_masuk_kader_pustu ?? '07:30:00'),
            'jam_pulang_kader_pustu' => filled($validated['jam_pulang_kader_pustu'] ?? null)
                ? $validated['jam_pulang_kader_pustu'].':00'
                : ($pengaturan->jam_pulang_kader_pustu ?? '12:00:00'),
            'toleransi_terlambat_menit' => (int) $validated['toleransi_terlambat_menit'],
            'batas_awal_masuk' => filled($validated['batas_awal_masuk'] ?? null)
                ? $validated['batas_awal_masuk'].':00'
                : null,
            'batas_akhir_pulang' => filled($validated['batas_akhir_pulang'] ?? null)
                ? $validated['batas_akhir_pulang'].':00'
                : null,
            'wajib_selfie' => $request->boolean('wajib_selfie'),
            'maks_akurasi_gps_meter' => filled($validated['maks_akurasi_gps_meter'] ?? null)
                ? (int) $validated['maks_akurasi_gps_meter']
                : null,
            'blokir_multi_akun_perangkat' => $request->boolean('blokir_multi_akun_perangkat'),
            'wajib_wifi_kantor' => $request->boolean('wajib_wifi_kantor'),
            'daftar_ip_kantor' => filled($validated['daftar_ip_kantor'] ?? null)
                ? trim((string) $validated['daftar_ip_kantor'])
                : null,
        ]);

        $after = [
            'jam_masuk' => $pengaturan->jam_masuk,
            'jam_pulang_senin_kamis' => $pengaturan->jam_pulang_senin_kamis,
            'toleransi_terlambat_menit' => (int) $pengaturan->toleransi_terlambat_menit,
            'wajib_selfie' => (bool) $pengaturan->wajib_selfie,
            'blokir_multi_akun_perangkat' => (bool) $pengaturan->blokir_multi_akun_perangkat,
            'wajib_wifi_kantor' => (bool) $pengaturan->wajib_wifi_kantor,
        ];

        $auditService = app(ActivityAuditService::class);
        $auditService->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Update,
            actor: $request->user(),
            deskripsi: 'Memperbarui pengaturan jam kerja dan keamanan absensi.',
            subject: $pengaturan,
            subjectLabel: 'Pengaturan Absensi',
            changes: $auditService->buildDiff($before, $after, [
                'jam_masuk' => 'Jam Masuk',
                'jam_pulang_senin_kamis' => 'Jam Pulang Senin–Kamis',
                'toleransi_terlambat_menit' => 'Toleransi Terlambat (Menit)',
                'wajib_selfie' => 'Wajib Selfie',
                'blokir_multi_akun_perangkat' => 'Blokir Multi Akun Perangkat',
                'wajib_wifi_kantor' => 'Wajib WiFi Kantor',
            ]),
            request: $request,
        );

        return back()->with('success', 'Pengaturan jam kerja dan keamanan absensi berhasil disimpan.');
    }

    /**
     * Bulk update Tim A / Tim B shift assignments for employees.
     */
    public function updateShiftPegawai(UpdateShiftPegawaiRequest $request): RedirectResponse
    {
        $shifts = $request->validated('shifts');
        $pegawaiIds = array_keys($shifts);
        $beforeMap = Pegawai::query()
            ->whereIn('id', $pegawaiIds)
            ->get(['id', 'nama', 'shift_tim'])
            ->keyBy('id');

        DB::transaction(function () use ($shifts): void {
            foreach ($shifts as $pegawaiId => $shiftTim) {
                $normalized = filled($shiftTim) ? (string) $shiftTim : null;

                Pegawai::query()
                    ->where('id', $pegawaiId)
                    ->update(['shift_tim' => $normalized]);
            }
        });

        $changes = [];
        foreach ($shifts as $pegawaiId => $shiftTim) {
            $peg = $beforeMap->get($pegawaiId);
            $normalized = filled($shiftTim) ? (string) $shiftTim : null;
            if ($peg !== null && $peg->shift_tim !== $normalized) {
                $changes[] = [
                    'field' => "shift.{$pegawaiId}",
                    'label' => "{$peg->nama} · Shift",
                    'before' => $peg->shift_tim,
                    'after' => $normalized,
                ];
            }
        }

        if ($changes !== []) {
            app(ActivityAuditService::class)->record(
                modul: ModulAuditAktivitas::Absensi,
                aksi: AksiAuditAktivitas::Update,
                actor: $request->user(),
                deskripsi: 'Memperbarui pembagian shift untuk '.count($changes).' pegawai.',
                subjectLabel: 'Pembagian Shift Pegawai',
                changes: $changes,
                request: $request,
            );
        }

        return back()->with('success', 'Pembagian shift pegawai berhasil diperbarui.');
    }

    /**
     * Execute the full security validation pipeline for check-in or check-out.
     *
     * @param  array<string, mixed>  $validated
     * @return array{
     *     error: ?JsonResponse,
     *     latitude: float,
     *     longitude: float,
     *     accuracy: ?float,
     *     resolved: array{lokasi: ?Lokasi, jarak: ?int, valid: bool},
     *     device_hash: string,
     *     foto_path: ?string,
     *     is_anomali: bool,
     *     catatan_anomali: ?string,
     *     multi_account_other: ?Absensi
     * }
     */
    private function runSecurityChecks(
        SubmitAbsensiRequest $request,
        array $validated,
        User $user,
        ?Pegawai $pegawai,
        AbsensiPengaturan $pengaturan,
        Carbon $now,
        string $tipe,
        AbsensiSecurityService $securityService,
        AbsensiSelfieService $selfieService,
        bool $bypassRadius = false,
        bool $bypassTimeWindow = false,
    ): array {
        $today = $now->toDateString();
        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $accuracy = isset($validated['accuracy']) ? (float) $validated['accuracy'] : null;
        $deviceHash = $securityService->resolveDeviceHash($request, $validated['device_id'] ?? null);

        $emptyFailure = static fn (string $message): array => [
            'error' => response()->json(['message' => $message], 422),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'accuracy' => $accuracy,
            'resolved' => ['lokasi' => null, 'jarak' => null, 'valid' => false],
            'device_hash' => $deviceHash,
            'decoded_selfie' => null,
            'is_anomali' => false,
            'catatan_anomali' => null,
            'multi_account_other' => null,
        ];

        // 1. Time window checks (regular office schedule only; shift-based/cross-day schedules use shift rules & cutoff)
        if (! $bypassTimeWindow && $tipe === 'masuk' && $pengaturan->batas_awal_masuk !== null && $now->format('H:i:s') < $pengaturan->batas_awal_masuk) {
            $batasAwal = substr((string) $pengaturan->batas_awal_masuk, 0, 5);
            $msg = "Presensi masuk baru dapat dilakukan mulai pukul {$batasAwal} WIB.";
            $securityService->recordAudit(
                tipeEvent: TipeEventAudit::GagalBatasWaktu,
                tingkat: TingkatAnomali::Peringatan,
                deskripsi: $msg,
                userId: $user->id,
                pegawaiId: $pegawai?->id,
                actorUserId: $user->id,
                request: $request,
                deviceHash: $deviceHash,
                latitude: $latitude,
                longitude: $longitude,
                akurasiGps: $accuracy,
                metadata: ['tipe' => $tipe, 'waktu' => $now->format('H:i:s'), 'batas_awal_masuk' => $pengaturan->batas_awal_masuk],
            );

            return $emptyFailure($msg);
        }

        if (! $bypassTimeWindow && $tipe === 'keluar' && $pengaturan->batas_akhir_pulang !== null && $now->format('H:i:s') > $pengaturan->batas_akhir_pulang) {
            $batasAkhir = substr((string) $pengaturan->batas_akhir_pulang, 0, 5);
            $msg = "Batas akhir presensi keluar pukul {$batasAkhir} WIB telah terlewati.";
            $securityService->recordAudit(
                tipeEvent: TipeEventAudit::GagalBatasWaktu,
                tingkat: TingkatAnomali::Peringatan,
                deskripsi: $msg,
                userId: $user->id,
                pegawaiId: $pegawai?->id,
                actorUserId: $user->id,
                request: $request,
                deviceHash: $deviceHash,
                latitude: $latitude,
                longitude: $longitude,
                akurasiGps: $accuracy,
                metadata: ['tipe' => $tipe, 'waktu' => $now->format('H:i:s'), 'batas_akhir_pulang' => $pengaturan->batas_akhir_pulang],
            );

            return $emptyFailure($msg);
        }

        // 2. GPS radius & accuracy
        $resolved = $this->resolveNearestLokasi($latitude, $longitude);
        if (! $bypassRadius && ! $resolved['valid'] && $resolved['lokasi']?->radius_meter !== null) {
            $msg = "Lokasi di luar radius {$resolved['lokasi']->radius_meter} meter dari {$resolved['lokasi']->nama_lokasi}.";
            $securityService->recordAudit(
                tipeEvent: TipeEventAudit::GagalRadius,
                tingkat: TingkatAnomali::Peringatan,
                deskripsi: $msg,
                userId: $user->id,
                pegawaiId: $pegawai?->id,
                actorUserId: $user->id,
                request: $request,
                deviceHash: $deviceHash,
                latitude: $latitude,
                longitude: $longitude,
                akurasiGps: $accuracy,
                metadata: ['tipe' => $tipe, 'jarak_meter' => $resolved['jarak'], 'lokasi' => $resolved['lokasi']->nama_lokasi],
            );

            return $emptyFailure($msg);
        }

        $accuracyCheck = $securityService->validateGpsAccuracy($accuracy, $pengaturan);
        if (! $accuracyCheck['valid']) {
            $msg = $accuracyCheck['message'] ?? 'Akurasi GPS tidak memenuhi syarat keamanan.';
            $securityService->recordAudit(
                tipeEvent: TipeEventAudit::GagalAkurasiGps,
                tingkat: TingkatAnomali::Peringatan,
                deskripsi: $msg,
                userId: $user->id,
                pegawaiId: $pegawai?->id,
                actorUserId: $user->id,
                request: $request,
                deviceHash: $deviceHash,
                latitude: $latitude,
                longitude: $longitude,
                akurasiGps: $accuracy,
                metadata: ['tipe' => $tipe, 'maks_akurasi_gps_meter' => $pengaturan->maks_akurasi_gps_meter],
            );

            return $emptyFailure($msg);
        }

        // 3. Office WiFi / IP check
        $clientIp = (string) $request->ip();
        if (! $securityService->validateOfficeIp($clientIp, $pengaturan)) {
            $msg = 'Presensi hanya diperbolehkan melalui jaringan WiFi / IP kantor Puskesmas.';
            $securityService->recordAudit(
                tipeEvent: TipeEventAudit::GagalIpKantor,
                tingkat: TingkatAnomali::Peringatan,
                deskripsi: "{$msg} (IP: {$clientIp})",
                userId: $user->id,
                pegawaiId: $pegawai?->id,
                actorUserId: $user->id,
                request: $request,
                deviceHash: $deviceHash,
                latitude: $latitude,
                longitude: $longitude,
                akurasiGps: $accuracy,
                metadata: ['tipe' => $tipe, 'ip' => $clientIp],
            );

            return $emptyFailure($msg);
        }

        // 4. Multi-account device detection
        $otherRecord = $securityService->detectMultiAccountDevice($deviceHash, $user->id, $today);
        $isAnomali = false;
        $catatanAnomali = null;

        if ($otherRecord !== null) {
            $otherName = $otherRecord->pegawai?->nama ?? $otherRecord->user?->name ?? 'pegawai lain';

            if ($pengaturan->blokir_multi_akun_perangkat) {
                $msg = "Perangkat ini sudah digunakan oleh {$otherName} pada hari yang sama. Presensi diblokir oleh kebijakan keamanan.";
                $securityService->recordAudit(
                    tipeEvent: TipeEventAudit::MultiAkunPerangkat,
                    tingkat: TingkatAnomali::Kritis,
                    deskripsi: $msg,
                    userId: $user->id,
                    pegawaiId: $pegawai?->id,
                    actorUserId: $user->id,
                    request: $request,
                    deviceHash: $deviceHash,
                    latitude: $latitude,
                    longitude: $longitude,
                    akurasiGps: $accuracy,
                    metadata: ['tipe' => $tipe, 'diblokir' => true, 'akun_lain_user_id' => $otherRecord->user_id],
                );

                return $emptyFailure($msg);
            }

            $isAnomali = true;
            $catatanAnomali = "Perangkat yang sama digunakan oleh {$otherName} pada hari yang sama ({$tipe}).";
        }

        // 5. Selfie verification (decoding before storing under foto_selfie/<Y>/<m>/<d>/<id_absensi>/{masuk|keluar})
        $uploadedSelfie = $request->file('foto_selfie');
        $fotoBase64 = $uploadedSelfie === null ? ($validated['foto_selfie'] ?? null) : null;
        $decodedSelfie = null;

        if ($pengaturan->wajib_selfie && $uploadedSelfie === null && ! filled($fotoBase64)) {
            $msg = 'Foto selfie langsung wajib diambil sebelum melakukan presensi.';
            $securityService->recordAudit(
                tipeEvent: TipeEventAudit::GagalSelfie,
                tingkat: TingkatAnomali::Peringatan,
                deskripsi: $msg,
                userId: $user->id,
                pegawaiId: $pegawai?->id,
                actorUserId: $user->id,
                request: $request,
                deviceHash: $deviceHash,
                latitude: $latitude,
                longitude: $longitude,
                akurasiGps: $accuracy,
                metadata: ['tipe' => $tipe, 'alasan' => 'kosong'],
            );

            return $emptyFailure($msg);
        }

        if ($uploadedSelfie !== null || filled($fotoBase64)) {
            try {
                $decodedSelfie = $uploadedSelfie !== null
                    ? $selfieService->decodeUploadedSelfie($uploadedSelfie)
                    : $selfieService->decodeBase64Selfie((string) $fotoBase64);
            } catch (InvalidArgumentException $exception) {
                $msg = $exception->getMessage();
                $securityService->recordAudit(
                    tipeEvent: TipeEventAudit::GagalSelfie,
                    tingkat: TingkatAnomali::Peringatan,
                    deskripsi: $msg,
                    userId: $user->id,
                    pegawaiId: $pegawai?->id,
                    actorUserId: $user->id,
                    request: $request,
                    deviceHash: $deviceHash,
                    latitude: $latitude,
                    longitude: $longitude,
                    akurasiGps: $accuracy,
                    metadata: ['tipe' => $tipe, 'alasan' => 'format_tidak_valid'],
                );

                return $emptyFailure($msg);
            }
        }

        return [
            'error' => null,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'accuracy' => $accuracy,
            'resolved' => $resolved,
            'device_hash' => $deviceHash,
            'decoded_selfie' => $decodedSelfie,
            'is_anomali' => $isAnomali,
            'catatan_anomali' => $catatanAnomali,
            'multi_account_other' => $otherRecord,
        ];
    }

    private function recordMultiAccountFlagAudit(
        AbsensiSecurityService $securityService,
        SubmitAbsensiRequest $request,
        User $user,
        ?Pegawai $pegawai,
        Absensi $absensi,
        Absensi $otherRecord,
        string $deviceHash,
        float $latitude,
        float $longitude,
        ?float $accuracy,
        string $tipe,
    ): void {
        $otherName = $otherRecord->pegawai?->nama ?? $otherRecord->user?->name ?? 'pegawai lain';

        $securityService->recordAudit(
            tipeEvent: TipeEventAudit::MultiAkunPerangkat,
            tingkat: TingkatAnomali::Peringatan,
            deskripsi: "Terdeteksi penggunaan 1 perangkat bersama {$otherName} saat presensi {$tipe}.",
            userId: $user->id,
            pegawaiId: $pegawai?->id,
            absensiId: $absensi->id,
            actorUserId: $user->id,
            request: $request,
            deviceHash: $deviceHash,
            latitude: $latitude,
            longitude: $longitude,
            akurasiGps: $accuracy,
            metadata: ['tipe' => $tipe, 'diblokir' => false, 'akun_lain_user_id' => $otherRecord->user_id],
        );
    }

    private function mergeAnomalyNote(?string $existing, ?string $new): ?string
    {
        if (! filled($new)) {
            return $existing;
        }

        if (! filled($existing)) {
            return $new;
        }

        return "{$existing} | {$new}";
    }

    /**
     * @return array{0: Carbon, 1: string}
     */
    private function resolvePeriodeStart(Request $request): array
    {
        $bulanInput = (string) $request->string('bulan', now(self::TIMEZONE)->format('Y-m'));

        try {
            $periodeStart = Carbon::createFromFormat('Y-m', $bulanInput, self::TIMEZONE)->startOfMonth();
        } catch (Throwable) {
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
