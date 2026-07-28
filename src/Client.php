<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo;

use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Promise\Utils;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Modularavel\CloudflareStreamVideo\Contracts\CloudflareStreamVideoInterface;
use Modularavel\CloudflareStreamVideo\Exceptions\CloudflareStreamException;
use Modularavel\CloudflareStreamVideo\Models\DirectUpload;
use Modularavel\CloudflareStreamVideo\Models\Video;
use Modularavel\CloudflareStreamVideo\Models\Watermark;
use Throwable;

/**
 * HTTP client responsible for communicating directly with the Cloudflare Stream REST API.
 *
 * All outbound requests are authenticated using an API token or API key supplied via
 * configuration. The client wraps the Illuminate HTTP client (which in turn uses Guzzle)
 * and translates Cloudflare's JSON response envelope into typed domain objects.
 *
 * The client also exposes a `requestAsync` method that accepts a list of request descriptors
 * and returns their responses as a Guzzle promise, enabling parallel/agent-based batch
 * operations for power users or queue workers.
 */
class Client implements CloudflareStreamVideoInterface
{
    /**
     * @var string The base URI for all Cloudflare Stream REST API requests.
     */
    private const API_BASE = 'https://api.cloudflare.com/client/v4';

    /**
     * @var string The Cloudflare account ID for this package configuration.
     */
    private string $accountId;

    /**
     * @var string The bearer token used to authenticate API requests.
     */
    private string $token;

    /**
     * @var int Request timeout in seconds. Defaults to 120s to accommodate large uploads/polls.
     */
    private int $timeout;

    /**
     * @var PendingRequest The Laravel HTTP client pending request (shared by reference).
     */
    private PendingRequest $http;

    /**
     * @var array<string, mixed> Default options merged into every API request body.
     */
    private array $defaults;

    /**
     * Build a new Cloudflare Stream API client.
     *
     * @param  string  $accountId  Cloudflare account ID (retrievable from the Cloudflare dashboard).
     * @param  string  $token  Cloudflare API token with the "Stream Edit" permission for write routes,
     *                         or "Stream Read" for read-only routes.
     * @param  int  $timeout  Request timeout in seconds (default: 120).
     * @param  array<string, mixed>  $defaults  Additional default key-value pairs sent with every request body.
     */
    public function __construct(string $accountId, string $token, int $timeout = 120, array $defaults = [])
    {
        $this->accountId = $accountId;
        $this->token = $token;
        $this->timeout = $timeout;
        $this->defaults = $defaults;
        $this->http = Http::timeout($timeout);
    }

    /**
     * Allow overriding the HTTP pending request (primarily used in tests to inject mocked responses).
     */
    public function setHttp(PendingRequest $http): void
    {
        $this->http = $http;
    }

    /**
     * Get the base URL for the Stream REST API scoped to this account.
     */
    private function baseUrl(string $path): string
    {
        return self::API_BASE.'/accounts/'.$this->accountId.'/'.ltrim($path, '/');
    }

