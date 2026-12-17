<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;

class PengingatPresensiNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const string ANDROID_CHANNEL_ID = 'presensi_reminder_channel';

    public function __construct(
        public readonly string $tipe = 'presensi_masuk',
        public readonly ?string $customTitle = null,
        public readonly ?string $customBody = null,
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
     * Build the FCM v1 payload matching the Flutter deep-link contract.
     */
    public function toFcm(object $notifiable): FcmMessage
    {
        [$defaultTitle, $defaultBody, $route] = match ($this->tipe) {
            'presensi_masuk' => [
                'Waktunya Presensi Masuk',
                'Ketuk notifikasi ini untuk langsung mengisi presensi masuk.',
                '/presensi/masuk',
            ],
            'presensi_keluar' => [
                'Waktunya Presensi Pulang',
                'Jangan lupa isi kegiatan harian dan presensi keluar sekarang.',
                '/presensi/keluar',
            ],
            'riwayat' => [
                'Rekap Presensi Tersedia',
                'Ketuk notifikasi ini untuk melihat riwayat dan rekap absensi Anda.',
                '/riwayat',
            ],
            default => [
                'Pengingat Presensi PKM Merdeka',
                'Ketuk notifikasi ini untuk membuka beranda presensi.',
                '/presensi',
            ],
        };

        return (new FcmMessage(
            notification: new FcmNotification(
                title: $this->customTitle ?? $defaultTitle,
                body: $this->customBody ?? $defaultBody,
            ),
        ))
            ->data([
                'type' => $this->tipe,
                'route' => $route,
            ])
            ->android([
                'priority' => 'high',
                'notification' => [
                    'channel_id' => self::ANDROID_CHANNEL_ID,
                ],
            ]);
    }
}
