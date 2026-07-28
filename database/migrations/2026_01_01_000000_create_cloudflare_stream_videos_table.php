<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Database migration for the cloudflare_stream_videos table.
 *
 * This table acts as a local cache for Cloudflare Stream video metadata so that
 * your application can query and sort video records without making additional
 * outbound API calls on every request.
 *
 * The table is kept lean and is refreshed in sync via the provided
 * `cloudflare-stream-video:sync` Artisan command. If you only ever interact
 * with Cloudflare Stream through the REST API client, you may omit publishing
 * or running this migration entirely.
 *
 * To publish and run:
 *   php artisan vendor:publish --tag="cloudflare-stream-video-migrations"
 *   php artisan migrate
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cloudflare_stream_videos', function (Blueprint $table) {
            // The Cloudflare-assigned UID is used as the primary identifier.
            $table->string('uid')->primary();
            $table->string('id')->unique(); // Legacy video UUID - kept for backwards compatibility.
            $table->string('status')->index(); // Processing state: ready, inprogress, error, etc.
            $table->string('thumbnail')->nullable(); // URI to the encoded thumbnail image.
            $table->string('preview')->nullable(); // URI to the Cloudflare preview/watch page.
            $table->json('playback')->nullable(); // Associative JSON blob of HLS/DASH manifest URLs.
            $table->json('meta')->nullable(); // User-defined metadata key-value object.
            $table->unsignedInteger('duration')->default(0); // Video duration in seconds (-1 when unknown).
            $table->boolean('require_signed_urls')->default(false);
            $table->string('scheduled_deletion')->nullable(); // ISO-8601 datetime or null.
            $table->json('allowed_origins')->nullable(); // Permitted embed origins.
            $table->string('watermark_uid')->nullable(); // Applied watermark profile UID.
            $table->string('uploaded')->nullable(); // ISO-8601 upload datetime.
            $table->string('created')->nullable(); // ISO-8601 creation datetime.
            $table->json('input')->nullable(); // Input video width/height.
            $table->json('public_details')->nullable(); // Public share channels, titles, etc.
            $table->timestamps(); // Laravel standard created_at / updated_at timestamps.

            // Indexes to speed up common lookups by creator or date range polling.
            $table->index(['created']);
            $table->index(['status']);
            $table->index(['watermark_uid']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cloudflare_stream_videos');
    }
};
