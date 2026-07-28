<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo;

use InvalidArgumentException;
use Modularavel\CloudflareStreamVideo\Contracts\CloudflareStreamVideoInterface;
use Modularavel\CloudflareStreamVideo\Exceptions\InvalidSigningKeyException;
use Modularavel\CloudflareStreamVideo\Models\DirectUpload;
use Modularavel\CloudflareStreamVideo\Models\Video;
use Modularavel\CloudflareStreamVideo\Models\Watermark;

/**
 * The primary entry-point of the `modularavel/cloudflare-stream-video` package.
 *
 * This class is resolved via the Laravel service container (and accessed through the
 * `CloudflareStreamVideo` Facade) and exposes the full Cloudflare Stream REST API
 * surface in a Laravel-idiomatic, strongly typed surface.
 *
 * It is backed by an internal `Client` instance that handles all HTTP communication,
 * request serialisation, response hydration, and error translation to domain exceptions.
 *
 * Video playback signed URLs / tokens are handled via the internal `Signer` instance
 * so consumers never need to reason about HMAC encoding details.
 */
class CloudflareStreamVideo implements CloudflareStreamVideoInterface
{
    /**
     * @var Client Lazy-initialised HTTP client; created on first use to avoid unnecessary instantiation.
     */
    private ?Client $client = null;

    /**
     * @var Signer|null Lazy-initialised signer; created automatically if a signing key is configured.
     */
    private ?Signer $signer = null;

    /**
     * @var array<string, mixed> Runtime config merged with default values.
     */
    private array $config;

    /**
     * Create the package facade target and load configuration from the Laravel config repository.
     */
    public function __construct()
    {
        $this->config = config('cloudflare-stream-video', []);
    }

    /**
     * Extract configuration values with a fallback default.
     *
     * @param  string  $key  Dot-notated config key.
     * @param  mixed  $default  Default value when the key is absent or null.
     */
    private function getConfig(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, $default);
    }

    /**
     * Lazily resolve the underlying HTTP client from the current application configuration.
     *
     * The client is initialised on first access so that configuration changes made after
     * the container resolves this facade target are taken into account, and to avoid
     * boot-time overhead when the Stream API is never invoked.
     *
     *
     * @throws InvalidArgumentException When required configuration values are missing.
     */
    private function client(): Client
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $accountId = (string) $this->getConfig('account_id', '');
        $token = (string) $this->getConfig('api_token', '');

        if ($accountId === '' || $token === '') {
            throw new InvalidArgumentException(
                'Cloudflare Stream Video package requires "account_id" and "api_token" to be set. '.
                'Publish the cloudflare-stream-video config file and populate these values.',
            );
        }

        $timeout = (int) $this->getConfig('timeout', 120);
        $defaults = (array) $this->getConfig('defaults', []);

        $this->client = new Client($accountId, $token, $timeout, $defaults);

        return $this->client;
    }

    /**
     * Lazily initialise the `Signer` instance if a signing key has been configured.
     */
    private function signer(): ?Signer
    {
        if ($this->signer !== null) {
            return $this->signer;
        }

        /** @var string|null $key */
        $key = $this->getConfig('signing_key');

        if (empty($key)) {
            return null;
        }

        try {
            $this->signer = new Signer($key);
        } catch (InvalidSigningKeyException $e) {
            // Log and return null rather than crash at resolve time; callers check the return.
            report($e);

            return null;
        }

        return $this->signer;
    }

    /**
     * {@inheritdoc}
     */
    public function upload(string $filePath, array $options = []): Video
    {
        return $this->client()->upload($filePath, $options);
    }

    /**
     * {@inheritdoc}
     */
    public function copy(string $url, array $options = []): Video
    {
        return $this->client()->copy($url, $options);
    }

    /**
     * {@inheritdoc}
     */
    public function createDirectUpload(array $options = []): DirectUpload
    {
        return $this->client()->createDirectUpload($options);
    }

    /**
     * {@inheritdoc}
     */
    public function listVideos(array $filters = []): array
    {
        return $this->client()->listVideos($filters);
    }

    /**
     * {@inheritdoc}
     */
    public function getVideo(string $identifier): Video
    {
        return $this->client()->getVideo($identifier);
    }

    /**
     * {@inheritdoc}
     */
    public function updateVideo(string $identifier, array $attributes = []): Video
    {
        return $this->client()->updateVideo($identifier, $attributes);
    }

    /**
     * {@inheritdoc}
     */
    public function deleteVideo(string $identifier): bool
    {
        return $this->client()->deleteVideo($identifier);
    }

    /**
     * {@inheritdoc}
     */
    public function createWatermark(string $name, string $url, string $position = 'bottom-right', float $opacity = 1.0, int $width = 0, int $height = 0): Watermark
    {
        return $this->client()->createWatermark($name, $url, $position, $opacity, $width, $height);
    }

    /**
     * {@inheritdoc}
     */
    public function listWatermarks(array $filters = []): array
    {
        return $this->client()->listWatermarks($filters);
    }

    /**
     * {@inheritdoc}
     */
    public function getWatermark(string $uid): Watermark
    {
        return $this->client()->getWatermark($uid);
    }

    /**
     * {@inheritdoc}
     */
    public function updateWatermark(string $uid, array $attributes = []): Watermark
    {
        return $this->client()->updateWatermark($uid, $attributes);
    }

    /**
     * {@inheritdoc}
     */
    public function deleteWatermark(string $uid): bool
    {
        return $this->client()->deleteWatermark($uid);
    }

    /**
     * {@inheritdoc}
     */
    public function applyWatermark(string $videoUid, string $watermarkUid): Video
    {
        return $this->client()->applyWatermark($videoUid, $watermarkUid);
    }

    /**
     * {@inheritdoc}
     */
    public function removeWatermark(string $videoUid): Video
    {
        return $this->client()->removeWatermark($videoUid);
    }

    /**
     * Generate a signed playback token (or signed URL) for the given video.
     *
     * This helper wraps the internal `Signer` so consumers don't need to construct
     * tokens manually. If no signing key is configured, an InvalidSigningKeyException
     * is thrown so callers are aware of the misconfiguration.
     *
     * @param  string  $videoUid  The Cloudflare Stream video UID.
     * @param  string|int  $expiry  ISO-8601 datetime or Unix timestamp for token expiration.
     * @param  string|null  $customerDomain  Optional custom Cloudflare Stream customer domain.
     * @return string The complete signed embed URL.
     */
    public function signedEmbedUrl(string $videoUid, string|int $expiry, ?string $customerDomain = null): string
    {
        $signer = $this->signer();

        if ($signer === null) {
            throw InvalidSigningKeyException::missing();
        }

        return $signer->embedUrl($videoUid, $expiry, $customerDomain);
    }

    /**
     * Generate only the signed token string (not the full URL).
     *
     * Useful when you want to build custom embed URLs or apply signed tokens to HLS/DASH manifests.
     */
    public function signedToken(string $videoUid, string|int $expiry): string
    {
        $signer = $this->signer();

        if ($signer === null) {
            throw InvalidSigningKeyException::missing();
        }

        return $signer->generate($videoUid, $expiry);
    }

    /**
     * Retrieve the raw HTTP client instance so advanced users can call bespoke endpoints.
     */
    public function rawClient(): Client
    {
        return $this->client();
    }

    /**
     * Check whether a signing key has been configured and the Signer is ready.
     */
    public function hasSigner(): bool
    {
        return $this->signer() !== null;
    }
}
