<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;
use Modularavel\CloudflareStreamVideo\Exceptions\InvalidSigningKeyException;
use Modularavel\CloudflareStreamVideo\Facades\CloudflareStreamVideo;

/**
 * Feature tests for the CloudflareStreamVideo facade.
 *
 * The facade is the primary public API used by Laravel application developers;
 * these tests confirm that the facade correctly proxies to the underlying singleton,
 * that type-hinted return values are correct, and that facades can be used without
 * triggering misconfigured API credential errors on resolution alone.
 */
describe('CloudflareStreamVideo facade', function (): void {
    // Prevent any tests in this file from booting the API client eagerly.
    // Without a configured account_id and api_token, attempts to hit the API
    // would throw InvalidArgumentException. These tests only touch config and
    // resolution-time behaviour, not HTTP, so we mock the missing config safely.
    beforeEach(function (): void {
        Config::set('cloudflare-stream-video.account_id', 'FAKE_ACCOUNT_ID');
        Config::set('cloudflare-stream-video.api_token', 'FAKE_API_TOKEN');
        Config::set('cloudflare-stream-video.signing_key', str_repeat('a', 64));
    });

    it('resolves the facade to the core package class', function (): void {
        $resolved = CloudflareStreamVideo::getFacadeRoot();

        expect($resolved)->toBeInstanceOf(Modularavel\CloudflareStreamVideo\CloudflareStreamVideo::class);
    });

    it('exposes the config values to the underlying package instance', function (): void {
        $instance = CloudflareStreamVideo::getFacadeRoot();
        $reflection = new ReflectionClass($instance);
        $method = $reflection->getMethod('getConfig');
        $method->setAccessible(true);

        expect($method->invoke($instance, 'account_id'))->toEqual('FAKE_ACCOUNT_ID');
        expect($method->invoke($instance, 'api_token'))->toEqual('FAKE_API_TOKEN');
    });

    it('reports hasSigner true when a signing key is configured', function (): void {
        expect(CloudflareStreamVideo::hasSigner())->toBeTrue();
    });

    it('reports hasSigner false when no signing key is configured', function (): void {
        Config::set('cloudflare-stream-video.signing_key', '');

        expect(CloudflareStreamVideo::hasSigner())->toBeFalse();
    });

    it('throws InvalidSigningKeyException when signing key is too short for signedEmbedUrl', function (): void {
        Config::set('cloudflare-stream-video.signing_key', 'short');

        expect(fn () => CloudflareStreamVideo::signedEmbedUrl('uid-123', now()->addHours(2)))
            ->toThrow(InvalidSigningKeyException::class);
    });

    it('returns the same underlying instance on multiple facade resolutions', function (): void {
        $rootA = CloudflareStreamVideo::getFacadeRoot();
        $rootB = CloudflareStreamVideo::getFacadeRoot();

        expect($rootA)->toBe($rootB);
    });
});
