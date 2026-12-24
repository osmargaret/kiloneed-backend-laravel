<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Mail::extend('appscript', function (array $config) {
            return new \App\Mail\AppScriptTransport(
                $config['endpoint'] ?? '',
                $config['secret'] ?? '',
                $config['from_name'] ?? config('mail.from.name'),
            );
        });
    }
}
