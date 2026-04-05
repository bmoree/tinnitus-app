<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;

class AppConfigController extends Controller
{
    /**
     * Return public app configuration (no auth required).
     */
    public function __invoke(): JsonResponse
    {
        $settings = AppSetting::current();

        return response()->json([
            'paid_mode' => $settings?->paid_mode ?? config('app.paid_mode'),
            'support_email' => $settings?->support_email ?? 'support@example.com',
            'tos_url' => $settings?->tos_url ?? 'https://example.com/terms',
            'privacy_url' => $settings?->privacy_url ?? 'https://example.com/privacy',
            'tos_version' => $settings?->tos_version ?? '1.0',
        ]);
    }
}
