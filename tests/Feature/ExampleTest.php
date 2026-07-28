<?php

declare(strict_types=1);

use Modularavel\CloudflareStreamVideo\CloudflareStreamVideo;

it('resolves the singleton', function () {
    expect(app(CloudflareStreamVideo::class))->toBeInstanceOf(CloudflareStreamVideo::class);
});

it('returns the same instance from the container', function () {
    expect(app(CloudflareStreamVideo::class))->toBe(app(CloudflareStreamVideo::class));
});

it('merges the package config', function () {
    expect(config('cloudflare-stream-video.placeholder'))->toBe('default');
});

it('loads the package translations', function () {
    expect(trans('cloudflare-stream-video::messages.placeholder'))->toBe('CloudflareStreamVideo placeholder translation.');
});

it('loads the package views', function () {
    expect(view()->exists('cloudflare-stream-video::placeholder'))->toBeTrue();
});

it('registers the artisan command', function () {
    $this->artisan('cloudflare-stream-video:placeholder')
        ->expectsOutputToContain('CloudflareStreamVideo placeholder command executed.')
        ->assertSuccessful();
});
