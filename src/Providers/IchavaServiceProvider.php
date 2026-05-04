<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Ichava\Providers;

use Illuminate\Support\Facades\Blade;
use Simtabi\Laranail\Ichava\Drivers\SvgDriver;
use Simtabi\Laranail\Ichava\Services\IchavaLogger;
use Simtabi\Laranail\Ichava\Services\IconRegistry;
use Simtabi\Laranail\Ichava\Services\IconsManifest;
use Simtabi\Laranail\Ichava\Services\IconCacheService;
use Simtabi\Laranail\Ichava\Services\ConfigurationService;
use Simtabi\Laranail\Ichava\Services\DatabaseOperationsService;
use Simtabi\Laranail\Ichava\Services\CacheOperationsService;
use Simtabi\Laranail\Ichava\Services\InformationService;
use Simtabi\Laranail\Ichava\Support\DeferredIconsRegistry;
use Simtabi\Laranail\Ichava\View\Components\IconComponent;
use Simtabi\Laranail\Packager\Package\Package;
use Simtabi\Laranail\Packager\Package\Support\RuntimeConfigurator;
use Simtabi\Laranail\Packager\Package\Providers\PackageServiceProvider;

/**
 * IchavaServiceProvider - Core Ecosystem Service Provider
 *
 * Bootstraps the entire Ichava icon ecosystem for a Laravel application.
 * Auto-discovered via composer.json — no manual registration needed.
 * Child icon packages must extend Support\ServiceProvider, not this class.
 *
 * Full list of registered services, commands, Blade components, middleware,
 * and log channels: see README.md § Architecture.
 *
 * @package Simtabi\Laranail\Ichava\Providers
 * @see \Simtabi\Laranail\Ichava\Support\ServiceProvider
 * @see \Simtabi\Laranail\Ichava\Facades\IchavaFacade
 */
class IchavaServiceProvider extends PackageServiceProvider
{
    /**
     * Declare the Ichava core package metadata, assets, and commands.
     * Called before any bindings are registered.
     */
    public function configurePackage(Package $packager): void
    {
        $packager
            ->setPathFrom(source: $this, levelsUp: 2)
            ->setName('ichava/ichava')
            ->hasConfigFile('ichava')
            ->hasViews('ichava')
            ->hasTranslations('ichava')
            ->hasRoutes(['web', 'api'])
            ->discoversMigrations()
            ->runsMigrations()
            ->hasBladeDirectives([
                'ichava_defs' => fn () => "<?php echo app('" . DeferredIconsRegistry::class . "')->renderDefinitions(); ?>",
            ])
            ->hasCommands([
                // Unified commands (consolidated from multiple separate commands)
                \Simtabi\Laranail\Ichava\Commands\CacheCommand::class,     // cache, manifest
                \Simtabi\Laranail\Ichava\Commands\DatabaseCommand::class,  // seed, migrate, unseed
                \Simtabi\Laranail\Ichava\Commands\InfoCommand::class,      // info, status

                // Specialized commands (kept separate by design)
                \Simtabi\Laranail\Ichava\Commands\JobStatusCommand::class,
                \Simtabi\Laranail\Ichava\Commands\WatchIconFilesCommand::class,
                \Simtabi\Laranail\Ichava\Commands\CleanupIchavaLogsCommand::class,
                \Simtabi\Laranail\Ichava\Commands\MakeIconPackageCommand::class,
                \Simtabi\Laranail\Ichava\Commands\UpdateIconsCommand::class,
                \Simtabi\Laranail\Ichava\Commands\InjectNpmScriptsCommand::class,
            ]);
    }

