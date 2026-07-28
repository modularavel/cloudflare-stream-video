<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo;

use DateTime;
use DateTimeZone;
use Modularavel\CloudflareStreamVideo\Exceptions\InvalidSigningKeyException;

/**
 * Generates signed playback URLs / tokens for Cloudflare Stream videos.
 *
 * Cloudflare Stream supports signed URLs that restrict playback to authorised users.
 * This class produces the signed token portion that should be appended to the embed URL
 * or manifest URL so Cloudflare can validate access at playback time.
 *
 * The signing algorithm requires:
 * - A video UID
 * - An expiry datetime (ISO-8601 string or Unix timestamp)
 * - A shared HMAC signing key (configured on Cloudflare and in your application)
 *
 * @see https://developers.cloudflare.com/stream/
 */
class Signer
{
    /**
     * @var string The HMAC signing key shared with Cloudflare Stream.
     */
    private string $key;

    /**
     * Create a new Signer instance with the given shared signing key.
     *
     * @param  string  $key  HMAC secret configured in the Cloudflare Stream dashboard.
     *
     * @throws InvalidSigningKeyException If the provided key is empty or trivially short.
     */
    public function __construct(string $key)
    {
        // A signing key of fewer than 32 characters is considered too short to be cryptographically sound.
        if (strlen($key) < 32) {
            throw InvalidSigningKeyException::tooShort(strlen($key));
        }

        $this->key = $key;
    }

    /**
     * Parse a datetime string or integer into an ISO-8601 UTC datetime string suitable for signing.
     *
     * @param  string|int  $expiry  ISO-8601 date string or Unix timestamp.
     * @return string ISO-8601 datetime string in UTC.
     */
    private function normaliseExpiry(string|int $expiry): string
    {
        if (is_int($expiry)) {
            return gmdate('Y-m-d\TH:i:s\Z', $expiry);
        }

        // If already in ISO-8601 format, normalise to UTC Z suffix.
        $dt = new DateTime($expiry, new DateTimeZone('UTC'));

        return $dt->format('Y-m-d\TH:i:s\Z');
    }

    /**
     * Build the string payload that will be signed by HMAC-SHA256.
     *
     * The payload format is:
     *   {video_uid} {expiry_timestamp_in_seconds}
     *
     * @param  string  $videoUid  The Cloudflare Stream video UID.
     * @param  string  $expiry  Normalised ISO-8601 expiry datetime.
     */
    private function buildPayload(string $videoUid, string $expiry): string
    {
        // Parse the expiry ISO string back into a timestamp so the signed format uses epoch seconds.
        $dt = new DateTime($expiry, new DateTimeZone('UTC'));

        return $videoUid.' '.(string) $dt->getTimestamp();
    }

    /**
     * Generate a signed playback token for the given video and expiry.
     *
     * The returned token string must be used as the path segment of the Cloudflare Stream
     * embed or manifest URL:
     *   https://{customer-domain}.cloudflarestream.com/{token}/iframe
     *
     * @param  string  $videoUid  The Cloudflare Stream video UID.
     * @param  string|int  $expiry  ISO-8601 datetime string or Unix timestamp indicating when the token expires.
     * @return string The signed token envelope that Cloudflare Stream can verify.
     *
     * @throws InvalidSigningKeyException If the signing key is empty or too short (unlikely after constructor validation).
     */
    public function generate(string $videoUid, string|int $expiry): string
    {
        if (empty($this->key)) {
            throw InvalidSigningKeyException::missing();
        }

        $expiryIso = $this->normaliseExpiry($expiry);
        $payload = $this->buildPayload($videoUid, $expiryIso);

        // Compute HMAC-SHA256 over the constructed payload.
        $signature = hash_hmac('sha256', $payload, $this->key, true);
        $encodedSignature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        // The final signed token is the base64-encoded signature wrapped with the expiry.
        return $expiryIso.' '.$encodedSignature;
    }

    /**
     * Convenience method that builds and signs the token, returning the full embed iframe URL.
     *
     * @param  string  $videoUid  The Cloudflare Stream video UID.
     * @param  string|int  $expiry  ISO-8601 datetime string or Unix timestamp.
     * @param  string|null  $customerDomain  Optional custom Cloudflare Stream customer domain.
     * @return string Complete embed iframe URL containing the signed token.
     */
    public function embedUrl(string $videoUid, string|int $expiry, ?string $customerDomain = null): string
    {
        $token = $this->generate($videoUid, $expiry);
        $domain = $customerDomain ?: 'customer';

        return "https://{$domain}.cloudflarestream.com/{$token}/iframe";
    }
}