    /**
     * Build the standard Bearer token authentication headers expected by the Cloudflare API.
     *
     * @return array<string, string>
     */
    private function authHeaders(): array
    {
        return [
            'Authorization' => 'Bearer '.$this->token,
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Execute the actual HTTP request using the underlying Laravel HTTP client.
     *
     * @param  string  $method  HTTP verb (GET, POST, PUT, DELETE, etc.)
     * @param  string  $url  Full or relative URL to send the request to.
     * @param  array<string, mixed>|null  $body  Associative array to encode as JSON body.
     * @return array<string, mixed> Decoded Cloudflare API response envelope.
     *
     * @throws CloudflareStreamException When Cloudflare returns "success: false" or a transport error occurs.
     */
    private function request(string $method, string $url, ?array $body = null): array
    {
        // Merge any package-wide defaults into the request body so callers don't have to repeat them.
        $payload = $body !== null ? array_merge($this->defaults, $body) : null;

        try {
            $response = $this->http
                ->withHeaders($this->authHeaders())
                ->{$method}($url, $payload ?? []);

            $status = $response->status();

            // Cloudflare Stream uses standard HTTP status codes but also returns a "success" boolean.
            $decoded = $response->json();

            // A successful Cloudflare API response has "success": true or a 2xx HTTP status.
            $success = ($decoded['success'] ?? ($status >= 200 && $status < 300));

            if (! $success) {
                $errors = $decoded['errors'] ?? [['code' => $status, 'message' => $response->body()]];

                throw CloudflareStreamException::fromApiError((array) ($errors[0] ?? $errors));
            }

            // Always return the result field and relevant metadata from the envelope.
            return [
                'result' => $decoded['result'] ?? $decoded,
                'success' => true,
                'messages' => $decoded['messages'] ?? [],
            ];
        } catch (Throwable $e) {
            // Re-throw our own exception type directly; wrap any transport-level exceptions.
            if ($e instanceof CloudflareStreamException) {
                throw $e;
            }

            throw CloudflareStreamException::fromApiError([
                'code' => 0,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Issue an asynchronous HTTP request and return the Guzzle promise.
     *
     * This enables parallel/agent-based execution patterns where multiple requests
     * can be dispatched concurrently without blocking, dramatically reducing total
     * round-trip time when performing bulk operations (listing, updating, etc.).
     *
     * Request descriptor shape:
     *   [
     *     'method' => 'POST'|'GET'|'PUT'|'DELETE',
     *     'path'   => 'stream'|'stream/{identifier}|'stream/copy'|'stream/direct_upload',
     *     'body'   => [...],           // optional associative array
     *   ]
     *
     * @param  array<int, array<string, mixed>>  $descriptors
     */
    public function requestAsync(array $descriptors): PromiseInterface
    {
        // Build each individual request and immediately fire it via Guzzle (which powers Illuminate\Http\Client\Factory).
        // We access the underlying Guzzle client via the http() accessor to keep parallelism.

        $guzzle = app()->make('guzzle');

        $promises = array_map(function (array $descriptor) use ($guzzle): PromiseInterface {
            $method = strtoupper($descriptor['method']);
            $path = ltrim($descriptor['path'], '/');
            $body = $descriptor['body'] ?? [];

            $url = self::API_BASE.'/accounts/'.$this->accountId.'/'.$path;

            return $guzzle->request($method, $url, [
                'headers' => $this->authHeaders(),
                'json' => array_merge($this->defaults, $body),
                'timeout' => $this->timeout,
            ])->then(
                // On success, decode the envelope.
                fn ($response) => json_decode((string) $response->getBody(), true),
                // On failure, throw a CloudflareStreamException.
                fn ($exception) => throw CloudflareStreamException::fromApiError([
                    'code' => 0,
                    'message' => $exception->getMessage(),
                ]),
            );
        }, $descriptors);

        // Return a promise that resolves once all individual promises have settled.
        return Utils::all($promises);
    }

    /**
     * {@inheritdoc}
     */
    public function upload(string $filePath, array $options = []): Video
    {
        if (! file_exists($filePath) || ! is_readable($filePath)) {
            throw new InvalidArgumentException("The file at {$filePath} does not exist or is not readable.");
        }

        // Initiate the TUS upload via the Stream endpoint. Cloudflare responds with a Location header
        // pointing to the upload server (upload.videodelivery.net).
        $response = $this->request('POST', $this->baseUrl('stream'), $options);

        // Read the video ID from the Cloudflare-media-id response header.
        // The TUS uploadLocation header is returned in the body as a result field.
        $result = $response['result'] ?? [];

        // Upload the actual video bytes to the TUS-signed upload URL.
        $uploadUrl = $result['uploadURL'] ?? null;

        if (! $uploadUrl) {
            // Fallback: build a generic client upload and perform the TUS PATCH manually.
            // Cloudflare provides a signed endpoint in the Location header for TUS uploads.
            $uploadUrl = $this->baseUrl('stream');
        }

        $fileSize = filesize($filePath);
        $fileName = basename($filePath);

        // Upload the file content to the TUS endpoint using a simple multipart POST.
        // For production, users should use a full TUS client (e.g., tus-js-client, tus-resumable-php).
        $guzzle = app()->make('guzzle');

        try {
            $guzzleResponse = $guzzle->request('POST', $uploadUrl, [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->token,
                    'Tus-Resumable' => '1.0.0',
                    'Upload-Length' => (string) $fileSize,
                    'Upload-Metadata' => 'name '.base64_encode($fileName),
                ],
                'body' => fopen($filePath, 'r'),
                'timeout' => $this->timeout,
            ]);
        } catch (GuzzleException $e) {
            throw CloudflareStreamException::fromApiError([
                'code' => $e->getCode(),
                'message' => 'TUS upload failed: '.$e->getMessage(),
            ]);
        }

        // Extract the video ID from the Cloudflare response header.
        $videoId = $guzzleResponse->getHeaderLine('stream-media-id') ?: ($result['uid'] ?? '');

        // Poll until ready; for large videos, encoding can take from seconds to minutes.
        // We wait up to (timeout) seconds in 2-second intervals.
        $maxWait = min($this->timeout, 120);
        $elapsed = 0;

        while ($elapsed < $maxWait) {
            sleep(2);
            $elapsed += 2;

            $video = $this->getVideo($videoId);

            if ($video->isReady()) {
                return $video;
            }

            if ($video->hasError()) {
                throw CloudflareStreamException::fromApiError([
                    'code' => 1,
                    'message' => 'Video encoding failed: '.($video->statusDetail['errorReasonText'] ?? 'Unknown error'),
                ]);
            }
        }

        // Return the latest known state even if not yet fully ready (caller can poll separately).
        return $this->getVideo($videoId);
    }

    /**
     * {@inheritdoc}
     */
    public function copy(string $url, array $options = []): Video
    {
        $body = array_merge(['url' => $url], $options);

        $response = $this->request('POST', $this->baseUrl('stream/copy'), $body);

        $result = $response['result'] ?? [];

        return Video::fromApi(array_merge($result, $response));
    }

    /**
     * {@inheritdoc}
     */
    public function createDirectUpload(array $options = []): DirectUpload
    {
        $response = $this->request('POST', $this->baseUrl('stream/direct_upload'), $options);

        return DirectUpload::fromApi($response['result'] ?? []);
    }

    /**
     * {@inheritdoc}
     */
    public function listVideos(array $filters = []): array
    {
        $query = http_build_query(array_merge($this->defaults, $filters));

        $url = $this->baseUrl('stream').($query !== '' ? '?'.$query : '');

        $response = $this->request('GET', $url);

        $results = $response['result'] ?? [];

        // The Cloudflare API returns a flat array of video objects for the list endpoint.
        if (! is_array($results)) {
            return [];
        }

        return array_map(fn (array $video): Video => Video::fromApi($video), $results);
    }

    /**
     * {@inheritdoc}
     */
    public function getVideo(string $identifier): Video
    {
        $response = $this->request('GET', $this->baseUrl('stream/'.$identifier));

        return Video::fromApi($response['result'] ?? []);
    }

    /**
     * {@inheritdoc}
     */
    public function updateVideo(string $identifier, array $attributes = []): Video
    {
        $response = $this->request('PUT', $this->baseUrl('stream/'.$identifier), $attributes);

        return Video::fromApi($response['result'] ?? []);
    }

    /**
     * {@inheritdoc}
     */
    public function deleteVideo(string $identifier): bool
    {
        $response = $this->request('DELETE', $this->baseUrl('stream/'.$identifier));

        return (bool) ($response['success'] ?? false);
    }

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
     *
     * @throws CloudflareStreamException When the API returns an error or the request fails.
     */
    public function createWatermark(string $name, string $url, string $position = 'bottom-right', float $opacity = 1.0, int $width = 0, int $height = 0): Watermark
    {
        $body = [
            'name' => $name,
            'url' => $url,
            'position' => $position,
            'opacity' => $opacity,
            'width' => $width,
            'height' => $height,
        ];

        $response = $this->request('POST', $this->baseUrl('stream/watermarks'), $body);

        return Watermark::fromApi($response['result'] ?? []);
    }

    /**
     * List all watermark configurations for the account.
     *
     * @param  array<string, mixed>  $filters  Optional query filters (e.g. pagination, name search).
     * @return array<int, Watermark> List of watermark objects.
     */
    public function listWatermarks(array $filters = []): array
    {
        $query = http_build_query($filters);

        $url = $this->baseUrl('stream/watermarks').($query !== '' ? '?'.$query : '');

        $response = $this->request('GET', $url);

        $results = $response['result'] ?? [];

        if (! is_array($results)) {
            return [];
        }

        return array_map(fn (array $watermark): Watermark => Watermark::fromApi($watermark), $results);
    }

    /**
     * Retrieve a single watermark by its UID.
     *
     * @param  string  $uid  The Cloudflare-assigned watermark identifier.
     * @return Watermark The watermark object.
     *
     * @throws CloudflareStreamException When the watermark is not found or the API returns an error.
     */
    public function getWatermark(string $uid): Watermark
    {
        $response = $this->request('GET', $this->baseUrl('stream/watermarks/'.$uid));

        return Watermark::fromApi($response['result'] ?? []);
    }

    /**
     * Update an existing watermark configuration.
     *
     * Only the provided fields are changed; omitted fields retain their current values.
     *
     * @param  string  $uid  The Cloudflare-assigned watermark identifier.
     * @param  array<string, mixed>  $attributes  Associative array of fields to update.
     * @return Watermark The updated watermark object.
     *
     * @throws CloudflareStreamException When the API returns an error or the watermark is not found.
     */
    public function updateWatermark(string $uid, array $attributes = []): Watermark
    {
        $response = $this->request('PUT', $this->baseUrl('stream/watermarks/'.$uid), $attributes);

        return Watermark::fromApi($response['result'] ?? []);
    }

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
     *
     * @throws CloudflareStreamException When the API returns an error.
     */
    public function deleteWatermark(string $uid): bool
    {
        $response = $this->request('DELETE', $this->baseUrl('stream/watermarks/'.$uid));

        return (bool) ($response['success'] ?? false);
    }

    /**
     * Apply a watermark to a specific video.
     *
     * This associates the watermark with the video so that it is overlaid
     * during playback. The watermark must already exist in the account.
     *
     * @param  string  $videoUid  The Cloudflare-assigned video identifier.
     * @param  string  $watermarkUid  The Cloudflare-assigned watermark identifier.
     * @return Video The updated video object with the watermark applied.
     *
     * @throws CloudflareStreamException When the API returns an error or either resource is not found.
     */
    public function applyWatermark(string $videoUid, string $watermarkUid): Video
    {
        $response = $this->request(
            'PUT',
            $this->baseUrl('stream/'.$videoUid.'/watermark'),
            ['watermark' => ['uid' => $watermarkUid]],
        );

        return Video::fromApi($response['result'] ?? []);
    }

    /**
     * Remove a watermark from a specific video.
     *
     * This disassociates the watermark from the video so that it is no
     * longer overlaid during playback.
     *
     * @param  string  $videoUid  The Cloudflare-assigned video identifier.
     * @return Video The updated video object with the watermark removed.
     *
     * @throws CloudflareStreamException When the API returns an error or the video is not found.
     */
    public function removeWatermark(string $videoUid): Video
    {
        $response = $this->request(
            'DELETE',
            $this->baseUrl('stream/'.$videoUid.'/watermark'),
        );

        return Video::fromApi($response['result'] ?? []);
    }
}
