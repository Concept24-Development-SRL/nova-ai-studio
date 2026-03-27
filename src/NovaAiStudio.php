<?php

namespace Concept24\NovaAiStudio;

use Illuminate\Http\Request;
use Laravel\Nova\Menu\MenuSection;
use Laravel\Nova\Nova;
use Laravel\Nova\Tool;

class NovaAiStudio extends Tool
{
    public function boot(): void
    {
        Nova::script('nova-ai-studio', __DIR__.'/../dist/js/nova-ai-studio.js');
        Nova::style('nova-ai-studio', __DIR__.'/../dist/css/nova-ai-studio.css');
    }

    public function menu(Request $request): MenuSection
    {
        return MenuSection::make('AI Studio')
            ->path('/nova-ai-studio')
            ->icon('cpu-chip');
    }
}
