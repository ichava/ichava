<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Ichava\Commands;

use function Laravel\Prompts\info;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\outro;
use function Laravel\Prompts\table;
use function Laravel\Prompts\confirm;
use function Laravel\Prompts\warning;
use function Laravel\Prompts\progress;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Simtabi\Laranail\Ichava\Exceptions\IchavaException;
use ZipArchive;

/**
 * Base command for updating icon sets from external sources
 *
 * Can be used standalone or extended by child packages.
 * All business logic for downloading, extracting, and processing
 * icons is handled by this class.
 *
 * Standalone usage:
 * ```bash
 * php artisan ichava:update vendor/repo /path/to/destination icons/svg
 * ```
 *
 * Extended usage in child package:
 * ```php
 * class UpdateIconsCommand extends IchavaUpdateIconsCommand
 * {
 *     protected $signature = 'ichava:package-update';
 *     protected function getRepository(): string { return 'vendor/repo'; }
 *     protected function getIconsDestinationPath(): string { return __DIR__.'/../resources/assets'; }
 *     // ... override methods as needed
 * }
 * ```
 *
 * @see https://laravel.com/docs/12.x/prompts
 */
class UpdateIconsCommand extends BaseCommand
{
    protected $signature = 'ichava:update
                            {repository? : GitHub repository (e.g., tabler/tabler-icons)}
                            {destination? : Destination path for icons}
                            {archive-path? : Path within archive to SVG files}
                            {--prefix= : Cache folder prefix}
                            {--set= : Icon set name to update}
                            {--force : Force operation without confirmation}';

    protected $description = 'Update icons from external source (GitHub, etc.)';

    /**
     * Get the source repository identifier
     */
    protected function getRepository(): string
    {
        $repository = $this->argument('repository');

        if (empty($repository)) {
            $repository = text(
                label: 'GitHub repository',
                placeholder: 'e.g., tabler/tabler-icons',
                required: true,
                validate: fn (string $value) => ! preg_match('/^[\w-]+\/[\w-]+$/', $value)
                    ? 'Repository must be in vendor/repo format (e.g., tabler/tabler-icons)'
                    : null,
                hint: 'Enter the repository in vendor/repo format'
            );
        }

        return $repository;
    }

    /**
     * Get the destination path for primary variant icons
     */
    protected function getIconsDestinationPath(): string
    {
        $destination = $this->argument('destination');

        if (empty($destination)) {
            $destination = text(
                label: 'Destination path for icons',
                placeholder: storage_path('app/icons'),
                default: storage_path('app/icons'),
                required: true,
                hint: 'Where to save the downloaded icons',
                validate: function (string $value) {
                    $parentDir = dirname($value);
                    if (! File::isDirectory($parentDir) && ! File::isWritable(dirname($parentDir))) {
                        return 'Parent directory does not exist or is not writable';
                    }

                    return null;
                }
            );
        }

        return $destination;
    }

    /**
     * Get the SVG path within the downloaded archive
     */
    protected function getSvgPathInArchive(): string
    {
        $archivePath = $this->argument('archive-path');

        if (empty($archivePath)) {
            $archivePath = text(
                label: 'Path within archive to SVG files',
                placeholder: 'icons',
                default: 'icons',
                hint: 'The folder path inside the ZIP where SVG files are located'
            );
        }

        return $archivePath;
    }

    /**
     * Get the cache folder prefix for temporary files
     */
    protected function getCacheFolderPrefix(): string
    {
        return $this->option('prefix')
            ?? Str::slug($this->getRepository());
    }

    /**
     * Process SVG content before saving (optional cleanup)
     * Override this to perform package-specific transformations
     */
    protected function processSvgContent(string $content): string
    {
        return $content;
    }

    /**
     * Get additional variants to download (optional)
     *
     * @return array<int, array{name: string, archive_path: string, destination: string}>
     */
    protected function getAdditionalVariants(): array
    {
        return [];
    }

    /**
     * Get the API URL for fetching latest release info
     */
    protected function getApiUrl(): string
    {
        return "https://api.github.com/repos/{$this->getRepository()}/releases/latest";
    }

