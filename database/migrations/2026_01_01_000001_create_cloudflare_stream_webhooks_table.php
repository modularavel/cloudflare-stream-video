<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create the cloudflare_stream_webhooks table.
 *
 * This table stores incoming Cloudflare Stream webhook notifications
 * for auditing, debugging, and replay purposes. Each record captures
 * the raw event type, video UID, and payload so that consumers can
 * trace webhook processing history.
 *
 * The table is intentionally simple to avoid coupling with the
 * application's existing schema. Consumers can add indexes or
 * columns as needed for their specific use case.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cloudflare_stream_webhooks', function (Blueprint $table): void {
            $table->id();

            // The Cloudflare Stream event type (e.g. "video.ready", "video.error").
            $table->string('event_type')->index();

            // The Cloudflare-assigned video UID from the webhook payload.
            $table->string('video_uid')->index();

            // The raw webhook payload as JSON for auditing and debugging.
            $table->json('payload')->nullable();

            // Whether the webhook has been processed by the background job.
            $table->boolean('processed')->default(false);

            // Timestamps for created_at and updated_at.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cloudflare_stream_webhooks');
    }
};
