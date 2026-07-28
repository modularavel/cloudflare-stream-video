<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modularavel\CloudflareStreamVideo\Http\Controllers\StreamWebhookController;

/**
 * Cloudflare Stream Webhook Routes
 *
 * These routes receive webhook notifications from Cloudflare Stream
 * when video processing events occur (e.g. ready, error).
 *
 * The webhook endpoint is protected by a signature verification middleware
 * that validates the request originated from Cloudflare Stream using
 * the configured webhook secret.
 *
 * Route: POST /cloudflare-stream-video/webhook
 *
 * The incoming payload is dispatched to a background job (ProcessStreamWebhookJob)
 * which handles the actual processing, broadcasting a completion event,
 * and updating the relevant video record in the database.
 */
Route::post(
    config('cloudflare-stream-video.webhook.route', 'cloudflare-stream-video/webhook'),
    StreamWebhookController::class,
)->name('cloudflare-stream-video.webhook');
