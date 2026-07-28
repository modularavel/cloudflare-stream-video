<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Exceptions;

/**
 * Thrown when a signed playback URL (or token) has expired or carries an
 * expiration timestamp in the past, and should no longer be considered valid.
 */
class SignatureExpiredException extends CloudflareStreamException
{
    /**
     * Create a new exception indicating the signed token expired at a specific datetime.
     *
     * @param  string  $expiredAt  ISO-8601 timestamp the token expired at.
     */
    public static function expiredAt(string $expiredAt): self
    {
        return new self(
            "The provided Cloudflare Stream signed token expired at {$expiredAt}.",
            401,
        );
    }
}
