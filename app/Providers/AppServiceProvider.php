<?php

//
// Copyright (C) 2024 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Providers;

use App\Services\LicenceVerification;
use App\Services\MySystems;
use App\Services\NetifydCatalogRepository;
use App\Services\NetifydLicenseRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LicenceVerification::class, function () {
            return new LicenceVerification(
                config('repositories.endpoints.enterprise'),
                config('repositories.endpoints.community'),
                config('repositories.endpoints.enterprise_my'),
            );
        });
        $this->app->singleton(MySystems::class, function () {
            return new MySystems(config('services.my.endpoint'), config('services.my.key'));
        });
        $this->app->singleton(NetifydLicenseRepository::class, function () {
            return new NetifydLicenseRepository(config('netifyd.endpoint'), config('netifyd.api-key'));
        });
        $this->app->singleton(NetifydCatalogRepository::class, function () {
            return new NetifydCatalogRepository(config('netifyd.endpoint'), config('netifyd.api-key'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Needed by the OpenTelemetry Laravel instrumentation to trace redis commands
        Redis::enableEvents();

        DevCommands::register('docker compose up redis', 'redis');
        DevCommands::artisan('schedule:work', 'scheduler');

        // NewPasswordForm.vue shows these rules, keep them in sync
        Password::defaults(fn (): Password => Password::min(8)->mixedCase()->numbers()->symbols());

        RateLimiter::for('netifyd', function (): Limit {
            $hour = now()->hour;

            if ($hour < config('netifyd.rate-limit-start-hour') || $hour >= config('netifyd.rate-limit-end-hour')) {
                return Limit::none();
            }

            // shared by every machine, it guards the upstream Netify quota
            return Limit::perMinute(config('netifyd.rate-limit'));
        });
    }
}
