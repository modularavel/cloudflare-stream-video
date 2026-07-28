<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modularavel\CloudflareStreamVideo\CloudflareStreamVideo;
use Modularavel\CloudflareStreamVideo\Models\Video;
use Throwable;

/**
 * Artisan command to synchronise the local cloudflare_stream_videos table
 * with the current state of the Cloudflare Stream account.
 *
 * This is useful when you want a local, queryable cache of video metadata
 * (for example, to build admin dashboards or search without making repeated API calls).
 *
 * The command performs three logical steps:
 * 1. Retrieves the full list of videos from Cloudflare Stream.
 * 2. Upserts each video record into the local database (creating or updating as needed).
 * 3. Optionally purges records that no longer exist on the remote account.
 *
 * Usage examples:
 *
 *   # Sync all videos from Cloudflare to local cache:
 *   php artisan cloudflare-stream-video:sync
 *
 *   # Sync and purge records removed from Cloudflare:
 *   php artisan cloudflare-stream-video:sync --purge
 */
class SyncVideosCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'cloudflare-stream-video:sync
                            {--purge : Delete local cache records for videos no longer in the Cloudflare account}';

    /**
     * @var string
     */
    protected $description = 'Synchronise the local video cache with the Cloudflare Stream account.';

    /**
     * Execute the console command.
     */
    public function handle(CloudflareStreamVideo $stream): int
    {
        $this->components->info('Fetching video list from Cloudflare Stream...');

        try {
            $remoteVideos = $stream->listVideos([
                'limit' => 1000,
            ]);
        } catch (Throwable $e) {
            $this->components->error('Failed to fetch videos from Cloudflare: '.$e->getMessage());

            return self::FAILURE;
        }

        /** @var array<int, Video> $remoteVideos */
        $this->components->info('Retrieved '.count($remoteVideos).' video(s) from Cloudflare Stream.');

        $synced = 0;
        $created = 0;
        $updated = 0;

        // Upsert videos one-by-one. Using DB::table with a raw upsert would be faster, but
        // maintaining an explicit loop here keeps the logic observable and testable per record.
        foreach ($remoteVideos as $video) {
            $now = now()->toDateTimeString();
            $payload = [
                'id' => $video->id,
                'status' => $video->status,
                'thumbnail' => $video->thumbnail,
                'preview' => $video->preview,
                'playback' => json_encode($video->playback),
                'meta' => json_encode($video->meta),
                'duration' => $video->duration,
                'require_signed_urls' => $video->requireSignedURLs,
                'scheduled_deletion' => $video->scheduledDeletion,
                'allowed_origins' => json_encode($video->allowedOrigins),
                'watermark_uid' => $video->watermarkUid,
                'uploaded' => $video->uploaded,
                'created' => $video->created,
                'input' => json_encode($video->input),
                'public_details' => json_encode($video->publicDetails),
                'updated_at' => $now,
            ];

            $exists = DB::table('cloudflare_stream_videos')->where('uid', $video->uid)->exists();

            if ($exists) {
                DB::table('cloudflare_stream_videos')->where('uid', $video->uid)->update($payload);
                $updated++;
            } else {
                $payload['uid'] = $video->uid;
                $payload['created_at'] = $now;
                DB::table('cloudflare_stream_videos')->insert($payload);
                $created++;
            }

            $synced++;
        }

        $this->components->info("Sync complete: {$synced} total, {$created} created, {$updated} updated.");

        // Optionally purge records that no longer exist remotely.
        if ($this->option('purge')) {
            $remoteUids = array_map(static fn ($v) => $v->uid, $remoteVideos);
            $deleted = DB::table('cloudflare_stream_videos')
                ->whereNotIn('uid', $remoteUids)
                ->delete();

            $this->components->warn("Purged {$deleted} stale local record(s).");
        }

        return self::SUCCESS;
    }
}
