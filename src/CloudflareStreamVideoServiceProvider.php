<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo;

use Illuminate\Support\ServiceProvider;
use Modularavel\CloudflareStreamVideo\Console\Commands\CloudflareStreamVideoCommand;

class CloudflareStreamVideoServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cloudflare-stream-video.php', 'cloudflare-stream-video');

        $this->app->singleton(CloudflareStreamVideo::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/cloudflare-stream-video.php');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'cloudflare-stream-video');

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'cloudflare-stream-video');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/cloudflare-stream-video.php' => config_path('cloudflare-stream-video.php'),
        ], ['cloudflare-stream-video', 'cloudflare-stream-video-config']);

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/cloudflare-stream-video'),
        ], ['cloudflare-stream-video', 'cloudflare-stream-video-views']);

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/cloudflare-stream-video'),
        ], ['cloudflare-stream-video', 'cloudflare-stream-video-lang']);

        $this->publishes([
            __DIR__.'/../public' => public_path('vendor/cloudflare-stream-video'),
        ], ['cloudflare-stream-video', 'cloudflare-stream-video-assets']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['cloudflare-stream-video', 'cloudflare-stream-video-migrations']);

        $this->commands([
            CloudflareStreamVideoCommand::class,
        ]);
    }
}
