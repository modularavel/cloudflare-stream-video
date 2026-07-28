<?php

declare(strict_types=1);

use Modularavel\CloudflareStreamVideo\Enums\UploadType;

/**
 * Unit tests for the UploadType enum.
 *
 * Validates the mapping between upload mechanism types and their corresponding
 * API endpoint paths.
 */
it('maps tus to the stream endpoint', function (): void {
    expect(UploadType::TUS->endpointPath())->toEqual('stream');
});

it('maps copy to the stream/copy endpoint', function (): void {
    expect(UploadType::COPY->endpointPath())->toEqual('stream/copy');
});

it('maps direct_upload to the stream/direct_upload endpoint', function (): void {
    expect(UploadType::DIRECT_UPLOAD->endpointPath())->toEqual('stream/direct_upload');
});

it('maps the three cases to valid enum values', function (): void {
    expect(UploadType::cases())->toHaveCount(3);
    expect(UploadType::TUS->value)->toEqual('tus');
    expect(UploadType::COPY->value)->toEqual('copy');
    expect(UploadType::DIRECT_UPLOAD->value)->toEqual('direct_upload');
});
