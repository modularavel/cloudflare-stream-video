<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Console\Commands;

use Illuminate\Console\Command;
use Modularavel\CloudflareStreamVideo\CloudflareStreamVideo;
use Throwable;

/**
 * Artisan command for generating and inspecting signed playback URLs for Cloudflare Stream videos.
 *
 * This is primarily a developer and testing utility that exposes the internal `Signer`
 * functionality via the CLI, allowing you to generate signed embed URLs without
 * writing PH.
 *
 * Usage examples:
 *
 *   # Generate a signed embed URL valid for 1 hour:
 *   php artisan cloudflare-stream-video:sign cab807e0c477d01baq20f66c3d1dfc26cf
 *
 *   # Generate a URL valid for a specific ISO-8601 datetime:
 *   php artisan cloudflare-stream-video:sign cab807e0c477d01baq20f66c3d1dfc26cf \
 *       --expires="2026-08-01T00:00:00Z"
 *
 *   # Show additional video details after generating the URL:
 *   php artisan cloudflare-stream-video:sign cab807e0c477d01baq20f66c3d1dfc26cf --details
 */
class GenerateSignedUrlCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'cloudflare-stream-video:sign
                            {videoUid : The Cloudflare Stream video UID to sign a URL for}
                            {--expires= : Expiry as an ISO-8601 datetime or Unix timestamp (default: +2 hours from now)}
                            {--details : Also display the video metadata from Cloudflare Stream}';

    /**
     * @var string
     */
    protected $description = 'Generate a signed Cloudflare Stream embed URL for the given video UID.';

    /**
     * Execute the console command.
     */
    public function handle(CloudflareStreamVideo $stream): int
    {
        $rawVideoUid = $this->argument('videoUid');
        $videoUid = is_string($rawVideoUid) ? $rawVideoUid : '';

        // Resolve the expiry timestamp: honour the --expires flag, then fall back to +2 hours.
        $expiresValue = $this->hasExpiresValue()
            ? $this->resolveExpiresValue()
            : now()->addHours(2)->toDateTimeString();

        try {
            $signedUrl = $stream->signedEmbedUrl($videoUid, $expiresValue);
            $this->components->info('Signed Cloudflare Stream URL generated:');
            $this->line('');
            $this->line('  '.$signedUrl);
            $this->line('');
        } catch (Throwable $e) {
            $this->components->error('Failed to generate signed URL: '.$e->getMessage());

            return self::FAILURE;
        }

        // Optionally fetch and display metadata about the signed video.
        if ($this->option('details')) {
            $this->components->warn('Fetching video details from Cloudflare Stream...');

            try {
                $video = $stream->getVideo($videoUid);

                $this->components->twoColumnDetail('UID', $video->uid);
                $this->components->twoColumnDetail('Status', $video->status);
                $this->components->twoColumnDetail('Duration', $video->duration.'s');
                $previewText = $video->preview !== null ? $video->preview : '<fg=gray>(not yet available)</>';
                $thumbnailText = $video->thumbnail !== null ? $video->thumbnail : '<fg=gray>(not yet available)</>';
                $this->components->twoColumnDetail('Preview', $previewText);
                $this->components->twoColumnDetail('Thumbnail', $thumbnailText);
            } catch (Throwable $e) {
                $this->components->error('Failed to fetch video details: '.$e->getMessage());
            }
        }

        return self::SUCCESS;
    }

    /**
     * Check whether the --expires option was provided by the user.
     */
    private function hasExpiresValue(): bool
    {
        return $this->option('expires') !== null;
    }

    /**
     * Parse the --expires option into a type acceptable to the Signer (string ISO-8601 or int timestamp).
     */
    private function resolveExpiresValue(): string|int
    {
        $raw = $this->option('expires');

        if (! is_string($raw) && ! is_int($raw)) {
            return now()->addHours(2)->toDateTimeString();
        }

        // If the raw value is purely numeric, treat it as a Unix timestamp.
        if (is_int($raw) || ctype_digit($raw)) {
            return (int) $raw;
        }

        return $raw;
    }
}
