<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\AuthManager;
use App\Services\GoogleAuthGuard;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->app['auth']->extend('custom_google', function ($app, $name, array $config) {
            return new GoogleAuthGuard(
                $app['auth']->createUserProvider($config['provider']),
                $app['request']
            );
        });
    }
}