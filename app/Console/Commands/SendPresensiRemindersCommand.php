<?php

namespace App\Console\Commands;

use App\Models\AbsensiPengaturan;
use App\Models\User;
use App\Notifications\PengingatPresensiNotification;
use App\Services\Absensi\ShiftScheduleService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;

class SendPresensiRemindersCommand extends Command
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'absensi:send-reminders
        {tipe=presensi_masuk : Tipe pengingat (presensi_masuk atau presensi_keluar)}
        {--pulang-before= : Hanya kirim ke pegawai dengan jam pulang <= HH:MM (khusus presensi_keluar)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim notifikasi push FCM pengingat presensi masuk/keluar sesuai jadwal kerja WIB';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $tipe = (string) $this->argument('tipe');

        if (! in_array($tipe, ['presensi_masuk', 'presensi_keluar'], true)) {
            $this->error("Tipe pengingat '{$tipe}' tidak valid. Gunakan 'presensi_masuk' atau 'presensi_keluar'.");

            return self::FAILURE;
        }

        $pulangBefore = $this->option('pulang-before');
        $pulangBeforeNormalized = is_string($pulangBefore) && preg_match('/^\d{2}:\d{2}$/', $pulangBefore)
            ? "{$pulangBefore}:00"
            : null;

        $now = now(self::TIMEZONE);
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();
        $pengaturan = AbsensiPengaturan::current();
        $shiftScheduleService = app(ShiftScheduleService::class);

        $sentCount = 0;

        $query = User::query()
            ->with([
                'pegawai:id,user_id,shift_tim',
                'absensi' => fn ($q) => $q->where(function ($dateQuery) use ($today, $yesterday): void {
                    $dateQuery->whereDate('tanggal', $today)
                        ->orWhereDate('shift_date', $yesterday)
                        ->orWhereDate('tanggal', $yesterday);
                })->select(['id', 'user_id', 'pegawai_id', 'shift_id', 'tanggal', 'shift_date', 'jam_masuk', 'jam_keluar', 'status']),
            ])
            ->whereHas('fcmTokens');

        if ($tipe === 'presensi_masuk') {
            $query->whereDoesntHave('absensi', function ($q) use ($today): void {
                $q->whereDate('tanggal', $today)
                    ->where(function ($sub): void {
                        $sub->whereNotNull('jam_masuk')
                            ->orWhereIn('status', ['Izin', 'Sakit', 'Cuti']);
                    });
            });
        } else {
            $query->whereHas('absensi', function ($q) use ($today, $yesterday): void {
                $q->where(function ($dateQuery) use ($today, $yesterday): void {
                    $dateQuery->whereDate('tanggal', $today)
                        ->orWhereDate('shift_date', $yesterday)
                        ->orWhereDate('tanggal', $yesterday);
                })
                    ->whereNotNull('jam_masuk')
                    ->whereNull('jam_keluar');
            });
        }

        $query->chunkById(100, function (Collection $users) use ($now, $pengaturan, $shiftScheduleService, $tipe, $pulangBeforeNormalized, &$sentCount): void {
            $eligible = $users->filter(function (User $user) use ($now, $pengaturan, $shiftScheduleService, $tipe, $pulangBeforeNormalized): bool {
                if ($tipe === 'presensi_keluar') {
                    $openCrossDay = $shiftScheduleService->resolveOpenCrossDayAttendance($user, $now);

                    if ($openCrossDay !== null && $openCrossDay->shift !== null) {
                        $crossDaySchedule = $shiftScheduleService->buildScheduleFromShift(
                            $openCrossDay->shift,
                            $now->copy()->subDay(),
                        );

                        if ($pulangBeforeNormalized !== null) {
                            return $crossDaySchedule['jam_pulang'] !== null
                                && $crossDaySchedule['jam_pulang'] <= $pulangBeforeNormalized;
                        }

                        return true;
                    }

                    $hasOpenToday = $user->absensi->contains(fn ($record): bool => $record->tanggal?->toDateString() === $now->toDateString()
                        && $record->jam_masuk !== null
                        && $record->jam_keluar === null);

                    if (! $hasOpenToday) {
                        return false;
                    }
                }

                $schedule = $shiftScheduleService->resolveScheduleForDate($user->pegawai, $now, $pengaturan);

                if (! $schedule['is_working_day']) {
                    return false;
                }

                if ($tipe === 'presensi_keluar' && $pulangBeforeNormalized !== null) {
                    return $schedule['jam_pulang'] !== null && $schedule['jam_pulang'] <= $pulangBeforeNormalized;
                }

                return true;
            });

            if ($eligible->isEmpty()) {
                return;
            }

            Notification::send($eligible, new PengingatPresensiNotification($tipe));
            $sentCount += $eligible->count();
        });

        $this->info("Pengingat '{$tipe}' berhasil dikirim ke {$sentCount} pengguna.");

        return self::SUCCESS;
    }
}
