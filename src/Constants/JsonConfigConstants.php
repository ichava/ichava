<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Ichava\Constants;

use Illuminate\Support\Str;
use Simtabi\Laranail\Ichava\Support\Helpers;
use Simtabi\Laranail\Ichava\Services\ConfigurationService;

/**
 * Abstract base for icon-package metadata classes that derive their values
 * from a per-package `config.json` rather than hard-coded constants.
 *
 * Extend, implement `getConfigPath()`, and the package-name / vendor /
 * version / variant / category / prefix accessors become available with
 * lazy-loaded, per-class-cached reads.
 *
 * @see \Simtabi\Laranail\Ichava\Services\ConfigurationService
 */
abstract class JsonConfigConstants
{
    /**
     * Cached config data per class
     *
     * @var array<string, array>
     */
    private static array $configs = [];

    /**
     * Get path to config.json directory (must be implemented by child)
     *
     * @return string Absolute path to directory containing config.json
     */
    abstract protected static function getConfigPath(): string;

    /**
     * Load and cache config data from config.json for the calling child class.
     */
    final protected static function config(): array
    {
        $class = static::class;

        if (! isset(self::$configs[$class])) {
            $service = resolve(ConfigurationService::class);
            $path = static::getConfigPath();
            self::$configs[$class] = $service->rememberPackageConfig($path);
        }

        return self::$configs[$class];
    }

    /**
     * Clear cached config (useful for testing)
     */
    final public static function clearCache(): void
    {
        unset(self::$configs[static::class]);
    }

    /**
     * Get vendor name from package.name (vendor/package → vendor)
     */
    public static function getVendorName(): string
    {
        return Helpers::getVendorFromPackage(static::config()['package']['name']);
    }

    /**
     * Get package name from package.name (vendor/package → package)
     */
    public static function getPackageName(): string
    {
        return Helpers::getPackageFromIdentifier(static::config()['package']['name']);
    }

    /**
     * Get full vendor/package name
     */
    public static function getVendorPackage(): string
    {
        return static::config()['package']['name'];
    }

    /**
     * Get icon prefix from config.icon_prefix
     */
    public static function getPrefix(): string
    {
        return static::config()['config']['icon_prefix'];
    }

    /**
     * Get categories from metadata.data.categories
     */
    public static function getCategories(): array
    {
        return array_keys(static::config()['metadata']['data']['categories'] ?? []);
    }

    /**
     * Get variants from metadata.data.variants (keys only)
     */
    public static function getVariants(): array
    {
        return array_keys(static::config()['metadata']['data']['variants'] ?? []);
    }

    /**
     * Get all variants with full metadata
     */
    public static function getVariantsWithMetadata(): array
    {
        return static::config()['metadata']['data']['variants'] ?? [];
    }

    /**
     * Get default variant
     */
    public static function getDefaultVariant(): ?string
    {
        $variants = static::getVariantsWithMetadata();

        foreach ($variants as $slug => $data) {
            if ($data['default'] ?? false) {
                return $slug;
            }
        }

        return array_key_first($variants);
    }

    /**
     * Get default category from metadata.data.categories (first entry flagged default,
     * else first listed). Returns null when no categories are defined.
     */
    public static function getDefaultCategory(): ?string
    {
        $categories = static::config()['metadata']['data']['categories'] ?? [];

        foreach ($categories as $slug => $data) {
            if (is_array($data) && ($data['default'] ?? false)) {
                return (string) $slug;
            }
        }

        $firstKey = array_key_first($categories);

        return $firstKey === null ? null : (string) $firstKey;
    }

    /**
     * Get variant metadata
     */
    public static function getVariantMetadata(string $variant): ?array
    {
        return static::getVariantsWithMetadata()[$variant] ?? null;
    }

    /**
     * Get variant display name
     */
    public static function getVariantName(string $variant): string
    {
        return static::getVariantMetadata($variant)['name'] ?? ucfirst($variant);
    }

    /**
     * Get variant description
     */
    public static function getVariantDescription(string $variant): string
    {
        return static::getVariantMetadata($variant)['description'] ?? '';
    }

    /**
     * Get variant attributes (for SVG rendering)
     */
    public static function getVariantAttributes(string $variant): array
    {
        return static::getVariantMetadata($variant)['attributes'] ?? [];
    }

    /**
     * Check if variant exists
     */
    public static function hasVariant(string $variant): bool
    {
        return isset(static::getVariantsWithMetadata()[$variant]);
    }

    /**
     * Get variants sorted by display order
     */
    public static function getVariantsSorted(): array
    {
        $variants = static::getVariantsWithMetadata();
        
        uasort($variants, function($a, $b) {
            return ($a['display_order'] ?? 999) <=> ($b['display_order'] ?? 999);
        });
        
        return array_keys($variants);
    }

    /**
     * Get variant icon suffix (e.g., "-outline", "-filled")
     */
    public static function getVariantSuffix(string $variant): string
    {
        return static::getVariantMetadata($variant)['icon_suffix'] ?? '';
    }

