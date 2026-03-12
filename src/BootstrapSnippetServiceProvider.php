<?php

namespace Binod\BootstrapSnippet;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

/**
 * BootstrapSnippetServiceProvider
 *
 * The main service provider for the binod/bootstrap-snippet Laravel package.
 * Responsible for registering routes, views, migrations, configuration, and
 * publishable assets so the page-builder is ready to use after installation.
 *
 * @package Binod\BootstrapSnippet
 */
class BootstrapSnippetServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the package services.
     *
     * Called after all providers have been registered. Registers:
     *  - Package routes under the configured prefix / middleware.
     *  - Blade views under the "bootstrap-snippet" namespace.
     *  - Database migrations for the components and layouts tables.
     *  - Publishable groups: config, assets, and section JSON files.
     *  - Blade directives: @snippets($model), @snippetSlug('slug')
     *
     * Publish commands:
     *  - `php artisan vendor:publish --tag=bootstrap-snippet`          — everything
     *  - `php artisan vendor:publish --tag=bootstrap-snippet-config`   — config only
     *  - `php artisan vendor:publish --tag=bootstrap-snippet-routes`   — routes only
     *  - `php artisan vendor:publish --tag=bootstrap-snippet-assets`   — CSS/JS only
     *  - `php artisan vendor:publish --tag=bootstrap-snippet-sections` — sections only
     *
     * @return void
     */
    public function boot(): void
    {
        // Load the published routes file if the user has published it,
        // otherwise fall back to the package's built-in routes.
        $routesFile = base_path('routes/bootstrap-snippet.php');
        $this->loadRoutesFrom(file_exists($routesFile) ? $routesFile : __DIR__.'/../routes/web.php');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'bootstrap-snippet');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Config — publish with a specific tag or with the combined 'bootstrap-snippet' tag.
        // After publishing, edit config/bootstrap-snippet.php to customise the package.
        $this->publishes([
            __DIR__.'/Config/bootstrap-snippet.php' => config_path('bootstrap-snippet.php'),
        ], ['bootstrap-snippet', 'bootstrap-snippet-config']);

        // Routes — publish to allow prefix / middleware customisation
        $this->publishes([
            __DIR__.'/../routes/web.php' => base_path('routes/bootstrap-snippet.php'),
        ], ['bootstrap-snippet', 'bootstrap-snippet-routes']);

        // Public assets (compiled CSS / JS)
        $this->publishes([
            __DIR__.'/../public' => public_path('vendor/bootstrap-snippet'),
        ], ['bootstrap-snippet', 'bootstrap-snippet-assets']);

        // Section JSON files — publish these to add or customise sections
        $this->publishes([
            __DIR__.'/../resources/sections' => resource_path('bootstrap-snippet/sections'),
        ], ['bootstrap-snippet', 'bootstrap-snippet-sections']);

        $this->registerBladeDirectives();
    }

    /**
     * Register custom Blade directives for convenient template rendering.
     *
     * ## @snippets($model)
     * Renders all published components attached to an Eloquent model that uses
     * the HasBootstrapSnippets trait.
     *
     * ```blade
     * @snippets($page)
     * ```
     * Equivalent to: `{!! $page->renderSnippets() !!}`
     *
     * ## @snippetSlug('slug')
     * Renders a single SnippetComponent by its slug, regardless of any model.
     * Returns an empty string when the slug is not found or not published.
     *
     * ```blade
     * @snippetSlug('hero-banner')
     * ```
     *
     * @return void
     */
    protected function registerBladeDirectives(): void
    {
        // @snippets($model) — render all components attached to a model
        Blade::directive('snippets', function (string $expression): string {
            return "<?php echo {$expression}->renderSnippets(); ?>";
        });

        // @snippetSlug('slug') — render a single component by its slug
        Blade::directive('snippetSlug', function (string $expression): string {
            return "<?php
                \$_bsComponent = \\Binod\\BootstrapSnippet\\Models\\SnippetComponent
                    ::where('slug_bsc', {$expression})
                    ->where('status_bsc', 'published')
                    ->where('is_active_bsc', true)
                    ->with('layouts')
                    ->first();
                if (\$_bsComponent) {
                    foreach (\$_bsComponent->layouts as \$_bsLayout) {
                        echo \$_bsLayout->rendered_html;
                    }
                }
                unset(\$_bsComponent, \$_bsLayout);
            ?>";
        });
    }

    /**
     * Register the package services.
     *
     * Merges the package configuration file with any user-published copy so
     * the package always has sensible defaults even when the config has not
     * been published.
     *
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/Config/bootstrap-snippet.php', 'bootstrap-snippet'
        );
    }
}
