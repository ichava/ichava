[← Back to README](../README.md)

---

## Configuration

Publish and edit `config/ichava.php`:

```php
return [
    // Runtime settings for heavy operations
    'runtime' => [
        'memory_limit' => '2G',              // Memory for seeding
        'max_execution_time' => 0,           // 0 = unlimited
        'disable_telescope_in_queue' => true, // Prevent memory leaks
    ],

    // Database settings
    'database' => [
        'enabled' => true,
        'auto_seed' => false,                 // Disabled by default (use explicit seeding)
        'use_queue' => true,
        'batch_size' => 1000,                // Icons per seeding job
    ],

    // Queue settings
    'queue' => [
        'name' => 'ichava-icons',
        'timeout' => 600,
        'retries' => 3,
        'horizon' => [
            'maxProcesses' => 25,
            'memory' => 256,
        ],
    ],

    // Logging
    'logging' => [
        'enabled' => true,
        'channel' => 'ichava',               // Main log channel
        'seeding_channel' => 'ichava-icons', // Seeding logs
        'queue_channel' => 'ichava-queue',   // Queue logs
        'deduplication_ttl' => 300,          // Prevent duplicate logs (seconds)
    ],

    // Cache settings
    'cache' => [
        'ttl' => 3600,
        'prefix' => 'ichava',
    ],
];
```

---

← Previous: [Blade Components](blade-components.md) · [Back to README](../README.md) · Next: [Environment Variables](environment.md) →