    /**
     * Get variant preview icon name
     */
    public static function getVariantPreviewIcon(string $variant): ?string
    {
        return static::getVariantMetadata($variant)['preview_icon'] ?? null;
    }

    /**
     * Get variant color scheme
     */
    public static function getVariantColorScheme(string $variant): ?string
    {
        return static::getVariantMetadata($variant)['color_scheme'] ?? null;
    }

    /**
     * Get package title from package.title
     */
    public static function getTitle(): string
    {
        return static::config()['package']['title'] ?? static::getPackageName();
    }

    /**
     * Get package description from package.description
     */
    public static function getDescription(): string
    {
        return static::config()['package']['description'] ?? '';
    }

    /**
     * Get package version from package.version
     */
    public static function getVersion(): string
    {
        return static::config()['package']['version'] ?? '1.0.0';
    }

    /**
     * Get package license from package.license
     */
    public static function getLicense(): string
    {
        return static::config()['package']['license'] ?? 'MIT';
    }

    /**
     * Get package type (single, multi, bulk) from package.type
     */
    public static function getType(): string
    {
        return static::config()['package']['type'] ?? 'single';
    }

    /**
     * Get package homepage URL from metadata.homepage
     */
    public static function getHomepage(): string
    {
        return static::config()['metadata']['homepage'] ?? '';
    }

    /**
     * Get package repository URL from metadata.repository
     */
    public static function getRepository(): string
    {
        return static::config()['metadata']['repository'] ?? '';
    }

    /**
     * Get GitHub repository in vendor/repo format from metadata.repository
     * 
     * Extracts the vendor/repo portion from a full GitHub URL.
     * Example: https://github.com/tabler/tabler-icons → tabler/tabler-icons
     */
    public static function getGitHubRepo(): string
    {
        $repository = static::getRepository();
        
        if (empty($repository)) {
            return '';
        }
        
        // Extract vendor/repo from GitHub URL
        if (preg_match('#github\.com/([^/]+/[^/]+)#', $repository, $matches)) {
            return rtrim($matches[1], '.git');
        }
        
        // Already in vendor/repo format
        if (preg_match('#^[\w-]+/[\w-]+$#', $repository)) {
            return $repository;
        }
        
        return '';
    }

    /**
     * Get the base SVG path (where config.json is located)
     */
    public static function getBaseSvgPath(): string
    {
        return static::getConfigPath();
    }

    /**
     * Get the files directory path (where SVG files are stored)
     */
    public static function getFilesPath(): string
    {
        return static::getConfigPath() . DIRECTORY_SEPARATOR . 'files';
    }

    /**
     * Get path to a specific category/variant folder
     * 
     * @param string|null $subfolder Optional subfolder (category or variant name)
     * @return string Full path to the SVG files directory or subfolder
     */
    public static function getSvgPath(?string $subfolder = null): string
    {
        $basePath = static::getFilesPath();
        
        if ($subfolder === null) {
            return $basePath;
        }
        
        return $basePath . DIRECTORY_SEPARATOR . $subfolder;
    }

    /**
     * Get all category paths
     * 
     * @return array<string, string> Map of category slug to full path
     */
    public static function getCategoryPaths(): array
    {
        $paths = [];
        $basePath = static::getFilesPath();
        
        foreach (static::getCategories() as $category) {
            $paths[$category] = $basePath . DIRECTORY_SEPARATOR . $category;
        }
        
        return $paths;
    }

    /**
     * Get all variant paths
     * 
     * @return array<string, string> Map of variant slug to full path
     */
    public static function getVariantPaths(): array
    {
        $paths = [];
        $basePath = static::getFilesPath();
        
        foreach (static::getVariants() as $variant) {
            $paths[$variant] = $basePath . DIRECTORY_SEPARATOR . $variant;
        }
        
        return $paths;
    }

    /**
     * Check if updater is enabled for this package
     */
    public static function isUpdaterEnabled(): bool
    {
        return static::config()['config']['updater']['enabled'] ?? false;
    }

    /**
     * Get updater source URL
     */
    public static function getUpdaterSource(): string
    {
        return static::config()['config']['updater']['source'] ?? '';
    }

    /**
     * Check if auto-optimization is enabled during updates
     */
    public static function isAutoOptimizeEnabled(): bool
    {
        return static::config()['config']['updater']['auto_optimize'] ?? true;
    }

    /**
     * Get default CSS class for icons
     */
    public static function getDefaultClass(): string
    {
        return static::config()['config']['defaults']['class'] ?? '';
    }

    /**
     * Get default stroke width (for outline icons)
     */
    public static function getDefaultStrokeWidth(): int
    {
        return static::config()['config']['defaults']['stroke_width'] ?? 2;
    }

    /**
     * Get default attributes for icons
     */
    public static function getDefaultAttributes(): array
    {
        return static::config()['config']['defaults']['attributes'] ?? [];
    }
}

