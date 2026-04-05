<?php

use App\Http\Controllers\Api\V1\Account\CancelPendingEmailController;
use App\Http\Controllers\Api\V1\Account\ChangePasswordController;
use App\Http\Controllers\Api\V1\Account\DeleteAccountController;
use App\Http\Controllers\Api\V1\Account\ResendPendingEmailVerificationController;
use App\Http\Controllers\Api\V1\Account\UpdateProfileController;
use App\Http\Controllers\Api\V1\Account\VerifyPendingEmailController;
use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\ResendEmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\ResetPasswordController;
use App\Http\Controllers\Api\V1\Device\RegisterTokenController;
use App\Http\Controllers\Api\V1\Device\UnregisterTokenController;
use App\Http\Controllers\Api\V1\File\SignedFileUrlController;
use App\Http\Controllers\Api\V1\File\UploadFileController;
use App\Http\Controllers\Api\V1\Generation\ShowGenerationController;
use App\Http\Controllers\Api\V1\Webhook\RevenueCatWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Public config endpoint (no auth required)
    Route::get('config', AppConfigController::class);

    // Auth — unauthenticated endpoints
    Route::prefix('auth')->group(function () {
        Route::post('register', RegisterController::class)->middleware('throttle:register');
        Route::post('login', LoginController::class)->middleware('throttle:login');
        Route::post('forgot-password', ForgotPasswordController::class)->middleware('throttle:forgot-password')->name('password.email');
        Route::post('reset-password', ResetPasswordController::class)->name('password.update');
        // Email verification link (must be signed)
        Route::get('email/verify/{id}/{hash}', EmailVerificationController::class)
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');
        // Resend verification — unauthenticated so users who lose session after registration can retry
        Route::post('email/resend', ResendEmailVerificationController::class)
            ->middleware('throttle:6,1')
            ->name('verification.resend');
    });

    // Pending email verification — signed URL from email (no auth required)
    Route::get('user/email/verify/{id}/{hash}', VerifyPendingEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('pending-email.verify');

    // Webhooks — unauthenticated, signature-verified
    Route::post('webhooks/revenuecat', RevenueCatWebhookController::class);

    // Auth — authenticated endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', LogoutController::class);
        Route::get('user', function (Request $request) {
            return response()->json(['user' => $request->user()]);
        });

        // Premium routes — require active subscription
        Route::middleware('entitled:premium')->group(function () {
            Route::get('premium/test', function () {
                return response()->json([
                    'message' => 'You have premium access!',
                    'user' => request()->user()->only(['id', 'name', 'email']),
                    'subscription' => [
                        'plan' => request()->user()->plan,
                        'expires_at' => request()->user()->expires_at,
                        'is_trial' => request()->user()->trial_ends_at !== null,
                    ],
                ]);
            });
        });

        // Account settings
        Route::patch('user/profile', UpdateProfileController::class);
        Route::patch('user/password', ChangePasswordController::class);
        Route::post('user/email/resend-verification', ResendPendingEmailVerificationController::class);
        Route::delete('user/email/pending', CancelPendingEmailController::class);
        Route::delete('user', DeleteAccountController::class);

        // File storage
        Route::post('files', UploadFileController::class);
        Route::get('files/{file}/url', SignedFileUrlController::class);

        // AI generation status
        Route::get('generations/{generation}', ShowGenerationController::class);

        // Device token management (FCM push notifications)
        Route::post('devices', RegisterTokenController::class);
        Route::delete('devices', UnregisterTokenController::class);
    });

});
