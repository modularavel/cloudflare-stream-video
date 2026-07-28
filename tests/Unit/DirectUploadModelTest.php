<?php

declare(strict_types=1);

use Modularavel\CloudflareStreamVideo\Models\DirectUpload;

/**
 * Unit tests for the DirectUpload value object.
 *
 * Verifies that direct-upload API response payloads (containing one-time upload URLs
 * and their associated metadata) are correctly hydrated into typed objects.
 */
describe('DirectUpload model', function (): void {
    $sampleDirectUploadPayload = [
        'uploadURL' => 'https://upload.videodelivery.net/ab12cd34ef56',
        'uid' => 'f65014bc6ff5419ea86e7972a047ba22',
        'watermark' => ['name' => 'Brand Watermark', 'uid' => 'wm-brand'],
        'scheduledDeletion' => '2027-01-01T00:00:00Z',
    ];

    it('hydrates a DirectUpload from an API response array', function () use ($sampleDirectUploadPayload): void {
        $upload = DirectUpload::fromApi($sampleDirectUploadPayload);

        expect($upload->uploadUrl)->toEqual('https://upload.videodelivery.net/ab12cd34ef56');
        expect($upload->uid)->toEqual('f65014bc6ff5419ea86e7972a047ba22');
        expect($upload->watermarkUid)->toEqual('wm-brand');
        expect($upload->scheduledDeletion)->toEqual('2027-01-01T00:00:00Z');
    });

    it('round-trips through toArray without losing data', function () use ($sampleDirectUploadPayload): void {
        $upload = DirectUpload::fromApi($sampleDirectUploadPayload);
        $array = $upload->toArray();

        expect($array['upload_url'])->toEqual($sampleDirectUploadPayload['uploadURL']);
        expect($array['uid'])->toEqual($sampleDirectUploadPayload['uid']);
        expect($array['watermark'])->toEqual('wm-brand');
        expect($array['scheduled_deletion'])->toEqual('2027-01-01T00:00:00Z');
    });

    it('handles response payloads without optional watermark/scheduledDeletion fields', function (): void {
        $upload = DirectUpload::fromApi(['uploadURL' => 'https://upload.videodelivery.net/xyz', 'uid' => 'basic-uid']);

        expect($upload->uploadUrl)->toEqual('https://upload.videodelivery.net/xyz')->and($upload->watermarkUid)->toBeNull()->and($upload->scheduledDeletion)->toBeNull();
    });
});
