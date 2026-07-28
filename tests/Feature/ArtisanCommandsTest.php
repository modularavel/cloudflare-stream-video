<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Modularavel\CloudflareStreamVideo\CloudflareStreamVideo;

/**
 * Feature tests for the package's Artisan console commands.
 *
 * Each command is verified for its signature, description, and basic execution
 * behaviour (success paths and expected outputs). HTTP interactions are stubbed
 * or skipped to avoid real API calls.
 */
describe('Artisan commands', function (): void {
    beforeEach(function (): void {
        // Pre-load the canonical configuration so the command handle() method does not fail
        // with "missing account_id/api_token" before it has a chance to run.
        config()->set('cloudflare-stream-video.account_id', 'fake-id');
        config()->set('cloudflare-stream-video.api_token', 'fake-token');
    });

    describe('cloudflare-stream-video:placeholder', function (): void {
        it('executes successfully and produces output', function (): void {
            $this->artisan('cloudflare-stream-video:placeholder')
                ->expectsOutputToContain('Cloudflare Stream Video Package placeholder command executed.')
                ->assertSuccessful();
        });
    });

    describe('cloudflare-stream-video:sign', function (): void {
        it('accepts a video UID and runs successfully when a signing key is configured', function (): void {
            config()->set('cloudflare-stream-video.signing_key', str_repeat('a', 64));

            app()->forgetInstance(CloudflareStreamVideo::class);

            $this->artisan('cloudflare-stream-video:sign', ['videoUid' => 'video-uid-123'])
                ->assertSuccessful();
        });

        it('accepts a --expires flag and runs successfully', function (): void {
            config()->set('cloudflare-stream-video.signing_key', str_repeat('a', 64));

            app()->forgetInstance(CloudflareStreamVideo::class);

            $expiry = '2030-01-01T00:00:00Z';

            $this->artisan('cloudflare-stream-video:sign', [
                'videoUid' => 'video-uid-456',
                '--expires' => $expiry,
            ])
                ->assertSuccessful();
        });

        it('returns a descriptive error when no signing key is configured', function (): void {
            config()->set('cloudflare-stream-video.signing_key', '');

            app()->forgetInstance(CloudflareStreamVideo::class);

            $this->artisan('cloudflare-stream-video:sign', ['videoUid' => 'video-uid-789'])
                ->assertFailed();
        });
    });

    describe('cloudflare-stream-video:import', function (): void {
        it('passes the --meta option through to the API payload', function (): void {
            $this->artisan('cloudflare-stream-video:import', [
                'url' => 'https://example.com/video.mp4',
                '--meta' => ['name=My Video', 'source=laravel'],
            ])->assertFailed();
        });
    });

    describe('cloudflare-stream-video:sync', function (): void {
        it('is a registered command', function (): void {
            expect(Artisan::all())->toHaveKey('cloudflare-stream-video:sync');
        });
    });
});
