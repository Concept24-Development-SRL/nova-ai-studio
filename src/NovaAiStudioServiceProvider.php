<?php

namespace Concept24\NovaAiStudio;

use Concept24\NovaAiStudio\Http\Middleware\Authorize;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Nova\Http\Middleware\Authenticate;
use Laravel\Nova\Http\Middleware\Authorize as NovaAuthorize;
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

        $this->publishes([
            __DIR__.'/../resources/lang' => resource_path('lang/vendor/nova-ai-studio'),
        ], 'nova-ai-studio-lang');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'nova-ai-studio-migrations');

        $this->publishes([
            __DIR__.'/../database/seeders' => database_path('seeders/vendor/nova-ai-studio'),
        ], 'nova-ai-studio-seeders');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        Nova::serving(function () {
            $locale      = app('valuestore')->get('ADMIN_LANG', app()->getLocale());
            $packagePath = file_exists(__DIR__."/../resources/lang/{$locale}.json")
                ? __DIR__."/../resources/lang/{$locale}.json"
                : __DIR__.'/../resources/lang/en.json';

            $translations = file_exists($packagePath)
                ? (json_decode(file_get_contents($packagePath), true) ?? [])
                : [];

            $publishedPath = resource_path("lang/vendor/nova-ai-studio/{$locale}.json");
            if (file_exists($publishedPath)) {
                $published    = json_decode(file_get_contents($publishedPath), true) ?? [];
                $translations = array_merge($translations, $published);
            }

            if (! empty($translations)) {
                Nova::translations($translations);
            }
        });

        $this->app->booted(function () {
            $this->registerInertiaRoute();
            $this->registerApiRoutes();
        });
    }

    protected function registerInertiaRoute(): void
    {
        /* Nova::router() fără argumente aplică doar `nova.middleware` (web + Inertia) — fără login. Ca în stub-ul
           de tool Nova: autentificare Nova + gate-ul viewNova + permisiunea tool-ului (canSee). */
        Nova::router(['nova', Authenticate::class, NovaAuthorize::class, Authorize::class])->group(function ($router) {
            $router->get('/nova-ai-studio', fn () => inertia('NovaAiStudio'));
        });
    }

    protected function registerApiRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware(['nova:api', 'throttle:120,1', Authorize::class])
            ->domain(config('nova.domain', null))
            ->prefix('nova-vendor/nova-ai-studio')
            ->group(__DIR__.'/../routes/api.php');
    }
}
