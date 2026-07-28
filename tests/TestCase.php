<?php

declare(strict_types=1);

namespace Modularavel\CloudflareStreamVideo\Tests;

use Modularavel\CloudflareStreamVideo\CloudflareStreamVideoServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            CloudflareStreamVideoServiceProvider::class,
        ];
    }
}
