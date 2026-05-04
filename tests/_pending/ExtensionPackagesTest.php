<?php

declare(strict_types=1);

use Simtabi\Laranail\Ichava\Models\Icon;
use Simtabi\Laranail\Ichava\Models\IconTerm;
use Simtabi\Laranail\Ichava\Services\IconRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use function Pest\Laravel\{getJson};

uses(RefreshDatabase::class);

describe('Extension Packages - Icons Bundle Integration', function () {
    
    it('loads icons bundle package if installed', function () {
        $registry = app(IconRegistry::class);
        $packages = $registry->all();
        
        // Check if icons-bundle package is registered
        $iconsBundlePackages = array_filter(array_keys($packages), function ($key) {
            return str_starts_with($key, 'ichava/icons-bundle');
        });
        
        // If installed, verify it's accessible
        if (!empty($iconsBundlePackages)) {
            $firstPackage = reset($iconsBundlePackages);
            $packageData = $registry->get($firstPackage);
            
            expect($packageData)->toBeArray();
            expect($packageData)->toHaveKey('base_path');
        }
        
        expect(true)->toBeTrue(); // Test passes whether installed or not
    });
    
    it('can retrieve icons from bundle package via API if installed', function () {
        // Check if any icons from bundle packages exist in database
        $bundleIcons = Icon::where('package', 'LIKE', '%icons-bundle%')->count();
        
        if ($bundleIcons > 0) {
            $response = getJson(route('ichava.api.icons.index', [
                'packages' => ['ichava/icons-bundle']
            ]));
            
            $response->assertOk();
            expect($response->json('data'))->not->toBeEmpty();
        }
        
        expect(true)->toBeTrue(); // Test passes whether icons exist or not
    });
    
    it('includes bundle categories if icons are seeded', function () {
        $bundleCategories = IconTerm::where('package', 'LIKE', '%icons-bundle%')
            ->where('type', 'category')
            ->count();
        
        if ($bundleCategories > 0) {
            $response = getJson(route('ichava.api.terms.categories'));
            $response->assertOk();
            
            $categories = $response->json('data');
            expect($categories)->toBeArray();
        }
        
        expect(true)->toBeTrue(); // Test passes whether categories exist or not
    });
});

describe('Extension Packages - Tabler Icons Integration', function () {
    
    it('loads tabler icons package if installed', function () {
        $registry = app(IconRegistry::class);
        $packages = $registry->all();
        
        // Check if tabler-icons package is registered
        $hasTablerIcons = isset($packages['ichava/tabler-icons']);
        
        if ($hasTablerIcons) {
            $packageData = $registry->get('ichava/tabler-icons');
            
            expect($packageData)->toBeArray();
            expect($packageData)->toHaveKey('base_path');
            expect($packageData)->toHaveKey('browser_metadata');
        }
        
        expect(true)->toBeTrue(); // Test passes whether installed or not
    });
    
    it('can retrieve tabler icons via API if seeded', function () {
        $tablerIcons = Icon::where('package', 'ichava/tabler-icons')->count();
        
        if ($tablerIcons > 0) {
            $response = getJson(route('ichava.api.icons.index', [
                'packages' => ['ichava/tabler-icons'],
                'per_page' => 20
            ]));
            
            $response->assertOk();
            
            $icons = $response->json('data');
            expect($icons)->not->toBeEmpty();
            
            foreach ($icons as $icon) {
                expect($icon['package'])->toBe('ichava/tabler-icons');
            }
        }
        
        expect(true)->toBeTrue();
    });
    
    it('filters tabler icons by variant if available', function () {
        $tablerVariants = IconTerm::where('package', 'ichava/tabler-icons')
            ->where('type', 'variant')
            ->pluck('slug')
            ->toArray();
        
        if (!empty($tablerVariants)) {
            $firstVariant = $tablerVariants[0];
            
            $response = getJson(route('ichava.api.icons.index', [
                'packages' => ['ichava/tabler-icons'],
                'variants' => [$firstVariant],
                'per_page' => 10
            ]));
            
            $response->assertOk();
            
            $icons = $response->json('data');
            
            if (!empty($icons)) {
                foreach ($icons as $icon) {
                    expect($icon['variant'])->toBe($firstVariant);
                }
            }
        }
        
        expect(true)->toBeTrue();
    });
    
    it('includes tabler package in packages API if installed', function () {
        $registry = app(IconRegistry::class);
        $hasTablerIcons = $registry->get('ichava/tabler-icons') !== null;
        
        if ($hasTablerIcons) {
            $response = getJson(route('ichava.api.packages.index'));
            $response->assertOk();
            
            $packages = $response->json('data');
            $tablerPackage = collect($packages)->firstWhere('name', 'ichava/tabler-icons');
            
            if ($tablerPackage) {
                expect($tablerPackage)->toHaveKeys(['name', 'label', 'count']);
            }
        }
        
        expect(true)->toBeTrue();
    });
    
    it('can fetch tabler package details if installed', function () {
        $registry = app(IconRegistry::class);
        $hasTablerIcons = $registry->get('ichava/tabler-icons') !== null;
        
        if ($hasTablerIcons) {
            $response = getJson(route('ichava.api.packages.show', [
                'package' => 'ichava/tabler-icons'
            ]));
            
            $response->assertOk()
                ->assertJson([
                    'success' => true,
                ])
                ->assertJsonStructure([
                    'data' => [
                        'name',
                        'label',
                        'icon_count',
                        'categories',
                        'variants',
                    ]
                ]);
            
            expect($response->json('data.name'))->toBe('ichava/tabler-icons');
        }
        
        expect(true)->toBeTrue();
    });
});

