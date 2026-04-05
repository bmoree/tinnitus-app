<?php

namespace App\Providers;

use App\Events\GenerationCompleted;
use App\Listeners\SendGenerationCompletedPush;
use App\Models\User;
use App\Observers\UserObserver;
use App\Services\RevenueCatService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RevenueCatService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        User::observe(UserObserver::class);

        // MOB-10: Dispatch push notification on generation completion
        Event::listen(GenerationCompleted::class, SendGenerationCompletedPush::class);

        Password::defaults(function () {
            return Password::min(8)
                ->letters()
                ->numbers()
                ->uncompromised();
        });

        RateLimiter::for('login', fn (Request $request) =>
            Limit::perMinute(5)->by($request->input('email').'|'.$request->ip())
        );

        RateLimiter::for('register', fn (Request $request) =>
            Limit::perMinute(5)->by($request->input('email').'|'.$request->ip())
        );

        RateLimiter::for('forgot-password', fn (Request $request) =>
            Limit::perMinute(5)->by($request->input('email').'|'.$request->ip())
        );
    }
}
