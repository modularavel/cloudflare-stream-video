<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Exceptions;

/**
 * Thrown when an attempt is made to generate a signed playback URL but the
 * configured signing key is missing, empty, or otherwise invalid.
 */
class InvalidSigningKeyException extends CloudflareStreamException
{
    /**
     * Create a new exception for a missing or empty signing key.
     */
    public static function missing(): self
    {
        return new self(
            'A signing key must be configured to generate signed Cloudflare Stream URLs. '.
            'Set the CLOUDFLARE_STREAM_SIGNING_KEY environment variable or add '.
            '"signing_key" to the cloudflare-stream-video config.',
            400,
        );
    }

    /**
     * Create a new exception for a signing key that is present but too short.
     *
     * @param  int  $providedLength  The length of the key that was supplied.
     */
    public static function tooShort(int $providedLength): self
    {
        return new self(
            "The provided Cloudflare Stream signing key is too short: {$providedLength} characters. ".
            'HMAC signing requires a sufficiently random secret key. '.
            'Please provide a longer, cryptographically secure signing key.',
            400,
        );
    }
}
