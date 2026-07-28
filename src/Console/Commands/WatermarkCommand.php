<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Console\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Modularavel\CloudflareStreamVideo\CloudflareStreamVideo;

/**
 * Artisan command for managing Cloudflare Stream watermarks.
 *
 * Provides sub-commands to create, list, update, delete, apply, and remove
 * watermarks on videos. Watermarks are overlay images applied to videos
 * during playback and are managed per Cloudflare Stream account.
 *
 * Usage examples:
 *   php artisan cloudflare-stream-video:watermark create --name="Brand" --url="https://example.com/watermark.png"
 *   php artisan cloudflare-stream-video:watermark list
 *   php artisan cloudflare-stream-video:watermark apply --video-uid=xxx --watermark-uid=yyy
 *   php artisan cloudflare-stream-video:watermark remove --video-uid=xxx
 */
class WatermarkCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cloudflare-stream-video:watermark
                            {action : The action to perform: create|list|get|update|delete|apply|remove}
                            {--name= : The watermark name (required for create)}
                            {--url= : The watermark image URL (required for create)}
                            {--position=bottom-right : The watermark position on the video frame}
                            {--opacity=1.0 : The watermark opacity (0.0 to 1.0)}
                            {--width=0 : The watermark width in pixels}
                            {--height=0 : The watermark height in pixels}
                            {--watermark-uid= : The watermark UID (required for get, update, delete, apply)}
                            {--video-uid= : The video UID (required for apply and remove)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage Cloudflare Stream watermarks (create, list, apply, remove)';

    /**
     * Execute the console command.
     */
    public function handle(CloudflareStreamVideo $stream): int
    {
        $rawAction = $this->argument('action');
        $action = is_string($rawAction) ? $rawAction : '';

        if ($action === 'create') {
            return $this->createWatermark($stream);
        }

        if ($action === 'list') {
            return $this->listWatermarks($stream);
        }

        if ($action === 'get') {
            return $this->getWatermark($stream);
        }

        if ($action === 'update') {
            return $this->updateWatermark($stream);
        }

        if ($action === 'delete') {
            return $this->deleteWatermark($stream);
        }

        if ($action === 'apply') {
            return $this->applyWatermark($stream);
        }

        if ($action === 'remove') {
            return $this->removeWatermark($stream);
        }

        $this->error('Unknown action: '.$action);

        return self::FAILURE;
    }

    /**
     * Create a new watermark configuration.
     */
    private function createWatermark(CloudflareStreamVideo $stream): int
    {
        $rawName = $this->option('name');
        $name = is_string($rawName) ? $rawName : '';

        $rawUrl = $this->option('url');
        $url = is_string($rawUrl) ? $rawUrl : '';

        if ($name === '' || $url === '') {
            $this->error('Both --name and --url are required for the create action.');

            return self::FAILURE;
        }

        try {
            $watermark = $stream->createWatermark(
                name: $name,
                url: $url,
                position: is_string($this->option('position')) ? (string) $this->option('position') : 'bottom-right',
                opacity: is_numeric($this->option('opacity')) ? (float) $this->option('opacity') : 1.0,
                width: is_numeric($this->option('width')) ? (int) $this->option('width') : 0,
                height: is_numeric($this->option('height')) ? (int) $this->option('height') : 0,
            );

            $this->components->info('Watermark created successfully.');
            $this->components->twoColumnDetail('UID', $watermark->uid);
            $this->components->twoColumnDetail('Name', $watermark->name);
            $this->components->twoColumnDetail('Position', $watermark->position);
            $this->components->twoColumnDetail('Opacity', (string) $watermark->opacity);
        } catch (InvalidArgumentException $e) {
            $this->components->error('Failed to create watermark: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * List all watermark configurations for the account.
     */
    private function listWatermarks(CloudflareStreamVideo $stream): int
    {
        try {
            $watermarks = $stream->listWatermarks();

            if (empty($watermarks)) {
                $this->components->info('No watermarks found for this account.');

                return self::SUCCESS;
            }

            foreach ($watermarks as $watermark) {
                $this->components->twoColumnDetail($watermark->uid, $watermark->name);
            }
        } catch (InvalidArgumentException $e) {
            $this->components->error('Failed to list watermarks: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Retrieve a single watermark by its UID.
     */
    private function getWatermark(CloudflareStreamVideo $stream): int
    {
        $rawUid = $this->option('watermark-uid');
        $uid = is_string($rawUid) ? $rawUid : '';

        if ($uid === '') {
            $this->error('The --watermark-uid option is required for the get action.');

            return self::FAILURE;
        }

        try {
            $watermark = $stream->getWatermark($uid);

            $this->components->info('Watermark details:');
            $this->components->twoColumnDetail('UID', $watermark->uid);
            $this->components->twoColumnDetail('Name', $watermark->name);
            $this->components->twoColumnDetail('URL', $watermark->url);
            $this->components->twoColumnDetail('Position', $watermark->position);
            $this->components->twoColumnDetail('Opacity', (string) $watermark->opacity);
            $this->components->twoColumnDetail('Dimensions', $watermark->width.'x'.$watermark->height);
        } catch (InvalidArgumentException $e) {
            $this->components->error('Failed to get watermark: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Update an existing watermark configuration.
     */
    private function updateWatermark(CloudflareStreamVideo $stream): int
    {
        $rawUid = $this->option('watermark-uid');
        $uid = is_string($rawUid) ? $rawUid : '';

        if ($uid === '') {
            $this->error('The --watermark-uid option is required for the update action.');

            return self::FAILURE;
        }

        $attributes = [];

        $rawName = $this->option('name');

        if (is_string($rawName) && $rawName !== '') {
            $attributes['name'] = $rawName;
        }

        $rawUrl = $this->option('url');

        if (is_string($rawUrl) && $rawUrl !== '') {
            $attributes['url'] = $rawUrl;
        }

        $rawPosition = $this->option('position');

        if (is_string($rawPosition) && $rawPosition !== '') {
            $attributes['position'] = $rawPosition;
        }

        $rawOpacity = $this->option('opacity');

        if (is_numeric($rawOpacity)) {
            $attributes['opacity'] = (float) $rawOpacity;
        }

        try {
            $watermark = $stream->updateWatermark($uid, $attributes);

            $this->components->info('Watermark updated successfully.');
            $this->components->twoColumnDetail('UID', $watermark->uid);
            $this->components->twoColumnDetail('Name', $watermark->name);
        } catch (InvalidArgumentException $e) {
            $this->components->error('Failed to update watermark: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Delete a watermark configuration.
     */
    private function deleteWatermark(CloudflareStreamVideo $stream): int
    {
        $rawUid = $this->option('watermark-uid');
        $uid = is_string($rawUid) ? $rawUid : '';

        if ($uid === '') {
            $this->error('The --watermark-uid option is required for the delete action.');

            return self::FAILURE;
        }

        try {
            $success = $stream->deleteWatermark($uid);

            if ($success) {
                $this->components->info("Watermark {$uid} deleted successfully.");
            } else {
                $this->components->error("Failed to delete watermark {$uid}.");

                return self::FAILURE;
            }
        } catch (InvalidArgumentException $e) {
            $this->components->error('Failed to delete watermark: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Apply a watermark to a video.
     */
    private function applyWatermark(CloudflareStreamVideo $stream): int
    {
        $rawVideoUid = $this->option('video-uid');
        $videoUid = is_string($rawVideoUid) ? $rawVideoUid : '';

        $rawWatermarkUid = $this->option('watermark-uid');
        $watermarkUid = is_string($rawWatermarkUid) ? $rawWatermarkUid : '';

        if ($videoUid === '' || $watermarkUid === '') {
            $this->error('Both --video-uid and --watermark-uid are required for the apply action.');

            return self::FAILURE;
        }

        try {
            $video = $stream->applyWatermark($videoUid, $watermarkUid);

            $this->components->info('Watermark applied successfully.');
            $this->components->twoColumnDetail('Video UID', $video->uid);
            $this->components->twoColumnDetail('Status', $video->status);
        } catch (InvalidArgumentException $e) {
            $this->components->error('Failed to apply watermark: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Remove a watermark from a video.
     */
    private function removeWatermark(CloudflareStreamVideo $stream): int
    {
        $rawVideoUid = $this->option('video-uid');
        $videoUid = is_string($rawVideoUid) ? $rawVideoUid : '';

        if ($videoUid === '') {
            $this->error('The --video-uid option is required for the remove action.');

            return self::FAILURE;
        }

        try {
            $video = $stream->removeWatermark($videoUid);

            $this->components->info('Watermark removed successfully.');
            $this->components->twoColumnDetail('Video UID', $video->uid);
            $this->components->twoColumnDetail('Status', $video->status);
        } catch (InvalidArgumentException $e) {
            $this->components->error('Failed to remove watermark: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
