<?php

declare(strict_types=1);

/**
 * Cloudflare Stream Video Package - Route stub file
 *
 * This file intentionally contains only commented-out route examples. The Cloudflare Stream
 * Video package is designed to be non-intrusive: primary interaction happens through the
 * Facade and Artisan commands rather than pre-defined routes, so your application's
 * route structure stands unmodified unless you explicitly opt in here.
 *
 * If you DO want the package to expose routes (for example, a webhook endpoint or
 * a lightweight status polling route), uncomment the lines below and ensure the route
 * middleware stack matches your application's requirements.
 */

// use Illuminate\Support\Facades\Route;

// Route::group(['prefix' => 'cloudflare-stream-video'], function () {
//     // A simple health-check endpoint verifying the package's API token is valid.
//     Route::get('status', function (\Modularavel\CloudflareStreamVideo\CloudflareStreamVideo $stream) {
//         return response()->json([
//             'configured' => true,
//             'has_signer' => $stream->hasSigner(),
//         ]);
//     })->middleware(['web']);
// });
