<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Contracts;

use Modularavel\CloudflareStreamVideo\Models\DirectUpload;
use Modularavel\CloudflareStreamVideo\Models\Video;
use Modularavel\CloudflareStreamVideo\Models\Watermark;

/**
 * Defines the public contract that all Cloudflare Stream API clients must implement.
 *
 * This interface abstracts the exact HTTP implementation so that the package's main
 * facade (`CloudflareStreamVideo`) can type-hint against an interface rather than a
 * concrete client class, improving testability and allowing consumers to swap clients
 * if needed (for example, to inject a caching or retrying decorator).
 */
interface CloudflareStreamVideoInterface
{
    /**
     * Upload a video file directly to Cloudflare Stream using the TUS resumable upload protocol.
     *
     * This endpoint requires a local file path or stream. For large or unreliable
     * uploads, TUS is the recommended approach because it supports resume and chunking.
     *
     * @param  string  $filePath  Absolute path to the video file to upload.
     * @param  array<string, mixed>  $options  Optional metadata such as meta, maxDurationSeconds, thumbnailTimestampPct, etc.
     * @return Video The newly created video record returned by Cloudflare.
     */
    public function upload(string $filePath, array $options = []): Video;

    /**
     * Upload a video to Cloudflare Stream by providing a publicly accessible HTTP/HTTPS URL.
     *
     * Cloudflare will download and process the video from the supplied link.
     * This is ideal when the video is already hosted somewhere (S3, R2, a CDN, etc.).
     *
     * @param  string  $url  Publicly accessible URL of the video to ingest.
     * @param  array<string, mixed>  $options  Optional metadata overrides such as meta, requiressignedurls, etc.
     * @return Video The newly created video record returned by Cloudflare.
     */
    public function copy(string $url, array $options = []): Video;

    /**
     * Create a direct upload instance that provides a one-time upload URL for client-side use.
     *
     * This enables your end users to upload videos directly to Cloudflare Stream
     * without ever exposing your API token to the browser or third-party client.
     *
     * @param  array<string, mixed>  $options  Configuration such as maxDurationSeconds, expiry, meta, allowedOrigins, etc.
     * @return DirectUpload Contains the upload URL and the unique identifier (uid) for tracking.
     */
    public function createDirectUpload(array $options = []): DirectUpload;

    /**
     * Retrieve a paginated list of videos in the Cloudflare Stream account.
     *
     * Supports filtering by status, creator, type (vod/live), date ranges, and more.
     * A maximum of 1000 videos can be retrieved per request.
     *
     * @param  array<string, mixed>  $filters  Query filters such as limit, status, creator, type, search, etc.
     * @return array<int, Video>
     */
    public function listVideos(array $filters = []): array;

    /**
     * Retrieve the full details for a single video by its Cloudflare-assigned UID or UUID.
     *
     * @param  string  $identifier  The video UID or UUID returned by Cloudflare.
     */
    public function getVideo(string $identifier): Video;

    /**
     * Update the mutable metadata of an existing video.
     *
     * Mutable fields typically include meta, scheduledDeletion, requireSignedURLs, and
     * thumbnailTimestampPct. Core identifiers and encoding outputs cannot be changed.
     *
     * @param  string  $identifier  The video UID or UUID.
     * @param  array<string, mixed>  $attributes  Key-value pairs to update on the video record.
     * @return Video The updated video record as returned by the API.
     */
    public function updateVideo(string $identifier, array $attributes = []): Video;

    /**
     * Permanently delete a video and all of its derived renditions from Cloudflare Stream.
     *
     * This action cannot be reversed.
     *
     * @param  string  $identifier  The video UID or UUID.
     * @return bool True on successful deletion.
     */
    public function deleteVideo(string $identifier): bool;

    /**
     * Create a new watermark configuration for the account.
     *
     * The watermark image must be publicly accessible via the provided URL.
     * Cloudflare Stream fetches the image and stores it as a watermark
     * that can be applied to videos during playback or encoding.
     *
     * @param  string  $name  Human-readable name for the watermark.
     * @param  string  $url  Publicly accessible URL to the watermark image (PNG/SVG recommended).
     * @param  string  $position  Placement on the video frame (e.g. "top-left", "bottom-right", "center").
     * @param  float  $opacity  Opacity of the watermark overlay, from 0.0 (transparent) to 1.0 (opaque).
     * @param  int  $width  Width of the watermark in pixels.
     * @param  int  $height  Height of the watermark in pixels.
     * @return Watermark The created watermark object with its assigned UID.
     */
    public function createWatermark(string $name, string $url, string $position = 'bottom-right', float $opacity = 1.0, int $width = 0, int $height = 0): Watermark;

    /**
     * List all watermark configurations for the account.
     *
     * @param  array<string, mixed>  $filters  Optional query filters (e.g. pagination, name search).
     * @return array<int, Watermark> List of watermark objects.
     */
    public function listWatermarks(array $filters = []): array;

    /**
     * Retrieve a single watermark by its UID.
     *
     * @param  string  $uid  The Cloudflare-assigned watermark identifier.
     * @return Watermark The watermark object.
     */
    public function getWatermark(string $uid): Watermark;

    /**
     * Update an existing watermark configuration.
     *
     * Only the provided fields are changed; omitted fields retain their current values.
     *
     * @param  string  $uid  The Cloudflare-assigned watermark identifier.
     * @param  array<string, mixed>  $attributes  Associative array of fields to update.
     * @return Watermark The updated watermark object.
     */
    public function updateWatermark(string $uid, array $attributes = []): Watermark;

    /**
     * Delete a watermark configuration from the account.
     *
     * Note: Deleting a watermark does not remove it from videos that have
     * already been published with it applied. Those videos will continue
     * to display the watermark until re-published or the watermark is
     * re-applied with a different configuration.
     *
     * @param  string  $uid  The Cloudflare-assigned watermark identifier.
     * @return bool True if the deletion was successful.
     */
    public function deleteWatermark(string $uid): bool;

    /**
     * Apply a watermark to a specific video.
     *
     * This associates the watermark with the video so that it is overlaid
     * during playback. The watermark must already exist in the account.
     *
     * @param  string  $videoUid  The Cloudflare-assigned video identifier.
     * @param  string  $watermarkUid  The Cloudflare-assigned watermark identifier.
     * @return Video The updated video object with the watermark applied.
     */
    public function applyWatermark(string $videoUid, string $watermarkUid): Video;

    /**
     * Remove a watermark from a specific video.
     *
     * This disassociates the watermark from the video so that it is no
     * longer overlaid during playback.
     *
     * @param  string  $videoUid  The Cloudflare-assigned video identifier.
     * @return Video The updated video object with the watermark removed.
     */
    public function removeWatermark(string $videoUid): Video;
}
