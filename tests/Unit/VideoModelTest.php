<?php

declare(strict_types=1);

use Modularavel\CloudflareStreamVideo\Models\Video;

/**
 * Unit tests for the Video value object.
 *
 * Tests cover hydration from a representative Cloudflare API response array,
 * individual property getter correctness, and the various state-predicate
 * methods exposed by the Video model.
 */
describe('Video model', function (): void {
    // Representative Cloudflare API video envelope fragment sufficient to hydrate a full Video.
    $sampleApiPayload = [
        'uid' => 'cab807e0c477d01baq20f66c3d1dfc26cf',
        'id' => '46c8b7f480d410840758c1cb14a72e47',
        'status' => 'ready',
        'meta' => ['name' => 'My Sample Video', 'source' => 'import'],
        'thumbnail' => 'https://customer.cloudflarestream.com/cab807e0c477d01baq20f66c3d1dfc26cf/thumbnails/thumbnail.jpg',
        'preview' => 'https://customer.cloudflarestream.com/cab807e0c477d01baq20f66c3d1dfc26cf/watch',
        'playback' => [
            'hls' => 'https://customer.cloudflarestream.com/cab807e0c477d01baq20f66c3d1dfc26cf/manifest/video.m3u8',
            'dash' => 'https://customer.cloudflarestream.com/cab807e0c477d01baq20f66c3d1dfc26cf/manifest/video.mpd',
        ],
        'status' => [
            'state' => 'ready',
            'pctComplete' => '100',
            'errorReasonCode' => '',
            'errorReasonText' => '',
        ],
        'duration' => 125,
        'requireSignedURLs' => true,
        'scheduledDeletion' => '2026-12-31T00:00:00Z',
        'allowedOrigins' => ['https://example.com'],
        'watermark' => ['name' => 'My Watermark', 'uid' => 'wm12345abcde'],
        'created' => '2025-06-01T12:00:00Z',
        'uploaded' => '2025-06-01T12:00:05Z',
        'input' => ['width' => 1920, 'height' => 1080],
        'publicDetails' => [
            'title' => 'My Sample Video',
            'share_link' => 'https://watch.cloudflarestream.com/cab807e0c477d01baq20f66c3d1dfc26cf',
            'channel_link' => 'https://watch.cloudflarestream.com/channel/123',
            'logo' => 'https://example.com/logo.png',
            'media_id' => 99999,
        ],
    ];

    it('hydrates a Video from an API response array', function () use ($sampleApiPayload): void {
        $video = Video::fromApi($sampleApiPayload);

        expect($video->uid)->toEqual('cab807e0c477d01baq20f66c3d1dfc26cf');
        expect($video->id)->toEqual('46c8b7f480d410840758c1cb14a72e47');
        expect($video->status)->toEqual('ready');
        expect($video->duration)->toEqual(125);
        expect($video->requireSignedURLs)->toBeTrue();
    });

    it('returns isReady true for a ready video', function () use ($sampleApiPayload): void {
        $video = Video::fromApi($sampleApiPayload);

        expect($video->isReady())->toBeTrue()->and($video->hasError())->toBeFalse()->and($video->isProcessing())->toBeFalse();
    });

    it('returns isProcessing true for an inprogress video', function (): void {
        $video = Video::fromApi(['status' => ['state' => 'inprogress'], 'uid' => 'vid-001', 'id' => 'id-001']);

        expect($video->isProcessing())->toBeTrue();
    });

    it('returns hasError true when the video is in an error state', function (): void {
        $video = Video::fromApi(['status' => ['state' => 'error', 'errorReasonText' => 'Encoding failed'], 'uid' => 'vid-err', 'id' => 'id-err']);

        expect($video->hasError())->toBeTrue();
    });

    it('defaults duration to 0 when not provided', function (): void {
        $video = Video::fromApi(['status' => ['state' => 'ready'], 'uid' => 'vid-noduration', 'id' => 'id-nodur']);

        expect($video->duration)->toEqual(0);
    });

    it('defaults duration to -1 when the API returns -1', function (): void {
        $video = Video::fromApi(['status' => ['state' => 'ready'], 'uid' => 'vid-neg', 'id' => 'id-neg', 'duration' => -1]);

        expect($video->duration)->toEqual(-1);
    });

    it('exposes the HLS manifest URL', function () use ($sampleApiPayload): void {
        $video = Video::fromApi($sampleApiPayload);

        expect($video->getHlsUrl())->toContain('video.m3u8');
    });

    it('exposes the DASH manifest URL', function () use ($sampleApiPayload): void {
        $video = Video::fromApi($sampleApiPayload);

        expect($video->getDashUrl())->toContain('video.mpd');
    });

    it('returns null for HLS/DASH when playback is absent', function (): void {
        $video = Video::fromApi(['status' => 'inprogress', 'uid' => 'vid-noplayback', 'id' => 'id-np']);

        expect($video->getHlsUrl())->toBeNull()->and($video->getDashUrl())->toBeNull();
    });

    it('produces the canonical embed iframe URL', function (): void {
        $video = Video::fromApi(['status' => 'ready', 'uid' => 'abc123', 'id' => 'id-abc']);

        expect($video->getEmbedUrl())->toEqual('https://embed.videodelivery.net/embed/iframe/abc123');
    });

    it('round-trips through toArray without losing data fidelity', function () use ($sampleApiPayload): void {
        $video = Video::fromApi($sampleApiPayload);
        $array = $video->toArray();

        expect($array['uid'])->toEqual($sampleApiPayload['uid']);
        expect($array['duration'])->toEqual(125);
        expect($array['requireSignedURLs'])->toBeTrue();
        expect($array['meta']['name'])->toEqual('My Sample Video');
        expect($array['publicDetails']['title'])->toEqual('My Sample Video');
    });

    it('handles missing optional fields gracefully (inprogress state without playback)', function (): void {
        $video = Video::fromApi(['status' => 'inprogress', 'uid' => 'vid-minimal', 'id' => 'id-min']);

        expect($video->uid)->toEqual('vid-minimal')->and($video->thumbnail)->toBeNull()->and($video->preview)->toBeNull()->and($video->playback)->toBeNull()->and($video->duration)->toEqual(0);
    });
});
