<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Enums;

/**
 * The supported upload mechanisms provided by the Cloudflare Stream REST API.
 *
 * Each upload type maps to a different API endpoint and upload flow, giving
 * developers flexibility in how videos are ingested depending on file size,
 * source location, and user experience requirements.
 *
 * @see https://developers.cloudflare.com/stream/uploading-videos/
 */
enum UploadType: string
{
    /**
     * Standard direct API upload using the TUS resumable upload protocol.
     *
     * Best suited for server-side uploads where you have the file locally and
     * want reliable, resumable transfers (recommended for files over 200 MB).
     * Endpoint: POST /accounts/{account_id}/stream
     */
    case TUS = 'tus';

    /**
     * Upload a video by providing a publicly accessible HTTP/HTTPS URL.
     *
     * Cloudflare will fetch the video from the provided link on your behalf.
     * Endpoint: POST /accounts/{account_id}/stream/copy
     */
    case COPY = 'copy';

    /**
     * Provision a one-time direct upload URL for client-side or third-party uploads.
     *
     * The returned URL allows unauthenticated clients to upload a video without
     * exposing your Cloudflare API token. Endpoint: POST /accounts/{account_id}/stream/direct_upload
     */
    case DIRECT_UPLOAD = 'direct_upload';

    /**
     * Resolve the corresponding API endpoint path relative to the account scope.
     */
    public function endpointPath(): string
    {
        return match ($this) {
            self::TUS => 'stream',
            self::COPY => 'stream/copy',
            self::DIRECT_UPLOAD => 'stream/direct_upload',
        };
    }
}
