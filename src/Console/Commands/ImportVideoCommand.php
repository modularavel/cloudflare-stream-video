<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Console\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Modularavel\CloudflareStreamVideo\CloudflareStreamVideo;
use Throwable;

/**
 * Artisan command for importing an existing video into Cloudflare Stream by URL.
 *
 * This command calls the `copy` endpoint so that Cloudflare fetches and encodes
 * the video from the provided HTTP/HTTPS link, making it immediately available
 * in your Stream account and optionally storing metadata locally via
 * the `cloudflare-stream-video:sync` command.
 *
 * Usage examples:
 *
 *   # Import a public video URL:
 *   php artisan cloudflare-stream-video:import https://example.com/video.mp4
 *
 *   # Import with metadata and creator:
 *   php artisan cloudflare-stream-video:import https://example.com/video.mp4 \
 *       --meta name="Acme Promo 2025" --creator marketing
 *
 *   # Import and require signed playback URLs:
 *   php artisan cloudflare-stream-video:import https://example.com/video.mp4 \
 *       --require-signed-urls
 */
class ImportVideoCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cloudflare-stream-video:import
                            {url : The publicly accessible HTTP/HTTPS URL of the video to import}
                            {--creator= : A free-form identifier for the video creator}
                            {--meta=* : Arbitrary key=value metadata pairs to attach to the video}
                            {--require-signed-urls : Mark the video as requiring signed playback URLs}
                            {--max-duration-seconds= : Maximum video duration in seconds (-1 for unlimited)}
                            {--thumbnail-timestamp= : Timestamp percentage (0-1) for the thumbnail still}';

    /**
     * Console command description.
     *
     * @var string
     */
    protected $description = 'Import a video into Cloudflare Stream from a publicly accessible HTTP(S) URL.';

    /**
     * Execute the console command.
     */
    public function handle(CloudflareStreamVideo $stream): int
    {
        $rawUrl = $this->argument('url');
        $url = is_string($rawUrl) ? $rawUrl : '';

        $options = $this->buildOptions();

        try {
            $this->components->info('Importing video from URL: '.$url);

            $video = $stream->copy($url, $options);

            $this->components->info('Video imported successfully.');
            $this->components->twoColumnDetail('UID', $video->uid);
            $this->components->twoColumnDetail('Status', $video->status);
            $this->components->twoColumnDetail('Duration', $video->duration.'s');
            $previewText = $video->preview !== null ? $video->preview : 'Not yet available (still encoding)';
            $this->components->twoColumnDetail('Preview', $previewText);
        } catch (InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->components->error('Failed to import video: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Convert the command-line options into the Cloudflare Stream API payload array.
     *
     * @return array<string, mixed>
     */
    private function buildOptions(): array
    {
        $options = [];

        if ($creator = $this->option('creator')) {
            $options['creator'] = $creator;
        }

        if ($requireSigned = $this->option('require-signed-urls')) {
            $options['requireSignedURLs'] = $requireSigned;
        }

        if ($maxDuration = $this->option('max-duration-seconds')) {
            $options['maxDurationSeconds'] = (int) $maxDuration;
        }

        if ($thumbnailTimestamp = $this->option('thumbnail-timestamp')) {
            $options['thumbnailTimestampPct'] = (float) $thumbnailTimestamp;
        }

        // Parse --meta key=value pairs into a nested meta object.
        $metaPairs = $this->option('meta');

        if (is_array($metaPairs)) {
            $meta = [];
            foreach ($metaPairs as $pair) {
                $parts = explode('=', $pair, 2);

                if (count($parts) === 2) {
                    [$key, $value] = $parts;
                    $meta[trim($key)] = trim($value);
                }
            }

            if (! empty($meta)) {
                $options['meta'] = $meta;
            }
        }

        return $options;
    }
}
