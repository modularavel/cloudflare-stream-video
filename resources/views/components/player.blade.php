@php
/**
 * Blade view: cloudflare-stream-video::components.player
 *
 * Renders a responsive iframe wrapper around the Cloudflare Stream embed player.
 *
 * Variables provided by the CloudflareStreamPlayer component class:
 *   - $videoUid   (string)  Cloudflare-assigned video UID for PUBLIC (unsigned) embeds.
 *   - $signed     (bool)    When true, $embedUrl contains a full signed Cloudflare URL.
 *   - $embedUrl   (string)  Pre-resolved embed URL. Is a plain UID for unsigned playback,
 *                           or a full https://...cloudflarestream.com/{token}/iframe URL for signed playback.
 *   - $width      (string)  CSS width for the responsive wrapper (default: "100%").
 *   - $height     (string)  CSS height in pixels or percentage for the inner iframe (default: "360px").
 *   - $class      (string)  Extra CSS classes for the wrapper div.
 */
@endphp

@php
    // Provide sensible defaults when attributes are omitted by the caller.
    $width       = $width ?? '100%';
    $height      = $height ?? '360px';
    $class       = $class ?? '';
    $signed      = $signed ?? false;
    $embedUrl    = $embedUrl ?? $videoUid;
    $videoUid    = $videoUid ?? '';

    // Parse the numeric part of the height value to derive a rough aspect-ratio percentage.
    // If height is "360px", we derive a responsive padding-bottom of roughly 62.5%
    // (a 16:9 convention) so the iframe scales fluidly with its container width.
    $numericHeight = (int) preg_replace('/[^0-9]/', '', $height);
    $aspectRatio   = $numericHeight > 0 ? round(($numericHeight / 1920) * 100, 2) : 56.25;

    // When the embed URL is a plain UID (unsigned mode), use the generic embed domain.
    // When it is a full URL (signed mode), extract the host from the URL.
    $host = $signed ? (parse_url($embedUrl, PHP_URL_HOST) ?: 'embed.videodelivery.net') : 'embed.videodelivery.net';
@endphp

<div
    class="cloudflare-stream-player {{ $class }}"
    style="
        position: relative;
        padding-bottom: {{ $aspectRatio }}%;
        height: 0;
        overflow: hidden;
        max-width: {{ $width }};
        margin: 0 auto;
        background-color: #000;
    "
    data-cloudflare-stream-uid="{{ $videoUid }}"
    data-cloudflare-stream-signed="{{ $signed ? 'true' : 'false' }}"
>
    <iframe
        src="https://{{ $host }}/embed/iframe/{{ $embedUrl }}"
        loading="lazy"
        allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture;"
        allowfullscreen
        style="
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 0;
        "
        title="Cloudflare Stream video player: {{ $videoUid }}"
    ></iframe>
</div>