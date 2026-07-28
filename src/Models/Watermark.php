<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Models;

/**
 * Value object representing a Cloudflare Stream watermark configuration.
 *
 * Watermarks are overlay images (typically PNG or SVG with transparency) that
 * can be applied to videos during playback. Cloudflare Stream stores watermark
 * configurations per-account and associates them with videos via a UID reference.
 *
 * @property-read string $uid  Cloudflare-assigned unique watermark identifier.
 * @property-read string $name  Human-readable name for the watermark.
 * @property-read string $url  URL to the watermark image asset.
 * @property-read string $position  Where the watermark is placed (e.g. "top-left", "bottom-right").
 * @property-read float $opacity  Opacity of the watermark overlay (0.0 to 1.0).
 * @property-read int $width  Width of the watermark in pixels.
 * @property-read int $height  Height of the watermark in pixels.
 * @property-read string|null $created  ISO-8601 datetime the watermark was created.
 */
class Watermark
{
    /**
     * @param  string  $uid  Cloudflare-assigned unique watermark identifier.
     * @param  string  $name  Human-readable name for the watermark.
     * @param  string  $url  URL to the watermark image asset (must be publicly accessible).
     * @param  string  $position  Placement position on the video frame (e.g. "top-left", "bottom-right").
     * @param  float  $opacity  Opacity of the watermark overlay, from 0.0 (fully transparent) to 1.0 (fully opaque).
     * @param  int  $width  Width of the watermark image in pixels.
     * @param  int  $height  Height of the watermark image in pixels.
     * @param  string|null  $created  ISO-8601 datetime the watermark was created.
     */
    public function __construct(
        public string $uid,
        public string $name,
        public string $url,
        public string $position,
        public float $opacity,
        public int $width,
        public int $height,
        public ?string $created = null,
    ) {
        // Values are set exclusively through factory methods for hydration consistency.
    }

    /**
     * Hydrate a new Watermark instance from the raw JSON object returned by the Cloudflare Stream API.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromApi(array $data): self
    {
        return new self(
            uid: (string) ($data['uid'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            url: (string) ($data['url'] ?? ''),
            position: (string) ($data['position'] ?? 'bottom-right'),
            opacity: (float) ($data['opacity'] ?? 1.0),
            width: (int) ($data['width'] ?? 0),
            height: (int) ($data['height'] ?? 0),
            created: $data['created'] ?? null,
        );
    }

    /**
     * Convert the watermark domain object back into a plain PHP array for JSON serialisation.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'uid' => $this->uid,
            'name' => $this->name,
            'url' => $this->url,
            'position' => $this->position,
            'opacity' => $this->opacity,
            'width' => $this->width,
            'height' => $this->height,
            'created' => $this->created,
        ];
    }
}
