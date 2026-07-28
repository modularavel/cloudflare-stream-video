<?php

declare(strict_types=1);

use Illuminate\Support\Facades\View;

/**
 * Feature tests for the package's Blade player component.
 *
 * The component is an anonymous Blade component that renders a responsive Cloudflare
 * Stream iframe embed. These tests confirm that:
 * - The view resource exists under the expected namespace.
 * - The component renders an iframe when given a video UID.
 * - The component renders the correct wrapper attributes.
 */
describe('Cloudflare Stream video player Blade component', function (): void {
    beforeEach(function (): void {
        config()->set('cloudflare-stream-video.account_id', 'fake-id');
        config()->set('cloudflare-stream-video.api_token', 'fake-token');
        config()->set('cloudflare-stream-video.signing_key', str_repeat('a', 64));
    });

    it('renders the player view resource', function (): void {
        expect(View::exists('cloudflare-stream-video::components.player'))->toBeTrue();
    });

    it('renders the iframe with the provided video UID', function (): void {
        $blade = view('cloudflare-stream-video::components.player', [
            'videoUid' => 'cab807e0c477d01baq20f66c3d1dfc26cf',
        ])->render();

        expect($blade)->toContain('cab807e0c477d01baq20f66c3d1dfc26cf');
        expect($blade)->toContain('<iframe');
    });

    it('renders the component with a responsive wrapper', function (): void {
        $blade = view('cloudflare-stream-video::components.player', [
            'videoUid' => 'responsive-test-uid',
            'width' => '100%',
            'height' => '400px',
            'class' => 'extra-class',
        ])->render();

        expect($blade)->toContain('cloudflare-stream-player');
        expect($blade)->toContain('extra-class');
        expect($blade)->toContain('max-width: 100%');
    });

    it('contains the correct iframe sandbox permissions', function (): void {
        $blade = view('cloudflare-stream-video::components.player', [
            'videoUid' => 'iframe-perms-uid',
        ])->render();

        expect($blade)->toContain('allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture;"');
    });

    it('marks the data attribute as signed when the signed attribute is true', function (): void {
        $blade = view('cloudflare-stream-video::components.player', [
            'videoUid' => 'signed-uid-999',
            'signed' => true,
            'expiresAt' => now()->addHours(3),
        ])->render();

        expect($blade)->toContain('data-cloudflare-stream-signed="true"');
    });
});
