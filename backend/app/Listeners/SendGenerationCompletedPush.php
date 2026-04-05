<?php

namespace App\Listeners;

use App\Events\GenerationCompleted;
use App\Notifications\GenerationCompletedPush;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendGenerationCompletedPush implements ShouldQueue
{
    /**
     * Handle the GenerationCompleted event.
     *
     * MOB-10: Dispatches a push notification to all registered device tokens for the user.
     * Guard: skips silently if the user has no registered device tokens.
     */
    public function handle(GenerationCompleted $event): void
    {
        $user = $event->generation->user;

        if (! $user || $user->deviceTokens()->doesntExist()) {
            return;
        }

        $user->notify(new GenerationCompletedPush($event->generation));
    }
}
