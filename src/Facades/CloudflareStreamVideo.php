<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Modularavel\CloudflareStreamVideo\CloudflareStreamVideo
 */
class CloudflareStreamVideo extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Modularavel\CloudflareStreamVideo\CloudflareStreamVideo::class;
    }
}
