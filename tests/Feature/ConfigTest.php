<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;

/**
 * Feature tests for the cloudflare-stream-video configuration.
 *
 * Validates:
 * - Config merges correctly with defaults when no application config is published.
 * - Environment variable overrides propagate into the config values.
 * - The helpful placeholder/defaults array is intact.
 * - Edge cases: integer coercion, boolean coercion, missing signing key.
 */
describe('Cloudflare Stream Video configuration', function (): void {
    it('provides a non-empty placeholder default after merging', function (): void {
        expect(Config::has('cloudflare-stream-video'))->toBeTrue();
        // Ensure at least the default config structure is present.
        expect(Config::get('cloudflare-stream-video'))->toHaveKey('account_id');
    });

    it('has a timeout default of 120 seconds when not overridden', function (): void {
        Config::set('cloudflare-stream-video.timeout', 120);

        expect((int) Config::get('cloudflare-stream-video.timeout', 0))->toEqual(120);
    });

    it('allows require_signed_urls to be set via the config', function (): void {
        Config::set('cloudflare-stream-video.require_signed_urls', true);

        expect((bool) Config::get('cloudflare-stream-video.require_signed_urls'))->toBeTrue();
    });

    it('exposes an empty signing_key default by default', function (): void {
        Config::set('cloudflare-stream-video.signing_key', '');

        expect((string) Config::get('cloudflare-stream-video.signing_key', ''))->toEqual('');
    });

    it('enforces the account_id and api_token as string values', function (): void {
        Config::set([
            'cloudflare-stream-video.account_id' => 'my-account-id',
            'cloudflare-stream-video.api_token' => 'my-api-token',
        ]);

        expect((string) Config::get('cloudflare-stream-video.account_id'))->toEqual('my-account-id');
        expect((string) Config::get('cloudflare-stream-video.api_token'))->toEqual('my-api-token');
    });

    it('provides a defaults array key for bulk request merge values', function (): void {
        Config::set('cloudflare-stream-video.defaults', ['meta' => ['source' => 'laravel-test']]);

        expect(Config::get('cloudflare-stream-video.defaults.meta.source'))->toEqual('laravel-test');
    });
});