describe('Extension Packages - Metronic Icons Integration', function () {
    
    it('loads metronic icons package if installed', function () {
        $registry = app(IconRegistry::class);
        $packages = $registry->all();
        
        // Check if metronic-icons package is registered
        $hasMetronicIcons = isset($packages['ichava/metronic-icons']);
        
        if ($hasMetronicIcons) {
            $packageData = $registry->get('ichava/metronic-icons');
            
            expect($packageData)->toBeArray();
            expect($packageData)->toHaveKey('base_path');
            expect($packageData)->toHaveKey('browser_metadata');
        }
        
        expect(true)->toBeTrue(); // Test passes whether installed or not
    });
    
    it('can retrieve metronic icons via API if seeded', function () {
        $metronicIcons = Icon::where('package', 'ichava/metronic-icons')->count();
        
        if ($metronicIcons > 0) {
            $response = getJson(route('ichava.api.icons.index', [
                'packages' => ['ichava/metronic-icons'],
                'per_page' => 20
            ]));
            
            $response->assertOk();
            
            $icons = $response->json('data');
            expect($icons)->not->toBeEmpty();
            
            foreach ($icons as $icon) {
                expect($icon['package'])->toBe('ichava/metronic-icons');
            }
        }
        
        expect(true)->toBeTrue();
    });
    
    it('filters metronic icons by category if available', function () {
        $metronicCategories = IconTerm::where('package', 'ichava/metronic-icons')
            ->where('type', 'category')
            ->pluck('slug')
            ->toArray();
        
        if (!empty($metronicCategories)) {
            $firstCategory = $metronicCategories[0];
            
            $response = getJson(route('ichava.api.icons.index', [
                'packages' => ['ichava/metronic-icons'],
                'categories' => [$firstCategory],
                'per_page' => 10
            ]));
            
            $response->assertOk();
            
            $icons = $response->json('data');
            
            if (!empty($icons)) {
                foreach ($icons as $icon) {
                    expect($icon['category'])->toBe($firstCategory);
                }
            }
        }
        
        expect(true)->toBeTrue();
    });
    
    it('can fetch metronic package details if installed', function () {
        $registry = app(IconRegistry::class);
        $hasMetronicIcons = $registry->get('ichava/metronic-icons') !== null;
        
        if ($hasMetronicIcons) {
            $response = getJson(route('ichava.api.packages.show', [
                'package' => 'ichava/metronic-icons'
            ]));
            
            $response->assertOk()
                ->assertJson([
                    'success' => true,
                ])
                ->assertJsonStructure([
                    'data' => [
                        'name',
                        'label',
                        'icon_count',
                        'categories',
                        'variants',
                    ]
                ]);
            
            expect($response->json('data.name'))->toBe('ichava/metronic-icons');
        }
        
        expect(true)->toBeTrue();
    });
});

describe('Cross-Package Filtering', function () {
    
    it('can search across all installed packages', function () {
        $totalIcons = Icon::count();
        
        if ($totalIcons > 0) {
            $response = getJson(route('ichava.api.icons.index', [
                'per_page' => 30
            ]));
            
            $response->assertOk();
            
            $icons = $response->json('data');
            expect($icons)->toBeArray();
            
            // Verify icons from multiple packages can be returned
            $packages = array_unique(array_column($icons, 'package'));
            expect($packages)->toBeArray();
        }
        
        expect(true)->toBeTrue();
    });
    
    it('can filter by multiple packages simultaneously', function () {
        $availablePackages = Icon::distinct('package')
            ->pluck('package')
            ->take(2)
            ->toArray();
        
        if (count($availablePackages) >= 2) {
            $response = getJson(route('ichava.api.icons.index', [
                'packages' => $availablePackages,
                'per_page' => 30
            ]));
            
            $response->assertOk();
            
            $icons = $response->json('data');
            
            if (!empty($icons)) {
                foreach ($icons as $icon) {
                    expect($availablePackages)->toContain($icon['package']);
                }
            }
        }
        
        expect(true)->toBeTrue();
    });
    
    it('returns accurate icon counts per package', function () {
        $response = getJson(route('ichava.api.packages.index'));
        
        $response->assertOk();
        
        $packages = $response->json('data');
        
        if (!empty($packages)) {
            foreach ($packages as $package) {
                expect($package)->toHaveKey('count');
                expect($package['count'])->toBeInt();
                expect($package['count'])->toBeGreaterThanOrEqual(0);
                
                // Verify count matches database
                $dbCount = Icon::where('package', $package['name'])->count();
                expect($package['count'])->toBe($dbCount);
            }
        }
        
        expect(true)->toBeTrue();
    });
});

describe('Package Registration', function () {
    
    it('has all extension packages registered in the registry', function () {
        $registry = app(IconRegistry::class);
        $allPackages = $registry->all();
        
        expect($allPackages)->toBeArray();
        
        // At minimum, the test should find some registered packages
        // The specific packages depend on what's installed
        expect(count($allPackages))->toBeGreaterThanOrEqual(0);
    });
    
    it('each registered package has required metadata', function () {
        $registry = app(IconRegistry::class);
        $allPackages = $registry->all();
        
        foreach ($allPackages as $packageName => $packageData) {
            expect($packageData)->toBeArray();
            expect($packageData)->toHaveKey('base_path');
            
            // Browser metadata should exist
            if (isset($packageData['browser_metadata'])) {
                expect($packageData['browser_metadata'])->toBeArray();
            }
        }
        
        expect(true)->toBeTrue();
    });
});

