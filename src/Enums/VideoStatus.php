<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Enums;

/**
 * Represents the processing states a Cloudflare Stream video can be in
 * throughout its lifecycle, as defined by the Cloudflare Stream REST API.
 *
 * @see https://developers.cloudflare.com/api/resources/stream/methods/list/
 */
enum VideoStatus: string
{
    /** Video upload has been initiated but the file has not yet been received. */
    case PENDING_UPLOAD = 'pendingupload';

    /** Cloudflare is downloading the video from a provided source URL. */
    case DOWNLOADING = 'downloading';

    /** Video is queued for encoding processing. */
    case QUEUED = 'queued';

    /** Video is currently being encoded/processed. */
    case IN_PROGRESS = 'inprogress';

    /** Video has finished encoding and is ready for playback. */
    case READY = 'ready';

    /** An error occurred during upload, download, or encoding. */
    case ERROR = 'error';

    /** A live input stream is currently in progress. */
    case LIVE_IN_PROGRESS = 'live-inprogress';

    /**
     * Resolve a VideoStatus from a raw string returned by the Cloudflare API.
     *
     * Returns null when the provided status string is not a recognised enum value,
     * allowing callers to handle unknown statuses gracefully (for example, during
     * API schema extensions).
     */
    public static function tryFromApi(string $status): ?self
    {
        return self::tryFrom(strtolower($status));
    }

    /**
     * Determine whether the video is ready to stream.
     */
    public function isReady(): bool
    {
        return $this === self::READY;
    }

    /**
     * Determine whether the video is still being processed.
     */
    public function isProcessing(): bool
    {
        return match ($this) {
            self::PENDING_UPLOAD,
            self::DOWNLOADING,
            self::QUEUED,
            self::IN_PROGRESS,
            self::LIVE_IN_PROGRESS => true,
            default => false,
        };
    }

    /**
     * Determine whether the video is in an error state.
     */
    public function isError(): bool
    {
        return $this === self::ERROR;
    }
}
