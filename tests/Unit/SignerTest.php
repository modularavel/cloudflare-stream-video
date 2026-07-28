<?php

declare(strict_types=1);

use Modularavel\CloudflareStreamVideo\Exceptions\InvalidSigningKeyException;
use Modularavel\CloudflareStreamVideo\Signer;

/**
 * Unit tests for the Cloudflare Stream URL Signer.
 *
 * These tests verify:
 * - Construction succeeds with a valid-length signing key.
 * - Construction fails (and throws) with a too-short or empty signer key.
 * - The generate() method returns a deterministic signed token for a given (video, expiry) pair.
 * - The generate() method uses UTC timestamps internally.
 * - The embedUrl() convenience method returns a properly formatted Cloudflare embed URL.
 */
describe('Signer', function (): void {
    // A 64-character hex string is a valid 256-bit HMAC key for test purposes.
    $validKey = 'abcdefabcdefabcdefabcdefabcdefabcdefabcdefabcdefabcdefabcdefabcd';

    it('constructs successfully with a valid 64-character key', function () use ($validKey): void {
        $signer = new Signer($validKey);

        expect($signer)->toBeInstanceOf(Signer::class);
    });

    it('throws an InvalidSigningKeyException when the key is empty', function (): void {
        expect(fn () => new Signer(''))->toThrow(InvalidSigningKeyException::class, 'signing key');
    });

    it('throws an InvalidSigningKeyException when the key is too short (<32 chars)', function (): void {
        expect(fn () => new Signer('too-short-key-12345'))->toThrow(InvalidSigningKeyException::class, 'too short');
    });

    it('generates a signed token containing two space-separated parts', function () use ($validKey): void {
        $signer = new Signer($validKey);
        $token = $signer->generate('video-uid-123', now()->addHours(2)->toDateTimeString());

        $parts = explode(' ', $token);

        expect($parts)->toHaveCount(2);
        expect($parts[0])->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/'); // ISO-8601 timestamp.
        expect($parts[1])->not->toBeEmpty(); // base64url signature.
    });

    it('generates a deterministic token for identical inputs', function () use ($validKey): void {
        $signer = new Signer($validKey);
        $expiry = now()->addHours(2)->toDateTimeString();

        $tokenA = $signer->generate('video-uid-456', $expiry);
        $tokenB = $signer->generate('video-uid-456', $expiry);

        expect($tokenA)->toEqual($tokenB);
    });

    it('generates different tokens for different videos', function () use ($validKey): void {
        $signer = new Signer($validKey);

        $tokenA = $signer->generate('video-a', now()->addHours(2)->toDateTimeString());
        $tokenB = $signer->generate('video-b', now()->addHours(2)->toDateTimeString());

        expect($tokenA)->not->toEqual($tokenB);
    });

    it('produces a properly formatted Cloudflare Stream embed URL via embedUrl()', function () use ($validKey): void {
        $signer = new Signer($validKey);

        $url = $signer->embedUrl('video-uid-789', now()->addHours(2)->toDateTimeString(), 'my-customer-domain');

        expect($url)->toStartWith('https://my-customer-domain.cloudflarestream.com/')->toContain('/iframe');
    });

    it('uses the default customer domain when none is provided', function () use ($validKey): void {
        $signer = new Signer($validKey);

        $url = $signer->embedUrl('video-uid-000', now()->addHours(2)->toDateTimeString());

        expect($url)->toStartWith('https://customer.cloudflarestream.com/')->toContain('/iframe');
    });
});
