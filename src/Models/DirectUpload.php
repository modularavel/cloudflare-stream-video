<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Models;

/**
 * Represents a direct upload resource provisioned through the
 * `/accounts/{account_id}/stream/direct_upload` endpoint.
 *
 * Direct uploads allow unauthenticated clients to push videos to Cloudflare Stream
 * without exposing your API token, making this the recommended approach for
 * client-side or third-party upload flows.
 */
class DirectUpload
{
    /**
     * @param  string  $uploadUrl  One-time-use upload URL for the client to POST the video file to.
     * @param  string  $uid  Unique identifier that will be associated with the video once uploaded.
     * @param  string|null  $watermarkUid  UID of a watermark profile applied to this upload.
     * @param  string|null  $scheduledDeletion  ISO-8601 datetime when the resulting video will be auto-deleted.
     */
    public function __construct(
        public string $uploadUrl,
        public string $uid,
        public ?string $watermarkUid = null,
        public ?string $scheduledDeletion = null,
    ) {
        // Parameters are intentionally typed; factory enforces string casting at creation time.
    }

    /**
     * Hydrate a DirectUpload from the raw API response for the direct_upload endpoint.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromApi(array $data): self
    {
        return new self(
            uploadUrl: (string) ($data['uploadURL'] ?? ''),
            uid: (string) ($data['uid'] ?? ''),
            watermarkUid: $data['watermark']['uid'] ?? null,
            scheduledDeletion: $data['scheduledDeletion'] ?? null,
        );
    }

    /**
     * Convert the direct upload domain object back into a plain PHP array for JSON serialisation.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'upload_url' => $this->uploadUrl,
            'uid' => $this->uid,
            'watermark' => $this->watermarkUid,
            'scheduled_deletion' => $this->scheduledDeletion,
        ];
    }
}