    /**
     * Execute the update command
     */
    public function handle(): int
    {
        $repository = $this->getRepository();

        intro("🔄 Updating icons from {$repository}");

        // Confirm before proceeding
        if (! $this->option('force')) {
            $confirmed = confirm(
                label: 'This will download and replace icons. Continue?',
                default: true,
                yes: 'Yes, update icons',
                no: 'No, cancel',
                hint: 'Existing icons in the destination will be replaced'
            );

            if (! $confirmed) {
                warning('Operation cancelled.');

                return self::SUCCESS;
            }
        }

        return $this->tryExecute(function () {
            // Step 1: Fetch latest release information
            $releaseInfo = spin(
                callback: fn () => $this->fetchLatestRelease(),
                message: 'Fetching latest release...'
            );

            info("✅ Found release: {$releaseInfo['tag_name']}");

            // Step 2: Download the archive
            $archivePath = spin(
                callback: fn () => $this->downloadArchive($releaseInfo['zipball_url']),
                message: 'Downloading archive...'
            );

            info('✅ Downloaded archive');

            // Step 3: Extract icons
            $tempDir = spin(
                callback: fn () => $this->extractArchive($archivePath),
                message: 'Extracting archive...'
            );

            info('✅ Extracted archive');

            // Step 4: Process primary variant
            $stats = spin(
                callback: fn () => $this->processIcons($tempDir, $this->getSvgPathInArchive(), $this->getIconsDestinationPath()),
                message: 'Processing icons...'
            );

            info("✅ Processed {$stats['count']} icons for primary variant");

            // Step 5: Process additional variants
            $variants = $this->getAdditionalVariants();
            if (! empty($variants)) {
                progress(
                    label: 'Processing variants...',
                    steps: $variants,
                    callback: function ($variant) use ($tempDir) {
                        $variantStats = $this->processIcons(
                            $tempDir,
                            $variant['archive_path'],
                            $variant['destination']
                        );
                        info("✅ Processed {$variantStats['count']} icons for '{$variant['name']}' variant");

                        return $variantStats;
                    }
                );
            }

            // Step 6: Cleanup
            spin(
                callback: fn () => $this->cleanup($tempDir, $archivePath),
                message: 'Cleaning up temporary files...'
            );

            info('✅ Cleaned up temporary files');

            // Summary
            $this->newLine();
            table(
                headers: ['Metric', 'Value'],
                rows: [
                    ['Icons processed', (string) $stats['count']],
                    ['Skipped files', (string) $stats['skipped']],
                    ['Release', $releaseInfo['tag_name']],
                ]
            );

            outro('🎉 Update completed successfully!');

            return self::SUCCESS;
        }, 'Update failed');
    }

    /**
     * Fetch latest release information from the repository
     *
     * @return array{tag_name: string, zipball_url: string}
     */
    protected function fetchLatestRelease(): array
    {
        $response = Http::get($this->getApiUrl());

        if (! $response->successful()) {
            throw IchavaException::httpRequestFailed($this->getApiUrl(), 'Failed to fetch release information');
        }

        $data = $response->json();

        if (! isset($data['tag_name'], $data['zipball_url'])) {
            throw IchavaException::invalidData('release', 'Missing required fields: tag_name or zipball_url');
        }

        return [
            'tag_name'    => $data['tag_name'],
            'zipball_url' => $data['zipball_url'],
        ];
    }

    /**
     * Download the archive to a temporary location
     */
    protected function downloadArchive(string $url): string
    {
        $tempPath = storage_path('app/tmp');
        File::ensureDirectoryExists($tempPath);

        $archivePath = $tempPath.'/'.$this->getCacheFolderPrefix().'-'.uniqid().'.zip';

        $response = Http::sink($archivePath)->get($url);

        if (! $response->successful()) {
            throw IchavaException::httpRequestFailed($url, 'Failed to download archive');
        }

        return $archivePath;
    }

    /**
     * Extract the archive to a temporary directory
     */
    protected function extractArchive(string $archivePath): string
    {
        $zip = new ZipArchive;

        if ($zip->open($archivePath) !== true) {
            throw IchavaException::fileOperationFailed('open', $archivePath, 'Failed to open ZIP archive');
        }

        $tempDir = storage_path('app/tmp/'.$this->getCacheFolderPrefix().'-'.uniqid());
        File::ensureDirectoryExists($tempDir);

        $zip->extractTo($tempDir);
        $zip->close();

        // GitHub archives are wrapped in a root folder, find it
        $extracted = File::directories($tempDir);
        if (count($extracted) === 1) {
            return $extracted[0];
        }

        return $tempDir;
    }

    /**
     * Process icons from source to destination
     *
     * @return array{count: int, skipped: int}
     */
    protected function processIcons(string $sourceRoot, string $sourceSubPath, string $destination): array
    {
        $sourcePath = $sourceRoot.DIRECTORY_SEPARATOR.$sourceSubPath;

        if (! File::isDirectory($sourcePath)) {
            throw IchavaException::directoryNotFound($sourcePath);
        }

        // Ensure destination exists
        File::ensureDirectoryExists($destination);

        // Clear existing icons in destination
        $this->clearDestination($destination);

        $count = 0;
        $skipped = 0;

        $files = File::allFiles($sourcePath);

        foreach ($files as $file) {
            if ($file->getExtension() !== 'svg') {
                $skipped++;

                continue;
            }

            $content = File::get($file->getPathname());

            // Apply package-specific processing
            $content = $this->processSvgContent($content);

            // Save to destination
            $filename = $file->getFilename();
            File::put($destination.DIRECTORY_SEPARATOR.$filename, $content);

            $count++;
        }

        return [
            'count'   => $count,
            'skipped' => $skipped,
        ];
    }

    /**
     * Clear all SVG files from destination directory
     */
    protected function clearDestination(string $destination): void
    {
        if (! File::isDirectory($destination)) {
            return;
        }

        $files = File::glob($destination.DIRECTORY_SEPARATOR.'*.svg');

        foreach ($files as $file) {
            File::delete($file);
        }
    }

    /**
     * Cleanup temporary files and directories
     */
    protected function cleanup(string $tempDir, string $archivePath): void
    {
        if (File::isDirectory($tempDir)) {
            File::deleteDirectory($tempDir);
        }

        if (File::exists($archivePath)) {
            File::delete($archivePath);
        }
    }
}
