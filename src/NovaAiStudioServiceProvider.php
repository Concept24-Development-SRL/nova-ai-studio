<?php

namespace Concept24\NovaAiStudio;

use Concept24\NovaAiStudio\Http\Middleware\Authorize;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Nova\Nova;

class NovaAiStudioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/nova-ai-studio.php', 'nova-ai-studio');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/nova-ai-studio.php' => config_path('nova-ai-studio.php'),
        ], 'nova-ai-studio-config');

        $this->app->booted(function () {
            $this->registerInertiaRoute();
            $this->registerApiRoutes();
        });
    }

    protected function registerInertiaRoute(): void
    {
        Nova::router()->group(function ($router) {
            $router->get('/nova-ai-studio', fn () => inertia('NovaAiStudio'));
        });
    }

    protected function registerApiRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware(['nova', 'throttle:120,1', Authorize::class])
            ->prefix('nova-vendor/nova-ai-studio')
            ->group(__DIR__.'/../routes/api.php');
    }
}
