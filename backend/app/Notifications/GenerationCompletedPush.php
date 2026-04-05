<?php

namespace App\Notifications;

use App\Models\Generation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GenerationCompletedPush extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * MOB-10: Dispatched when a GenerationCompleted event fires.
     * MOB-11: Payload includes a deep link to the generation result.
     */
    public function __construct(public Generation $generation) {}

    /**
     * Get the notification's delivery channels.
     *
     * Always delivers via 'database' to store the structured FCM payload.
     * Conditionally adds the FCM channel when firebase credentials are configured (SC-5).
     *
     * To enable FCM sending:
     * 1. Install kreait/laravel-firebase or use the FCM HTTP v1 API directly.
     * 2. Set FIREBASE_CREDENTIALS in .env (path to your service account JSON).
     * 3. Add a toFcm() method and register the FCM channel.
     * 4. Set SERVICES_FCM_SERVER_KEY in config/services.php to enable this channel.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (config('services.fcm.server_key')) {
            $channels[] = 'fcm';
        }

        return $channels;
    }

    /**
     * Get the array representation of the notification.
     * This payload shape matches what FCM expects for data messages.
     *
     * @return array{title: string, body: string, data: array{generation_id: mixed, deep_link: string}}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Generation complete',
            'body' => "Your {$this->generation->type} generation is ready.",
            'data' => [
                'generation_id' => $this->generation->id,
                'deep_link' => "saas://generations/{$this->generation->id}",
            ],
        ];
    }
}
