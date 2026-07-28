<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Base exception class for all Cloudflare Stream Video package errors.
 *
 * Every exception thrown by this package extends this class so that consumers
 * can either catch the specific exception they care about (e.g. InvalidSigningKeyException)
 * or catch any package error at a higher level using this single type.
 */
class CloudflareStreamException extends RuntimeException
{
    /**
     * @var array<string, mixed>|null Optional structured metadata provided alongside the error.
     */
    private ?array $context = null;

    /**
     * Create a new Cloudflare Stream exception.
     *
     * @param  string  $message  Human-readable description of the error.
     * @param  int  $code  Numeric error code, defaulting to 0 for generic failures.
     * @param  Throwable|null  $previous  The previous exception, if chaining exceptions.
     * @param  array<string, mixed>|null  $context  Structured payload (e.g. full API error response).
     */
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null, ?array $context = null)
    {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }

    /**
     * Retrieve the structured context data attached to this exception.
     *
     * @return array<string, mixed>|null
     */
    public function getContext(): ?array
    {
        return $this->context;
    }

    /**
     * Instantiate a new exception from a raw Cloudflare API error response body.
     *
     * Cloudflare returns errors with the shape:
     *   { "success": false, "errors": [ { "code": 10000, "message": "..." } ], "messages": [] }
     *
     * @param  array<string, mixed>  $error  A single error entry from the Cloudflare API errors array.
     */
    public static function fromApiError(array $error): self
    {
        $code = (int) ($error['code'] ?? 0);
        $message = (string) ($error['message'] ?? 'Unknown Cloudflare Stream API error.');

        return new self($message, $code, context: ['errors' => $error]);
    }
}
