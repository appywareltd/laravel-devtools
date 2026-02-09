<?php

namespace Appywareltd\Devtools;

use Appywareltd\Devtools\Http\Middleware\DevtoolsCors;
use Appywareltd\Devtools\Listeners\QueryListener;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class DevtoolsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/devtools.php', 'devtools');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/devtools.php' => config_path('devtools.php'),
        ], 'devtools-config');

        if (config('devtools.debug')) {
            $this->registerDebugRoutes();
            $this->registerQueryListener();
        }

        if (config('devtools.monitoring')) {
            $this->registerMonitoringRoutes();
        }
    }

    protected function registerDebugRoutes(): void
    {
        Route::middleware(['api', DevtoolsCors::class])
            ->prefix('api/' . config('devtools.prefix', '__devtools') . '/debug')
            ->group(__DIR__ . '/../routes/debug.php');
    }

    protected function registerMonitoringRoutes(): void
    {
        Route::middleware(['api', DevtoolsCors::class])
            ->prefix('api/' . config('devtools.prefix', '__devtools') . '/monitoring')
            ->group(__DIR__ . '/../routes/monitoring.php');
    }

    protected function registerQueryListener(): void
    {
        // Skip during console commands (migrations, seeders, etc.)
        if ($this->app->runningInConsole()) {
            return;
        }

        Event::listen(QueryExecuted::class, QueryListener::class);
    }
}