[← Back to README](../README.md)

---

# Environment Variables

Every `ICHAVA_*` env key the package reads at runtime, grouped by area, with default value, effect, and the `config('ichava.*')` path it drives. Copy the keys you need from [`.env.example`](../.env.example) into your application's `.env`.

## Identity / asset versioning

| Key | Default | Effect | Config |
|---|---|---|---|
| `ICHAVA_VERSION` | `time()` (boot) | Cache-busting token appended to published asset URLs. Pin to a build tag in production. | `ichava.version` |

## PHP runtime tuning

Applied at provider registration so heavy operations (seeding 100k+ icons, batch processing) get the headroom they need.

| Key | Default | Effect | Config |
|---|---|---|---|
| `ICHAVA_MEMORY_LIMIT` | `2G` | `memory_limit` for Ichava operations. | `ichava.runtime.memory_limit` |
| `ICHAVA_MAX_EXECUTION_TIME` | `0` (unlimited) | `max_execution_time`; recommended for bulk seeding. | `ichava.runtime.max_execution_time` |
| `ICHAVA_DISABLE_TELESCOPE_QUEUE` | `true` | Skip Telescope during queue jobs to avoid memory leaks. | `ichava.runtime.disable_telescope_in_queue` |
| `ICHAVA_MAX_FILE_SIZE` | `MAX_SVG_FILE_SIZE` constant | Top-level guard read by `SvgDriver` before loading from disk (bytes). | `ichava.max_file_size` |

## Vite dev server

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_VITE_DEV` | `true` | Use Vite dev server for live editing in `local`. Auto-disabled in production. |

## Multi-domain support

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_DOMAINS` | empty (every domain) | Comma-separated domains to restrict the package to (e.g. `app.test,admin.test`). |

## Database

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_DATABASE_ENABLED` | `true` | Master switch for the database-backed indexing. |
| `ICHAVA_AUTO_SYNC` | `true` | Watch for filesystem changes and re-sync. |
| `ICHAVA_SYNC_INTERVAL` | `DB_SYNC_INTERVAL` constant | Seconds between filesystem fingerprint checks. |
| `ICHAVA_AUTO_SEED` | `false` | Auto-seed icons on package registration. **Disabled by default** — prefer `php artisan ichava:database seed`. |
| `ICHAVA_USE_QUEUE` | `true` | Run seeding via Laravel queue (recommended for large sets). |
| `ICHAVA_QUEUE_CONNECTION` | `null` | Override the queue connection used for seeding. |
| `ICHAVA_BATCH_SIZE` | `1000` | Icons per seeding job. Smaller = lower memory per job, more jobs. |
| `ICHAVA_SMART_QUEUE_THRESHOLD` | `5000` | Above this count `--sync` mode is rejected unless explicitly forced. |
| `ICHAVA_SEARCH_STRATEGY` | `simple` | One of `simple` · `multilingual` · `single`. |
| `ICHAVA_SEARCH_LANGUAGE` | `simple` | PostgreSQL FTS dictionary used by the `single`/`multilingual` strategies. |

## Manifest (production caching)

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_MANIFEST_ENABLED` | `true` | Use the pre-compiled manifest when available. |
| `ICHAVA_MANIFEST_PATH` | `bootstrap/cache/ichava-manifest.php` | Filesystem location of the manifest. |
| `ICHAVA_MANIFEST_AUTO_REBUILD` | `APP_ENV === local` | Rebuild the manifest automatically in dev. |

## Default + fallback icons

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_DEFAULT_SET` | `test` | Set used when an icon path omits the package prefix. |
| `ICHAVA_FALLBACK_ICON` | `null` | Fully-qualified icon path rendered when an icon can't be resolved. |

## Browser UI (`/{prefix}/icons`)

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_BROWSER_PREFIX` | `ichava` | URL prefix segment. Browser mounted at `/{prefix}/icons`. |
| `ICHAVA_BROWSER_PER_PAGE` | `BROWSER_PER_PAGE` constant | Default page size in the browser grid. |
| `ICHAVA_BROWSER_CACHE` | `DEFAULT_CACHE_TTL` constant | Discovery cache TTL (seconds). |

## Blade components

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_COMPONENTS_ENABLED` | `true` | Master switch for Blade component registration. |
| `ICHAVA_TEST_COMPONENT_ENABLED` | `APP_ENV === local` | Register the bundled test/UI icon components. |

## REST API

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_API_PRETTY_PRINT` | `true` | Indented JSON responses. |
| `ICHAVA_API_CORS_ENABLED` | `true` | Apply CORS headers from the `ichava.api` middleware group. |
| `ICHAVA_API_CORS_ORIGINS` | `*` | `Access-Control-Allow-Origin`. Override to your host's `app.url` in production. |

## Security

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_MAX_REQUEST_SIZE` | `1048576` | Maximum request body in bytes (1 MiB). |

## Rate limiting

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_RATE_LIMITING_ENABLED` | `false` | Master switch for `ichava.api`/`ichava.web` throttle middleware. |
| `ICHAVA_BROWSER_RATE_LIMIT` | `300` | Browser route limit (req/min). |
| `ICHAVA_API_RATE_LIMIT` | `600` | JSON-API route limit (req/min). |
| `ICHAVA_API_FLOOR` | `300` | Global throttle floor on the `ichava.api` middleware group. |

