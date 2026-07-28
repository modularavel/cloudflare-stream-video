<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Console\Commands;

use Illuminate\Console\Command;
use Modularavel\CloudflareStreamVideo\CloudflareStreamVideo;
use Throwable;

/**
 * Placeholder Artisan command for the Cloudflare Stream Video package.
 *
 * This command is registered automatically by the service provider. Customise or
 * extend it to fit your application's workflow needs.
 */
class CloudflareStreamVideoCommand extends Command
{
    /**
     * The console command signature and its arguments/options.
     *
     * @var string
     */
    protected $signature = 'cloudflare-stream-video:placeholder';

    /**
     * Brief description of the command's purpose.
     *
     * @var string
     */
    protected $description = 'Placeholder command for the modularavel/cloudflare-stream-video package.';

    /**
     * Execute the console command.
     *
     * Verifies that the package's primary facade resolves correctly from the
     * application container and that basic Cloudflare Stream API configuration
     * is present before producing output.
     */
    public function handle(CloudflareStreamVideo $stream): int
    {
        $this->info('Cloudflare Stream Video Package placeholder command executed.');

        try {
            $configured = config('cloudflare-stream-video.account_id') !== ''
                && config('cloudflare-stream-video.api_token') !== '';

            $this->components->twoColumnDetail('Configured', $configured ? '<fg=green>Yes</>' : '<fg=red>No</>');
        } catch (Throwable $e) {
            $this->components->twoColumnDetail('Configuration error', '<fg=red>'.$e->getMessage().'</>');
        }

        return self::SUCCESS;
    }
}
