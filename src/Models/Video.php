<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Models;

use Modularavel\CloudflareStreamVideo\Enums\VideoStatus;

/**
 * Rich domain value object representing a Cloudflare Stream video record.
 *
 * Maps the JSON payload returned by the Stream REST API into strongly typed PHP
 * properties so that consumers can work with video metadata without manual array
 * key access or null-checks scattered throughout the application.
 *
 * @property-read string $uid                       Cloudflare-generated unique video identifier.
 * @property-read string $id                        Legacy or primary video UUID.
 * @property-read string|null $thumbnail             URI to the video's thumbnail image (available after encoding completes).
 * @property-read string|null $preview               URI to the video's preview/watch page (available after encoding completes).
 * @property-read array<string, string>|null  $playback  Playback URLs keyed by format (hls, dash).
 */
class Video
{
    /**
     * @param  string  $uid  Unique identifier assigned by Cloudflare.
     * @param  string  $id  Primary video UUID.
     * @param  string  $status  Current processing status as returned by the API.
     * @param  array<string, mixed>  $meta  Arbitrary user-defined key-value metadata.
     * @param  string|null  $thumbnail  URI for the video thumbnail image (null until encoding completes).
     * @param  string|null  $preview  URI for the video preview/watch page (null until encoding completes).
     * @param  array<string, string>|null  $playback  Associative array of playback manifest URLs keyed by format (hls, dash).
     * @param  array<string, mixed>  $statusDetail  Detailed status object containing state, pctComplete, errorReasonCode, etc.
     * @param  int  $duration  Duration of the video in seconds (-1 when unknown).
     * @param  bool  $requireSignedURLs  Whether the video requires a signed URL/token for playback.
     * @param  string|null  $scheduledDeletion  ISO-8601 datetime when the video is scheduled for automatic deletion.
     * @param  array<string, mixed>  $allowedOrigins  Origins permitted to embed/play this video.
     * @param  string|null  $watermarkUid  UID of the watermark profile applied to this video.
     * @param  string|null  $created  ISO-8601 datetime the video was created.
     * @param  string|null  $uploaded  ISO-8601 datetime the video was uploaded.
     * @param  array<string, array{int, int}>|null  $input  Input video dimensions / properties.
     * @param  array<string, mixed>  $publicDetails  Public-facing details (title, share_link, channel_link, logo).
     */
    public function __construct(
        /** @var string */
        public string $uid,
        /** @var string */
        public string $id,
        /** @var string */
        public string $status,
        /** @var array<string, mixed> */
        public array $meta = [],
        /** @var string|null */
        public ?string $thumbnail = null,
        /** @var string|null */
        public ?string $preview = null,
        /** @var array<string, string>|null */
        public ?array $playback = null,
        /** @var array<string, mixed> */
        public array $statusDetail = [],
        /** @var int */
        public int $duration = 0,
        /** @var bool */
        public bool $requireSignedURLs = false,
        /** @var string|null */
        public ?string $scheduledDeletion = null,
        /** @var array<string, mixed> */
        public array $allowedOrigins = [],
        /** @var string|null */
        public ?string $watermarkUid = null,
        /** @var string|null */
        public ?string $created = null,
        /** @var string|null */
        public ?string $uploaded = null,
        /** @var array<string, array{int, int}>|null */
        public ?array $input = null,
        /** @var array<string, mixed> */
        public array $publicDetails = [],
    ) {
        // Values are intentionally set through the factory methods to ensure hydration consistency.
    }

    /**
     * Hydrate a new Video instance from the raw JSON object returned by the Cloudflare Stream API.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromApi(array $data): self
    {
        $playback = $data['playback'] ?? null;

        // Normalise the playback structure so we always have clean keyed arrays even when null.
        if (is_array($playback) && isset($playback['hls'])) {
            $playback = [
                'hls' => (string) $playback['hls'],
                'dash' => (string) ($playback['dash'] ?? ''),
            ];
        }

        // Normalise the input dimensions structure.
        $input = $data['input'] ?? null;

        if (is_array($input)) {
            $input = [
                'width' => (int) ($input['width'] ?? -1),
                'height' => (int) ($input['height'] ?? -1),
            ];
        }

        // Normalise status detail object.
        $statusDetail = $data['status'] ?? [];

        if (! is_array($statusDetail)) {
            $statusDetail = [];
        }

        return new self(
            uid: (string) ($data['uid'] ?? ''),
            id: (string) ($data['id'] ?? ''),
            status: (string) ((is_array($data['status'] ?? null) ? ($data['status']['state'] ?? null) : $data['status']) ?: VideoStatus::ERROR->value),
            meta: is_array($data['meta'] ?? null) ? $data['meta'] : [],
            thumbnail: $data['thumbnail'] ?? null,
            preview: $data['preview'] ?? null,
            playback: $playback,
            statusDetail: $statusDetail,
            duration: (int) ($data['duration'] ?? 0),
            requireSignedURLs: (bool) ($data['requireSignedURLs'] ?? false),
            scheduledDeletion: $data['scheduledDeletion'] ?? null,
            allowedOrigins: is_array($data['allowedOrigins'] ?? null) ? $data['allowedOrigins'] : [],
            watermarkUid: $data['watermark']['uid'] ?? null,
            created: $data['created'] ?? null,
            uploaded: $data['uploaded'] ?? null,
            input: $input,
            publicDetails: is_array($data['publicDetails'] ?? null) ? $data['publicDetails'] : [],
        );
    }

    /**
     * Check whether the video is currently ready for streaming and playback.
     */
    public function isReady(): bool
    {
        return VideoStatus::tryFromApi($this->status)?->isReady() ?? false;
    }

    /**
     * Check whether the video is still being processed (uploading, encoding, queued, etc.).
     */
    public function isProcessing(): bool
    {
        return VideoStatus::tryFromApi($this->status)?->isProcessing() ?? false;
    }

    /**
     * Check whether the video ended up in an error state.
     */
    public function hasError(): bool
    {
        return VideoStatus::tryFromApi($this->status)?->isError() ?? false;
    }

    /**
     * Retrieve the HLS (.m3u8) manifest URL if the video is ready for playback.
     */
    public function getHlsUrl(): ?string
    {
        if (! $this->playback || ! isset($this->playback['hls'])) {
            return null;
        }

        return (string) $this->playback['hls'];
    }

    /**
     * Retrieve the DASH MPD manifest URL if the video is ready for playback.
     */
    public function getDashUrl(): ?string
    {
        if (! $this->playback || ! isset($this->playback['dash'])) {
            return null;
        }

        return (string) $this->playback['dash'];
    }

    /**
     * Build the public embed iframe URL for the generic Cloudflare Stream embed player.
     */
    public function getEmbedUrl(): string
    {
        return "https://embed.videodelivery.net/embed/iframe/{$this->uid}";
    }

    /**
     * Convert the video domain object back into a plain PHP array for JSON serialisation.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'uid' => $this->uid,
            'id' => $this->id,
            'status' => $this->status,
            'meta' => $this->meta,
            'thumbnail' => $this->thumbnail,
            'preview' => $this->preview,
            'playback' => $this->playback,
            'duration' => $this->duration,
            'requireSignedURLs' => $this->requireSignedURLs,
            'scheduledDeletion' => $this->scheduledDeletion,
            'allowedOrigins' => $this->allowedOrigins,
            'watermark' => $this->watermarkUid,
            'created' => $this->created,
            'uploaded' => $this->uploaded,
            'input' => $this->input,
            'publicDetails' => $this->publicDetails,
        ];
    }
}
