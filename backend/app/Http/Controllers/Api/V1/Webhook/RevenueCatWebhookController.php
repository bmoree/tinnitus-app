<?php

namespace App\Http\Controllers\Api\V1\Webhook;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessRevenueCatWebhook;
use App\Models\WebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RevenueCatWebhookController extends Controller
{
    /**
     * Handle incoming RevenueCat webhook.
     *
     * Flow: Verify signature -> Store raw event -> Return 200 -> Dispatch async job.
     * Returns 200 immediately to avoid RevenueCat's 60s timeout (D-06).
     */
    public function __invoke(Request $request): JsonResponse
    {
        // Verify webhook signature (Authorization header) — timing-safe comparison
        $webhookSecret = config('revenuecat.webhook_secret');

        if (! $webhookSecret || ! hash_equals($webhookSecret, (string) $request->header('Authorization'))) {
            Log::warning('RevenueCat webhook: Invalid signature', [
                'ip' => $request->ip(),
            ]);

            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $payload = $request->all();
        $event = $payload['event'] ?? $payload;

        $eventId = $event['id'] ?? null;
        $eventType = $event['type'] ?? null;
        $appUserId = $event['app_user_id'] ?? null;

        if (! $eventId || ! $eventType) {
            return response()->json(['error' => 'Missing event id or type'], 422);
        }

        // Atomic idempotency: use firstOrCreate to avoid race conditions (D-02)
        $webhookEvent = WebhookEvent::firstOrCreate(
            ['event_id' => $eventId],
            [
                'event_type' => $eventType,
                'app_user_id' => $appUserId ?? '',
                'payload' => $payload,
            ]
        );

        // If this was an existing event (not freshly created), skip processing
        if (! $webhookEvent->wasRecentlyCreated) {
            return response()->json(['status' => 'ok']);
        }

        // Dispatch async processing job
        ProcessRevenueCatWebhook::dispatch($webhookEvent->id);

        return response()->json(['status' => 'ok']);
    }
}
