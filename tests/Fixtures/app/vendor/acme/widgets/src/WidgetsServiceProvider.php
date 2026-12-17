<?php

namespace Acme\Widgets;

use Illuminate\Support\ServiceProvider;
use Javaabu\Manifest\Concerns\RegistersAssets;
use Javaabu\Manifest\Package;

class WidgetsServiceProvider extends ServiceProvider
{
    use RegistersAssets;

    public function register(): void
    {
        $this->registerAssets('widgets', __DIR__ . '/../resources', function (Package $package) {
            $package
                ->js()
                ->style('theme', 'css/theme.scss')
                ->script('core', 'js/core.js', depends_on: ['theme'])
                ->vue('chart', 'js/chart.ts', depends_on: ['core'])
                ->dist('../dist')
                ->vitePlugin('../vite/plugin.mjs', ['label' => 'ވިޖެޓު', 'theme' => 'light'])
                ->npm(peer_dependencies: ['vue' => '^3.5'])
                // The same pages for React and Vue apps: the app's frontend decides
                ->pages(['react' => 'js/Pages/React', 'vue' => 'js/Pages/Vue'])
                ->npm(peer_dependencies: ['@inertiajs/react' => '^2.0 || ^3.0'], frontend: 'react')
                ->npm(peer_dependencies: ['@inertiajs/vue3' => '^2.0 || ^3.0'], frontend: 'vue');
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'widgets');
    }
}
