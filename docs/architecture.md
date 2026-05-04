[← Back to README](../README.md)

---

## Architecture

Ichava is built on the Laranail Package Tools library (an enhanced Spatie fork). The ecosystem is split into a **core provider** and **child icon package providers**.

### Service Provider Hierarchy

```
IchavaServiceProvider          ← core, auto-discovered, registers all services
└── Support\ServiceProvider    ← abstract base for ALL icon packages
    ├── Simtabi\Laranail\Ichava\TablerIcons\Providers\IconsServiceProvider
    ├── Simtabi\Laranail\Ichava\IconsBundle\Providers\IconsServiceProvider
    ├── Simtabi\Laranail\Ichava\MetronicIcons\Providers\IconsServiceProvider
    └── YourVendor\YourPackageIcons\Providers\IconsServiceProvider
```

> **Rule:** Child icon packages extend `Simtabi\Laranail\Ichava\Support\ServiceProvider`, never `IchavaServiceProvider` directly.

### What `IchavaServiceProvider` Registers

**Core Singletons** (registered in dependency order):

| Binding | Alias | Purpose |
|---|---|---|
| `SvgProcessingService` | — | SVG processing pipeline |
| `IchavaLogger` | `ichava.logger` | Structured logging |
| `PathResolver` | — | Icon path parsing |
| `SvgDriver` | — | SVG file loading & rendering |
| `IconCacheService` | `ichava.cache` | Unified icon caching |
| `IconRegistry` | — | Package & icon set management |
| `IconWatcherService` | — | File-change monitoring |
| `IconDiscoveryService` | — | Icon browsing & search |
| `IconPreferenceService` | — | Per-user icon preferences |
| `IchavaLifecycleManager` | — | Boot lifecycle management |
| `DeferredIconsRegistry` | — | SVG `<symbol>` sprite pool |
| `ConfigurationService` | — | Config helper (no dependents) |
| `DatabaseOperationsService` | — | Extracted from DB commands |
| `CacheOperationsService` | — | Extracted from cache commands |
| `InformationService` | — | Extracted from info commands |
| `IconsManifest` | — | Manifest generation & reading |
| `Ichava` | `ichava` | Facade backing class |
| `IconRenderer` | — | Fluent renderer (fresh per resolve) |

**Artisan Commands**:

| Command | Sub-actions |
|---|---|
| `ichava:database` | seed, seed:icons, seed:terms, migrate, unseed, refresh, truncate, stats |
| `ichava:cache` | clear, rebuild, refresh, generate, stats |
| `ichava:info` | packages, icons, languages, discover, stats, status |
| `ichava:job-status` | — |
| `ichava:watch` | — |
| `ichava:cleanup-logs` | — |
| `ichava:make-package` | — |
| `ichava:update-icons` | — |
| `ichava:inject-npm-scripts` | — |

**Blade Components & Directives**:

| Tag | Class | Notes |
|---|---|---|
| `<x-ichava::icon />` | `IconComponent` | Generic, works with any package |
| `<x-ichava::ichava-test-icons />` | `IchavaTestIconComponent` | Bundled test icons |
| `<x-ichava::ichava-ui-icons />` | `IchavaUiIconComponent` | Bundled UI icons |
| `<x-ichava::* />` | `View\Components\*` | Full class-based component namespace |
| `@ichava_defs` | `DeferredIconsRegistry` | Renders SVG `<defs>` pool |

**Routes**: `web` and `api` route files are auto-loaded. Domain-scoped routing is configured via `config('ichava.domains')`.

**Middleware Groups**:

| Group | Stack |
|---|---|
| `ichava.api` | `ichava.guard`, `ichava.session`, `ichava.security`, `ichava.json`, `ichava.log` |
| `ichava.web` | `web`, `ichava.validate` |

The API middleware stack uses **hybrid detection**: adds `web` middleware only when Laravel Sanctum + sessions are available, falls back to minimal stateless middleware otherwise. This means the package works in any Laravel application without additional configuration.

**Log Channels** (registered before any service that logs):

