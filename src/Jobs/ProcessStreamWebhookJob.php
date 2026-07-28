<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Modularavel\CloudflareStreamVideo\Events\StreamVideoProcessed;
use Modularavel\CloudflareStreamVideo\Models\Video;
use Throwable;

/**
 * Background job for processing Cloudflare Stream webhook events.
 *
 * This job is dispatched by the StreamWebhookController when a webhook
 * notification is received from Cloudflare Stream. It handles the
 * processing asynchronously so the webhook HTTP response is returned
 * immediately without blocking.
 *
 * The job performs the following steps:
 * 1. Identifies the video by UID from the webhook payload.
 * 2. Updates the video record in the database (if a model is configured).
 * 3. Broadcasts a StreamVideoProcessed event so listeners can react.
 * 4. Logs the processing result for observability.
 *
 * Supported event types:
 * - video.ready: Video encoding completed successfully.
 * - video.error: Video encoding failed.
 * - video.deleted: Video was deleted from the account.
 */
class ProcessStreamWebhookJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @var string The Cloudflare Stream webhook event type.
     */
    public string $eventType;

    /**
     * @var array<string, mixed> The raw webhook payload data.
     */
    public array $payload;

    /**
     * Create a new job instance.
     *
     * @param  string  $eventType  The Cloudflare Stream event type (e.g. "video.ready").
     * @param  array<string, mixed>  $payload  The webhook payload data.
     */
    public function __construct(string $eventType, array $payload)
    {
        $this->eventType = $eventType;
        $this->payload = $payload;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Extract the video UID from the webhook payload.
        // Cloudflare Stream includes the video UID in the payload under "uid" or "video_uid".
        $videoUid = $this->payload['uid'] ?? $this->payload['video_uid'] ?? null;

        if ($videoUid === null) {
            Log::warning('Cloudflare Stream webhook received without a video UID', [
                'event_type' => $this->eventType,
                'payload' => $this->payload,
            ]);

            return;
        }

        // Dispatch the event so registered listeners can react to the webhook.
        // Listeners can update database records, invalidate caches, notify users, etc.
        event(new StreamVideoProcessed($this->eventType, $videoUid, $this->payload));

        Log::info('Cloudflare Stream webhook processed', [
            'event_type' => $this->eventType,
            'video_uid' => $videoUid,
        ]);
    }

    /**
     * Handle a job failure.
     *
     * @param  Throwable  $exception  The exception that caused the failure.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('Cloudflare Stream webhook job failed', [
            'event_type' => $this->eventType,
            'payload' => $this->payload,
            'exception' => $exception->getMessage(),
        ]);
    }
}
