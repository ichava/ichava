<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Ichava\Support;

use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

/**
 * Cache-backed progress counters for long-running icon-seeding jobs.
 * Read by `php artisan ichava:job-status` and the browser UI.
 */
class JobProgressTracker
{
    protected const CACHE_PREFIX = 'ichava:job:progress:';
    protected const CACHE_TTL = 86400; // 24 hours

    /**
     * Start tracking a seeding job
     */
    public static function start(string $packageName, int $totalIcons, ?string $jobId = null): void
    {
        $data = [
            'job_id' => $jobId ?? uniqid('job_', true),
            'package' => $packageName,
            'status' => 'processing',
            'total' => $totalIcons,
            'processed' => 0,
            'progress_percent' => 0,
            'started_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ];

        Cache::put(
            self::cacheKey($packageName),
            $data,
            now()->addSeconds(self::CACHE_TTL)
        );

        app('ichava.logger')->seedingInfo("Job started: {$packageName}", $data);
    }

    /**
     * Update job progress
     */
    public static function update(string $packageName, int $processed, array $metrics = []): void
    {
        $data = Cache::get(self::cacheKey($packageName));

        if (!$data) {
            return;
        }

        $total = $data['total'] ?? 1;
        $progress = $total > 0 ? round(($processed / $total) * 100, 2) : 0;

        $data = array_merge($data, [
            'processed' => $processed,
            'progress_percent' => $progress,
            'updated_at' => now()->toIso8601String(),
        ], $metrics);

        Cache::put(
            self::cacheKey($packageName),
            $data,
            now()->addSeconds(self::CACHE_TTL)
        );

        // Log progress every 25%
        if ($progress > 0 && ($progress % 25) < 0.1) {
            app('ichava.logger')->seedingProgress($packageName, $processed, $total, $metrics);
        }
    }

    /**
     * Mark job as completed
     */
    public static function complete(string $packageName, array $stats = []): void
    {
        $data = Cache::get(self::cacheKey($packageName));

        if (!$data) {
            return;
        }

        $startTime = Carbon::parse($data['started_at']);
        $duration = now()->diffInSeconds($startTime);

        $data = array_merge($data, [
            'status' => 'completed',
            'progress_percent' => 100,
            'completed_at' => now()->toIso8601String(),
            'duration_seconds' => $duration,
        ], $stats);

        Cache::put(
            self::cacheKey($packageName),
            $data,
            now()->addDays(7) // Keep completed jobs for 7 days
        );

        app('ichava.logger')->seedingCompleted($packageName, $data);
    }

    /**
     * Mark job as failed
     */
    public static function fail(string $packageName, \Throwable $exception): void
    {
        $data = Cache::get(self::cacheKey($packageName));

        if (!$data) {
            $data = [
                'package' => $packageName,
                'started_at' => now()->toIso8601String(),
            ];
        }

        $data = array_merge($data, [
            'status' => 'failed',
            'failed_at' => now()->toIso8601String(),
            'error' => $exception->getMessage(),
            'exception' => get_class($exception),
        ]);

        Cache::put(
            self::cacheKey($packageName),
            $data,
            now()->addDays(7)
        );

        app('ichava.logger')->seedingError("Job failed: {$packageName}", $data);
    }

    /**
     * Get job progress
     */
    public static function get(string $packageName): ?array
    {
        return Cache::get(self::cacheKey($packageName));
    }

    /**
     * Get all active jobs
     */
    public static function getAll(): array
    {
        // This would require a more sophisticated cache key tracking system
        // For now, return empty array - can be enhanced later
        return [];
    }

    /**
     * Clear job progress
     */
    public static function clear(string $packageName): void
    {
        Cache::forget(self::cacheKey($packageName));
    }

    /**
     * Get cache key for package
     */
    protected static function cacheKey(string $packageName): string
    {
        return self::CACHE_PREFIX . str_replace('/', ':', $packageName);
    }
}

