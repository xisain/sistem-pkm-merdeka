<?php

namespace App\Notifications;

use App\Enums\Absensi\StatusPengajuanAbsensi;
use App\Models\AbsensiPengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;

class StatusPengajuanNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const string ANDROID_CHANNEL_ID = 'presensi_reminder_channel';

    public function __construct(
        public readonly AbsensiPengajuan $pengajuan,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<class-string>
     */
    public function via(object $notifiable): array
    {
        return [FcmChannel::class];
    }

    /**
     * Build the FCM v1 payload for leave/correction status updates.
     */
    public function toFcm(object $notifiable): FcmMessage
    {
        $isApproved = $this->pengajuan->status === StatusPengajuanAbsensi::Disetujui;
        $jenisLabel = $this->pengajuan->jenis->label();
        $tanggalLabel = $this->pengajuan->tanggal_mulai->toDateString();

        $title = $isApproved
            ? "Pengajuan {$jenisLabel} Disetujui"
            : "Pengajuan {$jenisLabel} Ditolak";

        $body = $isApproved
            ? "Pengajuan {$jenisLabel} Anda untuk tanggal {$tanggalLabel} telah disetujui."
            : "Pengajuan {$jenisLabel} Anda untuk tanggal {$tanggalLabel} ditolak.";

        if (filled($this->pengajuan->catatan_penyetuju)) {
            $body .= ' Catatan: '.trim((string) $this->pengajuan->catatan_penyetuju);
        }

        return (new FcmMessage(
            notification: new FcmNotification(
                title: $title,
                body: $body,
            ),
        ))
            ->data([
                'type' => 'pengajuan_status',
                'pengajuan_id' => (string) $this->pengajuan->id,
                'route' => '/pengajuan/'.$this->pengajuan->id,
            ])
            ->android([
                'priority' => 'high',
                'notification' => [
                    'channel_id' => self::ANDROID_CHANNEL_ID,
                ],
            ]);
    }
}
