# Upgrading

## Version 1 to Version 2

Version 2 requires PHP 8.3 and Laravel 12.60 or Laravel 13.10.

### Before Deployment

1. Back up the `settings` table.
2. Confirm the application still has the key used to encrypt version 1 values.
3. Update the package dependency to version 2.
4. Publish the new configuration if custom connection, table, cache, or
   encryption settings are required.
5. Run the application test suite.

No schema change is required for an existing version 1 installation.

### Legacy Payload Migration

Version 2 reads legacy rows without rewriting them. Validate every legacy value:

```bash
php artisan laravel-settings:migrate --dry-run
```

Then migrate:

```bash
php artisan laravel-settings:migrate
```

The command:

- skips rows already using the version 2 envelope
- validates every legacy value
- rewrites all legacy rows in one database transaction
- rolls back every rewrite if one row fails
- invalidates affected cache entries after commit
- can be run repeatedly

Production runs require confirmation. Use `--force` in controlled,
non-interactive deployments.

### Supported Values

Version 1 accepted arbitrary PHP-serializable data. Version 2 supports only
JSON-safe values: null, booleans, integers, finite floats, valid UTF-8 strings,
and nested arrays.

The migration stops and identifies the key when a legacy row contains an object,
resource, invalid serialization, corrupt ciphertext, or any other unsupported
value.

### API Changes

Use the injectable contract:

```php
use Satheez\LaravelSettings\Contracts\Settings;
```

Or use the new facade:

```php
use Satheez\LaravelSettings\Facades\Settings;
```

The following version 1 APIs remain available but are deprecated:

- `settings()`
- `settings_get()`
- `settings_set()`
- `Satheez\LaravelSettings\Facades\LaravelSettings`
- the `settings` container alias

They are planned for removal in version 3.

### Behavioral Corrections

- Stored falsy values and null no longer fall back to the default.
- Encryption uses the encryption configuration, not the cache configuration.
- Cache lookups distinguish misses from falsy values.
- Corrupt stored data throws an exception instead of being treated as missing.
- Bulk writes validate all values before changing the database.
