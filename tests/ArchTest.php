<?php

declare(strict_types=1);

use Modularavel\CloudflareStreamVideo\Contracts\CloudflareStreamVideoInterface;

/**
 * Architecture tests for the modularavel/cloudflare-stream-video package.
 *
 * Arch tests use Pest's `arch()` DSL to enforce package-level conventions that cannot
 * be captured by unit or feature tests. They run as a separate PHPUnit test suite
 * (named "Arch") so that CI can gate the build on convention compliance.
 */
arch()->preset()->php();

arch()->preset()->security();

arch('it will not use forbidden debugging or exit helpers')
    ->expect(['dd', 'ddd', 'env', 'exit'])
    ->each->not->toBeUsed();

arch('all package source files declare strict_types')
    ->expect('Modularavel\CloudflareStreamVideo')
    ->toUseStrictTypes();

arch('the facade extends Illuminate Support Facade')
    ->expect('Modularavel\CloudflareStreamVideo\Facades\CloudflareStreamVideo')
    ->toExtend('Illuminate\Support\Facades\Facade');

arch('the Client implements the CloudflareStreamVideoInterface contract')
    ->expect('Modularavel\CloudflareStreamVideo\Client')
    ->toImplement(CloudflareStreamVideoInterface::class);

arch('enums are pure class enums')
    ->expect('Modularavel\CloudflareStreamVideo\Enums\VideoStatus')
    ->toBeEnum()
    ->and('Modularavel\CloudflareStreamVideo\Enums\UploadType')
    ->toBeEnum();

arch('exceptions extend the base CloudflareStreamException')
    ->expect([
        'Modularavel\CloudflareStreamVideo\Exceptions\CloudflareStreamException',
        'Modularavel\CloudflareStreamVideo\Exceptions\InvalidSigningKeyException',
        'Modularavel\CloudflareStreamVideo\Exceptions\SignatureExpiredException',
    ])->toExtend('Modularavel\CloudflareStreamVideo\Exceptions\CloudflareStreamException');

arch('models are concrete classes')
    ->expect('Modularavel\CloudflareStreamVideo\Models\Video')
    ->not->toBeInterface()
    ->and('Modularavel\CloudflareStreamVideo\Models\DirectUpload')
    ->not->toBeInterface();

arch('artisan commands extend Illuminate Console Command')
    ->expect([
        'Modularavel\CloudflareStreamVideo\Console\Commands\CloudflareStreamVideoCommand',
        'Modularavel\CloudflareStreamVideo\Console\Commands\ImportVideoCommand',
        'Modularavel\CloudflareStreamVideo\Console\Commands\SyncVideosCommand',
        'Modularavel\CloudflareStreamVideo\Console\Commands\GenerateSignedUrlCommand',
    ])->toExtend('Illuminate\Console\Command');

arch('blade components use class-based components')
    ->expect('Modularavel\CloudflareStreamVideo\View\Components\CloudflareStreamPlayer')
    ->toExtend('Illuminate\View\Component');