    /**
     * Register core Ichava services in dependency order. Boot phase performs
     * route/view/middleware/Blade-directive registration. See README §
     * "Architecture" for the full bootstrap sequence and binding table.
     */
    public function registeringPackage(): void
    {
        // Configure runtime settings for heavy operations (seeding, processing)
        $this->configureRuntimeSettings();

        // Register Ichava log channels FIRST - before any services that might log
        $this->registerLogChannels();

        // Register morph map for polymorphic relationships
        \Illuminate\Database\Eloquent\Relations\Relation::morphMap([
            'icon' => \Simtabi\Laranail\Ichava\Models\Icon::class,
        ]);

        // Dynamically register Horizon supervisor for ichava-icons queue
        $this->registerHorizonSupervisor();

        // Register event service provider for icon cache invalidation
        $this->app->register(EventServiceProvider::class);

        // 1. Base services (no dependencies)
        $this->app->singleton(\Simtabi\Laranail\Ichava\Services\SvgProcessingService::class);

        // 2. Services with minimal dependencies
        $this->app->singleton(IchavaLogger::class);
        $this->app->alias(IchavaLogger::class, 'ichava.logger');

        $this->app->singleton(\Simtabi\Laranail\Ichava\Support\PathResolver::class);
        $this->app->singleton(SvgDriver::class);

        // 3. Cache service (depends on IchavaLogger only)
        $this->app->singleton(IconCacheService::class);
        $this->app->alias(IconCacheService::class, 'ichava.cache');

        // 4. IconRegistry (no ConfigurationService dependency anymore!)
        $this->app->singleton(IconRegistry::class);

        // 5. IconWatcherService (depends on IconRegistry)
        $this->app->singleton(\Simtabi\Laranail\Ichava\Services\IconWatcherService::class);

        // 6. Other services
        $this->app->singleton(\Simtabi\Laranail\Ichava\Services\IconDiscoveryService::class);
        $this->app->singleton(\Simtabi\Laranail\Ichava\Services\IconPreferenceService::class);
        $this->app->singleton(\Simtabi\Laranail\Ichava\Services\IchavaLifecycleManager::class);
        $this->app->singleton(\Simtabi\Laranail\Ichava\Support\DeferredIconsRegistry::class);

        // 7. ConfigurationService (now just a helper - no one depends on it!)
        $this->app->singleton(ConfigurationService::class);

        // 8. Operations Services (extracted from base commands)
        $this->app->singleton(DatabaseOperationsService::class);
        $this->app->singleton(CacheOperationsService::class);
        $this->app->singleton(InformationService::class);
        $this->app->singleton(\Simtabi\Laranail\Ichava\Support\Seeder\IchavaSeeder::class);

        // Manifest service
        $this->app->singleton(IconsManifest::class, function ($app) {
            $pathResolver = $app->make(\Simtabi\Laranail\Ichava\Support\PathResolver::class);
            $manifestPath = $pathResolver->getManifestPathFromConfig();

            return new IconsManifest($app['files'], $manifestPath);
        });

        // Register Ichava facade backing class
        $this->app->singleton(\Simtabi\Laranail\Ichava\Ichava::class, function ($app) {
            return new \Simtabi\Laranail\Ichava\Ichava(
                $app->make(\Simtabi\Laranail\Ichava\Services\IconRegistry::class),
                $app->make(\Simtabi\Laranail\Ichava\Services\IconBrowserService::class),
                $app->make(\Simtabi\Laranail\Ichava\Services\IconCacheService::class),
                $app->make(\Simtabi\Laranail\Ichava\Services\IconPreferenceService::class),
                $app->make(\Simtabi\Laranail\Ichava\Services\IconDiscoveryService::class),
                $app->make(IconsManifest::class),
                $app->make(\Simtabi\Laranail\Ichava\Services\IchavaLogger::class),
                $app->make(\Simtabi\Laranail\Ichava\Support\DeferredIconsRegistry::class),
                $app->make(\Simtabi\Laranail\Ichava\Support\IconRenderer::class)
            );
        });

        // Alias for backward compatibility and easy access
        $this->app->alias(\Simtabi\Laranail\Ichava\Ichava::class, 'ichava');

        // Stateful services (fresh instances)
        $this->app->bind(\Simtabi\Laranail\Ichava\Support\IconRenderer::class);
    }

    /**
     * Called after package configs are registered.
     *
     * This is the right place for config aliasing since registerPackageConfigs()
     * has already merged configs into Laravel's config repository.
     */
    public function packageRegistered(): void
    {
        // The package name 'ichava/ichava' causes the published config to be
        // merged under the nested key 'ichava.ichava'. Flatten back to the
        // top-level 'ichava' key so config('ichava.*') works as documented.
        $this->aliasIchavaConfig();
    }

