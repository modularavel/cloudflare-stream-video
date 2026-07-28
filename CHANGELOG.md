# Release Notes

## [Unreleased](https://github.com/modularavel/cloudflare-stream-video/compare/v0.1.0...1.x)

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
- `GenerateSignedUrlCommand` with `--expires` flag support
- `ImportVideoCommand` with `--meta` option support
- `SyncVideosCommand` for batch video synchronization
- Comprehensive Pest test suite: Unit, Feature, Browser, and Architecture tests
- GitHub Actions CI workflow with parallel Pint, PHPStan, and Pest execution
- Automated changelog generation via GitHub Actions
- Watermark management: `Watermark` model, full CRUD client methods (`createWatermark`, `listWatermarks`, `getWatermark`, `updateWatermark`, `deleteWatermark`), apply/remove watermark on videos, and `WatermarkCommand` Artisan command
- Webhook integration: `StreamWebhookController` for receiving Cloudflare Stream notifications, `ProcessStreamWebhookJob` background job for async processing, `StreamVideoProcessed` event for broadcasting completion, webhook route registration, and `cloudflare_stream_webhooks` migration for auditing
- Webhook signature verification using HMAC-SHA256 with configurable secret
- Config entries for watermark defaults and webhook secret/route

### Changed
- Renamed `setHttpFactory()` to `setHttp()` in Client for clarity
- Updated `phpstan.neon.dist` with `configDirectories` and `noEnvCallsOutsideOfConfig` settings
- Improved Video model docblock with full `@property-read` annotations
- Fixed Video `fromApi()` to extract `status.state` from the status detail object
- Fixed playback URL normalization to use `(string)` casts instead of `(array)`
- Added watermark configuration section to published config
- Added webhook configuration section to published config

### Fixed
- PHPStan errors: removed unused `$app` property, fixed `HttpFactory` import, added `$defaults` property declaration
- PHPStan `nullCoalesce.offset` in Video `fromApi()` playback normalization
- PHPStan `cast.string` in command argument handling
- PHPStan `constructor.unusedParameter` in CloudflareStreamVideo
- PHPStan `argument.type` in CloudflareStreamPlayer render method
- Test failures: fixed enum test data provider format, Signer Carbon-to-string conversion, blade template undefined variables, service provider config merge, ArchTest API methods
