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
        $this->app->extend('translation.loader', fn ($loader) => new \App\Services\OverridingTranslationLoader($loader));
        $this->app->bind(\App\Services\CodeRunner::class, fn ($app) => \App\Services\JudgeSettings::driver() === 'piston'
            ? $app->make(\App\Services\PistonRunner::class)
            : $app->make(\App\Services\Judge0Runner::class));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
