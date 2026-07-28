<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modularavel\CloudflareStreamVideo\Jobs\ProcessStreamWebhookJob;

/**
 * Webhook controller for receiving Cloudflare Stream processing notifications.
 *
 * This controller handles incoming HTTP POST requests from Cloudflare Stream
 * webhooks. It validates the request signature (when a webhook secret is
 * configured), then dispatches a background job to process the event
 * asynchronously so the HTTP response is returned immediately.
 *
 * The controller supports the following webhook event types:
 * - video.ready: Video encoding completed successfully.
 * - video.error: Video encoding failed.
 * - video.deleted: Video was deleted from the account.
 *
 * All events are dispatched to the ProcessStreamWebhookJob which handles
 * the actual business logic (broadcasting events, updating database records, etc.).
 */
class StreamWebhookController
{
    /**
     * Handle an incoming Cloudflare Stream webhook request.
     *
     * @param  Request  $request  The incoming HTTP request containing the webhook payload.
     * @return JsonResponse HTTP 200 on success, 403 on signature mismatch, 400 on missing payload.
     */
    public function __invoke(Request $request): JsonResponse
    {
        // Verify the webhook signature if a secret is configured.
        // This ensures the request genuinely originates from Cloudflare Stream.
        if (! $this->verifySignature($request)) {
            return response()->json(['error' => 'Invalid signature'], 403);
        }

        // Extract the event type and payload from the request.
        $eventType = $request->input('event_type') ?? $request->header('X-Cloudflare-Event-Type');
        $payload = $request->input('result') ?? $request->input('data') ?? $request->all();

        // Reject requests with no identifiable event type or payload.
        if ($eventType === null || empty($payload)) {
            return response()->json(['error' => 'Missing event type or payload'], 400);
        }

        // Dispatch the webhook payload to a background job for async processing.
        // This keeps the webhook response fast and delegates heavy work to the queue.
        ProcessStreamWebhookJob::dispatch($eventType, $payload);

        // Return a 200 OK immediately so Cloudflare knows the webhook was received.
        return response()->json(['status' => 'received'], 200);
    }

    /**
     * Verify the webhook request signature against the configured secret.
     *
     * Cloudflare Stream signs webhook payloads using HMAC-SHA256 with the
     * configured webhook secret. The signature is sent in the request header
     * "X-Cloudflare-Signature" as a hex-encoded HMAC digest.
     *
     * @param  Request  $request  The incoming HTTP request.
     * @return bool True if the signature is valid or no secret is configured.
     */
    private function verifySignature(Request $request): bool
    {
        $secret = config('cloudflare-stream-video.webhook.secret', '');

        // If no secret is configured, skip signature verification (not recommended for production).
        if ($secret === '') {
            return true;
        }

        $signature = $request->header('X-Cloudflare-Signature', '');

        if ($signature === '') {
            return false;
        }

        // Compute the expected HMAC-SHA256 signature of the raw request body.
        $expectedSignature = hash_hmac('sha256', $request->getContent(), $secret);

        // Use timing-safe comparison to prevent timing attacks.
        return hash_equals($expectedSignature, $signature);
    }
}
