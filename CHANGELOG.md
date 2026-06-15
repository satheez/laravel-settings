# Changelog

All notable changes to `laravel-settings` are documented here.

## Unreleased

### Added

- Injectable settings contract with `get`, `set`, `setMany`, `has`, `forget`,
  and `all`.
- Versioned JSON payloads with self-describing encryption metadata.
- Explicit, transactional legacy payload migration command.
- Configurable database connection, table, cache store, cache prefix, and TTL.
- Laravel 12 and 13 test matrix with PHP 8.3 through 8.5.

### Changed

- Minimum PHP version is now 8.3.
- Minimum Laravel versions are 12.60 and 13.10.
- Settings are limited to JSON-safe values.
- The preferred facade is now `Satheez\LaravelSettings\Facades\Settings`.
- Static analysis now runs at PHPStan's maximum level without a baseline.

### Fixed

- Falsy values and null are no longer mistaken for missing settings.
- Encryption now uses the encryption configuration.
- Cache misses and falsy cached values are distinguished.
- Corrupt stored values fail explicitly instead of returning defaults.

### Deprecated

- The version 1 helpers, legacy facade, and `settings` container alias.
