<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings;

use LogicException;
use Illuminate\Cache\CacheManager;
use Illuminate\Support\ServiceProvider;
use Illuminate\Database\DatabaseManager;
use Illuminate\Contracts\Encryption\Encrypter;
use Satheez\LaravelSettings\Contracts\Settings;
use Satheez\LaravelSettings\Cache\SettingsCache;
use Satheez\LaravelSettings\Codecs\PayloadCodec;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Satheez\LaravelSettings\Support\JsonValueValidator;
use Satheez\LaravelSettings\Codecs\LegacyPayloadDecoder;
use Satheez\LaravelSettings\Support\SettingKeyValidator;
use Satheez\LaravelSettings\Storage\DatabaseSettingsStore;
use Satheez\LaravelSettings\Commands\MigrateSettingsCommand;
use Satheez\LaravelSettings\Migration\LegacySettingsMigrator;

final class LaravelSettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/laravel-settings.php', 'laravel-settings');

        $this->app->singleton(JsonValueValidator::class);
        $this->app->singleton(SettingKeyValidator::class);

        $this->app->singleton(DatabaseSettingsStore::class, function (): DatabaseSettingsStore {
            return new DatabaseSettingsStore(
                database: $this->app->make(DatabaseManager::class),
                connection: $this->configStringOrNull('laravel-settings.connection'),
                table: $this->configString('laravel-settings.table', 'settings'),
            );
        });

        $this->app->singleton(SettingsCache::class, function (): SettingsCache {
            return new SettingsCache(
                cache: $this->app->make(CacheManager::class),
                enabled: $this->configBool('laravel-settings.cache.enabled', true),
                store: $this->configStringOrNull('laravel-settings.cache.store'),
                prefix: $this->configString('laravel-settings.cache.prefix', 'laravel-settings'),
                ttl: $this->configPositiveInt('laravel-settings.cache.ttl', 3600),
            );
        });

        $this->app->singleton(PayloadCodec::class, function (): PayloadCodec {
            return new PayloadCodec(
                validator: $this->app->make(JsonValueValidator::class),
                encrypter: $this->encrypter(),
                encryptNewValues: $this->configBool('laravel-settings.encryption.enabled', true),
            );
        });

        $this->app->singleton(LegacyPayloadDecoder::class, function (): LegacyPayloadDecoder {
            return new LegacyPayloadDecoder(
                validator: $this->app->make(JsonValueValidator::class),
                encrypter: $this->encrypter(),
            );
        });

        $this->app->singleton(LaravelSettings::class);
        $this->app->singleton(LegacySettingsMigrator::class);
        $this->app->alias(LaravelSettings::class, Settings::class);
        $this->app->alias(LaravelSettings::class, 'settings');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/laravel-settings.php' => config_path('laravel-settings.php'),
        ], 'laravel-settings-config');

        $this->publishesMigrations([
            __DIR__.'/../database/migrations/create_settings_table.php.stub' => database_path(
                'migrations/'.date('Y_m_d_His').'_create_settings_table.php',
            ),
        ], 'laravel-settings-migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([MigrateSettingsCommand::class]);
        }
    }

    private function configStringOrNull(string $key): ?string
    {
        $value = config($key);

        if ($value === null || $value === '') {
            return null;
        }

        if (! is_string($value)) {
            throw new LogicException("Configuration [{$key}] must be a string or null.");
        }

        return $value;
    }

    private function configString(string $key, string $default): string
    {
        $value = config($key, $default);

        if (! is_string($value) || $value === '') {
            throw new LogicException("Configuration [{$key}] must be a non-empty string.");
        }

        return $value;
    }

    private function configBool(string $key, bool $default): bool
    {
        $value = config($key, $default);

        if (! is_bool($value)) {
            throw new LogicException("Configuration [{$key}] must be a boolean.");
        }

        return $value;
    }

    private function configPositiveInt(string $key, int $default): int
    {
        $value = config($key, $default);

        if (! is_int($value) || $value < 1) {
            throw new LogicException("Configuration [{$key}] must be a positive integer.");
        }

        return $value;
    }

    private function encrypter(): Encrypter&StringEncrypter
    {
        $encrypter = $this->app->make('encrypter');

        if (! $encrypter instanceof Encrypter || ! $encrypter instanceof StringEncrypter) {
            throw new LogicException('The Laravel encrypter must implement both encryption contracts.');
        }

        return $encrypter;
    }
}
