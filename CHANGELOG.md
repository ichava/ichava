# Changelog

All notable changes to `ichava/ichava` follow [Keep a Changelog](https://keepachangelog.com/en/1.0.0/) and [Semantic Versioning](https://semver.org/).

## [1.0.0] — 2026-05-03

### Added

- Initial release.
- Multi-icon-set registry with auto-discovery and lifecycle events.
- Built-in SVG sanitiser (DOM allow-list — XSS, XXE, polyglot-attack safe) plus response-hardening headers on the `/icons/{id}/svg` endpoint.
- Database-backed icon indexing with PostgreSQL full-text search and MySQL fallback.
- Queue-driven seeding pipeline (`ichava:database seed`) with multi-level deduplication, smart change detection, and Horizon integration.
- REST API for browsing icons, packages, terms, and statistics.
- Vue 3 / shadcn-vue icon-browser SPA mounted at `/{prefix}/icons`.
- Fluent `ichava()` global helper with method chaining (class, style, color, size, ARIA, deferred-loading helpers).
- Generic `<x-ichava::icon>` Blade component plus bundled `<x-ichava::ichava-test-icons>` and `<x-ichava::ichava-ui-icons>` components.
- Per-app custom icon set registration via `config('ichava.custom-icons.sets')` — no service provider required.
- `Support\ServiceProvider` base class for distributing custom icon packages with a documented lifecycle contract.
- Manifest pre-compilation (`ichava:cache generate`) for fast production lookups.
- Configurable log directory through `ICHAVA_LOG_PATH` (defaults to `storage/logs`).
- `.dev/shadcn_vue_installer.sh` helper for managing the icon-browser SPA's component dependencies.
