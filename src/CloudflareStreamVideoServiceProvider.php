<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Modularavel\CloudflareStreamVideo\Console\Commands\CloudflareStreamVideoCommand;
use Modularavel\CloudflareStreamVideo\Console\Commands\GenerateSignedUrlCommand;
use Modularavel\CloudflareStreamVideo\Console\Commands\ImportVideoCommand;
use Modularavel\CloudflareStreamVideo\Console\Commands\SyncVideosCommand;
use Modularavel\CloudflareStreamVideo\Console\Commands\WatermarkCommand;

/**
 * Laravel Service Provider for the Cloudflare Stream Video package.
 *
 * This provider wires up all package capabilities:
 * - Config, translations, views, and assets (publishable via vendor:publish)
 * - Routes (currently commented out; can be enabled per application need)
 * - Console Artisan commands for video management
 * - The primary singleton binding for the facade target
 */
class CloudflareStreamVideoServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * Config merging happens here so config() calls work during boot. The singleton
     * binding guarantees the same instance is returned throughout the application lifecycle.
     */
    public function register(): void
    {
        // Merge published / package configuration so config() has sensible defaults.
        $this->mergeConfigFrom(__DIR__.'/../config/cloudflare-stream-video.php', 'cloudflare-stream-video');

        // Bind the primary package class as a singleton for use with the facade.
        $this->app->singleton(CloudflareStreamVideo::class, function (): CloudflareStreamVideo {
            return new CloudflareStreamVideo;
        });
    }

    /**
     * Bootstrap any application services.
     *
     * Publishes taggable resources, loads package translations/views, and registers
     * Artisan commands so long as the application is running in the console.
     */
    public function boot(): void
    {
        // Routes are intentionally commented out to keep the package non-intrusive.
        // Uncomment the line below if you want the package to register its own web routes.
        // $this->loadRoutesFrom(__DIR__ . '/../routes/cloudflare-stream-video.php');

        // Load package translations from lang/ under the "cloudflare-stream-video" namespace.
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'cloudflare-stream-video');

        // Load package views from resources/views/ under the "cloudflare-stream-video" namespace.
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'cloudflare-stream-video');

        // Publishable resources are only relevant in the console (artisan vendor:publish).
        if (! $this->app->runningInConsole()) {
            return;
        }

        // Publish the package configuration file.
        $this->publishes([
            __DIR__.'/../config/cloudflare-stream-video.php' => config_path('cloudflare-stream-video.php'),
        ], ['cloudflare-stream-video', 'cloudflare-stream-video-config']);

        // Publish the package view templates.
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/cloudflare-stream-video'),
        ], ['cloudflare-stream-video', 'cloudflare-stream-video-views']);

        // Publish language files.
        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/cloudflare-stream-video'),
        ], ['cloudflare-stream-video', 'cloudflare-stream-video-lang']);

        // Publish database migrations.
        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['cloudflare-stream-video', 'cloudflare-stream-video-migrations']);

        // Publish static public assets (currently only a gitkeep placeholder).
        $this->publishes([
            __DIR__.'/../public' => public_path('vendor/cloudflare-stream-video'),
        ], ['cloudflare-stream-video', 'cloudflare-stream-video-assets']);

        // Register console commands.
        $this->commands([
            CloudflareStreamVideoCommand::class,
            ImportVideoCommand::class,
            SyncVideosCommand::class,
            GenerateSignedUrlCommand::class,
            WatermarkCommand::class,
        ]);

        // Load webhook routes for processing Cloudflare Stream notifications.
        $this->loadRoutesFrom(__DIR__.'/../routes/cloudflare-stream-video-webhooks.php');
    }
}
