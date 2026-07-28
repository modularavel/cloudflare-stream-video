<?php

declare(strict_types=1);

use Modularavel\CloudflareStreamVideo\Enums\VideoStatus;

/**
 * Unit tests for the cloudflare-stream-video VideoStatus enum.
 *
 * Validates enum construction, API state transitions, and helper predicates
 * so that consuming code can rely on expressive status checks.
 */
it('maps pendingupload to the PENDING_UPLOAD case', function (): void {
    expect(VideoStatus::PENDING_UPLOAD->value)->toEqual('pendingupload');
});

it('maps downloading to the DOWNLOADING case', function (): void {
    expect(VideoStatus::DOWNLOADING->value)->toEqual('downloading');
});

it('maps queued to the QUEUED case', function (): void {
    expect(VideoStatus::QUEUED->value)->toEqual('queued');
});

it('maps inprogress to the IN_PROGRESS case', function (): void {
    expect(VideoStatus::IN_PROGRESS->value)->toEqual('inprogress');
});

it('maps ready to the READY case', function (): void {
    expect(VideoStatus::READY->value)->toEqual('ready');
});

it('maps error to the ERROR case', function (): void {
    expect(VideoStatus::ERROR->value)->toEqual('error');
});

it('maps live-inprogress to the LIVE_IN_PROGRESS case', function (): void {
    expect(VideoStatus::LIVE_IN_PROGRESS->value)->toEqual('live-inprogress');
});

it('resolves a case from a lower-case API status string via tryFromApi', function (): void {
    expect(VideoStatus::tryFromApi('ready'))->toEqual(VideoStatus::READY);
});

it('returns null for an unrecognised API status string', function (): void {
    expect(VideoStatus::tryFromApi('unknown-status'))->toBeNull();
});

it('identifies the ready state', function (): void {
    expect(VideoStatus::READY->isReady())->toBeTrue();
});

it('identifies processing states', function (): void {
    foreach ([VideoStatus::PENDING_UPLOAD, VideoStatus::DOWNLOADING, VideoStatus::QUEUED, VideoStatus::IN_PROGRESS, VideoStatus::LIVE_IN_PROGRESS] as $state) {
        expect($state->isProcessing())->toBeTrue()->and($state->isReady())->toBeFalse()->and($state->isError())->toBeFalse();
    }
});

it('identifies the error state', function (): void {
    expect(VideoStatus::ERROR->isError())->toBeTrue();
});

it('identifies the ready state correctly', function (): void {
    expect(VideoStatus::READY->isReady())->toBeTrue()->and(VideoStatus::READY->isError())->toBeFalse()->and(VideoStatus::READY->isProcessing())->toBeFalse();
});
