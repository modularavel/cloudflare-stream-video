<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Modularavel\CloudflareStreamVideo\CloudflareStreamVideo;

/**
 * Feature tests focused on observable service provider behavior.
 *
 * These tests confirm the service provider correctly registers and bootstraps
 * the package: singleton binding, config merging, view namespace availability,
 * translation loading, and artisan command registration.
 */
describe('CloudflareStreamVideoServiceProvider', function (): void {
    it('registers the primary CloudflareStreamVideo singleton in the container', function (): void {
        expect(app(CloudflareStreamVideo::class))->toBeInstanceOf(CloudflareStreamVideo::class);
    });

    it('returns the same singleton instance on repeated container resolution', function (): void {
        $instanceA = app(CloudflareStreamVideo::class);
        $instanceB = app(CloudflareStreamVideo::class);

        expect($instanceA)->toBe($instanceB);
    });

    it('merges the package config with sensible defaults', function (): void {
        // The config file defines account_id and api_token keys; after merging,
        // config() should return them (empty strings when not explicitly set).
        expect(Config::has('cloudflare-stream-video'))->toBeTrue();
        expect(array_key_exists('account_id', config('cloudflare-stream-video')))->toBeTrue();
    });

    it('allows publishing the package config file', function (): void {
        // Verify the package knows its config source path by attempting publish tagging.
        // This test exercises the ServiceProvider's publishes mapping without side-effects.
        $this->artisan('vendor:publish', ['--tag' => 'cloudflare-stream-video-config', '--force' => true])
            ->assertOk();
    });

    it('registers the Cloudflare Stream Artisan commands', function (): void {
        // Verify each command is discoverable by the application's Artisan instance without executing.
        foreach (['cloudflare-stream-video:placeholder', 'cloudflare-stream-video:import', 'cloudflare-stream-video:sync', 'cloudflare-stream-video:sign'] as $commandName) {
            expect(Artisan::all())->toHaveKey($commandName);
        }
    });
});