| Channel | File | Level env var |
|---|---|---|
| `ichava` | `storage/logs/ichava.log` | `ICHAVA_LOG_LEVEL` |
| `ichava-icons` | `storage/logs/ichava-icons.log` | `ICHAVA_SEEDING_LOG_LEVEL` |
| `ichava-queue` | `storage/logs/ichava-queue.log` | `ICHAVA_QUEUE_LOG_LEVEL` |

**Published Assets**:
- Config: `config/ichava.php` (`--tag=ichava-config`)
- Views, translations, migrations: auto-discovered
- Public: `public/vendor/ichava/` (`--tag=ichava-assets`)

### Package configuration mechanics

`IchavaServiceProvider::configurePackage()` runs before any bindings are registered (it's the packager's earliest lifecycle hook). It declares:

- the published config file (`config/ichava.php`)
- views, translations, and the web/api route files
- the `@ichava_defs` Blade directive
- all Artisan commands

Migrations are auto-discovered through `discoversMigrations()`, which uses the smart default `database/migrations` resolved from the package's calculated `basePath`. `runsMigrations()` ensures they run on `migrate` without an explicit publish step.

Public asset publishing is handled manually in `bootingPackage()` rather than via the packager's standard asset publishing — the packager expects `resources/dist`, but Ichava ships its bundled JS/CSS under `resources/assets/scripts` and `resources/assets/styles` (built by Vite). This is intentional and the manual publish maps the built artifacts into `public/vendor/ichava/` under the `ichava-assets` tag.

### `RuntimeConfigurator` — PHP Runtime Tuning

Heavy operations (seeding 100k+ icons, batch processing) require higher memory limits and longer timeouts. The Ichava core ships with a `RuntimeConfigurator` utility provided by the `laranail/packager` dependency.

```php
use Simtabi\Laranail\Packager\Package\Support\RuntimeConfigurator;

RuntimeConfigurator::make()
    ->memory('2G')
    ->timeout(0)
    ->disableTelescope()
    ->apply();
```

`IchavaServiceProvider::configureRuntimeSettings()` calls this automatically during `registeringPackage()`, reading `ichava.runtime.memory_limit`, `ichava.runtime.max_execution_time`, and `ichava.runtime.disable_telescope_in_queue` from config. No manual setup required.

See `Simtabi\Laranail\Packager\Package\Support\RuntimeConfigurator` for the full fluent API (preset factories like `forQueueJob()`, `forBatchProcessing()`, scoped `scope()` callbacks, Xdebug/Debugbar toggles, etc.).

### `IchavaRegistrar` — Bulk Registration Helper

Use `IchavaRegistrar` when a service provider manages **multiple icon set sub-directories** under a shared base path (e.g. a bundle with 70+ sets). It loops over the directories, skips missing ones, and optionally tracks statistics.

| Scenario | Recommended approach |
|---|---|
| Single directory | `$this->registerIconDirectory()` in `bootingPackage()` |
| 2–10 directories | `IchavaRegistrar` or `$this->registerBulkIconSets()` |
| 10+ / large bundle | `IchavaRegistrar` + `trackStatistics()->enableLogging()` |

> **Call stage:** Only call from `bootingPackage()`. `IconRegistry` is not bound until after the registration phase completes.

`packagePrefix`, `iconSetSuffix`, and `bladeNamespace` are **extensibility hooks** — stored on the registrar instance and available inside a custom `registerIconSet()` override. The default `registerIconSet()` only passes path + provider class to `IconRegistry::fromDirectory()`; it does not act on these properties itself.

### Icon-package scaffolding system

`MakeIconPackageCommand` (`make:icon-package`) generates new child icon packages from the stub tree at `stubs/icon-package/`. The scaffolder is built around three primitives:

1. **Auto-discovery walker.** A Symfony Finder walk treats every file under `stubs/icon-package/` (recursively, including dotfiles) as a stub. Adding or removing a stub is a one-step drop-in — there is no command-side file map to keep in sync.
2. **Optional `.stub` suffix.** A trailing `.stub` is stripped on copy when present; files without it (e.g. binary assets, `.editorconfig`) are copied verbatim.
3. **Mustache placeholders everywhere.** The same `{{token}}` syntax used in file contents also works inside path segments and filenames — one substitution language for both. Token resolution lives in `MakeIconPackageCommand::buildReplacements()`.

