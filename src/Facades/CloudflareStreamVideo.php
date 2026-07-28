<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * Facade for the Cloudflare Stream Video package primary class.
 *
 * Usage examples in a Laravel application:
 *
 * ```php
 * use CloudflareStreamVideo;
 *
 * // Upload a video by URL
 * $video = CloudflareStreamVideo::copy('https://example.com/video.mp4');
 *
 * // List videos
 * $videos = CloudflareStreamVideo::listVideos();
 *
 * // Generate a signed embed URL (requires signing_key in config)
 * $signedUrl = CloudflareStreamVideo::signedEmbedUrl($video->uid, now()->addHours(2));
 * ```
 *
 * @method static \Modularavel\CloudflareStreamVideo\Models\Video upload(string $filePath, array<string, mixed> $options = [])
 * @method static \Modularavel\CloudflareStreamVideo\Models\Video copy(string $url, array<string, mixed> $options = [])
 * @method static \Modularavel\CloudflareStreamVideo\Models\DirectUpload createDirectUpload(array<string, mixed> $options = [])
 * @method static array<int, \Modularavel\CloudflareStreamVideo\Models\Video> listVideos(array<string, mixed> $filters = [])
 * @method static \Modularavel\CloudflareStreamVideo\Models\Video updateVideo(string $identifier, array<string, mixed> $attributes = [])
 * @method static bool deleteVideo(string $identifier)
 * @method static string signedEmbedUrl(string $videoUid, string|int $expiry, ?string $customerDomain = null)
 * @method static string signedToken(string $videoUid, string|int $expiry)
 * @method static bool hasSigner()
 *
 * @see \Modularavel\CloudflareStreamVideo\CloudflareStreamVideo
 */
class CloudflareStreamVideo extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Modularavel\CloudflareStreamVideo\CloudflareStreamVideo::class;
    }
}