    /**
     * Boot the Ichava ecosystem once all providers are registered.
     *
     * Execution sequence:
     * 1. registerMiddleware()            — alias + group all ichava.* middleware
     * 2. Blade::componentNamespace()     — 'ichava' component namespace
     * 3. Blade::anonymousComponentPath() — anonymous components for the same namespace
     * 4. Blade::component()             — explicit layout components (app, browser)
     * 5. publishes()                    — public assets to public/vendor/ichava
     * 6. registerRoutesOnAllDomains()   — domain-scoped route registration (if configured)
     * 7. IconRegistry::fromDirectory()  — register bundled test-icons and ui-icons sets
     * 8. registerCustomIconSets()       — user-defined sets from ichava.custom-icons.sets
     * 9. registerTestIconComponent()    — register IchavaTestIconComponent + IchavaUiIconComponent
     * 10. registerFileWatcher()          — schedule ichava:watch if database.auto_sync enabled
     * 11. scheduleLogCleanup()           — schedule ichava:cleanup-logs if logging.auto_cleanup enabled
     */
    public function bootingPackage(): void
    {
        // Register API security middleware
        $this->registerMiddleware();

        // Register class-based components under the 'ichava' namespace.
        // Usage: <x-ichava::component-name />
        Blade::componentNamespace('Simtabi\\Laranail\\Ichava\\View\\Components', 'ichava');

        // Register anonymous components (Blade views without PHP classes).
        Blade::anonymousComponentPath($this->package->basePath('resources/views/components'), 'ichava');

        // Explicitly register class-based layout components.
        Blade::component('ichava::layouts.app', \Simtabi\Laranail\Ichava\View\Components\Layouts\App::class);
        Blade::component('ichava::layouts.browser', \Simtabi\Laranail\Ichava\View\Components\Layouts\Browser::class);

        // Publish assets from package public directory to Laravel public/vendor/ichava
        // This includes Vite-built assets from public/assets/ (ichava.js, ichava.css)
        if ($this->app->runningInConsole()) {
            $this->publishes([
                $this->package->basePath('public') => public_path('vendor/ichava'),
            ], ['ichava-assets', 'laravel-assets']);
        }

        // Register Ichava routes on ALL domains (no domain restriction)
        // This allows access from any subdomain (my.tusente.test, panel.tusente.test, etc.)
        // Note: Package tools automatically loads routes via hasRoute('ichava')
        // This method adds custom domain-specific routing if needed
        $this->registerRoutesOnAllDomains();

        // Register core icon sets from config.json
        // Register core Ichava icon sets
        // Core uses multi-set structure: svg/{set-name}/config.json + files/{set-name}/*.svg
        $registry = $this->app->make(IconRegistry::class);

        // Register each icon set directory (they have individual config.json files)
        $registry->fromDirectory(
            $this->package->basePath('resources/assets/svg/test-icons'),
            self::class
        );

        $registry->fromDirectory(
            $this->package->basePath('resources/assets/svg/ui-icons'),
            self::class
        );

        // Register custom icon sets from config
        $this->registerCustomIconSets();
        $this->registerTestIconComponent();

        // Register file watcher scheduler (if enabled)
        $this->registerFileWatcher();

        // Schedule automatic log cleanup
        $this->scheduleLogCleanup();
    }

    /**
     * Register Ichava log channels dynamically
     *
     * Creates dedicated daily log files prefixed with 'ichava':
     * - ichava-2025-12-06.log (general)
     * - ichava-icons-2025-12-06.log (icon seeding)
     * - ichava-queue-2025-12-06.log (queue jobs)
     */
    protected function registerLogChannels(): void
    {
        $retentionDays = (int) env('ICHAVA_LOG_RETENTION_DAYS', 7);

        // General ichava logs (info level to capture registration, warnings, errors)
        $this->app['config']->set('logging.channels.ichava', [
            'driver'     => 'daily',
            'path'       => storage_path('logs/ichava.log'),
            'level'      => env('ICHAVA_LOG_LEVEL', 'info'),
            'days'       => $retentionDays,
            'permission' => 0644,
        ]);

        // Icon seeding logs
        $this->app['config']->set('logging.channels.ichava-icons', [
            'driver'     => 'daily',
            'path'       => storage_path('logs/ichava-icons.log'),
            'level'      => env('ICHAVA_SEEDING_LOG_LEVEL', 'info'),
            'days'       => $retentionDays,
            'permission' => 0644,
        ]);

        // Queue job logs
        $this->app['config']->set('logging.channels.ichava-queue', [
            'driver'     => 'daily',
            'path'       => storage_path('logs/ichava-queue.log'),
            'level'      => env('ICHAVA_QUEUE_LOG_LEVEL', 'info'),
            'days'       => $retentionDays,
            'permission' => 0644,
        ]);
    }