The replacement map deliberately exposes both lossy and safe vendor variants (`{{vendor}}`, `{{vendorStudly}}`, `{{vendorKebab}}`, `{{vendorSnake}}`) so each grammar lands the right form: `{{vendorStudly}}` for PHP namespaces, `{{vendorKebab}}` for composer/URL paths, `{{vendor}}` for author-display only. Pre-glued composed identifiers (`{{namespace}}`, `{{namespaceEscaped}}`, `{{packageName}}`, `{{bladeNamespace}}`) keep stubs DRY.

Class short names (`IconsServiceProvider`, `IconsConstants`, `Variant`, `IconComponent`) are constants — every scaffolded package uses the same names, disambiguated by namespace. This eliminates a class of name-collision bugs (e.g. double-`Icons` suffix when a user typed `HeroIcons` instead of `Hero`) and lets contributors grep for `class IconsConstants` across the whole ecosystem.

The directory naming convention for new packages is `ichava-<kebabName>-icons` — matching the existing `ichava-tabler-icons`, `ichava-bundled-icons`, `ichava-metronic-icons` siblings. The default destination in the prompt follows this convention automatically.

Version constraints (`php`, `illuminate/*`, `pest`, `testbench`) live as literals inside `composer.json.stub` rather than the replacement map — the supported matrix changes infrequently and editing the stub directly is clearer than indirection.

The complete user-facing reference (token table, customisation guide) is in [Creating Custom Icon Packages](creating-icon-packages.md).

### Events & Lifecycle

Two unified event classes cover Ichava's runtime signals. Listeners can branch on the action type or use the `is*()` helpers.

`IconRegistrationEvent` — dispatched throughout package registration:

| Action | Constructor | Fires when |
|---|---|---|
| `started` | `IconRegistrationEvent::started($registrarId, $name, $totalIconSets, $mode)` | A bulk registration begins |
| `processing` | `IconRegistrationEvent::processing($registrarId, $name, $metadata, $position, $total)` | Each icon set in a bulk is being processed |
| `registered` | `IconRegistrationEvent::registered($registrarId, $name, $metadata, $duration, $iconCount)` | A single icon set is registered |
| `failed` | `IconRegistrationEvent::failed($registrarId, $name, $metadata, $exception)` | Registration of one set throws |
| `completed` | `IconRegistrationEvent::completed($registrarId, $name, $statistics, $duration)` | The whole bulk run finishes |
| `unregistered` | `IconRegistrationEvent::unregistered($registrarId, $name, $metadata)` | A package is unregistered |

`IconCacheEvent` — dispatched on cache state changes:

| Action | Constructor | Fires when |
|---|---|---|
| `invalidated` | `IconCacheEvent::invalidated($reason, $clearedKeys)` | Cache cleared via command or programmatically |
| `rebuilt` | `IconCacheEvent::rebuilt($iconCount, $categoryCount, $packageCount, $buildTimeMs)` | Manifest rebuilt |
| `changed` | `IconCacheEvent::changed($package, $reason, $metadata)` | IconWatcherService detects a directory change |

Three built-in listeners react to these events:

- `AutoSeedIconsOnRegistration` — seeds icons on `registered` events. Disabled by default; enable via `ichava.database.auto_seed = true`. Only seeds if the package has zero rows in the database.
- `AutoUnseedOnUnregistration` — removes a package's icon rows + orphaned terms on `unregistered`.
- `InvalidateIconCache` — flushes icon caches on `IconCacheEvent`. Guarded by `IchavaLifecycleManager`: only runs after the four-stage lifecycle (`uninitialized` → `migrated` → `seeded` → `ready`) reaches `ready`. Setup-time events (registration) are unguarded.

---

[Back to README](../README.md) · Next: [Security](security.md) →
