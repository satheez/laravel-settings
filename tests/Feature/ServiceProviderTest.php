<?php

declare(strict_types=1);

use Satheez\LaravelSettings\LaravelSettings;
use Satheez\LaravelSettings\Contracts\Settings;
use Satheez\LaravelSettings\Cache\SettingsCache;
use Satheez\LaravelSettings\Codecs\PayloadCodec;
use Satheez\LaravelSettings\Storage\DatabaseSettingsStore;
use Satheez\LaravelSettings\Facades\Settings as SettingsFacade;
use Satheez\LaravelSettings\Facades\LaravelSettings as LegacySettingsFacade;

it('binds the settings contract and compatibility alias to one singleton', function (): void {
    $contract = app(Settings::class);

    expect($contract)->toBeInstanceOf(LaravelSettings::class)
        ->and(app(Settings::class))->toBe($contract)
        ->and(app('settings'))->toBe($contract);
});

it('resolves both facades to the same settings singleton', function (): void {
    SettingsFacade::set('facade.new', true);
    LegacySettingsFacade::set('facade.legacy', true);

    expect(app(Settings::class)->all())->toBe([
        'facade.legacy' => true,
        'facade.new' => true,
    ]);
});

it('rejects invalid package configuration', function (string $key, mixed $value, string $service): void {
    config()->set($key, $value);

    expect(fn (): object => app($service))->toThrow(LogicException::class);
})->with([
    'connection type' => ['laravel-settings.connection', 1, DatabaseSettingsStore::class],
    'empty table' => ['laravel-settings.table', '', DatabaseSettingsStore::class],
    'encryption type' => ['laravel-settings.encryption.enabled', 'yes', PayloadCodec::class],
    'cache enabled type' => ['laravel-settings.cache.enabled', 'yes', SettingsCache::class],
    'cache ttl' => ['laravel-settings.cache.ttl', 0, SettingsCache::class],
]);

it('rejects an incompatible application encrypter', function (): void {
    app()->instance('encrypter', new stdClass);

    expect(fn (): object => app(PayloadCodec::class))
        ->toThrow(LogicException::class);
});
