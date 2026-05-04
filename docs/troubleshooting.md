[← Back to README](../README.md)

---

## Troubleshooting

### Icons not appearing

```bash
# Check database
php artisan ichava:database stats

# Check if icons are seeded
php artisan tinker
>>> \Simtabi\Laranail\Ichava\Models\Icon::count()

# Manually seed
php artisan ichava:database seed --sync
```

### Queue jobs not processing

```bash
# Start queue worker
php artisan queue:work --queue=ichava-icons --memory=512 --timeout=300

# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all

# Check Horizon dashboard
https://your-app.test/horizon
```

### Memory errors during seeding

The seeding architecture prevents memory issues by processing icons in small chunks. If you still encounter issues:

```bash
# Reduce chunk size in config
# config/ichava.php: 'batch_size' => 500

# Or increase queue worker memory
php artisan queue:work --queue=ichava-icons --memory=1024 --timeout=600

# Check runtime config
php artisan tinker
>>> config('ichava.runtime.memory_limit')
```

### "All files unchanged, skipping" message

This is normal behavior! It means:
- Icons already exist in the database
- File content (`file_hash`) hasn't changed
- Tags and keywords haven't changed

To force update all icons:

```bash
php artisan ichava:database seed --update
```

### Re-seeding unchanged icons

By default, Ichava skips unchanged files for performance. To force updates:

```bash
# Force update via CLI
php artisan ichava:database seed --update

# Or truncate and reseed
php artisan ichava:database refresh --force
```

### Cache issues

```bash
# Clear all caches
php artisan optimize:clear
php artisan cache:clear

# Ichava-specific cache
php artisan ichava:cache clear
php artisan ichava:cache rebuild
```

### Logs location

Ichava logs to dedicated channels:

```bash
# General logs
storage/logs/ichava-{date}.log

# Seeding logs
storage/logs/ichava-icons-{date}.log

# Queue logs
storage/logs/ichava-queue-{date}.log
```

### SVG not rendering

```bash
# Check if icon exists
php artisan tinker
>>> \Simtabi\Laranail\Ichava\Models\Icon::where('name', 'home')->first()

# Check SVG content
>>> $icon->svg_content
```

### Concurrent seeding issues

Ichava prevents concurrent seeding of the same package using a cache lock:
- Lock TTL: 10 minutes
- Automatic cleanup on completion or error

If a seeding job was interrupted, clear the lock:

```bash
php artisan tinker
>>> cache()->forget('ichava:seeding:vendor/your-icons')
```

### `make:icon-package` problems

| Symptom | Likely cause | Fix |
|---|---|---|
| Generated package has `IconsIcons` in class names | You typed `HeroIcons` (with the suffix) instead of `Hero`. The stubs append the literal `Icons` suffix themselves. | Re-run with the bare short name: `php artisan make:icon-package Hero` |
| Composer name is `your company/...` (with a space) | A vendor with spaces ended up in `{{vendorLower}}` somewhere. | Update the stub to use `{{vendorKebab}}` for any composer-name / URL context. |
| `Class … not found` after `composer install` | psr-4 namespace key in `composer.json` doesn't match the file's `namespace` declaration. | Both should derive from `{{namespace}}` (or `{{namespaceEscaped}}` in JSON). Re-scaffold or align manually. |
| Multi-variant scaffold has `getDefaultVariant() === null` | `config.json` was edited and the `default: true` flag was removed from every variant. | Set `default: true` on exactly one variant, or rely on `array_key_first()` fallback. |
| `No stub files found in: …` warning | `getStubsPath()` is pointing at an empty directory. | Verify `vendor/ichava/ichava/stubs/icon-package/` is populated; re-install if you copied the package manually. |
| Custom stubs are ignored | `MakeIconPackageCommand::getStubsPath()` is not overridden. | Subclass the command and override `getStubsPath()` to return your custom path, or edit the vendor stubs in place for one-off runs. |

### Logging-path resolution

`ICHAVA_LOG_PATH` is honoured by every package log writer **only** when the path is computed via `Helpers::logPath()`. If you've added a custom logger and your overrides aren't taking effect:

```bash
php artisan tinker
>>> \Simtabi\Laranail\Ichava\Support\Helpers::logPath('ichava.log')
# should print the directory you expected; if it points at storage/logs/
# despite ICHAVA_LOG_PATH being set, your logger is bypassing the helper.
```

Custom loggers should always go through `Helpers::logPath()` instead of inlining the env-var check.

---

← Previous: [Artisan Commands Reference](artisan-commands.md) · [Back to README](../README.md) · Next: [shadcn-vue Installer](shadcn-installer.md) →
