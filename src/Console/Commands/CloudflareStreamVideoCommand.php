<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Console\Commands;

use Illuminate\Console\Command;

class CloudflareStreamVideoCommand extends Command
{
    /**
     * The command signature.
     */
    protected $signature = 'cloudflare-stream-video:placeholder';

    /**
     * The command description.
     */
    protected $description = 'Placeholder Artisan command shipped by the package cloudflare-stream-video.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->line('CloudflareStreamVideo placeholder command executed.');

        return self::SUCCESS;
    }
}
