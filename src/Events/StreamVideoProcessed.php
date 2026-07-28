<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event fired when a Cloudflare Stream webhook notification is processed.
 *
 * This event is dispatched by the ProcessStreamWebhookJob after it
 * identifies the video UID from the webhook payload. Listeners can
 * hook into this event to:
 * - Update local database records with the latest video status.
 * - Invalidate cached video data.
 * - Send notifications to users or admin channels.
 * - Trigger downstream workflows (e.g. publish to a CDN, update a CMS).
 *
 * The event carries the original webhook event type, the video UID,
 * and the full raw payload so listeners have access to all available data.
 */
class StreamVideoProcessed
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @var string The Cloudflare Stream webhook event type (e.g. "video.ready").
     */
    public string $eventType;

    /**
     * @var string The Cloudflare-assigned video UID from the webhook payload.
     */
    public string $videoUid;

    /**
     * @var array<string, mixed> The raw webhook payload data.
     */
    public array $payload;

    /**
     * Create a new event instance.
     *
     * @param  string  $eventType  The Cloudflare Stream event type.
     * @param  string  $videoUid  The video UID from the webhook payload.
     * @param  array<string, mixed>  $payload  The full webhook payload.
     */
    public function __construct(string $eventType, string $videoUid, array $payload)
    {
        $this->eventType = $eventType;
        $this->videoUid = $videoUid;
        $this->payload = $payload;
    }
}
