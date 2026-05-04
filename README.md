# Ichava Icon Management System

A flexible, extensible, and powerful icon management system for Laravel applications with built-in SVG sanitization, optimization, and support for multiple icon sets.

**Version**: `1.0.0` — initial public release.

---

## Features

### Core
- 🎨 **Multiple icon sets** — register and use icon sets from different providers side-by-side.
- 🔒 **Security first** — built-in SVG sanitization with a strict allow-list (XSS, XXE, polyglot-attack safe).
- ⚡ **High performance** — icon caching, SVG optimization, database indexing, and a pre-built manifest for production lookups.
- 🧩 **Blade components** — use icons as first-class Blade components.
- 🎯 **Type-safe** — full type hints and IDE autocomplete.
- 💪 **Fluent API** — method chaining via the global `ichava()` helper.
- 🔍 **Icon browser** — search, preview, and copy icons from every installed package.
- 📊 **REST API** — JSON API for icon management.

### Architecture
- ✅ **Parallel processing** — seed 100k+ icons across multiple queue workers.
- ✅ **Memory efficient** — each seeding job handles only ~1000 icons.
- ✅ **Multi-level deduplication** — DB, file-hash, and application-level guards.
- ✅ **Smart change detection** — only update icons when file content or metadata changes.
- ✅ **Zero circular dependencies** — clean, maintainable wiring.
- ✅ **Dependency injection** — proper DI throughout.
- ✅ **Centralized logging** — dedicated channels for icons, queue, and general.
- ✅ **PostgreSQL full-text search** — fast icon search with triggers.

---

## Requirements

- **PHP** 8.3 or higher
- **Laravel** 10, 12, or 13+
- **PostgreSQL** (recommended, full-text search) or **MySQL 8+**

---

## Installation

```bash
composer require ichava/ichava
```

Publish the configuration:

```bash
php artisan vendor:publish --tag=ichava-config
```

Run the migrations:

```bash
php artisan migrate
```

Seed the icon database (recommended; auto-seed is disabled by default — see [Database Seeding](docs/database-seeding.md)):

```bash
php artisan ichava:database seed
```

---

## Quick Start

```blade
{{-- Slash form --}}
<x-ichava::icon name="ichava/ui-icons::ui-icons/check" class="w-6 h-6" />

{{-- Dot form (auto-normalized to slash internally) --}}
<x-ichava::icon name="ichava/ui-icons::ui-icons.check" class="w-6 h-6" />

{{-- Helper with fluent chain --}}
{{ ichava('vendor/your-icons::category/icon-name')->color('#FFD700')->class('w-5 h-5') }}
```

The icon browser ships at `/{prefix}/icons` (default prefix: `ichava`). Visit `http://your-app.test/ichava/icons` after migration to browse + copy icons.

For deeper coverage of every topic, follow the documentation links in the next section.

---

## Documentation

The full documentation lives under [`docs/`](docs/). Read it in order if you're new to the package, or jump to the topic you need.

| Topic                                                           | Description |
|-----------------------------------------------------------------|---|
| [Architecture](docs/architecture.md)                            | Service-provider hierarchy, registered services, package configuration mechanics, RuntimeConfigurator, IchavaRegistrar, events & lifecycle. |
| [Security](docs/security.md)                                    | SVG sanitization, response-hardening headers, path safety, mass-assignment guards, hybrid API stack. |
| [Icon Path Format](docs/icon-path-format.md)                    | The `vendor/package::category/icon-name` grammar (slash + dot forms), separators, examples. |
| [Global Helper Function](docs/global-helper.md)                 | `ichava()` fluent API — class, style, color, size, accessibility helpers, deferred loading. |
| [Database Seeding](docs/database-seeding.md)                    | Multi-level deduplication, change detection, queue workers, Horizon, statistics, programmatic API. |
| [API Endpoints](docs/api-endpoints.md)                          | REST endpoints for icons, packages, terms, statistics. |
| [Blade Components](docs/blade-components.md)                    | The generic `<x-ichava::icon>` and the bundled test/UI icon components. |
| [Configuration](docs/configuration.md)                          | The published `config/ichava.php` keys you'll most often touch. |
| [Environment Variables](docs/environment.md)                    | Every `ICHAVA_*` env key with default value, effect, and the config path it drives. |
| [Registering Custom Icon Sets](docs/custom-icon-sets.md)        | Add app-local icon sets via `ichava.custom-icons.sets` (no service provider required). |
| [Creating Custom Icon Packages](docs/creating-icon-packages.md) | Distribute a new icon set as its own composer package — service-provider contract, lifecycle rules, conventions. |
| [Artisan Commands Reference](docs/artisan-commands.md)          | Every `ichava:*` command with its sub-actions and flags. |
| [Troubleshooting](docs/troubleshooting.md)                      | Common issues and fixes. |
| [ShadCN VueJS Components Installer](docs/shadcn-installer.md)   | The `.dev/shadcn_vue_installer.sh` helper for the icon-browser SPA. |

---

## Contributing

Contributions are welcome — see [CONTRIBUTING.md](CONTRIBUTING.md) for the development setup, coding standards, and the local-monorepo workflow when working alongside the sibling icon packages.

---

## Security

Found a vulnerability? Please email **security@simtabi.com** privately rather than opening a public issue. Full disclosure policy and threat model in [SECURITY.md](SECURITY.md).

---

## License

Released under the [MIT License](LICENSE). 