## Logging

Channels are auto-registered with Laravel's logging system on boot — no `config/logging.php` edit required.

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_LOGGING_ENABLED` | `true` | Master switch. |
| `ICHAVA_LOG_CHANNEL` | `ichava` | General-channel name. |
| `ICHAVA_SEEDING_LOG_CHANNEL` | `ichava-icons` | Seeding-channel name. |
| `ICHAVA_QUEUE_LOG_CHANNEL` | `ichava-queue` | Queue-channel name. |
| `ICHAVA_LOG_LEVEL` | `warning` | Level for the general channel (`debug`/`info`/`warning`/`error`). |
| `ICHAVA_SEEDING_LOG_LEVEL` | `info` | Level for the seeding channel. |
| `ICHAVA_QUEUE_LOG_LEVEL` | `info` | Level for the queue channel. |
| `ICHAVA_LOG_RETENTION_DAYS` | `LOG_RETENTION_DAYS` constant | Daily-rotation retention. |
| `ICHAVA_LOG_AUTO_CLEANUP` | `true` | Enable the daily cleanup job. |
| `ICHAVA_LOG_CLEANUP_TIME` | `03:00` | 24h time-of-day for the daily cleanup. |
| `ICHAVA_LOG_DEDUP_TTL` | `300` | Suppress duplicate log messages for this many seconds. |
| `ICHAVA_LOG_REQUESTS` | `false` | Log request entries (only with `APP_DEBUG=true`). |
| `ICHAVA_LOG_AUTH_DEBUG` | `false` | Log auth-flow detail (only with `APP_DEBUG=true`). |
| `ICHAVA_LOG_SESSION_DEBUG` | `false` | Log session-lifecycle detail (only with `APP_DEBUG=true`). |
| `ICHAVA_LOG_SECURITY` | `true` | Emit security-event log lines. |
| `ICHAVA_LOG_PERFORMANCE` | `false` | Emit performance-threshold log lines. |
| `ICHAVA_PERFORMANCE_THRESHOLD` | `PERFORMANCE_THRESHOLD_MS` constant | Operations slower than N ms get logged. |
| `ICHAVA_LOG_PATH` | `storage_path('logs')` | Override the directory the package writes log files to. Absolute paths used as-is; relative paths resolved against `base_path()`. |

### Log path resolution

The package writes three rotating files: `ichava.log`, `ichava-icons.log`, `ichava-queue.log`. Their directory comes from:

1. `ICHAVA_LOG_PATH` if set (absolute or relative to `base_path()`).
2. Otherwise `storage_path('logs')` — Laravel-standard.

Daily rotation appends `-YYYY-MM-DD` before `.log`, e.g. `ichava-2026-05-03.log`.

The resolution rule is implemented once in `Simtabi\Laranail\Ichava\Support\Helpers::logPath()` and is the **only** place this logic should live. Use it from any package code that needs to compute a log file path so behaviour stays consistent with `config/ichava.php`:

```php
use Simtabi\Laranail\Ichava\Support\Helpers;

Helpers::logPath();                    // → /abs/path/to/storage/logs (or override)
Helpers::logPath('ichava.log');        // → /abs/path/to/storage/logs/ichava.log
Helpers::logPath('audit/icons.log');   // joined safely against the resolved dir
```

If `ICHAVA_LOG_PATH` is unset *and* `storage_path()` is unavailable (e.g. tests bootstrapping outside Laravel), the helper falls back to `sys_get_temp_dir()`. Don't re-implement this resolution inline in providers, commands, or jobs — call the helper.

## Queue

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_QUEUE_NAME` | `ichava-icons` | Queue name for icon-seeding jobs. |
| `ICHAVA_QUEUE_STAGGER_DELAY` | `QUEUE_STAGGER_DELAY` constant | Seconds between consecutive job dispatches. |
| `ICHAVA_QUEUE_TIMEOUT` | `QUEUE_TIMEOUT` constant | Per-job timeout (seconds). |
| `ICHAVA_QUEUE_RETRIES` | `QUEUE_RETRIES` constant | Per-job retry count. |
| `ICHAVA_PROGRESS_TTL` | `PROGRESS_TTL` constant | TTL for cached `JobProgressTracker` state. |

## Horizon supervisor

The package auto-registers a Horizon supervisor for the `ichava-icons` queue when Horizon is installed.

| Key | Default | Effect |
|---|---|---|
| `ICHAVA_HORIZON_AUTO_REGISTER` | `true` | Automatic supervisor registration. |
| `ICHAVA_HORIZON_CONNECTION` | `redis` | Queue connection used by the supervisor. |
| `ICHAVA_HORIZON_BALANCE` | `simple` | Balance strategy. |
| `ICHAVA_HORIZON_MAX_PROCESSES` | `25` | Max parallel worker processes. |
| `ICHAVA_HORIZON_MEMORY` | `256` | Memory ceiling per worker (MiB). |

---

← Previous: [Configuration](configuration.md) · [Back to README](../README.md) · Next: [Registering Custom Icon Sets](custom-icon-sets.md) →
