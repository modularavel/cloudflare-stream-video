# Release Notes

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] — 2026-07-28

### Added

- Full Cloudflare Stream REST API client (`Client`) with `requestAsync` for parallel/agent-based batch operations
- `Video` and `DirectUpload` domain models with `fromApi()` hydration and `toArray()` serialization
- `VideoStatus` and `UploadType` enums with API state mapping and helper predicates
- `Signer` class for HMAC-SHA256 signed URL/token generation and embed URL construction
- `CloudflareStreamVideo` facade target class with lazy client/signer resolution
- `CloudflareStreamVideoServiceProvider` with config merging, view namespace, translation loading, and command registration
- Config publishing support (`cloudflare-stream-video-config` tag)
- Blade player component (`cloudflare-stream-video::components.player`) with responsive iframe wrapper
- Four Artisan commands: `cloudflare-stream-video:placeholder`, `cloudflare-stream-video:import`, `cloudflare-stream-video:sync`, `cloudflare-stream-video:sign`
- `GenerateSignedUrlCommand` with `--expires` flag support — 2026-07-28
- `ImportVideoCommand` with `--meta` option support — 2026-07-28
- `SyncVideosCommand` for batch video synchronization — 2026-07-28
- Comprehensive Pest test suite: Unit, Feature, Browser, and Architecture tests — 2026-07-28
- GitHub Actions CI workflow with parallel Pint, PHPStan, and Pest execution — 2026-07-28
- Automated changelog generation via GitHub Actions — 2026-07-28
- Watermark management: `Watermark` model, full CRUD client methods (`createWatermark`, `listWatermarks`, `getWatermark`, `updateWatermark`, `deleteWatermark`), apply/remove watermark on videos, and `WatermarkCommand` Artisan command — 2026-07-28
- Webhook integration: `StreamWebhookController` for receiving Cloudflare Stream notifications, `ProcessStreamWebhookJob` background job for async processing, `StreamVideoProcessed` event for broadcasting completion, webhook route registration, and `cloudflare_stream_webhooks` migration for auditing — 2026-07-28
- Webhook signature verification using HMAC-SHA256 with configurable secret — 2026-07-28
- Config entries for watermark defaults and webhook secret/route — 2026-07-28

### Changed

- Renamed `setHttpFactory()` to `setHttp()` in Client for clarity — 2026-07-28
- Updated `phpstan.neon.dist` with `configDirectories` and `noEnvCallsOutsideOfConfig` settings — 2026-07-28
- Improved Video model docblock with full `@property-read` annotations — 2026-07-28
- Fixed Video `fromApi()` to extract `status.state` from the status detail object — 2026-07-28
- Fixed playback URL normalization to use `(string)` casts instead of `(array)` — 2026-07-28
- Added watermark configuration section to published config — 2026-07-28
- Added webhook configuration section to published config — 2026-07-28

### Fixed

- PHPStan errors: removed unused `$app` property, fixed `HttpFactory` import, added `$defaults` property declaration — 2026-07-28
- PHPStan `nullCoalesce.offset` in Video `fromApi()` playback normalization — 2026-07-28
- PHPStan `cast.string` in command argument handling — 2026-07-28
- PHPStan `constructor.unusedParameter` in CloudflareStreamVideo — 2026-07-28
- PHPStan `argument.type` in CloudflareStreamPlayer render method — 2026-07-28
- Test failures: fixed enum test data provider format, Signer Carbon-to-string conversion, blade template undefined variables, service provider config merge, ArchTest API methods — 2026-07-28
