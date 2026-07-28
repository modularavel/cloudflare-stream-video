<?php

declare(strict_types=1);

/**
 * Cloudflare Stream Video Package Configuration
 *
 * Publish this file to your application's config directory using:
 *
 *   php artisan vendor:publish --tag="cloudflare-stream-video-config"
 *
 * After publishing, edit the values below to match your Cloudflare account credentials
 * and preferences. Values set via the Cloudflare Stream dashboard or environment
 * variables will override the defaults defined here.
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Cloudflare Account ID
    |--------------------------------------------------------------------------
    |
    | Your Cloudflare account identifier. This is available in the Cloudflare
    | dashboard under "Account Home" -> "Account ID" or via the API.
    |
    | You may set this via the CLOUDFLARE_STREAM_ACCOUNT_ID environment variable.
    |
    */

    'account_id' => env('CLOUDFLARE_STREAM_ACCOUNT_ID', ''),

    /*
    |--------------------------------------------------------------------------
    | Cloudflare API Token
    |--------------------------------------------------------------------------
    |
    | A Cloudflare API token with at least the "Stream Edit" permission for
    | write operations (upload, update, delete) or "Stream Read" for read-only
    | operations. Create a new token at:
    | https://dash.cloudflare.com/profile/api-tokens
    |
    | You may set this via the CLOUDFLARE_STREAM_API_TOKEN environment variable.
    |
    */

    'api_token' => env('CLOUDFLARE_STREAM_API_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Request Timeout (Seconds)
    |--------------------------------------------------------------------------
    |
    | The maximum time in seconds that the HTTP client will wait for a response
    | from the Cloudflare Stream API before timing out. Larger uploads and
    | enumerations of very large video libraries may require longer timeouts.
    |
    */

    'timeout' => (int) env('CLOUDFLARE_STREAM_TIMEOUT', 120),

    /*
    |--------------------------------------------------------------------------
    | Default Request Body Values
    |--------------------------------------------------------------------------
    |
    | Key-value pairs automatically merged into every outgoing API request body.
    | Use this to apply defaults such as standard creators, watermarks, or
    | max duration limits that should apply across all uploads in your application.
    |
    */

    'defaults' => [
        // Example: 'meta' => ['source' => 'laravel-package'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Signed URL Configuration
    |--------------------------------------------------------------------------
    |
    | Enable signing of playback URLs to restrict video access. When enabled, the
    | Signer interface becomes available and signed tokens will be generated using
    | the HMAC-SHA256 algorithm with the provided signing key.
    |
    | Configure your signing key in the Cloudflare Stream dashboard under
    | Settings -> Stream -> Signed URLs.
    |
    */

    'require_signed_urls' => (bool) env('CLOUDFLARE_STREAM_REQUIRE_SIGNED_URLS', false),

    /*
    |--------------------------------------------------------------------------
    | Signing Key
    |--------------------------------------------------------------------------
    |
    | The HMAC-SHA256 signing key shared between your application and Cloudflare
    | Stream. This is used to generate signed playback tokens that Cloudflare can
    | verify without accessing your application's data.
    |
    | WARNING: Treat this key as any other secret — never commit it to version
    | control. Prefer setting it via environment variables or a secrets manager.
    |
    | You may set this via the CLOUDFLARE_STREAM_SIGNING_KEY environment variable.
    |
    */

    'signing_key' => env('CLOUDFLARE_STREAM_SIGNING_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Customer Domain
    |--------------------------------------------------------------------------
    |
    | Your Cloudflare Stream customer domain. Used when building signed embed
    | URL shortcuts through the s::signedEmbedUrl() helper. If left as an empty
    | string, a generic embed.videodelivery.net URL will be used.
    |
    | You may set this via the CLOUDFLARE_STREAM_CUSTOMER_DOMAIN environment variable.
    |
    */

    'customer_domain' => env('CLOUDFLARE_STREAM_CUSTOMER_DOMAIN', ''),

    /*
    |--------------------------------------------------------------------------
    | Watermark Configuration
    |--------------------------------------------------------------------------
    |
    | Cloudflare Stream supports watermark overlays that can be applied to
    | videos during playback. Watermarks are managed per-account and
    | associated with videos via their UID.
    |
    | Set the default watermark position and opacity here, or override
    | per-watermark when creating or applying them.
    |
    */

    'watermark' => [
        'default_position' => 'bottom-right',
        'default_opacity' => 1.0,
        'default_width' => 0,
        'default_height' => 0,
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Configuration
    |--------------------------------------------------------------------------
    |
    | Cloudflare Stream can send webhook notifications when video processing
    | events occur (e.g. ready, error). Configure the webhook secret and
    | the route path that will receive these notifications.
    |
    | The webhook secret is used to verify that incoming requests genuinely
    | originate from Cloudflare Stream and have not been tampered with.
    |
    | You may set these via environment variables:
    |   CLOUDFLARE_STREAM_WEBHOOK_SECRET
    |   CLOUDFLARE_STREAM_WEBHOOK_ROUTE
    |
    */

    'webhook' => [
        'secret' => env('CLOUDFLARE_STREAM_WEBHOOK_SECRET', ''),
        'route' => env('CLOUDFLARE_STREAM_WEBHOOK_ROUTE', 'cloudflare-stream-video/webhook'),
    ],
];