    /**
     * Schedule the ichava:cleanup-logs command to run daily.
     *
     * Only schedules if ichava.logging.auto_cleanup is true (default).
     * Run time is controlled by ichava.logging.cleanup_time (default '03:00').
     * Runs with withoutOverlapping() to prevent concurrent cleanup jobs.
     * Logs success/failure via IchavaLogger on the 'ichava' channel.
     */
    protected function scheduleLogCleanup(): void
    {
        if (! config('ichava.logging.auto_cleanup', true)) {
            return;
        }

        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function ($schedule) {
            $cleanupTime = config('ichava.logging.cleanup_time', '03:00');

            $schedule->command('ichava:cleanup-logs')
                ->daily()
                ->at($cleanupTime)
                ->name('ichava-log-cleanup')
                ->withoutOverlapping()
                ->onSuccess(function () {
                    $this->app->make(IchavaLogger::class)->info('Ichava log cleanup completed successfully');
                })
                ->onFailure(function () {
                    $this->app->make(IchavaLogger::class)->error('Ichava log cleanup failed');
                });
        });
    }

    /**
     * Register Ichava routes on configured domains
     *
     * Reads domains from config('ichava.domains'):
     * - Empty array [] = Routes work on ALL domains (default)
     * - String = Comma-separated domains from env (e.g., "app.test,admin.test")
     * - Array = Specific domains
     *
     * This allows flexible multi-domain support without hardcoding
     */
    protected function registerRoutesOnAllDomains(): void
    {
        $router = $this->app['router'];
        // Use package basePath helper for consistent path resolution
        $routeFile = $this->package->basePath('/routes/ichava.php');

        // Get configured domains (empty = all domains)
        $domains = config('ichava.domains', []);

        // Parse comma-separated string from env into array
        if (is_string($domains) && ! empty($domains)) {
            $domains = array_map('trim', explode(',', $domains));
        }

        // If no domains configured, routes work on all domains (standard Laravel behavior)
        if (empty($domains)) {
            return; // hasRoute() will handle it normally
        }

        // Register routes on each configured domain
        foreach ((array) $domains as $domain) {
            if (! empty($domain)) {
                $router->domain($domain)->group($routeFile);
            }
        }
    }

    /**
     * Schedule the ichava:watch command to run every minute.
     *
     * Only schedules if ichava.database.auto_sync is true (default).
     * The command monitors SVG file changes and syncs them to the database.
     * Runs in the background with withoutOverlapping() using the configured
     * sync interval (ichava.database.sync_interval, default 60 seconds).
     */
    protected function registerFileWatcher(): void
    {
        if (! config('ichava.database.auto_sync', true)) {
            return;
        }

        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function ($schedule) {
            $interval = config('ichava.database.sync_interval', 60);

            $schedule->command('ichava:watch')
                ->everyMinute()
                ->when(fn () => config('ichava.database.auto_sync', true))
                ->runInBackground()
                ->withoutOverlapping($interval);
        });
    }

    /**
     * Register the bundled Ichava core Blade icon components.
     *
     * Registers two package-specific shorthand components:
     * - `<x-ichava::ichava-test-icons name="..." />`  → IchavaTestIconComponent
     * - `<x-ichava::ichava-ui-icons name="..." />`    → IchavaUiIconComponent
     *
     * Also registers the generic developer-facing component:
     * - `<x-ichava::icon name="vendor/package::path" />`  → IconComponent
     */
    protected function registerTestIconComponent(): void
    {
        // Register ichava core icon components
        Blade::component('ichava::ichava-test-icons', \Simtabi\Laranail\Ichava\View\Components\IchavaTestIconComponent::class);
        Blade::component('ichava::ichava-ui-icons', \Simtabi\Laranail\Ichava\View\Components\IchavaUiIconComponent::class);

        // Register main icon component (for dev/advanced usage)
        Blade::component('ichava::icon', IconComponent::class);
    }

    /**
     * Register user-defined icon sets from the ichava.custom-icons.sets config.
     *
     * Each entry in the array may be a plain path string or an associative array
     * with a 'path' key. Registration is deferred to app()->booted() to ensure
     * all service providers have finished registering before icons are loaded.
     * Empty or missing config silently no-ops.
     */
    protected function registerCustomIconSets(): void
    {
        $customIconsConfig = config('ichava.custom-icons.sets', []);

        if (blank($customIconsConfig)) {
            return;
        }

        $this->app->booted(function () use ($customIconsConfig) {
            $manager = $this->app->make(IconRegistry::class);
            $manager->registerFromConfig($customIconsConfig);
        });
    }

    /**
     * Dynamically register Horizon supervisor for Ichava queue
     *
     * This method checks if Laravel Horizon is installed and, if so,
     * dynamically adds a supervisor for the ichava-icons queue.
     * This keeps Ichava self-contained and portable.
     */
    protected function registerHorizonSupervisor(): void
    {
        // Skip if Horizon is not installed
        if (! class_exists(\Laravel\Horizon\Horizon::class)) {
            return;
        }

        // Get the current environment
        $environment = $this->app->environment();

        // Build supervisor configuration with sensible defaults
        // These can be overridden via environment variables
        $supervisorConfig = [
            'connection'          => env('ICHAVA_HORIZON_CONNECTION', 'redis'),
            'queue'               => [env('ICHAVA_QUEUE_NAME', 'ichava-icons')],
            'balance'             => env('ICHAVA_HORIZON_BALANCE', 'simple'),
            'autoScalingStrategy' => 'time',
            'maxProcesses'        => (int) env('ICHAVA_HORIZON_MAX_PROCESSES', 3),
            'maxTime'             => 0,
            'maxJobs'             => 0,
            'memory'              => (int) env('ICHAVA_HORIZON_MEMORY', 256),
            'tries'               => (int) env('ICHAVA_QUEUE_RETRIES', 3),
            'timeout'             => (int) env('ICHAVA_QUEUE_TIMEOUT', 600),
            'nice'                => 0,
        ];

        // Merge into Horizon's defaults and environment config
        $this->app->booted(function () use ($supervisorConfig, $environment) {
            // Skip if auto-registration is disabled (check after config is loaded)
            if (! config('ichava.queue.horizon.auto_register', true)) {
                return;
            }

            // Add to defaults
            config(['horizon.defaults.supervisor-ichava' => $supervisorConfig]);

            // Add to current environment with appropriate maxProcesses
            $envMaxProcesses = $environment === 'production' ? 5 : 3;
            config(["horizon.environments.{$environment}.supervisor-ichava" => [
                'maxProcesses' => (int) env('ICHAVA_HORIZON_MAX_PROCESSES', $envMaxProcesses),
            ]]);
        });
    }

    /**
     * Register Ichava API middleware
     * 
     * HYBRID ARCHITECTURE:
     * - Uses 'web' middleware ONLY if host supports it (Sanctum stateful API)
     * - Falls back to minimal middleware if host doesn't have sessions
     * - Always works, never fails
     */
    protected function registerMiddleware(): void
    {
        $router = $this->app['router'];

        // Register individual middleware with aliases
        $router->aliasMiddleware('ichava.session', \Simtabi\Laranail\Ichava\Http\Middleware\EnsureSession::class);
        $router->aliasMiddleware('ichava.security', \Simtabi\Laranail\Ichava\Http\Middleware\IchavaApiSecurity::class);
        $router->aliasMiddleware('ichava.json', \Simtabi\Laranail\Ichava\Http\Middleware\ForceJsonResponse::class);
        $router->aliasMiddleware('ichava.log', \Simtabi\Laranail\Ichava\Http\Middleware\LogRequests::class);
        $router->aliasMiddleware('ichava.validate', \Simtabi\Laranail\Ichava\Http\Middleware\ValidateIchavaRoute::class);
        $router->aliasMiddleware('ichava.guard', \Simtabi\Laranail\Ichava\Http\Middleware\IchavaStatefulGuard::class);
        
        // Legacy alias for backward compatibility
        $router->aliasMiddleware('ichava.api.security', \Simtabi\Laranail\Ichava\Http\Middleware\IchavaApiSecurity::class);

        // Detect host capabilities
        $capabilities = \Simtabi\Laranail\Ichava\Support\HostCapabilities::getInstance();
        
        // Build middleware stack based on host capabilities
        $apiMiddleware = [];
        
        // Add 'web' middleware ONLY if host supports Sanctum stateful API
        if ($capabilities->hasSanctum() && $capabilities->hasSession()) {
            // Premium: Full Sanctum stateful API with sessions + CSRF
            $apiMiddleware[] = 'web';
            
            if (config('app.debug')) {
                $this->app->make(IchavaLogger::class)->debug('Using Sanctum stateful API mode (web middleware)');
            }
        } elseif ($capabilities->hasSession()) {
            // Enhanced: Session available but no Sanctum
            // Use session-specific middleware instead of full 'web' stack
            $apiMiddleware[] = \Illuminate\Session\Middleware\StartSession::class;
            
            if (config('app.debug')) {
                $this->app->make(IchavaLogger::class)->debug('Using session-only mode (no Sanctum)');
            }
        } else {
            // Basic: No session support
            // Will use browser storage only (localStorage)
            if (config('app.debug')) {
                $this->app->make(IchavaLogger::class)->debug('Using browser-only mode (no sessions)');
            }
        }
        
        // Add Ichava-specific middleware (always included)
        $apiMiddleware = array_merge($apiMiddleware, [
            'ichava.guard',           // Optional auth (works for guests + authenticated users)
            'ichava.session',         // Try to use session (fails gracefully)
            'ichava.security',        // Security checks (XSS, SQL injection, etc.)
            'ichava.json',            // Force JSON responses
            'ichava.log',             // Log requests (only in debug mode)
            // Global rate-limit floor (defense-in-depth). Individual routes
            // can still attach stricter limits via Helpers::getRateLimit(...).
            'throttle:' . (int) config('ichava.rate_limits.api_floor', 300) . ',1',
        ]);

        // Register middleware group
        $router->middlewareGroup('ichava.api', $apiMiddleware);

        // Web routes (UI) - always use standard web middleware
        $router->middlewareGroup('ichava.web', [
            'web',                    // Standard Laravel web middleware
            'ichava.validate',        // Validate Ichava routes
        ]);
    }

    /**
     * Re-merge the auto-namespaced 'ichava.ichava' config block into the
     * top-level 'ichava' key. Without this every consumer would have to read
     * config('ichava.ichava.logging.*') instead of config('ichava.logging.*').
     */
    protected function aliasIchavaConfig(): void
    {
        if ($config = $this->app['config']->get('ichava.ichava')) {
            $existing = $this->app['config']->get('ichava', []);
            $this->app['config']->set('ichava', array_merge($existing, $config));
        }
    }

    /**
     * Configure PHP runtime settings for heavy Ichava operations.
     *
     * Ichava processes large icon sets (100k+ SVGs) which requires:
     * - Higher memory limits for bulk operations
     * - Extended execution time for seeding/processing
     * - Disabled Telescope during queue jobs to prevent memory leaks
     *
     * Settings are configurable via ichava.php config file.
     */
    protected function configureRuntimeSettings(): void
    {
        // Get configured values with sensible defaults
        $memoryLimit = config('ichava.runtime.memory_limit', '1G');
        $maxExecutionTime = (int) config('ichava.runtime.max_execution_time', 0);
        $disableTelescopeInQueue = config('ichava.runtime.disable_telescope_in_queue', true);

        // Build runtime configurator with settings from config
        $configurator = RuntimeConfigurator::make()
            ->memory($memoryLimit)
            ->timeout($maxExecutionTime);

        // Disable Telescope during queue processing to prevent memory exhaustion
        if ($disableTelescopeInQueue && $this->isIchavaQueueCommand()) {
            $configurator->disableTelescope();
        }

        // Apply all settings
        $configurator->apply();
    }

    /**
     * Check if we're running an Ichava queue command.
     */
    protected function isIchavaQueueCommand(): bool
    {
        if (! $this->app->runningInConsole()) {
            return false;
        }

        $argv = $_SERVER['argv'] ?? [];
        $isQueueCommand = collect($argv)->contains(fn ($arg) => str_contains($arg, 'queue:'));
        $isIchavaQueue = collect($argv)->contains(fn ($arg) => str_contains($arg, 'ichava'));

        return $isQueueCommand && $isIchavaQueue;
    }
}
