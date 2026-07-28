<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;
use Modularavel\CloudflareStreamVideo\CloudflareStreamVideo;
use Throwable;

/**
 * Class-based wrapper for the <x-cloudflare-stream-video-player> Blade component.
 *
 * This class centralises the logic for generating Cloudflare Stream embed URLs,
 * including signed URL generation when the "signed" attribute is set to true.
 *
 * Attributes:
 *   videoUid   (required)  Cloudflare-assigned video UID.
 *   width      CSS width for the responsive wrapper (default: "100%").
 *   height     CSS height in pixels or percentage (default: "360px").
 *   signed     Whether to generate a signed embed URL (default: false).
 *   expiresAt  ISO-8601 datetime or Unix timestamp; required when signed is true.
 *   class      Extra CSS classes to apply to the wrapper div.
 */
class CloudflareStreamPlayer extends Component
{
    /**
     * @param  string  $videoUid  The Cloudflare Stream video identifier.
     * @param  string|null  $width  CSS width value for the wrapper.
     * @param  string|null  $height  CSS height value for the iframe.
     * @param  bool  $signed  Whether to generate a signed playback URL.
     * @param  string|int|null  $expiresAt  Datetime or timestamp for token expiry.
     * @param  string  $class  Additional CSS classes for the wrapper.
     */
    public function __construct(
        public string $videoUid,
        public ?string $width = '100%',
        public ?string $height = '360px',
        public bool $signed = false,
        public string|int|null $expiresAt = null,
        public string $class = '',
    ) {
        // Validate required combinations eagerly so the component fails fast with a clear message.
        if ($this->signed && empty($this->expiresAt)) {
            throw new InvalidArgumentException(
                'The CloudflareStreamPlayer component requires an "expires-at" value when rendered in "signed" mode.',
            );
        }
    }

    /**
     * Compute the final embed URL to embed in the iframe src attribute.
     *
     * When signed mode is active, delegates to the package's Facade to produce
     * a signed token. Otherwise, uses the plain video UID.
     */
    public function embedUrl(): string
    {
        if (! $this->signed) {
            return $this->videoUid;
        }

        try {
            return app(CloudflareStreamVideo::class)
                ->signedEmbedUrl($this->videoUid, $this->expiresAt);
        } catch (Throwable $e) {
            // Log and gracefully degrade to the unsigned URL so the page still renders.
            report($e);

            return $this->videoUid;
        }
    }

    /**
     * Render the component using its dedicated view template.
     */
    public function render(): View
    {
        return view('cloudflare-stream-video::components.player');
    }
}
