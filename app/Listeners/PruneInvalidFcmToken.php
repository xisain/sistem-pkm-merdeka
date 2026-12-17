<?php

namespace App\Listeners;

use App\Models\UserFcmToken;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\SendReport;
use NotificationChannels\Fcm\FcmChannel;

class PruneInvalidFcmToken
{
    /**
     * Remove expired, unregistered, or invalid FCM device tokens when delivery fails.
     */
    public function handle(NotificationFailed $event): void
    {
        if ($event->channel !== FcmChannel::class) {
            return;
        }

        $report = $event->data['report'] ?? null;

        if (! $report instanceof SendReport) {
            return;
        }

        if (! $report->messageWasSentToUnknownToken() && ! $report->messageTargetWasInvalid()) {
            return;
        }

        $invalidToken = $report->target()->value();

        if ($invalidToken === '') {
            return;
        }

        $deleted = UserFcmToken::query()
            ->where('token', $invalidToken)
            ->delete();

        if ($deleted > 0) {
            Log::info('Pruned invalid or unregistered FCM token.', [
                'token_prefix' => substr($invalidToken, 0, 16),
                'error' => $report->error()?->getMessage(),
            ]);
        }
    }
}
