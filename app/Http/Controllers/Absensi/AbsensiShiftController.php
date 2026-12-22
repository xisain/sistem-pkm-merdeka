<?php

namespace App\Http\Controllers\Absensi;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\GenerateShiftRotationRequest;
use App\Http\Requests\Absensi\UpdateMasterShiftRequest;
use App\Http\Requests\Absensi\UpdateShiftSchedulesRequest;
use App\Models\Master\Pegawai;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Services\Audit\ActivityAuditService;
use Carbon\CarbonPeriod;
use Database\Seeders\ShiftSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AbsensiShiftController extends Controller
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * Display master shift configuration and monthly schedule matrix for Satpam.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing('role');
        abort_unless($user->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        if (Shift::query()->doesntExist()) {
            app(ShiftSeeder::class)->run();
        }

        $bulanInput = (string) $request->string('bulan');
        if (! preg_match('/^\d{4}-\d{2}$/', $bulanInput)) {
            $bulanInput = now(self::TIMEZONE)->format('Y-m');
        }

        $periodeStart = Carbon::createFromFormat('Y-m-d', "{$bulanInput}-01", self::TIMEZONE)->startOfMonth();
        $periodeEnd = $periodeStart->copy()->endOfMonth();
        $periodeLabel = $periodeStart->locale('id')->translatedFormat('F Y');

        $shifts = Shift::query()
            ->get()
            ->sortBy(fn (Shift $shift): int => match ($shift->kode) {
                'PAGI' => 1,
                'MALAM' => 2,
                '24JAM' => 3,
                'OFF' => 4,
                default => 99,
            })
            ->values();

        $satpamPegawais = Pegawai::query()
            ->with(['jabatan:id,nama_jabatan', 'unit:id,nama_unit'])
            ->where('shift_tim', 'SATPAM')
            ->orderBy('nama')
            ->get();

        $dayShortMap = [
            0 => 'Min',
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
        ];

        $days = [];
        for ($day = 1; $day <= $periodeStart->daysInMonth; $day++) {
            $date = $periodeStart->copy()->day($day);
            $days[] = [
                'day' => $day,
                'day_padded' => str_pad((string) $day, 2, '0', STR_PAD_LEFT),
                'date' => $date->toDateString(),
                'day_short' => $dayShortMap[$date->dayOfWeek],
                'is_sunday' => $date->isSunday(),
                'is_saturday' => $date->isSaturday(),
            ];
        }

        /** @var array<string, array<string, string>> $scheduleMap */
        $scheduleMap = [];

        if ($satpamPegawais->isNotEmpty()) {
            $existingSchedules = ShiftSchedule::query()
                ->whereIn('pegawai_id', $satpamPegawais->pluck('id'))
                ->whereBetween('shift_date', [$periodeStart->toDateString(), $periodeEnd->toDateString()])
                ->get(['pegawai_id', 'shift_id', 'shift_date']);

            foreach ($existingSchedules as $schedule) {
                $dateKey = $schedule->shift_date->toDateString();
                $scheduleMap[$schedule->pegawai_id][$dateKey] = $schedule->shift_id;
            }
        }

        return view('absensi.shift-satpam', compact(
            'shifts',
            'satpamPegawais',
            'days',
            'scheduleMap',
            'bulanInput',
            'periodeLabel',
        ));
    }

    /**
     * Update master shift definitions (working hours, tolerance, cross-day cutoff).
     */
    public function updateMasterShifts(UpdateMasterShiftRequest $request): RedirectResponse
    {
        $payload = $request->validated('shifts');
        $shiftIds = array_keys($payload);
        $existingShifts = Shift::query()->whereIn('id', $shiftIds)->get()->keyBy('id');

        $changes = [];

        DB::transaction(function () use ($payload, $existingShifts, &$changes): void {
            foreach ($payload as $shiftId => $data) {
                /** @var ?Shift $shift */
                $shift = $existingShifts->get($shiftId);
                if ($shift === null) {
                    continue;
                }

                $updateData = [
                    'nama' => trim((string) $data['nama']),
                ];

                if (! $shift->is_off) {
                    $jamMulai = filled($data['jam_mulai'] ?? null) ? $data['jam_mulai'].':00' : (string) $shift->jam_mulai;
                    $jamSelesai = filled($data['jam_selesai'] ?? null) ? $data['jam_selesai'].':00' : (string) $shift->jam_selesai;
                    $isCrossDay = $jamSelesai <= $jamMulai;

                    $updateData['jam_mulai'] = $jamMulai;
                    $updateData['jam_selesai'] = $jamSelesai;
                    $updateData['is_cross_day'] = $isCrossDay;
                    $updateData['durasi_jam'] = (int) $data['durasi_jam'];
                    $updateData['toleransi_terlambat_menit'] = (int) $data['toleransi_terlambat_menit'];
                    $updateData['batas_cutoff_pulang'] = $isCrossDay
                        ? (filled($data['batas_cutoff_pulang'] ?? null)
                            ? $data['batas_cutoff_pulang'].':00'
                            : ($shift->batas_cutoff_pulang ?? '12:00:00'))
                        : null;
                }

                $beforeSummary = "{$shift->jam_mulai}-{$shift->jam_selesai} (tol {$shift->toleransi_terlambat_menit}m)";
                $shift->update($updateData);
                $afterSummary = "{$shift->jam_mulai}-{$shift->jam_selesai} (tol {$shift->toleransi_terlambat_menit}m)";

                if ($beforeSummary !== $afterSummary) {
                    $changes[] = [
                        'field' => "shift.{$shift->kode}",
                        'label' => "Master Shift {$shift->kode}",
                        'before' => $beforeSummary,
                        'after' => $afterSummary,
                    ];
                }
            }
        });

        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Update,
            actor: $request->user(),
            deskripsi: 'Memperbarui konfigurasi master shift Satpam.',
            subjectLabel: 'Master Shift Satpam',
            changes: $changes,
            request: $request,
        );

        return back()->with('success', 'Konfigurasi master shift Satpam berhasil disimpan.');
    }

    /**
     * Save manual monthly schedule assignments for Satpam personnel.
     */
    public function updateSchedules(UpdateShiftSchedulesRequest $request): RedirectResponse
    {
        $bulan = (string) $request->validated('bulan');
        $schedules = $request->validated('schedules');

        $periodeStart = Carbon::createFromFormat('Y-m-d', "{$bulan}-01", self::TIMEZONE)->startOfMonth();
        $periodeEnd = $periodeStart->copy()->endOfMonth();

        $updatedCount = 0;

        DB::transaction(function () use ($schedules, $periodeStart, $periodeEnd, &$updatedCount): void {
            foreach ($schedules as $pegawaiId => $dates) {
                $pegawaiExists = Pegawai::query()->where('id', $pegawaiId)->exists();
                if (! $pegawaiExists) {
                    continue;
                }

                foreach ($dates as $dateStr => $shiftId) {
                    if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $dateStr)) {
                        continue;
                    }

                    if ($dateStr < $periodeStart->toDateString() || $dateStr > $periodeEnd->toDateString()) {
                        continue;
                    }

                    $existing = ShiftSchedule::query()
                        ->where('pegawai_id', $pegawaiId)
                        ->whereDate('shift_date', $dateStr)
                        ->first();

                    if (! filled($shiftId)) {
                        if ($existing !== null) {
                            $existing->delete();
                            $updatedCount++;
                        }

                        continue;
                    }

                    if ($existing !== null) {
                        if ($existing->shift_id !== $shiftId) {
                            $existing->update(['shift_id' => $shiftId]);
                            $updatedCount++;
                        }
                    } else {
                        ShiftSchedule::query()->create([
                            'pegawai_id' => $pegawaiId,
                            'shift_date' => $dateStr,
                            'shift_id' => $shiftId,
                        ]);
                        $updatedCount++;
                    }
                }
            }
        });

        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Update,
            actor: $request->user(),
            deskripsi: "Memperbarui jadwal shift bulanan Satpam periode {$bulan} ({$updatedCount} perubahan).",
            subjectLabel: "Jadwal Shift Satpam {$bulan}",
            request: $request,
        );

        return back()->with('success', "Jadwal shift bulanan periode {$bulan} berhasil disimpan.");
    }

    /**
     * Auto-generate the 4-day Satpam rotation (OFF -> PAGI -> 24JAM -> MALAM) for an entire month.
     */
    public function generateRotation(GenerateShiftRotationRequest $request): RedirectResponse
    {
        $bulan = (string) $request->validated('bulan');
        $pegawai = Pegawai::query()->findOrFail($request->validated('pegawai_id'));
        $startingKode = (string) $request->validated('starting_kode');

        $baseCycle = ['OFF', 'PAGI', '24JAM', 'MALAM'];
        $startIndex = array_search($startingKode, $baseCycle, true);
        $cycleLength = count($baseCycle);

        $shiftsByKode = Shift::query()->pluck('id', 'kode');
        $periodeStart = Carbon::createFromFormat('Y-m-d', "{$bulan}-01", self::TIMEZONE)->startOfMonth();
        $periodeEnd = $periodeStart->copy()->endOfMonth();
        $period = CarbonPeriod::create($periodeStart, $periodeEnd);

        DB::transaction(function () use ($period, $baseCycle, $startIndex, $cycleLength, $shiftsByKode, $pegawai): void {
            foreach ($period as $offset => $date) {
                $kode = $baseCycle[($startIndex + $offset) % $cycleLength];
                $shiftId = $shiftsByKode->get($kode);

                if ($shiftId === null) {
                    continue;
                }

                $dateStr = $date->toDateString();
                $existing = ShiftSchedule::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->whereDate('shift_date', $dateStr)
                    ->first();

                if ($existing !== null) {
                    $existing->update(['shift_id' => $shiftId]);
                } else {
                    ShiftSchedule::query()->create([
                        'pegawai_id' => $pegawai->id,
                        'shift_date' => $dateStr,
                        'shift_id' => $shiftId,
                    ]);
                }
            }
        });

        app(ActivityAuditService::class)->record(
            modul: ModulAuditAktivitas::Absensi,
            aksi: AksiAuditAktivitas::Update,
            actor: $request->user(),
            deskripsi: "Menerapkan rotasi shift otomatis ({$startingKode}) untuk {$pegawai->nama} periode {$bulan}.",
            subject: $pegawai,
            subjectLabel: "Rotasi Shift {$pegawai->nama}",
            request: $request,
        );

        return back()->with('success', "Rotasi 1 bulan ({$bulan}) mulai dari {$startingKode} berhasil diterapkan untuk {$pegawai->nama}.");
    }
}
