<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Permission\Middleware\RoleMiddleware;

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
        Blade::if('passkeyBrowser', static function () {
            $agent = request()->userAgent() ?? '';

            return ! (str_contains($agent, 'Firefox/') && str_contains($agent, 'Linux') && ! str_contains($agent, 'Android'));
        });

        Livewire::addPersistentMiddleware([RoleMiddleware::class]);
    }
}
